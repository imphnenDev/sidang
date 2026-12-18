<?php

if (getenv('SIDANG_FLOW_TEST') !== '1') {
    fwrite(STDERR, "Set SIDANG_FLOW_TEST=1 to run this test in a new temporary database.\n");
    exit(1);
}
if (is_file(__DIR__ . '/../config/database.local.php')) {
    throw new RuntimeException('HTTP test requires DB_* environment variables instead of database.local.php.');
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/PengajuanMateriModel.php';

function checkHttp($condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function requestHttp($curl, string $url, string $method, array $data = []): array
{
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_POSTFIELDS => $method === 'POST' ? http_build_query($data) : null,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 10,
    ]);
    $response = curl_exec($curl);
    if ($response === false) {
        throw new RuntimeException('HTTP request failed: ' . curl_error($curl));
    }
    return ['status' => curl_getinfo($curl, CURLINFO_RESPONSE_CODE), 'response' => $response];
}

$sourceDb = (string) $conn->query('SELECT DATABASE()')->fetchColumn();
checkHttp((bool) preg_match('/^[a-zA-Z0-9_]+$/', $sourceDb), 'Invalid source database name.');
$testDb = 'sidang_http_test_' . bin2hex(random_bytes(6));
$sessionDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sidang-http-' . bin2hex(random_bytes(6));
$created = false;
$server = null;
$pipes = [];
$curl = null;

