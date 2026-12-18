<?php

require __DIR__ . '/seminar_proposal_tahap.php';
require_once __DIR__ . '/../models/PengajuanSkripsiDosenModel.php';
require_once __DIR__ . '/../models/PengajuanSidangModel.php';
require_once __DIR__ . '/../models/SidangModel.php';
require_once __DIR__ . '/../models/RevisiSkripsiDosenModel.php';

function renderSkripsiUlang($boleh, $pesan = null, $reportLink = 'https://example.com/?file=laporan-skripsi')
{
    $advisor = ['nama' => 'Pembimbing'];
    $completedCount = 10;
    $persetujuan = ['status' => 'disetujui'];
    $dapatMengajukanUlang = $boleh;
    $pesanUlangSkripsi = $pesan;
    ob_start();
    require __DIR__ . '/../views/mahasiswa/bimbinganSkripsi/index.php';
    return ob_get_clean();
}

$conn->sqliteCreateFunction('CURDATE', static fn() => date('Y-m-d'));
$conn->sqliteCreateFunction('fn_tanggal_layak_skripsi', static fn($id) => '2000-01-01');
$conn->sqliteCreateFunction('CONCAT', static fn(...$parts) => implode('', $parts), -1);
$conn->sqliteCreateFunction('TIMESTAMP', static fn($date, $time) => $date . ' ' . $time, 2);
$conn->exec("CREATE TABLE periode_akademik (id INTEGER PRIMARY KEY, tahun_ajaran TEXT, tanggal_mulai TEXT, tanggal_selesai TEXT, status TEXT)");
$conn->exec("ALTER TABLE sidang ADD COLUMN periode_akademik_id INTEGER");
$conn->exec("ALTER TABLE sidang ADD COLUMN kelompok_id INTEGER");
$conn->exec("ALTER TABLE sidang ADD COLUMN mahasiswa_id INTEGER");
$conn->exec("ALTER TABLE sidang ADD COLUMN versi_kriteria_id INTEGER");
$conn->exec("ALTER TABLE peserta_sidang ADD COLUMN nilai_akhir REAL");
$conn->exec("ALTER TABLE peserta_sidang ADD COLUMN kelompok_id INTEGER");
$conn->exec("CREATE TABLE versi_kriteria (id INTEGER PRIMARY KEY, periode_akademik_id INTEGER, jenis_sidang TEXT, status TEXT)");
$conn->exec("CREATE TABLE ruangan (id INTEGER PRIMARY KEY, status TEXT)");
$conn->exec("INSERT INTO versi_kriteria VALUES (1, 1, 'skripsi', 'aktif')");
$conn->exec("INSERT INTO ruangan VALUES (1, 'aktif')");
$conn->exec("INSERT INTO periode_akademik VALUES (1, 'lama', date('now', '-1 year'), date('now', '+1 year'), 'aktif')");
$conn->exec("INSERT INTO mahasiswa VALUES (4, 'Uji Skripsi', '104', 1, NULL, 'aktif')");
$conn->exec("INSERT INTO bimbingan_mahasiswa VALUES (4, 4, 1, 'aktif')");
$conn->exec("INSERT INTO bimbingan VALUES (4, 4, 'skripsi')");
for ($i = 20; $i < 30; $i++) {
    $conn->exec("INSERT INTO logbook_mahasiswa VALUES ($i, 4, 'disetujui', 'https://example.com/?file=laporan-$i')");
}
$conn->exec("INSERT INTO pendaftaran_pembahasan VALUES (1, 4, 1)");
$conn->exec("INSERT INTO sidang (id, pendaftaran_sidang_id, jenis_sidang, status, tanggal, jam_selesai, waktu_finalisasi) VALUES (20, 1, 'proposal', 'selesai', '2000-01-01', '12:00:00', '2000-01-01 12:00:00')");
$conn->exec("INSERT INTO peserta_sidang (id, sidang_id, mahasiswa_id, hasil) VALUES (20, 20, 4, 'lulus')");

