<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/UrlAccessValidator.php';

class BimbinganMahasiswaModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getMahasiswaIdByAkunId($akunId)
    {
        $stmt = $this->db->prepare(
            "SELECT m.id
               FROM mahasiswa m
               JOIN akun a ON a.id = m.akun_id
              WHERE m.akun_id = ?
                AND a.status = 'aktif'
              LIMIT 1"
        );
        $stmt->execute([(int) $akunId]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    public function getMinimumSessions($tahap)
    {
        $this->assertStage($tahap);
        $stmt = $this->db->prepare('SELECT minimal_bimbingan FROM aturan_tahap WHERE tahap = ? LIMIT 1');
        $stmt->execute([$tahap]);
        $minimum = $stmt->fetchColumn();

        return $minimum === false ? null : (int) $minimum;
    }

    public function getAdvisorForMahasiswa($mahasiswaId)
    {
        $stmt = $this->db->prepare(
            "SELECT d.id,
                    d.nama,
                    d.nip,
                    a.email
               FROM bimbingan_mahasiswa bm
               JOIN dosen d ON d.id = bm.dosen_id
               JOIN akun a ON a.id = d.akun_id
              WHERE bm.mahasiswa_id = :mahasiswa_id
                AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
              ORDER BY bm.id DESC
              LIMIT 1"
        );
        $stmt->execute([':mahasiswa_id' => (int) $mahasiswaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'nama' => $row['nama'],
            'nip' => $row['nip'],
            'email' => $row['email'],
            'telepon' => '-',
            'inisial' => $this->initials($row['nama']),
        ];
    }

    public function getAvailableSlotsForMahasiswa($mahasiswaId)
    {
        $stmt = $this->db->prepare(
            "SELECT j.id,
                    j.tanggal,
                    TIME_FORMAT(j.jam_mulai, '%H:%i') AS jam_mulai,
                    TIME_FORMAT(j.jam_selesai, '%H:%i') AS jam_selesai,
                    j.tempat,
                    j.mode_bimbingan AS mode,
                    j.kuota_bimbingan AS kuota,
                    d.nama AS nama_dosen,
                    (
                        SELECT COUNT(*)
                          FROM bimbingan b
                         WHERE b.jadwal_bimbingan_id = j.id
                           AND b.status NOT IN ('ditolak', 'dibatalkan')
                    ) AS jumlah_terisi
               FROM jadwal_bimbingan j
               JOIN dosen d ON d.id = j.dosen_id
              WHERE j.status = 'tersedia'
                AND (
                    j.tanggal > CURDATE()
                    OR (j.tanggal = CURDATE() AND j.jam_mulai > CURTIME())
                )
                AND EXISTS (
                    SELECT 1
                      FROM bimbingan_mahasiswa bm
                     WHERE bm.mahasiswa_id = :mahasiswa_supervisi
                       AND bm.dosen_id = j.dosen_id
                       AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
                )
                AND NOT EXISTS (
                    SELECT 1
                      FROM bimbingan milik
                     WHERE milik.jadwal_bimbingan_id = j.id
                       AND milik.mahasiswa_id = :mahasiswa_pemesanan
                )
                AND (
                    SELECT COUNT(*)
                      FROM bimbingan terisi
                     WHERE terisi.jadwal_bimbingan_id = j.id
                       AND terisi.status NOT IN ('ditolak', 'dibatalkan')
                ) < j.kuota_bimbingan
              ORDER BY j.tanggal, j.jam_mulai, d.nama"
        );
        $stmt->execute([
            ':mahasiswa_supervisi' => (int) $mahasiswaId,
            ':mahasiswa_pemesanan' => (int) $mahasiswaId,
        ]);

        $slots = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($slots as &$slot) {
            $dates = $this->formatIndonesianDateParts($slot['tanggal']);
            $slot['tanggal_lengkap'] = $dates['full'];
            $slot['waktu_range'] = $slot['jam_mulai'] . ' s.d ' . $slot['jam_selesai'] . ' WIB';
        }
        unset($slot);

        return $slots;
    }

    public function getBookingsForMahasiswa($mahasiswaId, $tahap)
    {
        $this->assertStage($tahap);

        $stmt = $this->db->prepare(
            "SELECT b.id,
                    b.tahap,
                    b.status,
                    j.id AS jadwal_id,
                    j.tanggal,
                    TIME_FORMAT(j.jam_mulai, '%H:%i') AS jam_mulai,
                    TIME_FORMAT(j.jam_selesai, '%H:%i') AS jam_selesai,
                    j.tempat,
                    j.mode_bimbingan AS mode,
                    d.nama AS nama_dosen
               FROM bimbingan b
               JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
               JOIN dosen d ON d.id = j.dosen_id
              WHERE b.mahasiswa_id = :mahasiswa_id
                AND b.tahap = :tahap
              ORDER BY (j.tanggal >= CURDATE()) DESC, j.tanggal, j.jam_mulai"
        );
        $stmt->execute([
            ':mahasiswa_id' => (int) $mahasiswaId,
            ':tahap' => $tahap,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProposalCompletionStatus($mahasiswaId)
    {
        $stmtLulus = $this->db->prepare(
            "SELECT 1
               FROM peserta_sidang ps
               JOIN sidang s ON s.id = ps.sidang_id
              WHERE ps.mahasiswa_id = :mahasiswa_id
                AND s.jenis_sidang IN ('proposal', 'sempro', 'seminar_proposal')
                AND s.status <> 'dibatalkan'
                AND (
                    (
                        ps.hasil = 'lulus'
                        AND NOT EXISTS (
                            SELECT 1
                              FROM revisi rv_p
                             WHERE rv_p.peserta_sidang_id = ps.id
                               AND TRIM(COALESCE(rv_p.catatan, '')) <> ''
                               AND rv_p.status <> 'diterima'
                        )
                    )
                    OR (
                        ps.hasil = 'lulus_revisi'
                        AND EXISTS (
                            SELECT 1
                              FROM revisi rv_ok
                             WHERE rv_ok.peserta_sidang_id = ps.id
                               AND TRIM(COALESCE(rv_ok.catatan, '')) <> ''
                               AND rv_ok.status = 'diterima'
                        )
                        AND NOT EXISTS (
                            SELECT 1
                              FROM revisi rv_p2
                             WHERE rv_p2.peserta_sidang_id = ps.id
                               AND TRIM(COALESCE(rv_p2.catatan, '')) <> ''
                               AND rv_p2.status <> 'diterima'
                        )
                    )
                )
              LIMIT 1"
        );
        $stmtLulus->execute([':mahasiswa_id' => (int) $mahasiswaId]);
        if ($stmtLulus->fetchColumn() !== false) {
            return [
                'eligible' => true,
                'status_proposal' => 'lulus',
                'reason' => null,
            ];
        }

        $stmtRevisi = $this->db->prepare(
            "SELECT 1
               FROM peserta_sidang ps
               JOIN sidang s ON s.id = ps.sidang_id
              WHERE ps.mahasiswa_id = :mahasiswa_id
                AND s.jenis_sidang IN ('proposal', 'sempro', 'seminar_proposal')
                AND s.status <> 'dibatalkan'
                AND (
                    ps.hasil = 'lulus_revisi'
                    OR (COALESCE(ps.hasil, '') <> 'tidak_lulus' AND EXISTS (
                        SELECT 1
                          FROM revisi rv_p
                         WHERE rv_p.peserta_sidang_id = ps.id
                           AND TRIM(COALESCE(rv_p.catatan, '')) <> ''
                           AND rv_p.status <> 'diterima'
                    ))
                )
              LIMIT 1"
        );
        $stmtRevisi->execute([':mahasiswa_id' => (int) $mahasiswaId]);
        if ($stmtRevisi->fetchColumn() !== false) {
            return [
                'eligible' => false,
                'status_proposal' => 'lulus_revisi',
                'reason' => 'Bimbingan Skripsi belum dapat digunakan karena revisi Seminar Proposal Anda masih berjalan dan belum dinyatakan selesai.',
            ];
        }

        return [
            'eligible' => false,
            'status_proposal' => 'belum_lulus',
            'reason' => 'Bimbingan Skripsi baru dapat digunakan setelah Anda menyelesaikan Seminar Proposal dan dinyatakan lulus beserta revisinya.',
        ];
    }

    public function hasCompletedSeminarProposal($mahasiswaId)
    {
        return $this->getProposalCompletionStatus($mahasiswaId)['eligible'];
    }

    public function createBooking($mahasiswaId, $jadwalId, $tahap)
    {
        $this->assertStage($tahap);
        $this->assertStageEligible($mahasiswaId, $tahap);

        $stmt = $this->db->prepare(
            'INSERT INTO bimbingan (jadwal_bimbingan_id, mahasiswa_id, tahap)
             VALUES (:jadwal_id, :mahasiswa_id, :tahap)'
        );
        $stmt->execute([
            ':jadwal_id' => (int) $jadwalId,
            ':mahasiswa_id' => (int) $mahasiswaId,
            ':tahap' => $tahap,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function countCompletedSessionsForMahasiswa($mahasiswaId, $tahap)
    {
        $this->assertStage($tahap);

        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT l.id)
               FROM logbook_mahasiswa l
               JOIN bimbingan b ON b.id = l.bimbingan_id
              WHERE b.mahasiswa_id = :mahasiswa_id
                AND b.tahap = :tahap
                AND l.status = 'disetujui'"
        );
        $stmt->execute([
            ':mahasiswa_id' => (int) $mahasiswaId,
            ':tahap' => $tahap,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function getPersetujuanForMahasiswa($mahasiswaId, $tahap)
    {
        $this->assertStage($tahap);

        $stmt = $this->db->prepare(
            "SELECT pp.id,
                    pp.status,
                    pp.catatan,
                    pp.waktu_keputusan
               FROM persetujuan_pembimbing pp
              WHERE pp.mahasiswa_id = :mahasiswa_id
                AND pp.tahap = :tahap
              ORDER BY pp.id DESC
              LIMIT 1"
        );
        $stmt->execute([
            ':mahasiswa_id' => (int) $mahasiswaId,
            ':tahap' => $tahap,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function dapatMengajukanUlangProposal($mahasiswaId)
    {
        $stmt = $this->db->prepare(
            "SELECT ps.hasil, s.waktu_finalisasi, s.pendaftaran_sidang_id,
                    pds.id AS pengajuan_terakhir_id,
                    pds.tanggal_pengajuan AS pengajuan_terakhir
               FROM peserta_sidang ps
               JOIN sidang s ON s.id = ps.sidang_id
               LEFT JOIN pendaftaran_sidang pds ON pds.id = (
                   SELECT pds_terakhir.id
                     FROM pendaftaran_sidang pds_terakhir
                    WHERE pds_terakhir.mahasiswa_id = ps.mahasiswa_id
                      AND pds_terakhir.jenis_sidang = 'proposal'
                    ORDER BY pds_terakhir.percobaan_ke DESC, pds_terakhir.id DESC
                    LIMIT 1
               )
              WHERE ps.mahasiswa_id = ?
                AND s.jenis_sidang IN ('proposal', 'sempro', 'seminar_proposal')
                AND s.status <> 'dibatalkan'
              ORDER BY s.tanggal DESC, s.id DESC, ps.id DESC
              LIMIT 1"
        );
        $stmt->execute([(int) $mahasiswaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false
            && $row['hasil'] === 'tidak_lulus'
            && $row['waktu_finalisasi'] !== null
            && ($row['pengajuan_terakhir_id'] === null
                || (int) $row['pengajuan_terakhir_id'] === (int) $row['pendaftaran_sidang_id']
                || $row['pengajuan_terakhir'] <= $row['waktu_finalisasi']);
    }

    public function informasiUlangSkripsi($mahasiswaId)
    {
        $query = $this->db->prepare(
            "SELECT ps.hasil, s.waktu_finalisasi, s.pendaftaran_sidang_id,
                    pds.id AS pengajuan_id, pds.tanggal_pengajuan
               FROM peserta_sidang ps
               JOIN sidang s ON s.id = ps.sidang_id
               LEFT JOIN pendaftaran_sidang pds ON pds.id = (
                   SELECT p.id FROM pendaftaran_sidang p
                    WHERE p.mahasiswa_id = ps.mahasiswa_id AND p.jenis_sidang = 'skripsi'
                    ORDER BY p.id DESC LIMIT 1
               )
              WHERE ps.mahasiswa_id = ? AND s.jenis_sidang IN ('skripsi', 'sidang_skripsi')
                AND s.status <> 'dibatalkan'
              ORDER BY s.tanggal DESC, s.id DESC, ps.id DESC LIMIT 1"
        );
        $query->execute([(int) $mahasiswaId]);
        $hasil = $query->fetch(PDO::FETCH_ASSOC);
        if (!$hasil || $hasil['hasil'] !== 'tidak_lulus' || $hasil['waktu_finalisasi'] === null) {
            return ['boleh' => false, 'pesan' => null];
        }

        $tahun = $this->db->query(
            "SELECT tahun_ajaran FROM periode_akademik
              WHERE CURRENT_DATE BETWEEN tanggal_mulai AND tanggal_selesai
              ORDER BY tanggal_mulai DESC, id DESC LIMIT 1"
        )->fetchColumn();
        if ($tahun === false) {
            return ['boleh' => false, 'pesan' => 'Periode akademik saat ini belum tersedia.'];
        }
        $query = $this->db->prepare(
            "SELECT COUNT(*) FROM peserta_sidang ps
               JOIN sidang s ON s.id = ps.sidang_id
               JOIN periode_akademik pa ON pa.id = s.periode_akademik_id
              WHERE ps.mahasiswa_id = ? AND s.jenis_sidang IN ('skripsi', 'sidang_skripsi')
                AND s.status <> 'dibatalkan' AND ps.hasil = 'tidak_lulus'
                AND s.waktu_finalisasi IS NOT NULL AND pa.tahun_ajaran = ?"
        );
        $query->execute([(int) $mahasiswaId, $tahun]);
        if ((int) $query->fetchColumn() >= 2) {
            return ['boleh' => false, 'pesan' => 'Dua kesempatan sidang tahun akademik ini telah digunakan. Ajukan kembali pada tahun akademik berikutnya.'];
        }
        if ($hasil['pengajuan_id'] !== null
            && (int) $hasil['pengajuan_id'] !== (int) $hasil['pendaftaran_sidang_id']
            && $hasil['tanggal_pengajuan'] > $hasil['waktu_finalisasi']) {
            return ['boleh' => false, 'pesan' => null];
        }
        return ['boleh' => true, 'pesan' => null];
    }

    public function submitPengajuanForMahasiswa($mahasiswaId, $tahap, $minimalBimbingan, $linkFile = '')
    {
        $this->assertStage($tahap);
        $this->assertStageEligible($mahasiswaId, $tahap);

        $completed = $this->countCompletedSessionsForMahasiswa($mahasiswaId, $tahap);
        if ($completed < (int) $minimalBimbingan) {
            $label = $tahap === 'proposal' ? 'seminar proposal' : 'sidang skripsi';
            throw new RuntimeException("Belum memenuhi syarat minimal {$minimalBimbingan} pertemuan bimbingan untuk mengajukan {$label}.");
        }

        $linkFile = trim((string) $linkFile);
        UrlAccessValidator::assertAccessible($linkFile);
        $this->assertApprovedLogbooksHaveReportLinks($mahasiswaId, $tahap);

        $stmtInfo = $this->db->prepare(
            "SELECT bm.dosen_id
               FROM bimbingan_mahasiswa bm
              WHERE bm.mahasiswa_id = :mahasiswa_id
                AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
              ORDER BY bm.id DESC
              LIMIT 1"
        );
        $stmtInfo->execute([':mahasiswa_id' => (int) $mahasiswaId]);
        $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

        if (!$info) {
            throw new RuntimeException('Dosen pembimbing aktif belum ditetapkan untuk Anda.');
        }

        $dosenId    = (int) $info['dosen_id'];

        $targetStatusMahasiswa = $tahap === 'proposal' ? 'pengajuan_proposal' : 'pengajuan_skripsi';

        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('SELECT id FROM mahasiswa WHERE id = ? FOR UPDATE');
            $lock->execute([(int) $mahasiswaId]);
            if ($lock->fetchColumn() === false) {
                throw new RuntimeException('Mahasiswa tidak ditemukan.');
            }

            $existing = $this->getPersetujuanForMahasiswa($mahasiswaId, $tahap);
            $statusExisting = strtolower((string) ($existing['status'] ?? ''));
            $infoUlang = $tahap === 'skripsi' ? $this->informasiUlangSkripsi($mahasiswaId) : null;
            if ($infoUlang !== null && $infoUlang['pesan'] !== null) {
                throw new RuntimeException($infoUlang['pesan']);
            }
            $ulang = $tahap === 'proposal'
                ? $this->dapatMengajukanUlangProposal($mahasiswaId)
                : $infoUlang['boleh'];
            $label = $tahap === 'proposal' ? 'seminar proposal' : 'sidang skripsi';
            if ($statusExisting === 'disetujui' && !$ulang) {
                throw new RuntimeException("Pengajuan {$label} Anda sudah disetujui oleh dosen pembimbing.");
            }
            if ($statusExisting === 'menunggu') {
                throw new RuntimeException("Pengajuan {$label} Anda sudah dikirim dan sedang menunggu persetujuan dosen pembimbing.");
            }

            if ($tahap === 'proposal') {
                $this->simpanPengajuanSeminar($mahasiswaId, $statusExisting, $ulang, $linkFile);
            } elseif ($tahap === 'skripsi') {
                $this->simpanPendaftaranSkripsi($mahasiswaId, $statusExisting, $ulang, $linkFile);
            }

            $upsert = $this->db->prepare(
                "INSERT INTO persetujuan_pembimbing (mahasiswa_id, tahap, dosen_id, status, catatan, waktu_keputusan)
                 VALUES (:mahasiswa_id, :tahap, :dosen_id, 'menunggu', NULL, NULL)
                 ON DUPLICATE KEY UPDATE
                     dosen_id = VALUES(dosen_id),
                     status = 'menunggu',
                     catatan = NULL,
                     waktu_keputusan = NULL"
            );
            $upsert->execute([
                ':mahasiswa_id' => (int) $mahasiswaId,
                ':tahap' => $tahap,
                ':dosen_id' => $dosenId,
            ]);

            $updMhs = $this->db->prepare(
                "UPDATE mahasiswa SET status_mahasiswa = :status_mhs WHERE id = :mahasiswa_id"
            );
            $updMhs->execute([
                ':status_mhs' => $targetStatusMahasiswa,
                ':mahasiswa_id' => (int) $mahasiswaId,
            ]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function simpanPendaftaranSkripsi($mahasiswaId, $statusExisting, $ulang, $linkFile)
    {
        $query = $this->db->prepare(
            "SELECT id, percobaan_ke, status FROM pendaftaran_sidang
              WHERE mahasiswa_id = ? AND jenis_sidang = 'skripsi'
              ORDER BY id DESC LIMIT 1 FOR UPDATE"
        );
        $query->execute([(int) $mahasiswaId]);
        $last = $query->fetch(PDO::FETCH_ASSOC);
        $tahun = $this->db->query(
            "SELECT tahun_ajaran FROM periode_akademik
              WHERE CURRENT_DATE BETWEEN tanggal_mulai AND tanggal_selesai
              ORDER BY tanggal_mulai DESC, id DESC LIMIT 1"
        )->fetchColumn();
        if ($tahun === false) {
            throw new RuntimeException('Periode akademik saat ini belum tersedia.');
        }
        if ($statusExisting === 'ditolak' && $last && $last['status'] === 'ditolak') {
            $query = $this->db->prepare(
                "UPDATE pendaftaran_sidang
                    SET status = 'menunggu', catatan_admin = NULL, link_file = ?, tanggal_pengajuan = NOW()
                  WHERE id = ?"
            );
            $query->execute([$linkFile, (int) $last['id']]);
            return;
        }
        if ($last && !$ulang) {
            throw new RuntimeException('Pengajuan sidang sebelumnya masih aktif atau sudah diproses.');
        }
        if ($ulang) {
            $query = $this->db->prepare(
                "SELECT CURRENT_TIMESTAMP > MAX(s.waktu_finalisasi)
                   FROM peserta_sidang ps JOIN sidang s ON s.id = ps.sidang_id
                  WHERE ps.mahasiswa_id = ? AND s.jenis_sidang IN ('skripsi', 'sidang_skripsi')
                    AND s.status <> 'dibatalkan' AND ps.hasil = 'tidak_lulus'"
            );
            $query->execute([(int) $mahasiswaId]);
            if (!(bool) $query->fetchColumn()) {
                throw new RuntimeException('Hasil sidang baru saja difinalisasi. Silakan coba beberapa saat lagi.');
            }
        }
        $nomor = $last ? (int) $last['percobaan_ke'] + 1 : 1;
        if ($nomor > 255) {
            throw new RuntimeException('Batas nomor pendaftaran sidang pada database sudah tercapai.');
        }
        $query = $this->db->prepare(
            "SELECT p.id FROM pendaftaran p
               JOIN pendaftaran_pembahasan pp ON pp.pendaftaran_id = p.id
              WHERE pp.mahasiswa_id = ? AND p.status = 'diterima'
              ORDER BY p.id DESC LIMIT 1"
        );
        $query->execute([(int) $mahasiswaId]);
        $pendaftaranId = $query->fetchColumn();
        if ($pendaftaranId === false) {
            throw new RuntimeException('Pendaftaran topik berstatus diterima tidak ditemukan.');
        }
        $query = $this->db->prepare(
            "INSERT INTO pendaftaran_sidang
                (pendaftaran_id, mahasiswa_id, jenis_sidang, percobaan_ke, tanggal_pengajuan, status, link_file)
             VALUES (?, ?, 'skripsi', ?, NOW(), 'menunggu', ?)"
        );
        $query->execute([(int) $pendaftaranId, (int) $mahasiswaId, $nomor, $linkFile]);
    }

    private function simpanPengajuanSeminar($mahasiswaId, $statusExisting, $ulang, $linkFile)
    {
        $stmt = $this->db->prepare(
            "SELECT id, percobaan_ke, status
               FROM pendaftaran_sidang
              WHERE mahasiswa_id = ? AND jenis_sidang = 'proposal'
              ORDER BY percobaan_ke DESC, id DESC LIMIT 1 FOR UPDATE"
        );
        $stmt->execute([(int) $mahasiswaId]);
        $last = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($statusExisting === 'ditolak' && $last && $last['status'] === 'ditolak') {
            $stmt = $this->db->prepare("UPDATE pendaftaran_sidang SET status = 'menunggu', catatan_admin = NULL, link_file = ?, tanggal_pengajuan = NOW() WHERE id = ?");
            $stmt->execute([$linkFile, (int) $last['id']]);
            return;
        }

        if ($last && !$ulang) {
            throw new RuntimeException('Pengajuan seminar sebelumnya masih aktif atau sudah diproses.');
        }

        if ($ulang) {
            $stmt = $this->db->prepare(
                "SELECT CURRENT_TIMESTAMP > MAX(s.waktu_finalisasi)
                   FROM peserta_sidang ps JOIN sidang s ON s.id = ps.sidang_id
                  WHERE ps.mahasiswa_id = ? AND s.jenis_sidang IN ('proposal', 'sempro', 'seminar_proposal')
                    AND s.status <> 'dibatalkan' AND ps.hasil = 'tidak_lulus'"
            );
            $stmt->execute([(int) $mahasiswaId]);
            if (!(bool) $stmt->fetchColumn()) {
                throw new RuntimeException('Hasil seminar baru saja difinalisasi. Silakan coba ajukan ulang beberapa saat lagi.');
            }
        }

        $percobaan = $last ? (int) $last['percobaan_ke'] + 1 : 1;
        if ($percobaan > 255) {
            throw new RuntimeException('Batas nomor percobaan seminar pada database sudah tercapai.');
        }
        $stmt = $this->db->prepare(
            "SELECT p.id FROM pendaftaran p
               JOIN pendaftaran_pembahasan pp ON pp.pendaftaran_id = p.id
              WHERE pp.mahasiswa_id = ? AND p.status = 'diterima'
              ORDER BY p.id DESC LIMIT 1"
        );
        $stmt->execute([(int) $mahasiswaId]);
        $pendaftaranId = $stmt->fetchColumn();
        if ($pendaftaranId === false) {
            throw new RuntimeException('Pendaftaran topik berstatus diterima tidak ditemukan.');
        }
        $stmt = $this->db->prepare(
            "INSERT INTO pendaftaran_sidang
                (pendaftaran_id, mahasiswa_id, jenis_sidang, percobaan_ke, tanggal_pengajuan, status, link_file)
             VALUES (?, ?, 'proposal', ?, NOW(), 'menunggu', ?)"
        );
        $stmt->execute([(int) $pendaftaranId, (int) $mahasiswaId, $percobaan, $linkFile]);
    }

    public function getLogbooksForMahasiswa($mahasiswaId, $tahap)
    {
        $this->assertStage($tahap);

        $stmt = $this->db->prepare(
            "SELECT b.id AS bimbingan_id,
                    b.status AS bimbingan_status,
                    l.id AS logbook_id,
                    l.materi_pembahasan,
                    l.capaian,
                    l.status AS logbook_status,
                    l.catatan_dosen,
                    l.waktu_pembuatan,
                    l.link_laporan,
                    l.bukti_foto_mime,
                    l.bukti_foto_nama,
                    l.bukti_foto IS NOT NULL AS has_bukti_foto,
                    j.tanggal AS tanggal_jadwal,
                    TIME_FORMAT(j.jam_mulai, '%H:%i') AS jam_mulai,
                    TIME_FORMAT(j.jam_selesai, '%H:%i') AS jam_selesai,
                    j.tempat,
                    j.mode_bimbingan AS mode,
                    d.nama AS nama_dosen
               FROM bimbingan b
               JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
               JOIN dosen d ON d.id = j.dosen_id
               LEFT JOIN logbook_mahasiswa l ON l.bimbingan_id = b.id
              WHERE b.mahasiswa_id = :mahasiswa_id
                AND b.tahap = :tahap
                AND b.status NOT IN ('ditolak', 'dibatalkan')
              ORDER BY j.tanggal ASC, j.jam_mulai ASC, l.waktu_pembuatan ASC, b.id ASC, l.id ASC"
        );
        $stmt->execute([
            ':mahasiswa_id' => (int) $mahasiswaId,
            ':tahap' => $tahap,
        ]);

        $statusLabels = [
            'menunggu' => 'Menunggu Review',
            'dijadwalkan' => 'Terjadwal',
            'terjadwal' => 'Terjadwal',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            'revisi' => 'Perlu Perbaikan',
            'logbook_belum_diisi' => 'Logbook Belum Diisi',
        ];
        $sessions = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $index => $row) {
            $dates = $this->formatIndonesianDateParts($row['tanggal_jadwal']);
            $hasLogbook = $row['logbook_id'] !== null;
            $bookingStatus = strtolower((string) $row['bimbingan_status']);
            $statusRaw = $hasLogbook
                ? strtolower((string) $row['logbook_status'])
                : ($bookingStatus === 'menunggu'
                    ? 'terjadwal'
                    : ($bookingStatus === 'selesai' ? 'logbook_belum_diisi' : $bookingStatus));
            $materi = trim((string) ($row['materi_pembahasan'] ?? ''));
            $capaian = trim((string) ($row['capaian'] ?? ''));
            $catatanDosen = trim((string) ($row['catatan_dosen'] ?? ''));
            if ($materi !== '') {
                $ringkasan = $materi;
            } elseif ($catatanDosen !== '') {
                $ringkasan = $catatanDosen;
            } elseif (!$hasLogbook && $bookingStatus === 'menunggu') {
                $ringkasan = 'Sesi bimbingan sudah terdaftar. Isi logbook setelah bimbingan berlangsung.';
            } elseif (!$hasLogbook && $bookingStatus === 'selesai') {
                $ringkasan = 'Sesi bimbingan selesai. Silakan isi logbook.';
            } elseif (!$hasLogbook) {
                $ringkasan = 'Sesi bimbingan telah dijadwalkan. Logbook diisi setelah sesi berlangsung.';
            } else {
                $ringkasan = '';
            }

            $sessions[] = [
                'uid' => $hasLogbook ? 'log-' . (int) $row['logbook_id'] : 'bimb-' . (int) $row['bimbingan_id'],
                'bimbingan_id' => (int) $row['bimbingan_id'],
                'logbook_id' => $hasLogbook ? (int) $row['logbook_id'] : null,
                'has_logbook' => $hasLogbook,
                'no' => $index + 1,
                'tanggal_kartu' => $dates['card'],
                'tanggal_pendek' => $dates['short'],
                'tanggal_lengkap' => $dates['full'],
                'tanggal_jadwal' => $row['tanggal_jadwal'],
                'waktu' => $row['jam_mulai'] . ' - ' . $row['jam_selesai'] . ' WIB',
                'tempat' => $row['tempat'] ?: 'Lokasi belum ditentukan',
                'mode' => $row['mode'] ?? 'offline',
                'nama_dosen' => $row['nama_dosen'],
                'ringkasan' => $ringkasan,
                'diskusi' => $materi,
                'rencana' => $capaian,
                'catatan_dosen' => $catatanDosen,
                'link_laporan' => trim((string) ($row['link_laporan'] ?? '')),
                'has_bukti_foto' => (bool) $row['has_bukti_foto'],
                'bukti_foto_mime' => $row['bukti_foto_mime'] ?? '',
                'bukti_foto_nama' => $row['bukti_foto_nama'] ?? '',
                'status_raw' => $statusRaw,
                'status' => $statusLabels[$statusRaw] ?? ucfirst($statusRaw),
            ];
        }

        return $sessions;
    }

    public function getEvidenceForLogbook($mahasiswaId, $logbookId)
    {
        $stmt = $this->db->prepare(
            "SELECT l.bukti_foto, l.bukti_foto_mime, l.bukti_foto_nama
               FROM logbook_mahasiswa l
               JOIN bimbingan b ON b.id = l.bimbingan_id
              WHERE l.id = :logbook_id
                AND b.mahasiswa_id = :mahasiswa_id
                AND l.bukti_foto IS NOT NULL
              LIMIT 1"
        );
        $stmt->execute([
            ':logbook_id' => (int) $logbookId,
            ':mahasiswa_id' => (int) $mahasiswaId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function createLogbookForMahasiswa(
        $mahasiswaId,
        $tahap,
        $tanggal,
        $materiPembahasan,
        $capaian,
        $bimbinganId = null,
        $buktiFoto = null,
        $buktiFotoMime = null,
        $buktiFotoNama = null,
        $linkLaporan = null
    )
    {
        $this->assertStage($tahap);
        $this->assertStageEligible($mahasiswaId, $tahap);
        UrlAccessValidator::assertAccessible($linkLaporan);

        $advisor = $this->getAdvisorForMahasiswa($mahasiswaId);
        if ($advisor === null) {
            throw new RuntimeException('Dosen pembimbing aktif belum ditetapkan.');
        }

        $dosenId = (int) $advisor['id'];

        $this->db->beginTransaction();
        try {
            if ($bimbinganId !== null) {
                $findBimb = $this->db->prepare(
                    "SELECT b.id
                       FROM bimbingan b
                       JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
                      WHERE b.id = :bimbingan_id
                        AND b.mahasiswa_id = :mahasiswa_id
                        AND b.tahap = :tahap
                        AND j.tanggal = :tanggal
                        AND b.status NOT IN ('ditolak', 'dibatalkan')
                        AND NOT EXISTS (
                            SELECT 1
                              FROM logbook_mahasiswa l
                             WHERE l.bimbingan_id = b.id
                        )
                      FOR UPDATE"
                );
                $findBimb->execute([
                    ':bimbingan_id' => (int) $bimbinganId,
                    ':mahasiswa_id' => (int) $mahasiswaId,
                    ':tahap' => $tahap,
                    ':tanggal' => $tanggal,
                ]);
                $foundBimbinganId = $findBimb->fetchColumn();
                if ($foundBimbinganId === false) {
                    throw new RuntimeException('Sesi bimbingan tidak ditemukan atau logbook sudah pernah diajukan.');
                }
                $bimbinganId = (int) $foundBimbinganId;
            } else {
                // Cari sesi pada tanggal yang dipilih, atau buat sesi ad-hoc bila tidak ada.
                $findBimb = $this->db->prepare(
                    "SELECT b.id
                       FROM bimbingan b
                       JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
                      WHERE b.mahasiswa_id = :mahasiswa_id
                        AND b.tahap = :tahap
                        AND j.tanggal = :tanggal
                        AND b.status NOT IN ('ditolak', 'dibatalkan')
                        AND NOT EXISTS (
                            SELECT 1
                              FROM logbook_mahasiswa l
                             WHERE l.bimbingan_id = b.id
                        )
                      ORDER BY b.id DESC
                      LIMIT 1"
                );
                $findBimb->execute([
                    ':mahasiswa_id' => (int) $mahasiswaId,
                    ':tahap' => $tahap,
                    ':tanggal' => $tanggal,
                ]);
                $bimbinganId = $findBimb->fetchColumn();
            }

            if ($bimbinganId === false) {
                $findRevision = $this->db->prepare(
                    "SELECT 1
                       FROM bimbingan b
                       JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
                       JOIN logbook_mahasiswa l ON l.bimbingan_id = b.id
                      WHERE b.mahasiswa_id = :mahasiswa_id
                        AND b.tahap = :tahap
                        AND j.tanggal = :tanggal
                        AND b.status NOT IN ('ditolak', 'dibatalkan')
                        AND l.status = 'revisi'
                      LIMIT 1"
                );
                $findRevision->execute([
                    ':mahasiswa_id' => (int) $mahasiswaId,
                    ':tahap' => $tahap,
                    ':tanggal' => $tanggal,
                ]);
                if ($findRevision->fetchColumn() !== false) {
                    throw new RuntimeException('Logbook pada tanggal ini masih perlu diperbaiki. Gunakan tombol Perbaiki & Ajukan Ulang.');
                }

                // 2. Cari jadwal bimbingan dosen yang tersedia pada tanggal tersebut
                $findSlot = $this->db->prepare(
                    "SELECT j.id
                       FROM jadwal_bimbingan j
                      WHERE j.dosen_id = :dosen_id
                        AND j.tanggal = :tanggal
                        AND j.status = 'tersedia'
                        AND NOT EXISTS (
                            SELECT 1 FROM bimbingan b
                             WHERE b.jadwal_bimbingan_id = j.id
                               AND b.mahasiswa_id = :mahasiswa_id
                        )
                        AND (
                            SELECT COUNT(*) FROM bimbingan b2
                             WHERE b2.jadwal_bimbingan_id = j.id
                               AND b2.status NOT IN ('ditolak', 'dibatalkan')
                        ) < j.kuota_bimbingan
                      ORDER BY j.jam_mulai ASC
                      LIMIT 1"
                );
                $findSlot->execute([
                    ':dosen_id' => $dosenId,
                    ':tanggal' => $tanggal,
                    ':mahasiswa_id' => (int) $mahasiswaId,
                ]);
                $jadwalId = $findSlot->fetchColumn();

                if ($jadwalId === false) {
                    // 3. Buat slot jadwal bimbingan baru yang tidak bentrok dengan jadwal dosen pada tanggal tsb
                    [$jamMulai, $jamSelesai] = $this->findFreeSlotWindow($dosenId, $tanggal);
                    $insJadwal = $this->db->prepare(
                        "INSERT INTO jadwal_bimbingan (dosen_id, tanggal, jam_mulai, jam_selesai, tempat, kuota_bimbingan, status)
                         VALUES (:dosen_id, :tanggal, :jam_mulai, :jam_selesai, 'Ruang Bimbingan TIK', 1, 'tersedia')"
                    );
                    $insJadwal->execute([
                        ':dosen_id' => $dosenId,
                        ':tanggal' => $tanggal,
                        ':jam_mulai' => $jamMulai,
                        ':jam_selesai' => $jamSelesai,
                    ]);
                    $jadwalId = (int) $this->db->lastInsertId();
                }

                $insBimb = $this->db->prepare(
                    "INSERT INTO bimbingan (jadwal_bimbingan_id, mahasiswa_id, tahap, status)
                     VALUES (:jadwal_id, :mahasiswa_id, :tahap, 'menunggu')"
                );
                $insBimb->execute([
                    ':jadwal_id' => (int) $jadwalId,
                    ':mahasiswa_id' => (int) $mahasiswaId,
                    ':tahap' => $tahap,
                ]);
                $bimbinganId = (int) $this->db->lastInsertId();
            }

            $insLog = $this->db->prepare(
                "INSERT INTO logbook_mahasiswa
                    (bimbingan_id, materi_pembahasan, capaian, bukti_foto, bukti_foto_mime,
                     bukti_foto_nama, link_laporan, status)
                 VALUES
                    (:bimbingan_id, :materi, :capaian, :bukti_foto, :bukti_foto_mime,
                     :bukti_foto_nama, :link_laporan, 'menunggu')"
            );
            $insLog->execute([
                ':bimbingan_id' => (int) $bimbinganId,
                ':materi' => $materiPembahasan,
                ':capaian' => $capaian,
                ':bukti_foto' => $buktiFoto,
                ':bukti_foto_mime' => $buktiFotoMime,
                ':bukti_foto_nama' => $buktiFotoNama,
                ':link_laporan' => trim((string) $linkLaporan),
            ]);
            $logbookId = (int) $this->db->lastInsertId();

            $this->db->commit();
            return $logbookId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function updateLogbookForResubmission($mahasiswaId, $tahap, $logbookId, $materiPembahasan, $capaian)
    {
        $this->assertStage($tahap);
        $materiPembahasan = trim((string) $materiPembahasan);
        $capaian = trim((string) $capaian);
        if ($materiPembahasan === '' || $capaian === '') {
            throw new InvalidArgumentException('Uraian bimbingan dan rencana pencapaian wajib diisi.');
        }

        $this->db->beginTransaction();
        try {
            $find = $this->db->prepare(
                "SELECT l.id,
                        l.materi_pembahasan,
                        l.capaian,
                        l.status,
                        l.catatan_dosen,
                        l.waktu_pembuatan,
                        l.waktu_verifikasi
                   FROM logbook_mahasiswa l
                   JOIN bimbingan b ON b.id = l.bimbingan_id
                   JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
                   JOIN bimbingan_mahasiswa bm
                     ON bm.mahasiswa_id = b.mahasiswa_id
                    AND bm.dosen_id = j.dosen_id
                    AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
                  WHERE l.id = :logbook_id
                    AND b.mahasiswa_id = :mahasiswa_id
                    AND b.tahap = :tahap
                    AND b.status NOT IN ('ditolak', 'dibatalkan')
                    AND l.status = 'revisi'
                  FOR UPDATE"
            );
            $find->execute([
                ':logbook_id' => (int) $logbookId,
                ':mahasiswa_id' => (int) $mahasiswaId,
                ':tahap' => $tahap,
            ]);
            $previous = $find->fetch(PDO::FETCH_ASSOC);
            if ($previous === false) {
                $this->db->rollBack();
                return false;
            }

            if (
                trim((string) $previous['materi_pembahasan']) === $materiPembahasan
                && trim((string) $previous['capaian']) === $capaian
            ) {
                throw new InvalidArgumentException(
                    'Perbarui uraian bimbingan atau rencana pencapaian sebelum mengajukan ulang.'
                );
            }

            $versionStmt = $this->db->prepare(
                'SELECT COALESCE(MAX(versi), 0) + 1
                   FROM riwayat_logbook_mahasiswa
                  WHERE logbook_id = :logbook_id'
            );
            $versionStmt->execute([':logbook_id' => (int) $logbookId]);

            $archive = $this->db->prepare(
                "INSERT INTO riwayat_logbook_mahasiswa
                    (logbook_id, versi, materi_pembahasan, capaian, status, catatan_dosen,
                     waktu_pembuatan, waktu_verifikasi)
                 VALUES
                    (:logbook_id, :versi, :materi, :capaian, :status, :catatan_dosen,
                     :waktu_pembuatan, :waktu_verifikasi)"
            );
            $archive->execute([
                ':logbook_id' => (int) $logbookId,
                ':versi' => (int) $versionStmt->fetchColumn(),
                ':materi' => $previous['materi_pembahasan'],
                ':capaian' => $previous['capaian'],
                ':status' => $previous['status'],
                ':catatan_dosen' => $previous['catatan_dosen'],
                ':waktu_pembuatan' => $previous['waktu_pembuatan'],
                ':waktu_verifikasi' => $previous['waktu_verifikasi'],
            ]);

            $update = $this->db->prepare(
                "UPDATE logbook_mahasiswa
                    SET materi_pembahasan = :materi,
                        capaian = :capaian,
                        status = 'menunggu',
                        catatan_dosen = NULL,
                        waktu_pembuatan = CURRENT_TIMESTAMP,
                        waktu_verifikasi = NULL
                  WHERE id = :logbook_id
                    AND status = 'revisi'"
            );
            $update->execute([
                ':materi' => $materiPembahasan,
                ':capaian' => $capaian,
                ':logbook_id' => (int) $logbookId,
            ]);

            if ($update->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function assertStage($tahap)
    {
        if (!in_array($tahap, ['proposal', 'skripsi'], true)) {
            throw new InvalidArgumentException('Tahap bimbingan tidak valid.');
        }
    }

    private function assertApprovedLogbooksHaveReportLinks($mahasiswaId, $tahap)
    {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*)
                   FROM logbook_mahasiswa l
                   JOIN bimbingan b ON b.id = l.bimbingan_id
                  WHERE b.mahasiswa_id = :mahasiswa_id
                    AND b.tahap = :tahap
                    AND l.status = 'disetujui'
                    AND TRIM(COALESCE(l.link_laporan, '')) = ''"
            );
            $stmt->execute([
                ':mahasiswa_id' => (int) $mahasiswaId,
                ':tahap' => $tahap,
            ]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new RuntimeException('Setiap logbook yang disetujui wajib memiliki link file laporan.');
        }
    }

    private function assertStageEligible($mahasiswaId, $tahap)
    {
        if ($tahap !== 'skripsi') {
            return;
        }

        $check = $this->getProposalCompletionStatus($mahasiswaId);
        if (!$check['eligible']) {
            throw new RuntimeException($check['reason']);
        }
    }

    private function findFreeSlotWindow($dosenId, $tanggal)
    {
        $stmt = $this->db->prepare(
            "SELECT jam_mulai, jam_selesai
               FROM jadwal_bimbingan
              WHERE dosen_id = :dosen_id
                AND tanggal = :tanggal
                AND status <> 'dibatalkan'"
        );
        $stmt->execute([
            ':dosen_id' => (int) $dosenId,
            ':tanggal' => $tanggal,
        ]);
        $existing = $stmt->fetchAll(PDO::FETCH_ASSOC);

        for ($hour = 7; $hour <= 20; $hour++) {
            $start = sprintf('%02d:00:00', $hour);
            $end = sprintf('%02d:00:00', $hour + 1);
            $overlap = false;
            foreach ($existing as $row) {
                if ($start < $row['jam_selesai'] && $end > $row['jam_mulai']) {
                    $overlap = true;
                    break;
                }
            }
            if (!$overlap) {
                return [$start, $end];
            }
        }

        throw new RuntimeException('Tidak ada slot waktu kosong untuk tanggal bimbingan tersebut.');
    }

    private function formatIndonesianDateParts($tanggal)
    {
        $weekdayNames = [
            1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
            5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
        ];
        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $shortMonthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $dt = new DateTimeImmutable((string) $tanggal);
        $dayName = $weekdayNames[(int) $dt->format('N')];
        $day = $dt->format('j');
        $monthNum = (int) $dt->format('n');
        $year = $dt->format('Y');

        return [
            'card' => $day . ' ' . $monthNames[$monthNum] . ' ' . $year,
            'short' => $dayName . ', ' . $day . ' ' . $shortMonthNames[$monthNum] . ' ' . $year,
            'full' => $dayName . ', ' . $day . ' ' . $monthNames[$monthNum] . ' ' . $year,
        ];
    }

    private function initials($name)
    {
        $words = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
        $initials = '';
        foreach (array_slice($words, 0, 2) as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return $initials;
    }
}