try {
    $conn->exec("CREATE DATABASE `{$testDb}`");
    $created = true;
    foreach ([
        'akun', 'role', 'akun_role', 'akses', 'role_akses', 'dosen', 'mahasiswa', 'program_studi',
        'kelas', 'periode_akademik', 'jadwal_kegiatan', 'pengaturan_sistem', 'log_aktivitas',
        'topik', 'topik_dosen', 'pembahasan', 'referensi_pembahasan', 'kelompok', 'anggota_kelompok',
        'pendaftaran', 'pendaftaran_pembahasan', 'pilihan_dosen', 'bimbingan_mahasiswa',
    ] as $table) {
        $conn->exec("CREATE TABLE `{$testDb}`.`{$table}` LIKE `{$sourceDb}`.`{$table}`");
    }
    $conn->exec("USE `{$testDb}`");
    $conn->exec("INSERT INTO program_studi (id, jurusan_id, kode, nama) VALUES (1, 1, 'TI', 'Teknik Informatika')");
    $conn->exec("INSERT INTO periode_akademik (id, tahun_ajaran, semester, tanggal_mulai, tanggal_selesai, status)
                 VALUES (1, '2026/2027', 'ganjil', '2026-01-01', '2027-01-01', 'aktif')");
    $password = password_hash('Test-password-123!', PASSWORD_DEFAULT);
    $stmtAccount = $conn->prepare(
        'INSERT INTO akun (id, username, email, password, tipe_profil, status) VALUES (?, ?, ?, ?, ?, ?)'
    );
    for ($id = 1; $id <= 4; $id++) {
        $stmtAccount->execute([$id, 'm' . $id, 'm' . $id . '@example.test', $password, 'mahasiswa', 'aktif']);
        $conn->prepare(
            "INSERT INTO mahasiswa (id, akun_id, nim, nama, program_studi_id, status_mahasiswa)
             VALUES (?, ?, ?, ?, 1, 'aktif')"
        )->execute([$id, $id, '1000' . $id, 'Mahasiswa ' . $id]);
    }
    for ($id = 1; $id <= 3; $id++) {
        $accountId = $id + 10;
        $stmtAccount->execute([$accountId, 'd' . $id, 'd' . $id . '@example.test', $password, 'dosen', 'aktif']);
        $conn->prepare('INSERT INTO dosen (id, akun_id, nip, nama) VALUES (?, ?, ?, ?)')
            ->execute([$id, $accountId, '1000000' . $id, 'Dosen ' . $id]);
    }
    $conn->exec("INSERT INTO role (id, nama, deskripsi, status) VALUES (1, 'mahasiswa', 'Mahasiswa', 'aktif')");
    $conn->exec("INSERT INTO akses (id, module, permission) VALUES
        (1, 'mahasiswa/pengajuan-materi', 'view'), (2, 'mahasiswa/pengajuan-materi', 'update')");
    $conn->exec('INSERT INTO role_akses (id, role_id, akses_id) VALUES (1, 1, 1), (2, 1, 2)');
    $conn->exec("INSERT INTO pengaturan_sistem (kunci, nilai) VALUES ('validasi_jadwal_kegiatan', '0')");

    $student = new PengajuanMateriModel();
    $data = [
        'dosen_ids' => [1, 2, 3], 'anggota_ids' => [2], 'topik_usulan' => 'Topik HTTP',
        'judul' => 'Judul Pengaju', 'abstrak' => 'Abstrak',
        'referensi_nasional' => [], 'referensi_internasional' => [],
    ];
    $acceptedInvitation = $student->submitPengajuan(1, $data)[0];
    $data['anggota_ids'] = [4];
    $rejectedInvitation = $student->submitPengajuan(3, $data)[0];

    checkHttp(mkdir($sessionDir, 0700), 'Could not create temporary session directory.');
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    checkHttp($socket !== false, 'Could not reserve a local port: ' . $error);
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    $base = 'http://' . $address;
    $env = getenv();
    $env['DB_NAME'] = $testDb;
    $server = proc_open(
        [PHP_BINARY, '-d', 'session.save_path=' . $sessionDir, '-S', $address, 'index.php'],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        dirname(__DIR__),
        $env
    );
    checkHttp(is_resource($server), 'Could not start HTTP test server.');
    fclose($pipes[0]);
    $ready = false;
    for ($attempt = 0; $attempt < 50; $attempt++) {
        $probe = @fsockopen('127.0.0.1', (int) substr(strrchr($address, ':'), 1), $errno, $error, 0.1);
        if ($probe !== false) {
            fclose($probe);
            $ready = true;
            break;
        }
        usleep(100000);
    }
    checkHttp($ready, 'HTTP test server did not start.');

    $curl = curl_init();
    curl_setopt($curl, CURLOPT_COOKIEFILE, '');
    $route = $base . '/mahasiswa/pengajuan-materi/respon-undangan';
    checkHttp(requestHttp($curl, $route, 'POST', ['aksi' => 'terima'])['status'] === 401, 'Anonymous POST must reach authentication.');
    checkHttp(requestHttp($curl, $route, 'GET')['status'] === 302, 'Anonymous GET must redirect to login.');
    checkHttp(requestHttp($curl, $route, 'PUT')['status'] === 405, 'PUT must remain disallowed.');
    checkHttp(requestHttp($curl, $base . '/mahasiswa/pengajuan-materi', 'POST')['status'] === 405, 'Unrelated POST must remain disallowed.');

    $login = requestHttp($curl, $base . '/auth/login', 'POST', ['identifier' => '10002', 'password' => 'Test-password-123!']);
    checkHttp($login['status'] === 302, 'Invited member login failed.');
    $legacyUrl = $route . '?id=' . $acceptedInvitation['anggota_kelompok_id'] . '&aksi=tolak&sig=old-token';
    checkHttp(requestHttp($curl, $legacyUrl, 'GET')['status'] === 302, 'Legacy GET must redirect to the application.');
    checkHttp(count($student->getPendingInvitations(2)) === 1, 'GET must not respond to an invitation.');
    $response = requestHttp($curl, $route, 'POST', [
        'anggota_kelompok_id' => $acceptedInvitation['anggota_kelompok_id'],
        'aksi' => 'terima', 'judul' => 'Judul Anggota',
    ]);
    checkHttp($response['status'] === 302 && stripos($response['response'], 'Location: /mahasiswa/pengajuan-materi') !== false, 'Invitation acceptance did not redirect.');
    $member = $student->getExistingPengajuan(2);
    checkHttp($member !== null && $member['pembahasan']['judul'] === 'Judul Anggota', 'HTTP acceptance did not save member title.');
    checkHttp($member['pembahasan']['sub_judul'] === null && $member['status_pendaftaran'] === 'diajukan', 'HTTP acceptance did not finish group confirmation.');
    checkHttp(array_map('intval', array_column($member['dosen_pilihan'], 'id')) === [1, 2, 3], 'HTTP acceptance did not inherit supervisor choices.');

    $login = requestHttp($curl, $base . '/auth/login', 'POST', ['identifier' => '10004', 'password' => 'Test-password-123!']);
    checkHttp($login['status'] === 302, 'Second invited member login failed.');
    $response = requestHttp($curl, $base . '/mahasiswa/pengajuan-materi/responUndangan', 'POST', [
        'anggota_kelompok_id' => $rejectedInvitation['anggota_kelompok_id'], 'aksi' => 'tolak',
    ]);
    checkHttp($response['status'] === 302, 'Invitation rejection did not redirect.');
    $stmt = $conn->prepare('SELECT status FROM pendaftaran WHERE kelompok_id = ?');
    $stmt->execute([$rejectedInvitation['kelompok_id']]);
    checkHttp($stmt->fetchColumn() === 'dibatalkan', 'HTTP rejection did not cancel group submission.');
    echo "HTTP invitation workflow passed.\n";
} finally {
    if ($curl !== null) {
        curl_close($curl);
    }
    if (is_resource($server)) {
        proc_terminate($server);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($server);
    }
    if (is_dir($sessionDir)) {
        foreach (scandir($sessionDir) as $file) {
            if (strpos($file, 'sess_') === 0) {
                unlink($sessionDir . DIRECTORY_SEPARATOR . $file);
            }
        }
        rmdir($sessionDir);
    }
    if ($created) {
        $conn->exec("DROP DATABASE `{$testDb}`");
    }
}