$student = new BimbinganMahasiswaModel();
$lecturer = new PengajuanSkripsiDosenModel();
$committee = new PengajuanSidangModel();
$scheduler = new SidangModel();
$student->submitPengajuanForMahasiswa(4, 'skripsi', 10, 'https://example.com/?file=sidang');
$rows = $lecturer->getAll(1, 'Uji Skripsi');
checkProposal(count($rows) === 1 && (int) $rows[0]['tahap'] === 1, 'Pengajuan pertama harus menjadi tahap 1.');
checkProposal($lecturer->terima(4, 1), 'Pembimbing harus dapat menerima tahap pertama.');
$firstId = (int) $conn->query("SELECT id FROM pendaftaran_sidang WHERE mahasiswa_id = 4 AND jenis_sidang = 'skripsi'")->fetchColumn();
$conn->exec("INSERT INTO sidang (id, pendaftaran_sidang_id, jenis_sidang, status, tanggal, jam_selesai, waktu_finalisasi, periode_akademik_id) VALUES (21, $firstId, 'skripsi', 'selesai', date('now'), '12:00:00', datetime('now', '-1 minute'), 1)");
$conn->exec("INSERT INTO peserta_sidang (id, sidang_id, mahasiswa_id, hasil, nilai_akhir) VALUES (21, 21, 4, 'tidak_lulus', 50)");
$conn->exec("INSERT INTO revisi VALUES (21, 21, 'Catatan', 'menunggu')");
$conn->exec("INSERT INTO penguji_sidang VALUES (21, 21, 1, 'ketua_penguji')");
$conn->exec("INSERT INTO mahasiswa VALUES (5, 'Anggota Skripsi', '105', 1, NULL, 'pengajuan_skripsi')");
$conn->exec("INSERT INTO pendaftaran_pembahasan VALUES (1, 5, 1)");
$conn->exec("INSERT INTO pendaftaran_sidang VALUES (100, 1, 5, 'skripsi', 1, datetime('now', '-2 minutes'), 'diajukan', NULL, NULL)");
$conn->exec("INSERT INTO peserta_sidang (id, sidang_id, mahasiswa_id, hasil) VALUES (30, 21, 5, 'tidak_lulus')");
checkProposal($committee->countAll('Anggota Skripsi') === 0, 'Pengajuan lama anggota sidang kelompok tidak boleh dijadwalkan kembali.');
checkProposal(!(new RevisiSkripsiDosenModel())->terimaRevisiPenguji(21, 1), 'Revisi hasil tidak lulus tidak boleh diterima.');
checkProposal($student->informasiUlangSkripsi(4)['boleh'], 'Hasil gagal tidak menunggu revisi.');
checkProposal(strpos(renderSkripsiUlang(true), 'data-bs-target="#modalKonfirmasiAjukan"') !== false, 'Tombol ajukan sidang harus aktif setelah gagal.');
$student->submitPengajuanForMahasiswa(4, 'skripsi', 10, 'https://example.com/?file=sidang');
$rows = $lecturer->getAll(1, 'Uji Skripsi');
checkProposal(count($rows) === 2 && (int) $rows[0]['tahap'] === 2 && (int) $rows[1]['tahap'] === 1, 'Tahap kedua harus menjadi baris baru.');
checkProposal(!$student->informasiUlangSkripsi(4)['boleh'], 'Pengajuan yang masih aktif tidak boleh diduplikasi.');
checkProposal($lecturer->tolak(4, 'Lengkapi', 1), 'Pembimbing dapat menolak tahap kedua.');
$student->submitPengajuanForMahasiswa(4, 'skripsi', 10, 'https://example.com/?file=sidang');
checkProposal((int) $conn->query("SELECT COUNT(*) FROM pendaftaran_sidang WHERE mahasiswa_id = 4 AND jenis_sidang = 'skripsi'")->fetchColumn() === 2, 'Penolakan pembimbing tidak menambah tahap.');
checkProposal($lecturer->terima(4, 1), 'Pembimbing dapat menerima pengajuan kembali.');
$applications = $committee->getAll('Uji Skripsi');
checkProposal(count($applications) === 1 && (int) $applications[0]['tahap'] === 2, 'Komite harus melihat pengajuan tahap kedua.');
$assertEligible = new ReflectionMethod(SidangModel::class, 'assertKesempatanSidang');
$assertEligible->invoke($scheduler, [4], 1);

$secondId = (int) $conn->query("SELECT MAX(id) FROM pendaftaran_sidang WHERE mahasiswa_id = 4 AND jenis_sidang = 'skripsi'")->fetchColumn();
$jadwal = $scheduler->create([
    'mahasiswa_ids' => [4],
    'penguji1' => 2, 'penguji2' => 3, 'penguji3' => 4,
    'tanggal' => date('Y-m-d', strtotime('+1 day')),
    'jam_mulai' => '10:00:00', 'jam_selesai' => '12:00:00', 'lokasi' => 1,
]);
checkProposal((int) $jadwal['pendaftaran_sidang_id'] === $secondId && (int) $jadwal['id'] !== 21, 'Komite harus membuat jadwal baru untuk pengajuan kedua.');
$conn->exec("UPDATE sidang SET status = 'terjadwal' WHERE id = " . (int) $jadwal['id']);
$participants = new ReflectionMethod(SidangModel::class, 'getParticipantsBySidangIds');
$scheduledParticipants = $participants->invoke($scheduler, [(int) $jadwal['id']]);
checkProposal($scheduledParticipants[(int) $jadwal['id']][0]['tahap'] === 2, 'Jadwal baru harus menampilkan tahap kedua.');
$conn->exec("UPDATE sidang SET status = 'selesai', tanggal = date('now'), waktu_finalisasi = datetime('now', '-1 minute') WHERE id = " . (int) $jadwal['id']);
$conn->exec("UPDATE peserta_sidang SET hasil = 'tidak_lulus' WHERE sidang_id = " . (int) $jadwal['id']);
$conn->exec("INSERT INTO periode_akademik VALUES (3, 'lama', date('now', '-1 year'), date('now', '-1 day'), 'selesai')");
$conn->exec("UPDATE sidang SET periode_akademik_id = 3 WHERE id = " . (int) $jadwal['id']);
$status = $student->informasiUlangSkripsi(4);
checkProposal(!$status['boleh'] && strpos($status['pesan'], 'tahun akademik berikutnya') !== false, 'Dua kegagalan harus dikunci sampai tahun berikutnya.');
checkProposal(strpos(renderSkripsiUlang(false, $status['pesan']), 'data-bs-target="#modalKonfirmasiAjukan"') === false, 'Tombol harus terkunci setelah dua kegagalan.');
try {
    $student->submitPengajuanForMahasiswa(4, 'skripsi', 10, 'https://example.com/?file=sidang');
    throw new RuntimeException('Pengajuan ketiga seharusnya ditolak.');
} catch (RuntimeException $exception) {
    checkProposal(strpos($exception->getMessage(), 'tahun akademik berikutnya') !== false, 'Server harus menolak pengajuan ketiga.');
}
try {
    $assertEligible->invoke($scheduler, [4], 1);
    throw new RuntimeException('Sidang ketiga seharusnya ditolak.');
} catch (RuntimeException $exception) {
    checkProposal(strpos($exception->getMessage(), 'dua kesempatan') !== false, 'Penjadwalan harus menolak sidang ketiga.');
}

