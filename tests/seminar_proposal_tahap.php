<?php

require_once __DIR__ . '/../models/BimbinganMahasiswaModel.php';
require_once __DIR__ . '/../models/PengajuanSeminarDosenModel.php';
require_once __DIR__ . '/../models/ManajemenSeminarModel.php';
require_once __DIR__ . '/../models/RevisiProposalDosenModel.php';
require_once __DIR__ . '/../models/PenilaianProposalModel.php';

class ProposalTestDatabase extends PDO
{
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $query = str_replace([' FOR UPDATE', 'NOW()'], ['', 'CURRENT_TIMESTAMP'], $query);
        $query = str_replace(
            ["CONCAT(ps.nama, ' (', ps.kode, ')')", "CONCAT(ps.kode, ' - ', UPPER(k.nama))", 'TIMESTAMP(seminar_lama.tanggal, seminar_lama.jam_selesai)', 'TIMESTAMP(s.tanggal, s.jam_selesai)', "TIME_FORMAT(s.jam_mulai, '%H:%i')", "TIME_FORMAT(s.jam_selesai, '%H:%i')"],
            ["(ps.nama || ' (' || ps.kode || ')')", "(ps.kode || ' - ' || UPPER(k.nama))", "(seminar_lama.tanggal || ' ' || seminar_lama.jam_selesai)", "(s.tanggal || ' ' || s.jam_selesai)", 'substr(s.jam_mulai, 1, 5)', 'substr(s.jam_selesai, 1, 5)'],
            $query
        );
        if (strpos($query, 'approval_berita_acara') !== false) {
            $query = preg_replace(
                '/ON DUPLICATE KEY UPDATE.*/s',
                'ON CONFLICT(sidang_id, peserta_sidang_id, dosen_id) DO UPDATE SET status = excluded.status, catatan = excluded.catatan, waktu_approval = excluded.waktu_approval',
                $query
            );
        }
        $query = preg_replace(
            '/ON DUPLICATE KEY UPDATE.*/s',
            'ON CONFLICT(mahasiswa_id, tahap) DO UPDATE SET dosen_id = excluded.dosen_id, status = excluded.status, catatan = excluded.catatan, waktu_keputusan = excluded.waktu_keputusan',
            $query
        );
        return parent::prepare($query, $options);
    }
}

