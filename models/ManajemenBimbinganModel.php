<?php

// Deployment tracking: pembagian bimbingan dikelola per mahasiswa, bukan per kelompok.
require_once __DIR__ . '/../config/database.php';

class ManajemenBimbinganModel
{
    private $conn;

    public function __construct()
    {
        global $conn;
        $this->conn = $conn;
    }

    private function fromPembagianBimbingan()
    {
        return "
            FROM dosen d
            JOIN bimbingan_mahasiswa bm
              ON bm.dosen_id = d.id AND bm.status <> 'selesai'
            JOIN mahasiswa m ON m.id = bm.mahasiswa_id
        ";
    }

    private function searchPembagianBimbingan($search)
    {
        $like = '%' . $search . '%';
        return [" WHERE (d.nama LIKE ? OR d.nip LIKE ?)", [$like, $like]];
    }

    public function countAllPembagianBimbingan($search = '')
    {
        [$where, $params] = $this->searchPembagianBimbingan($search);
        $stmt = $this->conn->prepare(
            "SELECT COUNT(DISTINCT d.id) " . $this->fromPembagianBimbingan() . $where
        );
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getAllPembagianBimbingan($search = '', $limit = 10, $offset = 0)
    {
        [$where, $params] = $this->searchPembagianBimbingan($search);
        $sql = "
            SELECT
                d.id AS dosen_id,
                d.nama AS dosen,
                d.nip,
                COUNT(DISTINCT bm.mahasiswa_id) AS total_mahasiswa
        " . $this->fromPembagianBimbingan() . $where . "
            GROUP BY d.id, d.nama, d.nip
            ORDER BY d.nama ASC, d.id ASC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['mahasiswa'] = $this->getMahasiswaBimbingan($row['dosen_id']);
        }
        unset($row);

        return $rows;
    }

