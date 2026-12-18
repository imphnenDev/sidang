<?php

// Deployment tracking: pembagian bimbingan dikelola per mahasiswa, bukan per kelompok.
require_once __DIR__ . '/../config/database.php';

class ManajemenBimbinganModel
{
    private $conn;
    private $lastAddedMahasiswaIds = [];

    public function __construct()
    {
        global $conn;
        $this->conn = $conn;
    }

    public function getLastAddedMahasiswaIds()
    {
        return $this->lastAddedMahasiswaIds;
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
                COUNT(DISTINCT bm.mahasiswa_id) AS total_mahasiswa,
                COUNT(DISTINCT CASE WHEN LOWER(TRIM(bm.status)) = 'diajukan' THEN bm.mahasiswa_id END) AS perlu_pembaruan,
                COUNT(DISTINCT CASE WHEN LOWER(TRIM(bm.status)) = 'aktif' THEN bm.mahasiswa_id END) AS aktif_count
        " . $this->fromPembagianBimbingan() . $where . "
            GROUP BY d.id, d.nama, d.nip
            ORDER BY d.nama ASC, d.id ASC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['total_mahasiswa'] = (int) $row['total_mahasiswa'];
            $row['aktif_count']     = (int) ($row['aktif_count'] ?? 0);
            $row['mahasiswa']       = $this->getMahasiswaBimbingan($row['dosen_id']);
        }
        unset($row);

