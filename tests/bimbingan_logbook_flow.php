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
    'CREATE TABLE mahasiswa (id INTEGER PRIMARY KEY)',
    'CREATE TABLE akun (id INTEGER PRIMARY KEY, email TEXT)',
    'CREATE TABLE dosen (id INTEGER PRIMARY KEY, akun_id INTEGER, nama TEXT, nip TEXT)',
    'CREATE TABLE bimbingan_mahasiswa (id INTEGER PRIMARY KEY, mahasiswa_id INTEGER, dosen_id INTEGER, status TEXT)',
    'CREATE TABLE jadwal_bimbingan (id INTEGER PRIMARY KEY, dosen_id INTEGER, tanggal TEXT, jam_mulai TEXT, jam_selesai TEXT, tempat TEXT, mode_bimbingan TEXT, kuota_bimbingan INTEGER, status TEXT)',
    "CREATE TABLE bimbingan (id INTEGER PRIMARY KEY, jadwal_bimbingan_id INTEGER, dosen_id INTEGER, tanggal_bimbingan TEXT, mahasiswa_id INTEGER, tahap TEXT, status TEXT DEFAULT 'menunggu')",
    'CREATE TABLE logbook_mahasiswa (id INTEGER PRIMARY KEY, bimbingan_id INTEGER, materi_pembahasan TEXT, capaian TEXT, bukti_foto BLOB, bukti_foto_mime TEXT, bukti_foto_nama TEXT, link_laporan TEXT, status TEXT, catatan_dosen TEXT, waktu_pembuatan TEXT DEFAULT CURRENT_TIMESTAMP, waktu_verifikasi TEXT)',
] as $sql) {
    $conn->exec($sql);
}

$conn->exec('INSERT INTO mahasiswa VALUES (1)');
$conn->exec("INSERT INTO akun VALUES (1, 'dosen@example.test')");
$conn->exec("INSERT INTO dosen VALUES (1, 1, 'Dosen Pembimbing', '123')");
$conn->exec("INSERT INTO bimbingan_mahasiswa VALUES (1, 1, 1, 'aktif')");
$conn->exec("INSERT INTO jadwal_bimbingan
    (id, dosen_id, tanggal, jam_mulai, jam_selesai, tempat, mode_bimbingan, kuota_bimbingan, status)
    VALUES (1, 1, '2027-01-08', '09:00', '10:00', 'Ruang', 'offline', 1, 'tersedia')");
$conn->exec("INSERT INTO bimbingan
    (id, jadwal_bimbingan_id, mahasiswa_id, tahap, status)
    VALUES (1, 1, 1, 'proposal', 'menunggu')");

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
        null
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
    null
);
checkLogbookFlow($logbookId > 0, 'Logbook sesi terjadwal harus dapat dibuat.');

$manualDate = date('Y-m-d');
$manualLogbookId = $model->createManualLogbookForMahasiswa(
    1,
    'proposal',
    $manualDate,
    'Materi mandiri',
    'Target mandiri',
    'ZmFrZS1pbWFnZQ==',
    'image/png',
    'bukti.png'
);
checkLogbookFlow($manualLogbookId > 0, 'Logbook di luar jadwal harus dapat dibuat.');
checkLogbookFlow(
    (int) $conn->query(
        'SELECT COUNT(*) FROM bimbingan
          WHERE id = (SELECT bimbingan_id FROM logbook_mahasiswa WHERE id = ' . $manualLogbookId . ')
            AND jadwal_bimbingan_id IS NULL
            AND dosen_id = 1
            AND tanggal_bimbingan = ' . $conn->quote($manualDate)
    )->fetchColumn() === 1,
    'Logbook mandiri harus tersimpan dengan dosen dan tanggal aktual tanpa jadwal.'
);

$manualSessions = $model->getLogbooksForMahasiswa(1, 'proposal');
$manualSession = array_values(array_filter(
    $manualSessions,
    static function ($session) use ($manualLogbookId) {
        return $session['logbook_id'] === $manualLogbookId;
    }
))[0] ?? null;
checkLogbookFlow(
    $manualSession !== null
    && $manualSession['is_manual'] === true
    && $manualSession['status_raw'] === 'menunggu'
    && $manualSession['waktu'] === 'Di luar jadwal',
    'Logbook mandiri harus tampil sebagai menunggu review dan ditandai di luar jadwal.'
);
checkLogbookFlow(
    $model->countCompletedSessionsForMahasiswa(1, 'proposal') === 0,
    'Logbook mandiri yang belum disetujui tidak boleh dihitung.'
);

$conn->exec("UPDATE logbook_mahasiswa SET status = 'disetujui' WHERE id = " . $manualLogbookId);
$conn->exec("UPDATE bimbingan SET status = 'selesai' WHERE jadwal_bimbingan_id IS NULL");
checkLogbookFlow(
    $model->countCompletedSessionsForMahasiswa(1, 'proposal') === 1,
    'Logbook mandiri yang disetujui harus dihitung sebagai bimbingan selesai.'
);

$conn->exec("UPDATE bimbingan_mahasiswa SET status = 'nonaktif' WHERE mahasiswa_id = 1");
try {
    $model->createManualLogbookForMahasiswa(
        1,
        'proposal',
        $manualDate,
        'Materi tidak sah',
        'Target tidak sah',
        null,
        null,
        null
    );
    throw new RuntimeException('Logbook mandiri tanpa pembimbing aktif masih diterima.');
} catch (RuntimeException $e) {
    checkLogbookFlow(
        strpos($e->getMessage(), 'Dosen pembimbing aktif belum ditetapkan') !== false,
        $e->getMessage()
    );
}
$conn->exec("UPDATE bimbingan_mahasiswa SET status = 'aktif' WHERE mahasiswa_id = 1");

try {
    $model->createManualLogbookForMahasiswa(
        1,
        'proposal',
        date('Y-m-d', strtotime('+1 day')),
        'Materi masa depan',
        'Target masa depan',
        null,
        null,
        null
    );
    throw new RuntimeException('Logbook mandiri dengan tanggal masa depan masih diterima.');
} catch (InvalidArgumentException $e) {
    checkLogbookFlow(
        strpos($e->getMessage(), 'Tanggal bimbingan tidak valid') !== false,
        $e->getMessage()
    );
}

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
        null
    );
    throw new RuntimeException('Logbook sesi yang sama dibuat lebih dari satu kali.');
} catch (RuntimeException $e) {
    checkLogbookFlow(
        strpos($e->getMessage(), 'logbook sudah pernah') !== false,
        $e->getMessage()
    );
}

echo "Alur logbook bimbingan berhasil.\n";
