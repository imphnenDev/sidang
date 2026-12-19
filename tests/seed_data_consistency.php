<?php

if (getenv('SIDANG_SEED_TEST') !== '1') {
    fwrite(STDERR, "Set SIDANG_SEED_TEST=1 and DB_NAME to a seeded temporary database.\n");
    exit(1);
}

$name = (string) getenv('DB_NAME');
if (!preg_match('/^sidang_seed_test_[a-zA-Z0-9_]+$/', $name)) {
    throw new RuntimeException('DB_NAME must identify an isolated sidang_seed_test_ database.');
}

require_once __DIR__ . '/../config/database.php';
if ($conn->query('SELECT DATABASE()')->fetchColumn() !== $name) {
    throw new RuntimeException('The connection is not using the requested temporary database.');
}
if ((int) $conn->query("SELECT COUNT(*) FROM mahasiswa WHERE nim = '2507411008'")->fetchColumn() !== 1
    || (int) $conn->query('SELECT COUNT(*) FROM pendaftaran_sidang')->fetchColumn() === 0) {
    throw new RuntimeException('Data demo belum di-seed pada database sementara.');
}

$checks = [
    'Pengajuan harus memiliki judul, abstrak, tiga referensi nasional, dan dua internasional' => "
        SELECT COUNT(*) FROM pendaftaran_pembahasan pp
        JOIN pembahasan pb ON pb.id = pp.pembahasan_id
        WHERE TRIM(COALESCE(pb.judul, '')) = '' OR TRIM(COALESCE(pb.abstrak, '')) = ''
           OR (SELECT COUNT(*) FROM referensi_pembahasan r WHERE r.pembahasan_id = pb.id AND r.jenis = 'nasional' AND TRIM(r.referensi) <> '' AND TRIM(r.link) <> '') < 3
           OR (SELECT COUNT(*) FROM referensi_pembahasan r WHERE r.pembahasan_id = pb.id AND r.jenis = 'internasional' AND TRIM(r.referensi) <> '' AND TRIM(r.link) <> '') < 2",
    'Judul anggota dalam satu kelompok harus berbeda' => "
        SELECT COUNT(*) FROM pendaftaran_pembahasan a
        JOIN pendaftaran p ON p.id = a.pendaftaran_id AND p.kelompok_id IS NOT NULL
        JOIN pendaftaran_pembahasan b ON b.pendaftaran_id = a.pendaftaran_id AND b.mahasiswa_id > a.mahasiswa_id
        JOIN pembahasan pa ON pa.id = a.pembahasan_id
        JOIN pembahasan pb ON pb.id = b.pembahasan_id
        WHERE pa.judul = pb.judul",
    'Pilihan pembimbing harus terdiri dari tiga dosen berbeda' => "
        SELECT COUNT(*) FROM pendaftaran_pembahasan pp
        WHERE (SELECT COUNT(DISTINCT pd.dosen_id) FROM pilihan_dosen pd
               WHERE pd.pendaftaran_id = pp.pendaftaran_id AND pd.mahasiswa_id = pp.mahasiswa_id) <> 3",
    'Status kelompok dan pembahasan harus sesuai pendaftaran' => "
        SELECT COUNT(*) FROM pendaftaran p
        JOIN pendaftaran_pembahasan pp ON pp.pendaftaran_id = p.id
        JOIN pembahasan pb ON pb.id = pp.pembahasan_id
        LEFT JOIN kelompok k ON k.id = p.kelompok_id
        WHERE (p.status = 'diterima' AND (pb.status <> 'aktif' OR (k.id IS NOT NULL AND k.status <> 'aktif')))
           OR (p.status = 'diajukan' AND (pb.status <> 'diajukan' OR (k.id IS NOT NULL AND k.status <> 'lengkap')))",
    'Logbook yang disetujui harus dibuat dan diverifikasi setelah sesi' => "
        SELECT COUNT(*) FROM logbook_mahasiswa l
        JOIN bimbingan b ON b.id = l.bimbingan_id
        LEFT JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
        WHERE l.status = 'disetujui' AND (
            l.waktu_verifikasi IS NULL OR l.waktu_verifikasi < l.waktu_pembuatan
            OR DATE(l.waktu_pembuatan) < COALESCE(b.tanggal_bimbingan, j.tanggal)
            OR b.status <> 'selesai')",
    'Bimbingan skripsi harus mengikuti proposal yang lulus dan revisi yang diterima' => "
        SELECT COUNT(*) FROM bimbingan b
        LEFT JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id
        WHERE b.tahap = 'skripsi' AND NOT EXISTS (
            SELECT 1 FROM peserta_sidang ps JOIN sidang s ON s.id = ps.sidang_id
            WHERE ps.mahasiswa_id = b.mahasiswa_id AND s.jenis_sidang = 'proposal'
              AND ps.hasil IN ('lulus', 'lulus_revisi') AND s.waktu_finalisasi IS NOT NULL
              AND DATE(s.waktu_finalisasi) <= COALESCE(b.tanggal_bimbingan, j.tanggal)
              AND NOT EXISTS (SELECT 1 FROM revisi r WHERE r.peserta_sidang_id = ps.id AND TRIM(r.catatan) <> ''
                  AND (r.status <> 'diterima' OR DATE(r.updated_at) > COALESCE(b.tanggal_bimbingan, j.tanggal))))",
    'Pengajuan sidang harus memenuhi jumlah logbook yang disetujui sebelumnya' => "
        SELECT COUNT(*) FROM pendaftaran_sidang pds
        JOIN aturan_tahap at ON at.tahap = pds.jenis_sidang
        WHERE (SELECT COUNT(*) FROM bimbingan b JOIN logbook_mahasiswa l ON l.bimbingan_id = b.id
               WHERE b.mahasiswa_id = pds.mahasiswa_id AND b.tahap = pds.jenis_sidang
                 AND l.status = 'disetujui' AND l.waktu_verifikasi <= pds.tanggal_pengajuan) < at.minimal_bimbingan",
    'Pengajuan sidang harus mengikuti pengajuan materi' => "
        SELECT COUNT(*) FROM pendaftaran_sidang pds
        JOIN pendaftaran p ON p.id = pds.pendaftaran_id
        WHERE p.status <> 'diterima' OR pds.tanggal_pengajuan < p.tanggal_pengajuan",
    'Persetujuan pembimbing harus sesuai pengajuan dan waktunya' => "
        SELECT COUNT(*) FROM persetujuan_pembimbing pp
        LEFT JOIN pendaftaran_sidang pds ON pds.mahasiswa_id = pp.mahasiswa_id AND pds.jenis_sidang = pp.tahap
        WHERE pds.id IS NULL
           OR (pp.status = 'menunggu' AND pds.status <> 'menunggu')
           OR (pp.status = 'disetujui' AND (pds.status NOT IN ('diajukan', 'dijadwalkan')
               OR pp.waktu_keputusan IS NULL OR pp.waktu_keputusan < pds.tanggal_pengajuan))",
    'Sidang harus dijadwalkan setelah pengajuan dan persetujuan' => "
        SELECT COUNT(*) FROM sidang s
        JOIN pendaftaran_sidang pds ON pds.id = s.pendaftaran_sidang_id
        JOIN persetujuan_pembimbing pp ON pp.mahasiswa_id = pds.mahasiswa_id AND pp.tahap = pds.jenis_sidang
        WHERE pds.status <> 'dijadwalkan' OR DATE(pds.tanggal_pengajuan) > s.tanggal
           OR pp.status <> 'disetujui' OR DATE(pp.waktu_keputusan) > s.tanggal",
    'Hasil proposal final harus sesuai nilai dan catatan revisi' => "
        SELECT COUNT(*) FROM peserta_sidang ps JOIN sidang s ON s.id = ps.sidang_id
        WHERE s.jenis_sidang = 'proposal' AND s.waktu_finalisasi IS NOT NULL AND (
            s.status <> 'selesai' OR ps.nilai_akhir IS NULL
            OR ps.hasil <> CASE WHEN ps.nilai_akhir < 400 THEN 'tidak_lulus'
                WHEN EXISTS (SELECT 1 FROM revisi r WHERE r.peserta_sidang_id = ps.id AND TRIM(r.catatan) <> '')
                THEN 'lulus_revisi' ELSE 'lulus' END)",
    'Penilaian proposal tidak boleh tersimpan sebelum finalisasi' => "
        SELECT COUNT(*) FROM penilaian_sidang pn
        JOIN sidang s ON s.id = pn.sidang_id
        WHERE s.jenis_sidang = 'proposal' AND s.waktu_finalisasi IS NULL",
];