    public function getDaftarDosenPembimbing()
    {
        $stmt = $this->conn->prepare("
            SELECT d.id AS dosen_id, d.nama AS dosen, d.nip
            FROM dosen d
            JOIN akun a ON a.id = d.akun_id AND a.status = 'aktif'
            ORDER BY d.nama ASC, d.id ASC
        ");
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPilihanPembagianBimbingan()
    {
        $sql = "
            SELECT
                eligible.mahasiswa_id,
                bm.dosen_id,
                d.nama AS dosen_nama,
                m.nama AS mahasiswa,
                m.nim,
                ps.nama AS program_studi,
                kls.nama AS kelas,
                kel.id AS kelompok_id,
                kel.nama_kelompok,
                (SELECT GROUP_CONCAT(pd.dosen_id ORDER BY pd.id SEPARATOR ',')
                   FROM pilihan_dosen pd
                  WHERE pd.pendaftaran_id = eligible.pendaftaran_id
                    AND (pd.mahasiswa_id = m.id OR (pd.mahasiswa_id IS NULL AND NOT EXISTS (
                        SELECT 1 FROM pilihan_dosen pd_pribadi
                         WHERE pd_pribadi.pendaftaran_id = pd.pendaftaran_id AND pd_pribadi.mahasiswa_id = m.id
                    )))) AS pilihan_dosen_ids,
                (SELECT GROUP_CONCAT(dp.nama ORDER BY pd.id SEPARATOR ', ')
                   FROM pilihan_dosen pd
                   JOIN dosen dp ON dp.id = pd.dosen_id
                  WHERE pd.pendaftaran_id = eligible.pendaftaran_id
                    AND (pd.mahasiswa_id = m.id OR (pd.mahasiswa_id IS NULL AND NOT EXISTS (
                        SELECT 1 FROM pilihan_dosen pd_pribadi
                         WHERE pd_pribadi.pendaftaran_id = pd.pendaftaran_id AND pd_pribadi.mahasiswa_id = m.id
                    )))) AS pilihan_dosen_nama,
                (SELECT d_tolak.nama
                   FROM bimbingan_mahasiswa bm_tolak
                   JOIN dosen d_tolak ON d_tolak.id = bm_tolak.dosen_id
                  WHERE bm_tolak.mahasiswa_id = m.id AND bm_tolak.ditolak_pada IS NOT NULL
                  ORDER BY bm_tolak.id DESC LIMIT 1) AS dosen_terakhir_menolak
            FROM (
                SELECT pp.mahasiswa_id, p.id AS pendaftaran_id, p.kelompok_id
                FROM pendaftaran_pembahasan pp
                JOIN pendaftaran p ON p.id = pp.pendaftaran_id
                WHERE p.status = 'diterima'
                  AND p.id = (
                      SELECT MAX(p2.id)
                      FROM pendaftaran_pembahasan pp2
                      JOIN pendaftaran p2 ON p2.id = pp2.pendaftaran_id
                      WHERE pp2.mahasiswa_id = pp.mahasiswa_id
                        AND p2.status NOT IN ('ditolak', 'dibatalkan')
                  )
            ) eligible
            JOIN mahasiswa m ON m.id = eligible.mahasiswa_id
            LEFT JOIN program_studi ps ON ps.id = m.program_studi_id
            LEFT JOIN kelas kls ON kls.id = m.kelas_id
            LEFT JOIN kelompok kel ON kel.id = eligible.kelompok_id
            LEFT JOIN bimbingan_mahasiswa bm
              ON bm.id = (
                  SELECT bm2.id
                  FROM bimbingan_mahasiswa bm2
                  WHERE bm2.mahasiswa_id = m.id AND bm2.status <> 'selesai'
                  ORDER BY bm2.id DESC
                  LIMIT 1
              )
            LEFT JOIN dosen d ON d.id = bm.dosen_id
            WHERE bm.id IS NULL
            ORDER BY m.nama ASC, m.id ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['mahasiswa_id'] = (int) $row['mahasiswa_id'];
            $row['kelompok_id'] = $row['kelompok_id'] === null ? null : (int) $row['kelompok_id'];
            $row['dosen_id'] = $row['dosen_id'] === null ? null : (int) $row['dosen_id'];
        }
        unset($row);

        return $rows;
    }

    public function createPembagianBimbingan($dosenId, array $mahasiswaIds)
    {
        $mahasiswaIds = $this->normalizeIds($mahasiswaIds);
        if ((int) $dosenId < 1 || !$mahasiswaIds) {
            return false;
        }

        $this->conn->beginTransaction();
        try {
            if (!$this->dosenAda($dosenId)) {
                $this->conn->rollBack();
                return false;
            }

            $this->lockMahasiswa($mahasiswaIds);
            if (count($this->getMahasiswaDisetujui($mahasiswaIds, (int) $dosenId)) !== count($mahasiswaIds)) {
                $this->conn->rollBack();
                return false;
            }
            $stmtAssignments = $this->getActiveAssignments($mahasiswaIds);
            $stmt = $this->conn->prepare(
                "INSERT INTO bimbingan_mahasiswa (mahasiswa_id, dosen_id, status)
                 VALUES (?, ?, 'diajukan')"
            );
            foreach ($mahasiswaIds as $mahasiswaId) {
                if (!empty($stmtAssignments[$mahasiswaId])) {
                    $this->conn->rollBack();
                    return false;
                }
                $stmt->execute([$mahasiswaId, (int) $dosenId]);
            }

            $this->conn->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function updatePembagianBimbingan($dosenId, array $mahasiswaIds)
    {
        $mahasiswaIds = $this->normalizeIds($mahasiswaIds);
        if ((int) $dosenId < 1) {
            return false;
        }

        $this->conn->beginTransaction();
        try {
            if (!$this->dosenAda($dosenId)) {
                $this->conn->rollBack();
                return false;
            }

            $stmt = $this->conn->prepare("
                SELECT mahasiswa_id
                FROM bimbingan_mahasiswa
                WHERE dosen_id = ? AND status <> 'selesai'
                ORDER BY mahasiswa_id
            ");
            $stmt->execute([(int) $dosenId]);
            $mahasiswaSaatIniAwal = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
            if (!$mahasiswaSaatIniAwal) {
                $this->conn->rollBack();
                return false;
            }

            $mahasiswaTerkait = array_values(array_unique(array_merge($mahasiswaSaatIniAwal, $mahasiswaIds)));
            $this->lockMahasiswa($mahasiswaTerkait);
            $stmtAssignments = $this->getActiveAssignments($mahasiswaTerkait);
            $mahasiswaSaatIni = [];
            foreach ($stmtAssignments as $mahasiswaId => $assignments) {
                foreach ($assignments as $assignment) {
                    if ((int) $assignment['dosen_id'] === (int) $dosenId) {
                        $mahasiswaSaatIni[] = (int) $mahasiswaId;
                        break;
                    }
                }
            }
            if (!$mahasiswaSaatIni) {
                $this->conn->rollBack();
                return false;
            }

            $mahasiswaBaru = array_values(array_diff($mahasiswaIds, $mahasiswaSaatIni));
            if (count($this->getMahasiswaDisetujui($mahasiswaBaru, (int) $dosenId)) !== count($mahasiswaBaru)) {
                $this->conn->rollBack();
                return false;
            }

            foreach ($mahasiswaBaru as $mahasiswaId) {
                if (!empty($stmtAssignments[$mahasiswaId])) {
                    $this->conn->rollBack();
                    return false;
                }
            }

            $mahasiswaDilepas = array_values(array_diff($mahasiswaSaatIni, $mahasiswaIds));
            if ($mahasiswaDilepas) {
                $placeholders = implode(',', array_fill(0, count($mahasiswaDilepas), '?'));
                $stmt = $this->conn->prepare("
                    UPDATE bimbingan_mahasiswa
                       SET status = 'selesai'
                     WHERE dosen_id = ? AND status <> 'selesai'
                       AND mahasiswa_id IN ({$placeholders})
                ");
                $stmt->execute(array_merge([(int) $dosenId], $mahasiswaDilepas));
            }

            foreach (array_intersect($mahasiswaIds, $mahasiswaSaatIni) as $mahasiswaId) {
                $this->selesaikanPenugasanLain($mahasiswaId, (int) $dosenId);
            }
            if ($mahasiswaBaru) {
                $stmtInsert = $this->conn->prepare(
                    "INSERT INTO bimbingan_mahasiswa (mahasiswa_id, dosen_id, status)
                     VALUES (?, ?, 'diajukan')"
                );
                foreach ($mahasiswaBaru as $mahasiswaId) {
                    $stmtInsert->execute([$mahasiswaId, (int) $dosenId]);
                }
            }

            $this->conn->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    private function getMahasiswaBimbingan($dosenId)
    {
        $sql = "
            SELECT
                m.id AS mahasiswa_id,
                m.nama,
                m.nim,
                ps.nama AS program_studi,
                kls.nama AS kelas,
                kel.nama_kelompok
            FROM bimbingan_mahasiswa bm
            JOIN mahasiswa m ON m.id = bm.mahasiswa_id
            LEFT JOIN program_studi ps ON ps.id = m.program_studi_id
            LEFT JOIN kelas kls ON kls.id = m.kelas_id
            LEFT JOIN (
                SELECT pp.mahasiswa_id, MAX(p.kelompok_id) AS kelompok_id
                FROM pendaftaran_pembahasan pp
                JOIN pendaftaran p ON p.id = pp.pendaftaran_id
                WHERE p.status = 'diterima'
                GROUP BY pp.mahasiswa_id
            ) accepted ON accepted.mahasiswa_id = m.id
            LEFT JOIN kelompok kel ON kel.id = accepted.kelompok_id
            WHERE bm.dosen_id = ? AND bm.status <> 'selesai'
            ORDER BY m.nama ASC, m.id ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([(int) $dosenId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function dosenAda($dosenId)
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM dosen d JOIN akun a ON a.id = d.akun_id WHERE d.id = ? AND a.status = 'aktif' LIMIT 1");
        $stmt->execute([(int) $dosenId]);

        return (bool) $stmt->fetchColumn();
    }

    private function getMahasiswaDisetujui(array $mahasiswaIds, int $dosenId)
    {
        if (!$mahasiswaIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($mahasiswaIds), '?'));
        $stmt = $this->conn->prepare("
            SELECT DISTINCT pp.mahasiswa_id
            FROM pendaftaran_pembahasan pp
            JOIN pendaftaran p ON p.id = pp.pendaftaran_id
            WHERE p.status = 'diterima'
              AND pp.mahasiswa_id IN ({$placeholders})
              AND p.id = (
                  SELECT MAX(p2.id)
                  FROM pendaftaran_pembahasan pp2
                  JOIN pendaftaran p2 ON p2.id = pp2.pendaftaran_id
                  WHERE pp2.mahasiswa_id = pp.mahasiswa_id
                    AND p2.status NOT IN ('ditolak', 'dibatalkan')
              )
              AND EXISTS (
                  SELECT 1 FROM pilihan_dosen pd
                  WHERE pd.pendaftaran_id = p.id AND pd.dosen_id = ?
                    AND (pd.mahasiswa_id = pp.mahasiswa_id OR (pd.mahasiswa_id IS NULL AND NOT EXISTS (
                        SELECT 1 FROM pilihan_dosen pd_pribadi
                         WHERE pd_pribadi.pendaftaran_id = pd.pendaftaran_id
                           AND pd_pribadi.mahasiswa_id = pp.mahasiswa_id
                    )))
              )
        ");
        $stmt->execute(array_merge($mahasiswaIds, [$dosenId]));

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    private function lockMahasiswa(array $mahasiswaIds)
    {
        if (!$mahasiswaIds) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($mahasiswaIds), '?'));
        $stmt = $this->conn->prepare("
            SELECT id FROM mahasiswa
            WHERE id IN ({$placeholders})
            ORDER BY id
            FOR UPDATE
        ");
        $stmt->execute($mahasiswaIds);
    }

    private function getActiveAssignments(array $mahasiswaIds)
    {
        if (!$mahasiswaIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($mahasiswaIds), '?'));
        $stmt = $this->conn->prepare("
            SELECT id, mahasiswa_id, dosen_id
            FROM bimbingan_mahasiswa
            WHERE mahasiswa_id IN ({$placeholders}) AND status <> 'selesai'
            ORDER BY mahasiswa_id, id
            FOR UPDATE
        ");
        $stmt->execute($mahasiswaIds);

        $assignments = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $assignments[(int) $row['mahasiswa_id']][] = $row;
        }

        return $assignments;
    }

    private function selesaikanPenugasanLain($mahasiswaId, $dosenId)
    {
        $stmt = $this->conn->prepare("
            UPDATE bimbingan_mahasiswa
            SET status = 'selesai'
            WHERE mahasiswa_id = ? AND dosen_id <> ? AND status <> 'selesai'
        ");
        $stmt->execute([(int) $mahasiswaId, (int) $dosenId]);
    }

    private function normalizeIds(array $ids)
    {
        $normalized = [];
        foreach ($ids as $id) {
            if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
                continue;
            }
            $normalized[] = (int) $id;
        }

        return array_values(array_unique($normalized));
    }
}