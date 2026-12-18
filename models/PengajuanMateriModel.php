<?php

require_once __DIR__ . '/../config/database.php';

class PengajuanMateriModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getMahasiswaByAkunId($akunId)
    {
        $stmt = $this->db->prepare(
            "SELECT m.id,
                    m.nim,
                    m.nama,
                    m.program_studi_id,
                    a.email,
                    ps.nama AS prodi_nama,
                    ps.jenjang AS prodi_jenjang
               FROM mahasiswa m
               LEFT JOIN akun a ON a.id = m.akun_id
               LEFT JOIN program_studi ps ON ps.id = m.program_studi_id
              WHERE m.akun_id = :akun_id
              LIMIT 1"
        );
        $stmt->execute([':akun_id' => (int) $akunId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function getDosenList()
    {
        $stmt = $this->db->query(
            "SELECT d.id, d.nama, d.nip, COALESCE(d.keahlian, '') AS keahlian
               FROM dosen d
               JOIN akun a ON a.id = d.akun_id
              WHERE a.status = 'aktif'
                AND (
                    EXISTS (
                        SELECT 1
                          FROM akun_role ar
                          JOIN role r ON r.id = ar.role_id
                         WHERE ar.akun_id = d.akun_id
                           AND r.nama = 'pembimbing'
                           AND r.status = 'aktif'
                    )
                    OR NOT EXISTS (
                        SELECT 1
                          FROM akun_role ar_any
                          JOIN role r_any ON r_any.id = ar_any.role_id
                         WHERE ar_any.akun_id = d.akun_id
                           AND r_any.nama IN ('pembimbing', 'penguji')
                           AND r_any.status = 'aktif'
                    )
                )
              ORDER BY d.nama ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTopikList()
    {
        $stmt = $this->db->query(
            "SELECT id, nama, deskripsi
               FROM topik
              WHERE status = 'aktif'
              ORDER BY nama ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTopikDosenList()
    {
        $stmt = $this->db->query(
            "SELECT td.id,
                    td.topik_id,
                    td.dosen_id,
                    t.nama AS nama_topik,
                    d.nama AS dosen_nama
               FROM topik_dosen td
               JOIN topik t ON t.id = td.topik_id
               JOIN dosen d ON d.id = td.dosen_id
              WHERE t.status = 'aktif'
              ORDER BY t.nama ASC, d.nama ASC, td.id ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getApprovedTopikDosenSelection($topikDosenId, $forUpdate = false)
    {
        $stmt = $this->db->prepare(
            "SELECT td.id,
                    td.topik_id,
                    t.nama AS nama_topik,
                    d.nama AS dosen_nama
               FROM topik_dosen td
               JOIN topik t ON t.id = td.topik_id
               JOIN dosen d ON d.id = td.dosen_id
              WHERE td.id = :topik_dosen_id
                AND t.status = 'aktif'
              LIMIT 1" . ($forUpdate ? ' FOR UPDATE' : '')
        );
        $stmt->execute([':topik_dosen_id' => (int) $topikDosenId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function getAvailableMahasiswa($excludeMahasiswaId)
    {
        $periodeId = $this->getActivePeriodeId();
        $stmt = $this->db->prepare(
            "SELECT m.id, m.nim, m.nama
               FROM mahasiswa m
              WHERE m.status_mahasiswa = 'aktif'
                AND m.id <> :exclude_id
                AND NOT EXISTS (
                    SELECT 1
                      FROM anggota_kelompok ak
                      LEFT JOIN pendaftaran p ON p.kelompok_id = ak.kelompok_id
                     WHERE ak.mahasiswa_id = m.id
                       AND (:periode_id_filter = 0 OR ak.periode_akademik_id = :periode_id_match)
                       AND ak.status_konfirmasi IN ('menunggu', 'disetujui')
                       AND (p.status IS NULL OR p.status NOT IN ('ditolak', 'dibatalkan'))
                )
                AND NOT EXISTS (
                    SELECT 1
                      FROM pendaftaran_pembahasan pp
                      JOIN pendaftaran p2 ON p2.id = pp.pendaftaran_id
                     WHERE pp.mahasiswa_id = m.id
                       AND p2.kelompok_id IS NULL
                       AND p2.status NOT IN ('ditolak', 'dibatalkan')
                )
              ORDER BY m.nama ASC"
        );
        $stmt->execute([
            ':exclude_id'       => (int) $excludeMahasiswaId,
            ':periode_id_filter'=> $periodeId,
            ':periode_id_match' => $periodeId,
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getActivePeriodeId()
    {
        $periodeId = (int) $this->db->query(
            "SELECT id FROM periode_akademik WHERE status = 'aktif' ORDER BY tanggal_mulai DESC, id DESC LIMIT 1"
        )->fetchColumn();
        if ($periodeId < 1) {
            $periodeId = (int) $this->db->query(
                "SELECT id FROM periode_akademik ORDER BY tanggal_mulai DESC, id DESC LIMIT 1"
            )->fetchColumn();
        }
        return $periodeId;
    }

    /**
     * Ambil pengajuan materi terbaru milik mahasiswa (jika sudah pernah mengajukan).
     * Mengembalikan array terstruktur untuk tampilan status/ACC, atau null jika belum ada.
     */
    public function getExistingPengajuan($mahasiswaId)
    {
        $mahasiswaId = (int) $mahasiswaId;

        $stmt = $this->db->prepare(
            "SELECT p.id AS pendaftaran_id,
                    p.kelompok_id,
                    p.status AS status_pendaftaran,
                    p.catatan_admin,
                    p.tanggal_pengajuan,
                    kl.nama_kelompok
               FROM pendaftaran p
               LEFT JOIN kelompok kl ON kl.id = p.kelompok_id
               LEFT JOIN anggota_kelompok ak
                 ON ak.kelompok_id = kl.id
                AND ak.mahasiswa_id = :mhs_kel
                AND ak.status_konfirmasi = 'disetujui'
               LEFT JOIN pendaftaran_pembahasan pp
                 ON pp.pendaftaran_id = p.id
                AND pp.mahasiswa_id = :mhs_ind
              WHERE p.status <> 'dibatalkan'
                AND (
                    ak.id IS NOT NULL
                    OR (p.kelompok_id IS NULL AND pp.id IS NOT NULL)
                )
              ORDER BY p.id DESC
              LIMIT 1"
        );
        $stmt->execute([
            ':mhs_kel' => $mahasiswaId,
            ':mhs_ind' => $mahasiswaId,
        ]);
        $header = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($header === false) {
            return null;
        }

        $kelompokId = $header['kelompok_id'] !== null ? (int) $header['kelompok_id'] : null;
        $pendaftaranId = (int) $header['pendaftaran_id'];

        // Ambil pilihan dosen milik mahasiswa ini dari tabel pilihan_dosen
        $stmtDosen = $this->db->prepare(
            "SELECT d.id, d.nama, d.nip
               FROM pilihan_dosen pd
               JOIN dosen d ON d.id = pd.dosen_id
              WHERE pd.pendaftaran_id = :pendaftaran_id
                AND pd.mahasiswa_id = :mahasiswa_id
              ORDER BY pd.id ASC"
        );
        $stmtDosen->execute([
            ':pendaftaran_id' => $pendaftaranId,
            ':mahasiswa_id'   => $mahasiswaId,
        ]);
        $dosenPilihan = $stmtDosen->fetchAll(PDO::FETCH_ASSOC);

        if (empty($dosenPilihan)) {
            $stmtDosenFallback = $this->db->prepare(
                "SELECT d.id, d.nama, d.nip
                   FROM pilihan_dosen pd
                   JOIN dosen d ON d.id = pd.dosen_id
                  WHERE pd.pendaftaran_id = :pendaftaran_id
                    AND pd.mahasiswa_id IS NULL
                  ORDER BY pd.id ASC"
            );
            $stmtDosenFallback->execute([':pendaftaran_id' => $pendaftaranId]);
            $dosenPilihan = $stmtDosenFallback->fetchAll(PDO::FETCH_ASSOC);
        }

        // Ambil semua anggota kelompok (atau data pengaju tunggal jika individu)
        if ($kelompokId !== null) {
            $stmtAnggota = $this->db->prepare(
                "SELECT m.id, m.nim, m.nama, ak.status_konfirmasi, pb.sub_judul
                   FROM anggota_kelompok ak
                   JOIN mahasiswa m ON m.id = ak.mahasiswa_id
                   LEFT JOIN pendaftaran_pembahasan pp
                     ON pp.pendaftaran_id = :pendaftaran_id AND pp.mahasiswa_id = ak.mahasiswa_id
                   LEFT JOIN pembahasan pb ON pb.id = pp.pembahasan_id
                  WHERE ak.kelompok_id = :kelompok_id
                  ORDER BY ak.id ASC, m.nama ASC"
            );
            $stmtAnggota->execute([
                ':pendaftaran_id' => $pendaftaranId,
                ':kelompok_id'    => $kelompokId,
            ]);
            $anggota = $stmtAnggota->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $stmtAnggota = $this->db->prepare(
                "SELECT m.id, m.nim, m.nama, 'disetujui' AS status_konfirmasi, pb.sub_judul
                   FROM mahasiswa m
                   LEFT JOIN pendaftaran_pembahasan pp
                     ON pp.pendaftaran_id = :pendaftaran_id AND pp.mahasiswa_id = m.id
                   LEFT JOIN pembahasan pb ON pb.id = pp.pembahasan_id
                  WHERE m.id = :mahasiswa_id
                  LIMIT 1"
            );
            $stmtAnggota->execute([
                ':pendaftaran_id' => $pendaftaranId,
                ':mahasiswa_id'   => $mahasiswaId,
            ]);
            $anggota = $stmtAnggota->fetchAll(PDO::FETCH_ASSOC);
        }

        // Ambil pembahasan
        $stmtPmb = $this->db->prepare(
            "SELECT pb.id, pb.topik_id, t.nama AS topik_nama,
                    EXISTS (SELECT 1 FROM topik_dosen td WHERE td.topik_id = pb.topik_id) AS topik_dari_dosen,
                    pb.judul, pb.sub_judul, pb.abstrak, pb.studi_kasus
               FROM pendaftaran_pembahasan pp
               JOIN pembahasan pb ON pb.id = pp.pembahasan_id
               LEFT JOIN topik t ON t.id = pb.topik_id
              WHERE pp.pendaftaran_id = :pendaftaran_id
                AND pp.mahasiswa_id = :mahasiswa_id
              ORDER BY pb.id DESC
              LIMIT 1"
        );
        $stmtPmb->execute([
            ':pendaftaran_id' => $pendaftaranId,
            ':mahasiswa_id' => $mahasiswaId,
        ]);
        $pembahasan = $stmtPmb->fetch(PDO::FETCH_ASSOC);

        $referensiNasional      = [];
        $referensiInternasional = [];

        if ($pembahasan !== false) {
            $refs = $this->fetchPembahasanReferensi((int) $pembahasan['id']);
            $referensiNasional      = $refs['nasional'];
            $referensiInternasional = $refs['internasional'];
        }

        // Ambil penugasan terbaru saja; jika dilepas manual oleh komite (selesai tanpa ditolak_pada), abaikan.
        $stmtPembimbing = $this->db->prepare(
            "SELECT d.id, d.nama, bm.status, bm.ditolak_pada
               FROM bimbingan_mahasiswa bm
               JOIN dosen d ON d.id = bm.dosen_id
              WHERE bm.mahasiswa_id = :mahasiswa_id
              ORDER BY bm.id DESC
              LIMIT 1"
        );
        $stmtPembimbing->execute([':mahasiswa_id' => $mahasiswaId]);
        $latestPembimbingRow = $stmtPembimbing->fetch(PDO::FETCH_ASSOC);
        $pembimbing = [];
        if ($latestPembimbingRow !== false) {
            $latestStatus = strtolower(trim((string) ($latestPembimbingRow['status'] ?? '')));
            if (!in_array($latestStatus, ['', 'selesai'], true) || !empty($latestPembimbingRow['ditolak_pada'])) {
                $pembimbing[] = $latestPembimbingRow;
            }
        }

        return [
            'pendaftaran_id'         => (int) $header['pendaftaran_id'],
            'kelompok_id'            => $kelompokId,
            'status_pendaftaran'     => (string) $header['status_pendaftaran'],
            'catatan_admin'          => $header['catatan_admin'],
            'tanggal_pengajuan'      => $header['tanggal_pengajuan'],
            'dosen_pilihan'          => $dosenPilihan,
            'anggota'                => $anggota,
            'pembahasan'             => $pembahasan ?: [],
            'referensi_nasional'     => $referensiNasional,
            'referensi_internasional'=> $referensiInternasional,
            'pembimbing'             => $pembimbing,
        ];
    }

    private function fetchPembahasanReferensi($pembahasanId)
    {
        $nasional      = [];
        $internasional = [];

        if ((int) $pembahasanId < 1) {
            return ['nasional' => $nasional, 'internasional' => $internasional];
        }

        $stmtRef = $this->db->prepare(
            "SELECT referensi, link, jenis
               FROM referensi_pembahasan
              WHERE pembahasan_id = :pembahasan_id
              ORDER BY id ASC"
        );
        $stmtRef->execute([':pembahasan_id' => (int) $pembahasanId]);

        foreach ($stmtRef->fetchAll(PDO::FETCH_ASSOC) as $refRow) {
            $link  = trim((string) ($refRow['link'] ?? ''));
            $jenis = strtolower(trim((string) ($refRow['jenis'] ?? '')));
            $raw   = (string) ($refRow['referensi'] ?? '');

            if ($link !== '' || strpos($raw, '|') === false) {
                $parsed = [
                    'kategori' => ($jenis === 'internasional') ? 'internasional' : 'nasional',
                    'judul'    => trim($raw),
                    'url'      => $link,
                ];
            } else {
                $parsed = $this->parseReferensiString($raw);
            }

            if ($parsed['kategori'] === 'internasional') {
                $internasional[] = $parsed;
            } else {
                $nasional[] = $parsed;
            }
        }

        return ['nasional' => $nasional, 'internasional' => $internasional];
    }

    private function fetchInvitationDetails($whereSql, array $params)
    {
        $stmt = $this->db->prepare(
            "SELECT ak.id,
                    ak.id AS anggota_kelompok_id,
                    ak.kelompok_id,
                    ak.mahasiswa_id,
                    ak.status_konfirmasi,
                    kl.nama_kelompok,
                    mhs.nama AS anggota_nama,
                    mhs.nim AS anggota_nim,
                    a_mhs.email AS anggota_email,
                    ps_mhs.nama AS anggota_prodi,
                    ps_mhs.jenjang AS anggota_jenjang,
                    ketua.nama AS ketua_nama,
                    ketua.nim AS ketua_nim,
                    pb.id AS pembahasan_id,
                    pb.topik_id,
                    pb.judul AS judul_usulan,
                    pb.sub_judul AS sub_judul_ketua,
                    pb.abstrak,
                    pb.studi_kasus,
                    t.nama AS topik_nama,
                    EXISTS (SELECT 1 FROM topik_dosen td WHERE td.topik_id = pb.topik_id) AS topik_dari_dosen
               FROM anggota_kelompok ak
               JOIN mahasiswa mhs ON mhs.id = ak.mahasiswa_id
               LEFT JOIN akun a_mhs ON a_mhs.id = mhs.akun_id
               LEFT JOIN program_studi ps_mhs ON ps_mhs.id = mhs.program_studi_id
               JOIN kelompok kl ON kl.id = ak.kelompok_id
               JOIN anggota_kelompok ak_k ON ak_k.id = (
                   SELECT MIN(ak2.id) FROM anggota_kelompok ak2 WHERE ak2.kelompok_id = kl.id
               )
               JOIN mahasiswa ketua ON ketua.id = ak_k.mahasiswa_id
               LEFT JOIN pendaftaran p ON p.kelompok_id = kl.id
               LEFT JOIN pendaftaran_pembahasan pp
                 ON pp.pendaftaran_id = p.id AND pp.mahasiswa_id = ketua.id
               LEFT JOIN pembahasan pb ON pb.id = pp.pembahasan_id
               LEFT JOIN topik t ON t.id = pb.topik_id
              WHERE {$whereSql}
              ORDER BY ak.id DESC"
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $refs = $this->fetchPembahasanReferensi((int) ($row['pembahasan_id'] ?? 0));
            $row['referensi_nasional']      = $refs['nasional'];
            $row['referensi_internasional'] = $refs['internasional'];
        }
        unset($row);

        return $rows;
    }

    /**
     * Ambil daftar undangan bergabung kelompok yang masih menunggu konfirmasi mahasiswa ini.
     */
    public function getPendingInvitations($mahasiswaId)
    {
        return $this->fetchInvitationDetails(
            "ak.mahasiswa_id = :mahasiswa_id AND ak.status_konfirmasi = 'menunggu'",
            [':mahasiswa_id' => (int) $mahasiswaId]
        );
    }

    public function getInvitationById($anggotaKelompokId)
    {
        $rows = $this->fetchInvitationDetails(
            "ak.id = :id",
            [':id' => (int) $anggotaKelompokId]
        );
        return $rows[0] ?? null;
    }

    /**
     * Proses respon undangan anggota ('terima' atau 'tolak').
     * Jika diterima, anggota wajib mengisi sub_judul dan 3 pilihan dosen pembimbing sendiri.
     * Jika tidak ada lagi anggota yang 'menunggu', pendaftaran kelompok otomatis diajukan ke komite.
     */
    public function respondInvitation($anggotaKelompokId, $mahasiswaId, $aksi, array $memberData = [])
    {
        $anggotaKelompokId = (int) $anggotaKelompokId;
        $mahasiswaId = (int) $mahasiswaId;
        $statusBaru = ($aksi === 'terima') ? 'disetujui' : 'ditolak';

        $judul    = trim((string) ($memberData['judul'] ?? ''));
        $subJudul = trim((string) ($memberData['sub_judul'] ?? ''));
        $dosenIds = array_values(array_unique(array_filter(
            array_map('intval', $memberData['dosen_ids'] ?? []),
            static function ($id) {
                return $id > 0;
            }
        )));

        if ($statusBaru === 'disetujui') {
            if ($judul !== '' && (function_exists('mb_strlen') ? mb_strlen($judul, 'UTF-8') : strlen($judul)) > 255) {
                throw new RuntimeException('Judul penelitian maksimal 255 karakter.');
            }
            if ($subJudul !== '' && (function_exists('mb_strlen') ? mb_strlen($subJudul, 'UTF-8') : strlen($subJudul)) > 255) {
                throw new RuntimeException('Sub judul maksimal 255 karakter.');
            }
            if ($subJudul === '') {
                throw new RuntimeException('Sub judul wajib diisi untuk materi berkelompok.');
            }
            if (count($dosenIds) !== 3) {
                throw new RuntimeException('Wajib memilih 3 dosen pembimbing yang berbeda.');
            }
        }

        $this->db->beginTransaction();
        try {
            $stmtMahasiswa = $this->db->prepare("SELECT id FROM mahasiswa WHERE id = ? FOR UPDATE");
            $stmtMahasiswa->execute([$mahasiswaId]);
            if ($stmtMahasiswa->fetchColumn() === false) {
                throw new RuntimeException('Mahasiswa tidak ditemukan.');
            }
            $stmtGet = $this->db->prepare(
                "SELECT ak.id, ak.kelompok_id, ak.mahasiswa_id, ak.status_konfirmasi, p.status AS status_pendaftaran
                   FROM anggota_kelompok ak
                   JOIN pendaftaran p ON p.kelompok_id = ak.kelompok_id
                  WHERE ak.id = :id AND ak.mahasiswa_id = :mahasiswa_id
                  ORDER BY p.id DESC
                  LIMIT 1 FOR UPDATE"
            );
            $stmtGet->execute([
                ':id'           => $anggotaKelompokId,
                ':mahasiswa_id' => $mahasiswaId,
            ]);
            $inv = $stmtGet->fetch(PDO::FETCH_ASSOC);
            if ($inv === false) {
                throw new RuntimeException('Undangan kelompok tidak ditemukan.');
            }
            if ($inv['status_konfirmasi'] !== 'menunggu') {
                $this->db->commit();
                return $inv['status_konfirmasi'];
            }
            if ($inv['status_pendaftaran'] !== 'menunggu_konfirmasi') {
                throw new RuntimeException('Undangan tidak lagi dapat diproses.');
            }

            $kelompokId = (int) $inv['kelompok_id'];

            if ($statusBaru === 'disetujui') {
                $stmtExisting = $this->db->prepare(
                    "SELECT 1 FROM pendaftaran_pembahasan pp
                      JOIN pendaftaran p ON p.id = pp.pendaftaran_id
                     WHERE pp.mahasiswa_id = ? AND p.status NOT IN ('ditolak', 'dibatalkan')
                     LIMIT 1"
                );
                $stmtExisting->execute([$mahasiswaId]);
                if ($stmtExisting->fetchColumn() !== false) {
                    throw new RuntimeException('Anda masih memiliki pengajuan yang sedang diproses atau sudah diterima.');
                }

                $phDosen = implode(',', array_fill(0, count($dosenIds), '?'));
                $stmtDosen = $this->db->prepare(
                    "SELECT COUNT(*) FROM dosen d JOIN akun a ON a.id = d.akun_id
                      WHERE d.id IN ({$phDosen}) AND a.status = 'aktif'"
                );
                $stmtDosen->execute($dosenIds);
                if ((int) $stmtDosen->fetchColumn() !== count($dosenIds)) {
                    throw new RuntimeException('Satu atau lebih dosen pilihan tidak tersedia.');
                }
            }

            $stmtUpd = $this->db->prepare(
                "UPDATE anggota_kelompok
                    SET status_konfirmasi = :status,
                        waktu_konfirmasi = NOW()
                  WHERE id = :id"
            );
            $stmtUpd->execute([
                ':status' => $statusBaru,
                ':id'     => $anggotaKelompokId,
            ]);

            if ($statusBaru === 'disetujui') {
                // Salin pembahasan pengaju sebagai template; anggota tetap memiliki subjudul dan dosen pilihannya sendiri.
                $stmtSrc = $this->db->prepare(
                    "SELECT pb.id, pb.topik_id, pb.judul, pb.sub_judul, pb.abstrak, pb.studi_kasus
                       FROM pendaftaran_pembahasan pp
                       JOIN pendaftaran p ON p.id = pp.pendaftaran_id
                       JOIN pembahasan pb ON pb.id = pp.pembahasan_id
                      WHERE p.kelompok_id = :kelompok_id
                      ORDER BY pp.id ASC
                      LIMIT 1"
                );
                $stmtSrc->execute([':kelompok_id' => $kelompokId]);
                $srcPmb = $stmtSrc->fetch(PDO::FETCH_ASSOC);

                if ($srcPmb === false) {
                    throw new RuntimeException('Pembahasan pengajuan kelompok tidak ditemukan.');
                }
                if ($srcPmb !== false) {
                    $finalJudul = $judul !== '' ? $judul : (string) $srcPmb['judul'];
                    $stmtPmb = $this->db->prepare(
                        "INSERT INTO pembahasan (mahasiswa_id, topik_id, judul, sub_judul, abstrak, studi_kasus, status)
                         VALUES (:mahasiswa_id, :topik_id, :judul, :sub_judul, :abstrak, :studi_kasus, 'diajukan')"
                    );
                    $stmtPmb->execute([
                        ':mahasiswa_id' => $mahasiswaId,
                        ':topik_id'     => $srcPmb['topik_id'] !== null ? (int) $srcPmb['topik_id'] : null,
                        ':judul'        => $finalJudul,
                        ':sub_judul'    => $subJudul !== '' ? $subJudul : null,
                        ':abstrak'      => $srcPmb['abstrak'],
                        ':studi_kasus'  => $srcPmb['studi_kasus'],
                    ]);
                    $newPmbId = (int) $this->db->lastInsertId();

                    // Salin referensi ke pembahasan milik mahasiswa ini
                    $stmtCopyRef = $this->db->prepare(
                        "INSERT INTO referensi_pembahasan (pembahasan_id, referensi, link, jenis)
                         SELECT :new_pmb_id, referensi, link, jenis
                           FROM referensi_pembahasan
                          WHERE pembahasan_id = :src_pmb_id"
                    );
                    $stmtCopyRef->execute([
                        ':new_pmb_id' => $newPmbId,
                        ':src_pmb_id' => (int) $srcPmb['id'],
                    ]);

                    // Tautkan ke seluruh baris pendaftaran kelompok ini + simpan 3 pilihan dosen milik mahasiswa ini
                    $stmtPends = $this->db->prepare(
                        "SELECT id FROM pendaftaran WHERE kelompok_id = :kelompok_id AND status <> 'dibatalkan'"
                    );
                    $stmtPends->execute([':kelompok_id' => $kelompokId]);
                    $stmtPP = $this->db->prepare(
                        "INSERT INTO pendaftaran_pembahasan (pendaftaran_id, mahasiswa_id, pembahasan_id)
                         VALUES (:pendaftaran_id, :mahasiswa_id, :pembahasan_id)"
                    );
                    $stmtPD = $this->db->prepare(
                        "INSERT INTO pilihan_dosen (pendaftaran_id, mahasiswa_id, dosen_id)
                         VALUES (:pendaftaran_id, :mahasiswa_id, :dosen_id)"
                    );
                    foreach ($stmtPends->fetchAll(PDO::FETCH_COLUMN) as $pendId) {
                        $stmtPP->execute([
                            ':pendaftaran_id' => (int) $pendId,
                            ':mahasiswa_id'   => $mahasiswaId,
                            ':pembahasan_id'  => $newPmbId,
                        ]);
                        foreach ($dosenIds as $dosenId) {
                            $stmtPD->execute([
                                ':pendaftaran_id' => (int) $pendId,
                                ':mahasiswa_id'   => $mahasiswaId,
                                ':dosen_id'       => $dosenId,
                            ]);
                        }
                    }
                }
            }

            // Cek apakah masih ada anggota yang statusnya 'menunggu'
            $stmtWait = $this->db->prepare(
                "SELECT COUNT(*) FROM anggota_kelompok WHERE kelompok_id = :kelompok_id AND status_konfirmasi = 'menunggu'"
            );
            $stmtWait->execute([':kelompok_id' => $kelompokId]);
            $masihMenunggu = (int) $stmtWait->fetchColumn();

            if ($masihMenunggu === 0) {
                $stmtAnggotaDisetujui = $this->db->prepare(
                    "SELECT COUNT(*)
                       FROM anggota_kelompok
                      WHERE kelompok_id = :kelompok_id
                        AND id <> (
                            SELECT MIN(ak_ketua.id)
                              FROM anggota_kelompok ak_ketua
                             WHERE ak_ketua.kelompok_id = :kelompok_id_ketua
                        )
                        AND status_konfirmasi = 'disetujui'"
                );
                $stmtAnggotaDisetujui->execute([
                    ':kelompok_id' => $kelompokId,
                    ':kelompok_id_ketua' => $kelompokId,
                ]);
                $jumlahAnggotaDisetujui = (int) $stmtAnggotaDisetujui->fetchColumn();
                $stmtJumlahAnggota = $this->db->prepare(
                    "SELECT COUNT(*)
                       FROM anggota_kelompok
                      WHERE kelompok_id = :kelompok_id
                        AND id <> (
                            SELECT MIN(ak_ketua.id)
                              FROM anggota_kelompok ak_ketua
                             WHERE ak_ketua.kelompok_id = :kelompok_id_ketua
                        )"
                );
                $stmtJumlahAnggota->execute([
                    ':kelompok_id' => $kelompokId,
                    ':kelompok_id_ketua' => $kelompokId,
                ]);
                $jumlahAnggota = (int) $stmtJumlahAnggota->fetchColumn();

                if ($jumlahAnggota > 0 && $jumlahAnggotaDisetujui === $jumlahAnggota) {
                    $this->db->prepare(
                        "UPDATE kelompok SET status = 'lengkap' WHERE id = :id"
                    )->execute([':id' => $kelompokId]);

                    // Ajukan ke komite hanya bila seluruh anggota yang diundang menerima.
                    $this->db->prepare(
                        "UPDATE pendaftaran
                            SET status = 'diajukan',
                                tanggal_pengajuan = COALESCE(tanggal_pengajuan, NOW())
                          WHERE kelompok_id = :kelompok_id
                            AND status IN ('draft', 'menunggu_konfirmasi')"
                    )->execute([':kelompok_id' => $kelompokId]);
                } else {
                    $this->db->prepare(
                        "UPDATE pendaftaran
                            SET status = 'dibatalkan'
                          WHERE kelompok_id = :kelompok_id
                            AND status = 'menunggu_konfirmasi'"
                    )->execute([':kelompok_id' => $kelompokId]);
                }
            }

            $this->db->commit();
            return $statusBaru;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Simpan pengajuan materi baru ke database (kelompok, anggota_kelompok,
     * pembahasan, referensi_pembahasan, pendaftaran, pendaftaran_pembahasan).
     * Mengembalikan daftar undangan anggota (email, nama, anggota_kelompok_id) untuk dikirim notifikasi email.
     */
    public function submitPengajuan($mahasiswaId, array $data)
    {
        $mahasiswaId = (int) $mahasiswaId;

        // Ambil periode akademik aktif
        $periodeId = $this->getActivePeriodeId();
        if ($periodeId < 1) {
            throw new RuntimeException('Periode akademik belum tersedia di database.');
        }

        $invitedIds = array_values(array_diff(
            array_values(array_unique(array_filter(
                array_map('intval', $data['anggota_ids'] ?? []),
                static function ($id) {
                    return $id > 0;
                }
            ))),
            [$mahasiswaId]
        ));

        $topikDosenId = (int) ($data['topik_dosen_id'] ?? 0);
        $topikUsulan = isset($data['topik_usulan']) && is_string($data['topik_usulan'])
            ? trim($data['topik_usulan'])
            : '';
        $judul = isset($data['judul']) && is_string($data['judul'])
            ? trim($data['judul'])
            : '';
        $judulLength = function_exists('mb_strlen') ? mb_strlen($judul, 'UTF-8') : strlen($judul);
        if ($judul === '' || $judulLength > 255) {
            throw new InvalidArgumentException('Judul penelitian wajib diisi dan maksimal 255 karakter.');
        }
        $abstrak = isset($data['abstrak']) && is_string($data['abstrak'])
            ? trim($data['abstrak'])
            : '';
        if ($abstrak === '') {
            throw new InvalidArgumentException('Abstrak ringkas wajib diisi.');
        }
        $subJudul = trim((string) ($data['sub_judul'] ?? ''));
        $studiKasus = isset($data['studi_kasus']) && is_string($data['studi_kasus'])
            ? trim($data['studi_kasus'])
            : '';
        $subJudulLength = function_exists('mb_strlen') ? mb_strlen($subJudul, 'UTF-8') : strlen($subJudul);
        if ($subJudulLength > 255) {
            throw new InvalidArgumentException('Sub judul penelitian maksimal 255 karakter.');
        }
        $anggotaRaw = array_values(array_unique(array_filter(
            array_map('intval', $data['anggota_ids'] ?? []),
            static function ($id) use ($mahasiswaId) {
                return $id > 0 && $id !== (int) $mahasiswaId;
            }
        )));
        if (!empty($anggotaRaw) && $subJudul === '') {
            throw new InvalidArgumentException('Sub judul wajib diisi untuk materi berkelompok.');
        }
        $topikUsulanLength = function_exists('mb_strlen') ? mb_strlen($topikUsulan, 'UTF-8') : strlen($topikUsulan);
        if (($topikDosenId > 0) === ($topikUsulan !== '')) {
            throw new InvalidArgumentException('Isi salah satu saja: topik dari dosen atau topik usulan.');
        }
        if ($topikUsulanLength > 120) {
            throw new InvalidArgumentException('Topik usulan maksimal 120 karakter.');
        }
        $dosenIds = array_values(array_unique(array_filter(
            array_map('intval', $data['dosen_ids'] ?? []),
            static function ($id) {
                return $id > 0;
            }
        )));
        if (count($dosenIds) !== 3) {
            throw new InvalidArgumentException('Wajib memilih 3 dosen pembimbing yang berbeda.');
        }

        $this->db->beginTransaction();
        try {
            $allMemberIds = array_merge([$mahasiswaId], $invitedIds);
            sort($allMemberIds);
            $phMembers = implode(',', array_fill(0, count($allMemberIds), '?'));
            $stmtLockMembers = $this->db->prepare(
                "SELECT id FROM mahasiswa WHERE id IN ({$phMembers}) ORDER BY id FOR UPDATE"
            );
            $stmtLockMembers->execute($allMemberIds);
            if (count($stmtLockMembers->fetchAll(PDO::FETCH_COLUMN)) !== count($allMemberIds)) {
                throw new RuntimeException('Mahasiswa atau anggota kelompok tidak ditemukan.');
            }

            $stmtExisting = $this->db->prepare(
                "SELECT 1
                   FROM pendaftaran_pembahasan pp
                   JOIN pendaftaran p ON p.id = pp.pendaftaran_id
                  WHERE pp.mahasiswa_id = ?
                    AND p.status NOT IN ('ditolak', 'dibatalkan')
                  LIMIT 1"
            );
            $stmtExisting->execute([$mahasiswaId]);
            if ($stmtExisting->fetchColumn() !== false) {
                throw new RuntimeException('Anda masih memiliki pengajuan yang sedang diproses atau sudah diterima.');
            }
            $stmtInvitation = $this->db->prepare(
                "SELECT 1 FROM anggota_kelompok ak
                  JOIN pendaftaran p ON p.kelompok_id = ak.kelompok_id
                 WHERE ak.mahasiswa_id = ?
                   AND ak.status_konfirmasi = 'menunggu'
                   AND p.status = 'menunggu_konfirmasi'
                 LIMIT 1"
            );
            $stmtInvitation->execute([$mahasiswaId]);
            if ($stmtInvitation->fetchColumn() !== false) {
                throw new RuntimeException('Tanggapi undangan kelompok terlebih dahulu sebelum membuat pengajuan.');
            }

            $phDosen = implode(',', array_fill(0, count($dosenIds), '?'));
            $stmtDosen = $this->db->prepare(
                "SELECT COUNT(*) FROM dosen d JOIN akun a ON a.id = d.akun_id
                  WHERE d.id IN ({$phDosen}) AND a.status = 'aktif'"
            );
            $stmtDosen->execute($dosenIds);
            if ((int) $stmtDosen->fetchColumn() !== count($dosenIds)) {
                throw new RuntimeException('Satu atau lebih dosen pilihan tidak tersedia.');
            }

            if ($topikDosenId > 0) {
                $selection = $this->getApprovedTopikDosenSelection($topikDosenId, true);
                if ($selection === null) {
                    throw new RuntimeException('Topik dari dosen sudah tidak tersedia. Silakan pilih topik lain.');
                }
                $resolvedTopikId = (int) $selection['topik_id'];
            } else {
                $stmtTopik = $this->db->prepare(
                    "SELECT t.id, t.status,
                            EXISTS (SELECT 1 FROM topik_dosen td WHERE td.topik_id = t.id) AS terhubung_ke_dosen
                       FROM topik t
                      WHERE t.nama = :nama
                      LIMIT 1
                      FOR UPDATE"
                );
                $stmtTopik->execute([':nama' => $topikUsulan]);
                $existingTopik = $stmtTopik->fetch(PDO::FETCH_ASSOC);

                if ($existingTopik !== false) {
                    if ((int) $existingTopik['terhubung_ke_dosen'] === 1) {
                        throw new RuntimeException('Topik tersebut sudah terhubung dengan dosen. Pilih pada field Topik dari Dosen.');
                    }
                    if ($existingTopik['status'] !== 'aktif') {
                        throw new RuntimeException('Topik tersebut sudah terdaftar tetapi tidak aktif.');
                    }
                    $resolvedTopikId = (int) $existingTopik['id'];
                } else {
                    $stmtInsertTopik = $this->db->prepare(
                        "INSERT INTO topik (nama, status)
                         VALUES (:nama, 'aktif')"
                    );
                    $stmtInsertTopik->execute([':nama' => $topikUsulan]);
                    $resolvedTopikId = (int) $this->db->lastInsertId();
                }
            }

            if (!empty($invitedIds)) {
                $memberPlaceholders = implode(',', array_fill(0, count($invitedIds), '?'));
                $stmtAvailableMembers = $this->db->prepare(
                    "SELECT COUNT(DISTINCT m.id)
                       FROM mahasiswa m
                      WHERE m.status_mahasiswa = 'aktif'
                        AND m.id IN ({$memberPlaceholders})
                        AND NOT EXISTS (
                            SELECT 1
                              FROM anggota_kelompok ak
                              LEFT JOIN pendaftaran p ON p.kelompok_id = ak.kelompok_id
                             WHERE ak.mahasiswa_id = m.id
                               AND (? = 0 OR ak.periode_akademik_id = ?)
                               AND ak.status_konfirmasi IN ('menunggu', 'disetujui')
                               AND (p.status IS NULL OR p.status NOT IN ('ditolak', 'dibatalkan'))
                        )
                        AND NOT EXISTS (
                            SELECT 1
                              FROM pendaftaran_pembahasan pp
                              JOIN pendaftaran p2 ON p2.id = pp.pendaftaran_id
                             WHERE pp.mahasiswa_id = m.id
                               AND p2.kelompok_id IS NULL
                               AND p2.status NOT IN ('ditolak', 'dibatalkan')
                        )"
                );
                $stmtAvailableMembers->execute(array_merge($invitedIds, [$periodeId, $periodeId]));
                if ((int) $stmtAvailableMembers->fetchColumn() !== count($invitedIds)) {
                    throw new RuntimeException('Satu atau lebih anggota tidak tersedia untuk ditambahkan ke kelompok.');
                }
            }

            // Lepaskan keanggotaan lama pada periode yang sama jika pendaftarannya berstatus ditolak/dibatalkan (Ajukan Ulang)
            $stmtRelease = $this->db->prepare(
                "UPDATE anggota_kelompok ak
                   JOIN pendaftaran p ON p.kelompok_id = ak.kelompok_id
                    SET ak.status_konfirmasi = 'dibatalkan'
                  WHERE ak.periode_akademik_id = ?
                    AND ak.mahasiswa_id IN ({$phMembers})
                    AND ak.status_konfirmasi IN ('menunggu', 'disetujui')
                    AND p.status IN ('ditolak', 'dibatalkan')"
            );
            $stmtRelease->execute(array_merge([$periodeId], $allMemberIds));

            // 1-2. Jika ada anggota yang diundang -> buat kelompok & anggota_kelompok; jika tidak -> kategori individu (kelompok_id NULL)
            $kelompokId  = null;
            $invitedRows = [];

            if (!empty($invitedIds)) {
                $suffix = bin2hex(random_bytes(4));
                $namaKelompok = 'KLP-' . $mahasiswaId . '-' . date('YmdHis') . '-' . $suffix;
                $stmtKlp = $this->db->prepare(
                    "INSERT INTO kelompok (periode_akademik_id, nama_kelompok, tanggal_pembentukan, status)
                     VALUES (:periode_id, :nama_kelompok, CURDATE(), 'menunggu_anggota')"
                );
                $stmtKlp->execute([
                    ':periode_id'    => $periodeId,
                    ':nama_kelompok' => $namaKelompok,
                ]);
                $kelompokId = (int) $this->db->lastInsertId();

                // Masukkan ketua (disetujui otomatis)
                $stmtKetua = $this->db->prepare(
                    "INSERT INTO anggota_kelompok (kelompok_id, periode_akademik_id, mahasiswa_id, status_konfirmasi, waktu_konfirmasi)
                     VALUES (:kelompok_id, :periode_id, :mahasiswa_id, 'disetujui', NOW())"
                );
                $stmtKetua->execute([
                    ':kelompok_id'  => $kelompokId,
                    ':periode_id'   => $periodeId,
                    ':mahasiswa_id' => $mahasiswaId,
                ]);

                // Masukkan anggota yang diundang dengan status 'menunggu'
                $stmtInvite = $this->db->prepare(
                    "INSERT INTO anggota_kelompok (kelompok_id, periode_akademik_id, mahasiswa_id, status_konfirmasi)
                     VALUES (:kelompok_id, :periode_id, :mahasiswa_id, 'menunggu')"
                );
                $stmtMhsInfo = $this->db->prepare(
                    "SELECT m.id, m.nama, m.nim, a.email
                       FROM mahasiswa m
                       JOIN akun a ON a.id = m.akun_id
                      WHERE m.id = :id
                      LIMIT 1"
                );
                foreach ($invitedIds as $invId) {
                    $stmtInvite->execute([
                        ':kelompok_id'  => $kelompokId,
                        ':periode_id'   => $periodeId,
                        ':mahasiswa_id' => $invId,
                    ]);
                    $akId = (int) $this->db->lastInsertId();
                    $stmtMhsInfo->execute([':id' => $invId]);
                    $info = $stmtMhsInfo->fetch(PDO::FETCH_ASSOC);
                    if ($info !== false) {
                        $invitedRows[] = [
                            'anggota_kelompok_id' => $akId,
                            'kelompok_id'         => $kelompokId,
                            'mahasiswa_id'        => $invId,
                            'nama'                => $info['nama'],
                            'nim'                 => $info['nim'],
                            'email'               => $info['email'],
                        ];
                    }
                }
            }

            $stmtPmb = $this->db->prepare(
                "INSERT INTO pembahasan (mahasiswa_id, topik_id, judul, sub_judul, abstrak, studi_kasus, status)
                 VALUES (:mahasiswa_id, :topik_id, :judul, :sub_judul, :abstrak, :studi_kasus, 'diajukan')"
            );
            $stmtPmb->execute([
                ':mahasiswa_id' => $mahasiswaId,
                ':topik_id'     => $resolvedTopikId,
                ':judul'        => $judul,
                ':sub_judul'    => $subJudul !== '' ? $subJudul : null,
                ':abstrak'      => $abstrak,
                ':studi_kasus'  => $studiKasus !== '' ? $studiKasus : null,
            ]);
            $pmbId = (int) $this->db->lastInsertId();

            $stmtRef = $this->db->prepare(
                "INSERT INTO referensi_pembahasan (pembahasan_id, referensi, link, jenis)
                 VALUES (:pembahasan_id, :referensi, :link, :jenis)"
            );
            foreach ($data['referensi_nasional'] as $ref) {
                $stmtRef->execute([
                    ':pembahasan_id' => $pmbId,
                    ':referensi'     => $ref['judul'],
                    ':link'          => $ref['url'],
                    ':jenis'         => 'nasional',
                ]);
            }
            foreach ($data['referensi_internasional'] as $ref) {
                $stmtRef->execute([
                    ':pembahasan_id' => $pmbId,
                    ':referensi'     => $ref['judul'],
                    ':link'          => $ref['url'],
                    ':jenis'         => 'internasional',
                ]);
            }

            // Setiap pengajuan ulang memiliki pendaftaran dan anggota tersendiri.
            $statusPendaftaran = empty($invitedIds) ? 'diajukan' : 'menunggu_konfirmasi';
            $stmtPend = $this->db->prepare(
                "INSERT INTO pendaftaran (kelompok_id, status, tanggal_pengajuan)
                 VALUES (:kelompok_id, :status, NULL)"
            );
            $stmtPend->execute([
                ':kelompok_id' => $kelompokId,
                ':status'      => empty($invitedIds) ? 'draft' : $statusPendaftaran,
            ]);
            $pendaftaranId = (int) $this->db->lastInsertId();

            $stmtPP = $this->db->prepare(
                "INSERT INTO pendaftaran_pembahasan (pendaftaran_id, mahasiswa_id, pembahasan_id)
                 VALUES (:pendaftaran_id, :mahasiswa_id, :pembahasan_id)"
            );
            $stmtPP->execute([
                ':pendaftaran_id' => $pendaftaranId,
                ':mahasiswa_id'   => $mahasiswaId,
                ':pembahasan_id'  => $pmbId,
            ]);

            $stmtPilihanDosen = $this->db->prepare(
                "INSERT INTO pilihan_dosen (pendaftaran_id, mahasiswa_id, dosen_id)
                 VALUES (:pendaftaran_id, :mahasiswa_id, :dosen_id)"
            );
            foreach ($dosenIds as $dosenId) {
                $stmtPilihanDosen->execute([
                    ':pendaftaran_id' => $pendaftaranId,
                    ':mahasiswa_id'   => $mahasiswaId,
                    ':dosen_id'       => $dosenId,
                ]);
            }

            if ($statusPendaftaran === 'diajukan') {
                $stmtSubmit = $this->db->prepare(
                    "UPDATE pendaftaran SET status = 'diajukan', tanggal_pengajuan = NOW() WHERE id = ? AND status = 'draft'"
                );
                $stmtSubmit->execute([$pendaftaranId]);
            }

            $this->db->commit();
            return $invitedRows;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function parseReferensiString($raw)
    {
        $kategori = 'nasional';
        $text = trim($raw);
        if (stripos($text, '[Internasional]') === 0) {
            $kategori = 'internasional';
            $text = trim(substr($text, strlen('[Internasional]')));
        } elseif (stripos($text, '[Nasional]') === 0) {
            $kategori = 'nasional';
            $text = trim(substr($text, strlen('[Nasional]')));
        }

        $parts = explode('|', $text, 2);
        return [
            'kategori' => $kategori,
            'judul'    => trim($parts[0] ?? ''),
            'url'      => trim($parts[1] ?? ''),
        ];
    }
}