foreach ($checks as $description => $sql) {
    $count = (int) $conn->query($sql)->fetchColumn();
    if ($count !== 0) {
        throw new RuntimeException("$description: $count data tidak sesuai.");
    }
}

require_once __DIR__ . '/../models/RekapHasilSkripsiModel.php';

$student = $conn->query(
    "SELECT m.id, a.password FROM mahasiswa m JOIN akun a ON a.id = m.akun_id WHERE m.nim = '2507411015'"
)->fetch(PDO::FETCH_ASSOC);
if (!$student || !password_verify('Demo123!', $student['password'])) {
    throw new RuntimeException('Akun demo Putri tidak tersedia atau kata sandinya tidak sesuai.');
}

$rekapModel = new RekapHasilSkripsiModel();
$rekap = $rekapModel->getFinalizedRekapSkripsiByMahasiswaId((int) $student['id']);
if (!$rekap || $rekap['header']['hasil'] !== 'lulus_revisi'
    || $rekap['header']['status_sidang'] !== 'selesai' || $rekap['header']['status_kehadiran'] !== 'hadir'
    || $rekap['nilai_akhir'] === null || $rekap['nilai_pembimbing'] === null
    || in_array(null, $rekap['nilai_penguji'], true)) {
    throw new RuntimeException('Rekap skripsi Putri belum lengkap atau tidak berstatus lulus dengan revisi.');
}