$conn->exec("UPDATE periode_akademik SET tanggal_selesai = date('now', '-1 day') WHERE id = 1");
$conn->exec("INSERT INTO periode_akademik VALUES (2, 'baru', date('now'), date('now', '+1 year'), 'aktif')");
$conn->exec("UPDATE pendaftaran_sidang SET tanggal_pengajuan = datetime('now', '-1 day') WHERE mahasiswa_id = 4 AND jenis_sidang = 'skripsi'");
checkProposal($student->informasiUlangSkripsi(4)['boleh'], 'Tahun akademik baru harus membuka kesempatan lagi.');
$student->submitPengajuanForMahasiswa(4, 'skripsi', 10, 'https://example.com/?file=sidang');
$rows = $lecturer->getAll(1, 'Uji Skripsi');
checkProposal(count($rows) === 3 && (int) $rows[0]['tahap'] === 1, 'Tahun baru harus kembali ke tahap 1 dan mempertahankan riwayat.');

$conn->exec("INSERT INTO mahasiswa VALUES (6, 'Lintas Tahun', '106', 1, NULL, 'pengajuan_skripsi')");
$conn->exec("INSERT INTO bimbingan_mahasiswa VALUES (6, 6, 1, 'aktif')");
$conn->exec("INSERT INTO pendaftaran_pembahasan VALUES (1, 6, 1)");
$conn->exec("INSERT INTO pendaftaran_sidang VALUES (200, 1, 6, 'skripsi', 1, datetime('now', '-3 days'), 'dijadwalkan', NULL, NULL)");
$conn->exec("INSERT INTO sidang (id, pendaftaran_sidang_id, jenis_sidang, status, tanggal, jam_selesai, waktu_finalisasi, periode_akademik_id) VALUES (30, 200, 'skripsi', 'selesai', date('now', '-2 days'), '12:00:00', datetime('now', '-2 days', '-1 hour'), 1)");
$conn->exec("INSERT INTO peserta_sidang (id, sidang_id, mahasiswa_id, hasil) VALUES (40, 30, 6, 'tidak_lulus')");
$conn->exec("INSERT INTO pendaftaran_sidang VALUES (201, 1, 6, 'skripsi', 2, datetime('now', '-2 days'), 'diajukan', NULL, NULL)");
$carried = $committee->getAll('Lintas Tahun');
checkProposal(count($carried) === 1 && (int) $carried[0]['tahap'] === 1, 'Pengajuan yang terbawa ke tahun baru harus menjadi tahap 1.');
$assertEligible->invoke($scheduler, [6], 2);
$conn->exec("INSERT INTO versi_kriteria VALUES (2, 2, 'skripsi', 'aktif')");
$carriedSchedule = $scheduler->create([
    'mahasiswa_ids' => [6], 'penguji1' => 2, 'penguji2' => 3, 'penguji3' => 4,
    'tanggal' => date('Y-m-d', strtotime('+1 day')),
    'jam_mulai' => '10:00:00', 'jam_selesai' => '12:00:00', 'lokasi' => 1,
]);
$conn->exec("UPDATE sidang SET status = 'terjadwal' WHERE id = " . (int) $carriedSchedule['id']);
$carriedParticipants = $participants->invoke($scheduler, [(int) $carriedSchedule['id']]);
checkProposal($carriedParticipants[(int) $carriedSchedule['id']][0]['tahap'] === 1, 'Jadwal lintas tahun harus tetap tahap 1.');
echo "Pengujian alur sidang skripsi berhasil.\n";