        return $rows;
    }

    public function getSummaryCounts()
    {
        $stmt = $this->conn->query("
            SELECT
                COUNT(DISTINCT bm.dosen_id) AS total_dosen,
                COUNT(DISTINCT bm.mahasiswa_id) AS total_mahasiswa
            FROM bimbingan_mahasiswa bm
            JOIN dosen d ON d.id = bm.dosen_id
            JOIN mahasiswa m ON m.id = bm.mahasiswa_id
            WHERE bm.status <> 'selesai'
        ");
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total_dosen'     => (int) ($row['total_dosen'] ?? 0),
            'total_mahasiswa' => (int) ($row['total_mahasiswa'] ?? 0),
        ];
    }

    private function pembimbingRoleCondition($dosenAlias = 'd')
    {
        return "(
            EXISTS (
                SELECT 1
                FROM akun_role ar
                JOIN role r ON r.id = ar.role_id
                WHERE ar.akun_id = {$dosenAlias}.akun_id
                  AND r.nama = 'pembimbing'
                  AND r.status = 'aktif'
            )
            OR NOT EXISTS (
                SELECT 1
                FROM akun_role ar_any
                JOIN role r_any ON r_any.id = ar_any.role_id
                WHERE ar_any.akun_id = {$dosenAlias}.akun_id
                  AND r_any.nama IN ('pembimbing', 'penguji')
                  AND r_any.status = 'aktif'
            )
        )";
    }

    public function getDaftarDosenPembimbing()
    {
        $roleCond = $this->pembimbingRoleCondition('d');
        $stmt = $this->conn->prepare("
            SELECT d.id AS dosen_id, d.nama AS dosen, d.nip
            FROM dosen d
            JOIN akun a ON a.id = d.akun_id AND a.status = 'aktif'
            WHERE {$roleCond}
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
                eligible.pendaftaran_id,
                bm.dosen_id,
                d.nama AS dosen_nama,
                m.nama AS mahasiswa,
                m.nim,
                ps.nama AS program_studi,
                kls.nama AS kelas,
                kel.id AS kelompok_id,
                kel.nama_kelompok,
                COALESCE(pmb.judul, '') AS judul_skripsi,
                (SELECT GROUP_CONCAT(pd.dosen_id ORDER BY pd.id SEPARATOR ',')
                   FROM pilihan_dosen pd
                  WHERE pd.pendaftaran_id = eligible.pendaftaran_id
                    AND (pd.mahasiswa_id = m.id OR (pd.mahasiswa_id IS NULL AND NOT EXISTS (
                        SELECT 1 FROM pilihan_dosen pd_pribadi
                         WHERE pd_pribadi.pendaftaran_id = pd.pendaftaran_id AND pd_pribadi.mahasiswa_id = m.id
                    )))) AS pilihan_dosen_ids,
                (SELECT GROUP_CONCAT(dp.nama ORDER BY pd.id SEPARATOR ' | ')
                   FROM pilihan_dosen pd
                   JOIN dosen dp ON dp.id = pd.dosen_id
                  WHERE pd.pendaftaran_id = eligible.pendaftaran_id
                    AND (pd.mahasiswa_id = m.id OR (pd.mahasiswa_id IS NULL AND NOT EXISTS (
                        SELECT 1 FROM pilihan_dosen pd_pribadi
                         WHERE pd_pribadi.pendaftaran_id = pd.pendaftaran_id AND pd_pribadi.mahasiswa_id = m.id
                    )))) AS pilihan_dosen_nama,
                (SELECT CASE WHEN bm_last.ditolak_pada IS NOT NULL THEN bm_last.dosen_id ELSE NULL END
                   FROM bimbingan_mahasiswa bm_last
                  WHERE bm_last.mahasiswa_id = m.id
                  ORDER BY bm_last.id DESC LIMIT 1) AS dosen_terakhir_menolak_id,
                (SELECT CASE WHEN bm_last.ditolak_pada IS NOT NULL THEN d_tolak.nama ELSE NULL END
                   FROM bimbingan_mahasiswa bm_last
                   JOIN dosen d_tolak ON d_tolak.id = bm_last.dosen_id
                  WHERE bm_last.mahasiswa_id = m.id
                  ORDER BY bm_last.id DESC LIMIT 1) AS dosen_terakhir_menolak
            FROM (
                SELECT pp.mahasiswa_id, pp.pembahasan_id, p.id AS pendaftaran_id, p.kelompok_id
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
            LEFT JOIN pembahasan pmb ON pmb.id = eligible.pembahasan_id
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
            ORDER BY CASE WHEN dosen_terakhir_menolak IS NOT NULL THEN 0 ELSE 1 END ASC, m.nama ASC, m.id ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $pilihanByKey = $this->getPilihanDosenByEligibleRows($rows);
        foreach ($rows as &$row) {
            $row['mahasiswa_id'] = (int) $row['mahasiswa_id'];
            $row['pendaftaran_id'] = (int) $row['pendaftaran_id'];
            $row['kelompok_id'] = $row['kelompok_id'] === null ? null : (int) $row['kelompok_id'];
            $row['dosen_id'] = $row['dosen_id'] === null ? null : (int) $row['dosen_id'];
            $row['dosen_terakhir_menolak_id'] = $row['dosen_terakhir_menolak_id'] === null ? null : (int) $row['dosen_terakhir_menolak_id'];
            $pairKey = $row['pendaftaran_id'] . ':' . $row['mahasiswa_id'];
            $row['pilihan_dosen_list'] = $pilihanByKey[$pairKey] ?? [];
        }
        unset($row);

        return $rows;
    }

    private function getPilihanDosenByEligibleRows(array $rows)
    {
        $pendaftaranIds = array_values(array_unique(array_filter(array_map(
            static fn($r) => (int) ($r['pendaftaran_id'] ?? 0),
            $rows
        ))));
        if (!$pendaftaranIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($pendaftaranIds), '?'));
        $stmt = $this->conn->prepare("
            SELECT pd.pendaftaran_id, pd.mahasiswa_id, d.id AS dosen_id, d.nama AS dosen_nama, d.nip
            FROM pilihan_dosen pd
            JOIN dosen d ON d.id = pd.dosen_id
            JOIN akun a ON a.id = d.akun_id AND a.status = 'aktif'
            WHERE pd.pendaftaran_id IN ({$placeholders})
            ORDER BY pd.id ASC
        ");
        $stmt->execute($pendaftaranIds);

        $personal = [];
        $shared = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $pd) {
            $pendId = (int) $pd['pendaftaran_id'];
            $entry = [
                'id'   => (int) $pd['dosen_id'],
                'nama' => (string) $pd['dosen_nama'],
                'nip'  => (string) $pd['nip'],
            ];
            if ($pd['mahasiswa_id'] !== null) {
                $personal[$pendId . ':' . (int) $pd['mahasiswa_id']][] = $entry;
            } else {
                $shared[$pendId][] = $entry;
            }
        }

        $result = [];
        foreach ($rows as $row) {
            $pendId = (int) ($row['pendaftaran_id'] ?? 0);
            $mhsId = (int) ($row['mahasiswa_id'] ?? 0);
            $key = $pendId . ':' . $mhsId;
            $result[$key] = $personal[$key] ?? ($shared[$pendId] ?? []);
        }

        return $result;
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
            $this->assertKuotaDosen((int) $dosenId, count($mahasiswaIds));

            $this->lockMahasiswa($mahasiswaIds);
            if (count($this->getMahasiswaDisetujui($mahasiswaIds)) !== count($mahasiswaIds)) {
                $this->conn->rollBack();
                return false;
            }
            $stmtAssignments = $this->getActiveAssignments($mahasiswaIds);
            $stmt = $this->conn->prepare(
                "INSERT INTO bimbingan_mahasiswa (mahasiswa_id, dosen_id, status)
                 VALUES (?, ?, 'aktif')"
            );
            foreach ($mahasiswaIds as $mahasiswaId) {
                if (!empty($stmtAssignments[$mahasiswaId])) {
                    $this->conn->rollBack();
                    return false;
                }
                $stmt->execute([$mahasiswaId, (int) $dosenId]);
            }

            $this->lastAddedMahasiswaIds = $mahasiswaIds;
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
        $this->lastAddedMahasiswaIds = [];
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
            $mahasiswaPending = [];
            $aktifDilepas = 0;
            foreach ($stmtAssignments as $mahasiswaId => $assignments) {
                foreach ($assignments as $assignment) {
                    if ((int) $assignment['dosen_id'] !== (int) $dosenId) {
                        continue;
                    }
                    $status = strtolower(trim((string) $assignment['status']));
                    if ($status === 'diajukan' && in_array($mahasiswaId, $mahasiswaIds, true)) {
                        if (count($assignments) !== 1) {
                            $this->conn->rollBack();
                            return false;
                        }
                        $mahasiswaPending[] = $mahasiswaId;
                    } elseif ($status === 'aktif' && !in_array($mahasiswaId, $mahasiswaIds, true)) {
                        $aktifDilepas++;
                    }
                }
            }
            $mahasiswaDiaktifkan = array_merge($mahasiswaBaru, $mahasiswaPending);
            if (count($this->getMahasiswaDisetujui($mahasiswaDiaktifkan)) !== count($mahasiswaDiaktifkan)) {
                $this->conn->rollBack();
                return false;
            }
            $this->assertKuotaDosen((int) $dosenId, count($mahasiswaDiaktifkan) - $aktifDilepas);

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
            if ($mahasiswaPending) {
                $placeholders = implode(',', array_fill(0, count($mahasiswaPending), '?'));
                $stmt = $this->conn->prepare("
                    UPDATE bimbingan_mahasiswa
                       SET status = 'aktif'
                     WHERE dosen_id = ? AND LOWER(TRIM(status)) = 'diajukan'
                       AND mahasiswa_id IN ({$placeholders})
                ");
                $stmt->execute(array_merge([(int) $dosenId], $mahasiswaPending));
            }
            if ($mahasiswaBaru) {
                $stmtInsert = $this->conn->prepare(
                    "INSERT INTO bimbingan_mahasiswa (mahasiswa_id, dosen_id, status)
                     VALUES (?, ?, 'aktif')"
                );
                foreach ($mahasiswaBaru as $mahasiswaId) {
                    $stmtInsert->execute([$mahasiswaId, (int) $dosenId]);
                }
            }

            $this->lastAddedMahasiswaIds = $mahasiswaDiaktifkan;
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
                kel.nama_kelompok,
                bm.status AS status_bimbingan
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
            ORDER BY CASE WHEN LOWER(TRIM(bm.status)) = 'diajukan' THEN 0 ELSE 1 END ASC, m.nama ASC, m.id ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([(int) $dosenId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function dosenAda($dosenId)
    {
        $roleCond = $this->pembimbingRoleCondition('d');
        $stmt = $this->conn->prepare("
            SELECT 1
            FROM dosen d
            JOIN akun a ON a.id = d.akun_id
            WHERE d.id = ?
              AND a.status = 'aktif'
              AND {$roleCond}
            LIMIT 1
        ");
        $stmt->execute([(int) $dosenId]);

        return (bool) $stmt->fetchColumn();
    }

    private function assertKuotaDosen($dosenId, $additional)
    {
        $stmt = $this->conn->prepare(
            "SELECT kuota_bimbingan
               FROM dosen
              WHERE id = ?
              FOR UPDATE"
        );
        $stmt->execute([$dosenId]);
        $kuota = $stmt->fetchColumn();
        if ($kuota === false) {
            throw new RuntimeException('Dosen pembimbing tidak ditemukan.');
        }

        $stmt = $this->conn->prepare(
            "SELECT COUNT(*)
               FROM bimbingan_mahasiswa
              WHERE dosen_id = ?
                AND LOWER(TRIM(status)) = 'aktif'"
        );
        $stmt->execute([$dosenId]);
        $terpakai = (int) $stmt->fetchColumn();
        if ($terpakai + (int) $additional > (int) $kuota) {
            throw new OverflowException('Kuota bimbingan dosen sudah penuh.');
        }
    }

    private function getMahasiswaDisetujui(array $mahasiswaIds)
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
        ");
        $stmt->execute($mahasiswaIds);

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
            SELECT id, mahasiswa_id, dosen_id, status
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