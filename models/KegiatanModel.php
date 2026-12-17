<?php

require_once __DIR__ . '/../config/database.php';

class KegiatanModel
{
    private $db;
    private $table = 'jadwal_kegiatan';

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getPeriodeList()
    {
        $stmt = $this->db->query(
            "SELECT id,
                    tahun_ajaran,
                    semester,
                    status,
                    CONCAT(tahun_ajaran, ' - ', UPPER(LEFT(semester, 1)), LOWER(SUBSTRING(semester, 2)), ' (', status, ')') AS label
             FROM periode_akademik
             ORDER BY (status = 'aktif') DESC, tanggal_mulai DESC, id DESC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function periodeExists($periodeId)
    {
        $stmt = $this->db->prepare("SELECT 1 FROM periode_akademik WHERE id = ? LIMIT 1");
        $stmt->execute([(int) $periodeId]);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Mengambil semua kegiatan dengan pencarian dan pagination
     */
    public function getAll($search = '', $sort = '', $limit = 10, $offset = 0)
    {
        $like = '%' . $search . '%';
        $stmt = $this->db->prepare("SELECT jk.id,
                                           jk.periode_akademik_id,
                                           CONCAT(p.tahun_ajaran, ' (', p.semester, ')') AS periode_label,
                                           jk.nama,
                                           jk.nama AS nama_kegiatan,
                                           jk.deskripsi,
                                           jk.jenis_kegiatan,
                                           DATE_FORMAT(jk.tanggal_mulai, '%Y-%m-%d') AS mulai,
                                           DATE_FORMAT(jk.tanggal_selesai, '%Y-%m-%d') AS selesai,
                                           jk.tanggal_mulai,
                                           jk.tanggal_selesai,
                                           jk.status AS status_aktif,
                                           jk.status
                                    FROM {$this->table} jk
                                    LEFT JOIN periode_akademik p ON p.id = jk.periode_akademik_id
                                    WHERE jk.nama LIKE :q
                                    ORDER BY jk.tanggal_mulai ASC, jk.id DESC
                                    LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':q', $like);
        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllForCalendar()
    {
        $query = "SELECT jk.id,
                         jk.periode_akademik_id,
                         CONCAT(p.tahun_ajaran, ' (', p.semester, ')') AS periode_label,
                         jk.nama,
                         jk.nama AS nama_kegiatan,
                         jk.nama AS title,
                         jk.jenis_kegiatan,
                         DATE_FORMAT(jk.tanggal_mulai, '%Y-%m-%d') AS mulai,
                         DATE_FORMAT(jk.tanggal_selesai, '%Y-%m-%d') AS selesai,
                         jk.tanggal_mulai AS start,
                         jk.tanggal_selesai AS end,
                         jk.deskripsi,
                         jk.status AS status_aktif,
                         jk.status
                  FROM {$this->table} jk
                  LEFT JOIN periode_akademik p ON p.id = jk.periode_akademik_id
                  ORDER BY jk.tanggal_mulai ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Menghitung total kegiatan untuk pagination / countAll
     */
    public function countAll($search = '')
    {
        if ($search !== null && $search !== '') {
            $like = '%' . $search . '%';
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} WHERE nama LIKE :q");
            $stmt->execute([':q' => $like]);
        } else {
            $stmt = $this->db->query("SELECT COUNT(*) FROM {$this->table}");
        }

        return (int) $stmt->fetchColumn();
    }

    /**
     * Menghitung total kegiatan yang statusnya aktif
     */
    public function countAktif()
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM {$this->table} WHERE status = 'aktif'");
        return (int) $stmt->fetchColumn();
    }

    /**
     * Ambil detail kegiatan berdasarkan ID
     */
    public function getById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    /**
     * Tambah kegiatan baru
     */
    public function create($data)
    {
        $periodeId = isset($data['periode_akademik_id']) && $data['periode_akademik_id'] !== ''
            ? (int) $data['periode_akademik_id']
            : null;
        if ($periodeId === null) {
            $qPeriode = $this->db->query("SELECT id FROM periode_akademik ORDER BY (status = 'aktif') DESC, id DESC LIMIT 1");
            $periodeId = $qPeriode ? ((int) $qPeriode->fetchColumn() ?: 1) : 1;
        }

        $mulai   = (string) ($data['mulai'] ?? $data['tanggal_mulai'] ?? '');
        $selesai = (string) ($data['selesai'] ?? $data['tanggal_selesai'] ?? '');
        $mulaiDt   = strlen($mulai) === 10 ? ($mulai . ' 00:00:00') : $mulai;
        $selesaiDt = strlen($selesai) === 10 ? ($selesai . ' 23:59:59') : $selesai;
        $jenis     = $data['jenis_kegiatan'] ?? 'umum';
        $status    = $data['status_aktif'] ?? $data['status'] ?? 'aktif';

        $stmt = $this->db->prepare("INSERT INTO {$this->table} (periode_akademik_id, nama, deskripsi, jenis_kegiatan, tanggal_mulai, tanggal_selesai, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $ok = $stmt->execute([
            $periodeId,
            $data['nama_kegiatan'] ?? $data['nama'],
            $data['deskripsi'] ?? null,
            $jenis,
            $mulaiDt,
            $selesaiDt,
            $status,
        ]);

        if ($ok) {
            $this->syncRubrikFromKegiatan(
                (int) $periodeId,
                (string) ($data['nama_kegiatan'] ?? $data['nama'] ?? ''),
                (string) $jenis,
                $mulai
            );
        }

        return $ok;
    }

    /**
     * Buat otomatis rubrik penilaian (versi_kriteria) jika kegiatan akademik
     * terkait Seminar Proposal atau Sidang Skripsi dan belum memiliki rubrik di periode tersebut.
     */
    private function syncRubrikFromKegiatan($periodeId, $namaKegiatan, $jenisKegiatan, $tanggalMulai)
    {
        $haystack = strtolower($jenisKegiatan . ' ' . $namaKegiatan);
        $targetJenis = [];

        if (strpos($haystack, 'proposal') !== false || strpos($haystack, 'sempro') !== false) {
            $targetJenis[] = 'proposal';
        }
        if (strpos($haystack, 'skripsi') !== false || (strpos($haystack, 'sidang') !== false && strpos($haystack, 'proposal') === false)) {
            $targetJenis[] = 'skripsi';
        }

        if (empty($targetJenis)) {
            return;
        }

        $dikunciPada = ($tanggalMulai !== '' && strtotime($tanggalMulai) !== false) ? $tanggalMulai : null;

        foreach ($targetJenis as $jenisSidang) {
            $stmtCek = $this->db->prepare(
                "SELECT 1 FROM versi_kriteria WHERE periode_akademik_id = ? AND jenis_sidang = ? LIMIT 1"
            );
            $stmtCek->execute([$periodeId, $jenisSidang]);
            if ($stmtCek->fetchColumn() !== false) {
                continue;
            }

            $label = $jenisSidang === 'proposal' ? 'Rubrik Seminar Proposal' : 'Rubrik Sidang Skripsi';
            $namaRubrik = $namaKegiatan !== '' ? "{$label} - {$namaKegiatan}" : $label;

            $stmtIns = $this->db->prepare(
                "INSERT INTO versi_kriteria (periode_akademik_id, jenis_sidang, nama, status, dikunci, dikunci_pada)
                 VALUES (?, ?, ?, 'draft', 0, ?)"
            );
            $stmtIns->execute([$periodeId, $jenisSidang, $namaRubrik, $dikunciPada]);
        }
    }

    /**
     * Update data kegiatan
     */
    public function update($id, $data)
    {
        $periodeId = isset($data['periode_akademik_id']) && $data['periode_akademik_id'] !== ''
            ? (int) $data['periode_akademik_id']
            : null;
        $mulai     = (string) ($data['mulai'] ?? $data['tanggal_mulai'] ?? '');
        $selesai   = (string) ($data['selesai'] ?? $data['tanggal_selesai'] ?? '');
        $mulaiDt   = strlen($mulai) === 10 ? ($mulai . ' 00:00:00') : $mulai;
        $selesaiDt = strlen($selesai) === 10 ? ($selesai . ' 23:59:59') : $selesai;
        $jenis     = $data['jenis_kegiatan'] ?? 'umum';
        $status    = $data['status_aktif'] ?? $data['status'] ?? 'aktif';

        $stmt = $this->db->prepare(
            "UPDATE {$this->table}
             SET periode_akademik_id = COALESCE(?, periode_akademik_id),
                 nama = ?,
                 deskripsi = ?,
                 jenis_kegiatan = ?,
                 tanggal_mulai = ?,
                 tanggal_selesai = ?,
                 status = ?
             WHERE id = ?"
        );
        $ok = $stmt->execute([
            $periodeId,
            $data['nama_kegiatan'] ?? $data['nama'],
            $data['deskripsi'] ?? null,
            $jenis,
            $mulaiDt,
            $selesaiDt,
            $status,
            $id,
        ]);

        if ($ok && $periodeId !== null) {
            $this->syncRubrikFromKegiatan(
                (int) $periodeId,
                (string) ($data['nama_kegiatan'] ?? $data['nama'] ?? ''),
                (string) $jenis,
                $mulai
            );
        }

        return $ok;
    }

    /**
     * Hapus kegiatan
     */
    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM jadwal_kegiatan WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}