function checkProposal($condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function renderProposalPage($dapatMengajukanUlang, $status, $reportLink = 'https://example.com/?file=laporan-proposal')
{
    $advisor = ['nama' => 'Pembimbing'];
    $completedCount = 3;
    $minimalBimbingan = 3;
    $persetujuan = ['status' => $status];
    ob_start();
    require __DIR__ . '/../views/mahasiswa/bimbinganProposal/index.php';
    return ob_get_clean();
}

if (!defined('BASE_URL')) {
    define('BASE_URL', '');
}

$conn = new ProposalTestDatabase('sqlite::memory:');
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
foreach ([
    'CREATE TABLE mahasiswa (id INTEGER PRIMARY KEY, nama TEXT, nim TEXT, program_studi_id INTEGER, kelas_id INTEGER, status_mahasiswa TEXT)',
    'CREATE TABLE program_studi (id INTEGER PRIMARY KEY, kode TEXT, nama TEXT)',
    'CREATE TABLE kelas (id INTEGER PRIMARY KEY, nama TEXT)',
    'CREATE TABLE dosen (id INTEGER PRIMARY KEY, nama TEXT, nip TEXT, kuota_bimbingan INTEGER)',
    'CREATE TABLE bimbingan_mahasiswa (id INTEGER PRIMARY KEY, mahasiswa_id INTEGER, dosen_id INTEGER, status TEXT)',
    'CREATE TABLE bimbingan (id INTEGER PRIMARY KEY, mahasiswa_id INTEGER, tahap TEXT)',
    'CREATE TABLE logbook_mahasiswa (id INTEGER PRIMARY KEY, bimbingan_id INTEGER, status TEXT, link_laporan TEXT)',
    'CREATE TABLE anggota_kelompok (id INTEGER PRIMARY KEY, mahasiswa_id INTEGER, kelompok_id INTEGER, status_konfirmasi TEXT)',
    'CREATE TABLE pembahasan (id INTEGER PRIMARY KEY, mahasiswa_id INTEGER, topik_id INTEGER, judul TEXT, sub_judul TEXT, abstrak TEXT, studi_kasus TEXT, updated_at TEXT)',
    'CREATE TABLE referensi_pembahasan (id INTEGER PRIMARY KEY, pembahasan_id INTEGER, referensi TEXT, link TEXT, jenis TEXT)',
    'CREATE TABLE topik (id INTEGER PRIMARY KEY, nama TEXT)',
    'CREATE TABLE pendaftaran (id INTEGER PRIMARY KEY, kelompok_id INTEGER, status TEXT)',
    'CREATE TABLE pendaftaran_pembahasan (pendaftaran_id INTEGER, mahasiswa_id INTEGER, pembahasan_id INTEGER)',
    'CREATE TABLE persetujuan_pembimbing (id INTEGER PRIMARY KEY, mahasiswa_id INTEGER, tahap TEXT, dosen_id INTEGER, status TEXT, catatan TEXT, waktu_keputusan TEXT, UNIQUE(mahasiswa_id, tahap))',
    'CREATE TABLE pendaftaran_sidang (id INTEGER PRIMARY KEY, pendaftaran_id INTEGER, mahasiswa_id INTEGER, jenis_sidang TEXT, percobaan_ke INTEGER, tanggal_pengajuan TEXT, status TEXT, catatan_admin TEXT, link_file TEXT)',
    'CREATE TABLE sidang (id INTEGER PRIMARY KEY, pendaftaran_sidang_id INTEGER, jenis_sidang TEXT, status TEXT, tanggal TEXT, jam_selesai TEXT, waktu_finalisasi TEXT, jam_mulai TEXT, lokasi TEXT)',
    'CREATE TABLE peserta_sidang (id INTEGER PRIMARY KEY, sidang_id INTEGER, mahasiswa_id INTEGER, hasil TEXT)',
    'CREATE TABLE penguji_sidang (id INTEGER PRIMARY KEY, sidang_id INTEGER, dosen_id INTEGER, peran_penguji TEXT)',
    'CREATE TABLE approval_berita_acara (sidang_id INTEGER, peserta_sidang_id INTEGER, dosen_id INTEGER, status TEXT, catatan TEXT, waktu_approval TEXT, UNIQUE(sidang_id, peserta_sidang_id, dosen_id))',
    'CREATE TABLE revisi (id INTEGER PRIMARY KEY, peserta_sidang_id INTEGER, catatan TEXT, status TEXT)',
] as $sql) {
    $conn->exec($sql);
}
$conn->exec("INSERT INTO program_studi VALUES (1, 'TI', 'Informatika')");
$conn->exec("INSERT INTO mahasiswa VALUES (1, 'Uji', '100', 1, NULL, 'aktif')");
$conn->exec("INSERT INTO dosen VALUES
    (1, 'Pembimbing', '1', 10),
    (2, 'Penguji Dua', '2', 10),
    (3, 'Penguji Tiga', '3', 10)");
$conn->exec("INSERT INTO bimbingan_mahasiswa VALUES (1, 1, 1, 'aktif')");
$conn->exec("INSERT INTO bimbingan VALUES (1, 1, 'proposal')");
$conn->exec("INSERT INTO logbook_mahasiswa VALUES
    (1, 1, 'disetujui', 'https://example.com/?file=laporan-1'),
    (2, 1, 'disetujui', 'https://example.com/?file=laporan-2'),
    (3, 1, 'disetujui', 'https://example.com/?file=laporan-3')");
$conn->exec("INSERT INTO pembahasan VALUES (1, 1, NULL, 'Judul', '', '', '', '2000-01-01')");
$conn->exec("INSERT INTO pendaftaran VALUES (1, NULL, 'diterima')");
$conn->exec("INSERT INTO pendaftaran_pembahasan VALUES (1, 1, 1)");

$student = new BimbinganMahasiswaModel();
$lecturer = new PengajuanSeminarDosenModel();
$committee = new ManajemenSeminarModel();
try {
    $student->submitPengajuanForMahasiswa(1, 'proposal', 3, 'http://127.0.0.1:9');
    throw new RuntimeException('Unreachable URL was accepted.');
} catch (RuntimeException $e) {
    checkProposal(strpos($e->getMessage(), 'tidak dapat diakses') !== false, $e->getMessage());
}
$student->submitPengajuanForMahasiswa(1, 'proposal', 3, 'https://example.com/?file=seminar');
$rows = $lecturer->getAll(1);
checkProposal(count($rows) === 1 && (int) $rows[0]['tahap'] === 1 && $rows[0]['status'] === 'menunggu', 'Pengajuan pertama harus menunggu pada tahap 1.');
checkProposal($lecturer->terima(1, 1), 'Pengajuan pertama harus dapat diterima.');
checkProposal($committee->countPengajuanSeminar() === 1, 'Pengajuan yang disetujui harus tersedia untuk komite.');

$conn->exec("UPDATE pendaftaran_sidang SET status = 'dijadwalkan', tanggal_pengajuan = '2002-01-01 09:00:00' WHERE percobaan_ke = 1");
$conn->exec("INSERT INTO sidang VALUES (1, 1, 'proposal', 'selesai', '2001-01-01', '12:00:00', '2001-01-01 12:00:00', '10:00:00', 'Ruang')");
$conn->exec("INSERT INTO peserta_sidang VALUES (1, 1, 1, 'tidak_lulus')");
$conn->exec("INSERT INTO revisi VALUES (1, 1, 'Perbaiki proposal', 'menunggu')");
checkProposal($student->getProposalCompletionStatus(1)['status_proposal'] === 'belum_lulus', 'Catatan untuk proposal ditolak bukan revisi yang menunggu penerimaan.');
$dapatUlang = $student->dapatMengajukanUlangProposal(1);
checkProposal($dapatUlang, 'Pendaftaran seminar yang ditolak harus dapat diajukan ulang meskipun tanggal pengajuannya lebih baru dari finalisasi.');
$page = renderProposalPage($dapatUlang, 'disetujui');
checkProposal((bool) preg_match('/<button\b[^>]*data-bs-target="#modalKonfirmasiAjukan"[^>]*>/s', $page), 'Tombol ajukan seminar harus aktif setelah proposal ditolak.');
$page = renderProposalPage(false, 'disetujui');
checkProposal(strpos($page, 'Sudah Disetujui') !== false && strpos($page, 'data-bs-target="#modalKonfirmasiAjukan"') === false, 'Pengajuan yang disetujui tanpa hasil gagal harus tetap terkunci.');
$page = renderProposalPage(true, 'menunggu');
checkProposal(strpos($page, 'Menunggu Persetujuan') !== false && strpos($page, 'data-bs-target="#modalKonfirmasiAjukan"') === false, 'Pengajuan ulang yang menunggu harus tetap terkunci.');
$student->submitPengajuanForMahasiswa(1, 'proposal', 3, 'https://example.com/?file=seminar');
$rows = $lecturer->getAll(1);
checkProposal(count($rows) === 2, 'Pengajuan ulang harus menjadi baris baru.');
checkProposal((int) $rows[0]['tahap'] === 2 && $rows[0]['status'] === 'menunggu', 'Tahap kedua harus menunggu persetujuan.');
checkProposal((int) $rows[1]['tahap'] === 1 && $rows[1]['status'] === 'disetujui', 'Riwayat tahap pertama harus tetap terlihat.');
checkProposal(!$student->dapatMengajukanUlangProposal(1), 'Pengajuan ulang tidak boleh diduplikasi.');
try {
    $student->submitPengajuanForMahasiswa(1, 'proposal', 3, 'https://example.com/?file=seminar');
    throw new RuntimeException('Pengajuan duplikat seharusnya ditolak.');
} catch (RuntimeException $exception) {
    checkProposal(strpos($exception->getMessage(), 'menunggu persetujuan') !== false, 'Pengajuan duplikat harus ditolak karena masih menunggu.');
}
checkProposal($lecturer->tolak(1, 'Lengkapi dokumen', 1), 'Pembimbing harus dapat menolak pengajuan tahap kedua.');
$student->submitPengajuanForMahasiswa(1, 'proposal', 3, 'https://example.com/?file=seminar');
checkProposal((int) $conn->query('SELECT COUNT(*) FROM pendaftaran_sidang')->fetchColumn() === 2, 'Penolakan pembimbing tidak boleh membuat tahap seminar baru.');
checkProposal($lecturer->terima(1, 1), 'Pembimbing harus dapat menerima pengajuan ulang.');
checkProposal(!$student->dapatMengajukanUlangProposal(1), 'Pengajuan yang baru disetujui tidak boleh diajukan ulang sebelum seminar.');
$conn->exec("INSERT INTO mahasiswa VALUES (2, 'Anggota', '101', 1, NULL, 'pengajuan_proposal')");
$conn->exec("INSERT INTO pendaftaran_pembahasan VALUES (1, 2, 1)");
$conn->exec("INSERT INTO pendaftaran_sidang VALUES (10, 1, 2, 'proposal', 1, '2000-01-01 09:00:00', 'diajukan', NULL, NULL)");
$conn->exec("INSERT INTO peserta_sidang VALUES (10, 1, 2, 'tidak_lulus')");
checkProposal($committee->countPengajuanSeminar() === 1, 'Hanya pengajuan tahap kedua yang boleh dijadwalkan.');
$applications = $committee->getAllPengajuanSeminar();
checkProposal(count($applications) === 1 && (int) $applications[0]['tahap'] === 2, 'Komite harus melihat pengajuan tahap kedua.');

$conn->exec("UPDATE pendaftaran_sidang SET status = 'dijadwalkan', tanggal_pengajuan = '2002-01-01 09:00:00' WHERE percobaan_ke = 2");
$conn->exec("INSERT INTO sidang VALUES (2, 2, 'proposal', 'dijadwalkan', '2003-01-01', '12:00:00', NULL, '10:00:00', 'Ruang')");
$conn->exec("INSERT INTO peserta_sidang VALUES (2, 2, 1, NULL)");
$conn->exec("INSERT INTO penguji_sidang VALUES
    (2, 2, 1, 'ketua_penguji'),
    (3, 2, 2, 'anggota_1'),
    (4, 2, 3, 'anggota_2')");
$schedules = $committee->getAllSeminar();
checkProposal(count($schedules) === 1 && (int) $schedules[0]['tahap'] === 2, 'Jadwal baru harus menampilkan tahap kedua.');
$conn->exec("INSERT INTO mahasiswa VALUES (3, 'Peserta Lain', '102', 1, NULL, 'pengajuan_proposal')");
$conn->exec("INSERT INTO pendaftaran_sidang VALUES (11, 1, 3, 'proposal', 1, '2002-01-01 09:00:00', 'diajukan', NULL, NULL)");
$conn->exec("INSERT INTO peserta_sidang VALUES (11, 2, 3, NULL)");
$schedules = $committee->getAllSeminar();
checkProposal($schedules[0]['tahap'] === 'Uji: 2, Peserta Lain: 1', 'Tahap jadwal kelompok harus menampilkan tahap masing-masing mahasiswa.');
$conn->exec("UPDATE sidang SET status = 'selesai', waktu_finalisasi = '2003-01-01 12:00:00' WHERE id = 2");
$conn->exec("UPDATE peserta_sidang SET hasil = 'tidak_lulus' WHERE id = 2");
$approval = new PenilaianProposalModel();
checkProposal($approval->approveBeritaAcara(2, 2, 1), 'Penguji 1 harus dapat menyetujui berita acara.');
checkProposal($approval->approveBeritaAcara(2, 2, 2), 'Penguji 2 harus dapat menyetujui berita acara.');
checkProposal($approval->approveBeritaAcara(2, 2, 3), 'Penguji 3 harus dapat menyetujui berita acara.');
checkProposal((int) $conn->query("SELECT COUNT(*) FROM approval_berita_acara WHERE sidang_id = 2 AND peserta_sidang_id = 2 AND status = 'disetujui'")->fetchColumn() === 3, 'Ketiga approval berita acara harus tersimpan.');
$student->submitPengajuanForMahasiswa(1, 'proposal', 3, 'https://example.com/?file=seminar');
checkProposal((int) $conn->query('SELECT MAX(percobaan_ke) FROM pendaftaran_sidang')->fetchColumn() === 3, 'Kegagalan berikutnya harus membuat tahap ketiga.');

class RevisiDitolakTest extends RevisiProposalDosenModel
{
    public function getByIdPenguji($pesertaSidangId, $dosenId = null)
    {
        return ['hasil' => 'tidak_lulus', 'can_accept' => 1, 'status_revisi' => 'ditolak'];
    }
}
try {
    (new RevisiDitolakTest())->terimaRevisiPenguji(1, 1);
    throw new RuntimeException('Ketua penguji tidak boleh menyetujui revisi proposal.');
} catch (RuntimeException $e) {
    checkProposal(strpos($e->getMessage(), 'dosen pembimbing') !== false, $e->getMessage());
}
echo "Pengujian tahap seminar proposal berhasil.\n";
