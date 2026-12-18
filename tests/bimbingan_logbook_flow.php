<?php

require_once __DIR__ . '/../models/BimbinganMahasiswaModel.php';

class BimbinganLogbookTestDatabase extends PDO
{
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $query = str_replace([' FOR UPDATE', 'NOW()'], ['', 'CURRENT_TIMESTAMP'], $query);
        $query = str_replace(
            ["TIME_FORMAT(j.jam_mulai, '%H:%i')", "TIME_FORMAT(j.jam_selesai, '%H:%i')"],
            ['substr(j.jam_mulai, 1, 5)', 'substr(j.jam_selesai, 1, 5)'],
            $query
        );
        return parent::prepare($query, $options);
    }
}

function checkLogbookFlow($condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$conn = new BimbinganLogbookTestDatabase('sqlite::memory:');
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

foreach([
    'CREATE TABLE akun (id INTEGER PRIMARY KEY, email TEXT)',
    'CREATE TABLE dosen (id INTEGER PRIMARY KEY, akun_id INTEGER, nama TEXT, nip TEXT)',
    'CREATE TABLE bimbingan_mahasiswa (id INTEGER PRIMARY KEY, mahasiswa_id INTEGER, dosen_id INTEGER, status TEXT)',
    'CREATE TABLE jadwal_bimbingan (id INTEGER PRIMARY KEY, dosen_id INTEGER, tanggal TEXT, jam_mulai TEXT, jam_selesai TEXT, tempat TEXT, kuota_bimbingan INTEGER, status TEXT)',
    'CREATE TABLE bimbingan (id INTEGER PRIMARY KEY, jadwal_bimbingan_id INTEGER, mahasiswa_id INTEGER, tahap TEXT, status TEXT)',
    'CREATE TABLE logbook_mahasiswa (id INTEGER PRIMARY KEY, bimbingan_id INTEGER, materi_pembahasan TEXT, capaian TEXT, bukti_foto BLOB, bukti_foto_mime TEXT, bukti_foto_nama TEXT, link_laporan TEXT, status TEXT)',
] as $sql) {
    $conn->exec($sql);
}

$conn->exec("INSERT INTO akun VALUES (1, 'dosen@example.test')");
$conn->exec("INSERT INTO dosen VALUES (1, 1, 'Dosen Pembimbing', '123')");
$conn->exec("INSERT INTO bimbingan_mahasiswa VALUES (1, 1, 1, 'aktif')");
$conn->exec("INSERT INTO jadwal_bimbingan VALUES (1, 1, '2027-01-08', '09:00', '10:00', 'Ruang', 1, 'tersedia')");
$conn->exec("INSERT INTO bimbingan VALUES (1, 1, 1, 'proposal', 'menunggu')");

$model = new BimbinganMahasiswaModel();

try {
    $model->createLogbookForMahasiswa(
        1,
        'proposal',
        '2027-01-08',
        'Materi',
        'Capaian',
        null,
        null,
        null,
        null,
        'https://example.com'
    );
    throw new RuntimeException('Logbook di luar jadwal terdaftar masih diterima.');
} catch (RuntimeException $e) {
    checkLogbookFlow(
        strpos($e->getMessage(), 'Pilih sesi bimbingan') !== false,
        $e->getMessage()
    );
}

checkLogbookFlow(
    (int) $conn->query('SELECT COUNT(*) FROM logbook_mahasiswa')->fetchColumn() === 0,
    'Logbook di luar jadwal tidak boleh dibuat.'
);

$logbookId = $model->createLogbookForMahasiswa(
    1,
    'proposal',
    '2027-01-08',
    'Materi',
    'Capaian',
    1,
    null,
    null,
    null,
    'https://example.com'
);
checkLogbookFlow($logbookId > 0, 'Logbook sesi terjadwal harus dapat dibuat.');

try {
    $model->createLogbookForMahasiswa(
        1,
        'proposal',
        '2027-01-08',
        'Materi ulang',
        'Capaian ulang',
        1,
        null,
        null,
        null,
        'https://example.com'
    );
    throw new RuntimeException('Logbook sesi yang sama dibuat lebih dari satu kali.');
} catch (RuntimeException $e) {
    checkLogbookFlow(
        strpos($e->getMessage(), 'logbook sudah pernah') !== false,
        $e->getMessage()
    );
}

echo "Alur logbook bimbingan berhasil.\n";