$pesertaId = (int) $rekap['header']['peserta_sidang_id'];
$catatan = (new RevisiSkripsiDosenModel())->getCatatanRevisi($pesertaId, true);
if (empty($catatan['alat']) || empty($catatan['laporan'])) {
    throw new RuntimeException('Catatan revisi alat dan laporan Putri belum tampil untuk mahasiswa.');
}
$stmt = $conn->prepare(
    "SELECT COUNT(*) FROM revisi
      WHERE peserta_sidang_id = ? AND status = 'menunggu' AND TRIM(catatan) <> ''"
);
$stmt->execute([$pesertaId]);
if ((int) $stmt->fetchColumn() < 2) {
    throw new RuntimeException('Catatan revisi Putri harus menunggu penyelesaian.');
}
$stmt = $conn->prepare(
    'SELECT COUNT(DISTINCT penguji_sidang_id) FROM penilaian_skripsi_terkunci WHERE peserta_sidang_id = ?'
);
$stmt->execute([$pesertaId]);
if ((int) $stmt->fetchColumn() !== 4) {
    throw new RuntimeException('Penilaian Putri harus dikirim oleh tiga penguji dan pembimbing.');
}

$expected = round(($rekap['nilai_pembimbing'] + 2 * $rekap['nilai_penguji']['nrp']) / 3, 1);
if (abs($rekap['nilai_akhir'] - $expected) > 0.1) {
    throw new RuntimeException('Nilai akhir rekap Putri tidak sesuai nilai pembimbing dan penguji.');
}

$hendraId = (int) $conn->query("SELECT id FROM mahasiswa WHERE nim = '2507411008'")->fetchColumn();
$hendra = $rekapModel->getRekapSkripsiByMahasiswaId($hendraId);
if (!$hendra || $hendra['header']['hasil'] !== null || $hendra['header']['status_kehadiran'] !== 'belum_dikonfirmasi'
    || $rekapModel->getFinalizedRekapSkripsiByMahasiswaId($hendraId) !== null) {
    throw new RuntimeException('Sidang skripsi Hendra harus tetap belum dinilai.');
}

echo "Konsistensi data demo: OK\n";
