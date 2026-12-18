<?php

if (isset($argv[1])) {
    session_start();
    define('BASE_URL', '');

    if (in_array($argv[1], ['view-form', 'view-status', 'view-missing'], true)) {
        $step = $argv[1] === 'view-status' ? 'status' : 'form';
        $mahasiswa = ['id' => 101, 'nama' => 'Anggota', 'nim' => '123'];
        $existing = ['status_pendaftaran' => 'menunggu_konfirmasi'];
        $pendingInvitations = [[
            'anggota_kelompok_id' => 7, 'anggota_nama' => 'Anggota', 'anggota_nim' => '123',
            'anggota_prodi' => 'TI', 'ketua_nama' => 'Ketua', 'ketua_nim' => '456',
            'nama_kelompok' => 'Kelompok', 'judul_usulan' => 'Judul', 'topik_nama' => 'Topik',
            'abstrak' => 'Abstrak', 'studi_kasus' => '',
            'pilihan_dosen' => $argv[1] === 'view-missing' ? [] : [
                ['nama' => 'Dosen Ketiga'], ['nama' => 'Dosen Pertama'], ['nama' => 'Dosen Kedua'],
            ],
        ]];
        ob_start();
        require __DIR__ . '/../views/mahasiswa/pengajuanMateri/index.php';
        $html = ob_get_clean();
        preg_match('/<form\b[^>]*class="js-invite-accept-form"[^>]*>.*?<\/form>/s', $html, $match);
        echo json_encode(['form' => $match[0] ?? '', 'html' => $html]);
        exit();
    }

    class Loader
    {
        public function model($name)
        {
            return $GLOBALS['testModel'];
        }
    }

    class InvitationTestModel
    {
        public $calls = [];

        public function getMahasiswaByAkunId($id)
        {
            return ['id' => $id + 100, 'nama' => 'Mahasiswa', 'nim' => '123'];
        }

        public function submitPengajuan($id, $draft)
        {
            $this->calls[] = ['submit', $id];
            return [['anggota_kelompok_id' => 7, 'mahasiswa_id' => 102]];
        }

        public function respondInvitation($id, $mahasiswaId, $aksi, $data)
        {
            $this->calls[] = ['respond', $id, $mahasiswaId, $aksi, $data];
            return $aksi === 'terima' ? 'disetujui' : 'ditolak';
        }
    }

    require_once __DIR__ . '/../controllers/mahasiswa/PengajuanMateri.php';
    $GLOBALS['testModel'] = new InvitationTestModel();
    $scenario = $argv[1];
    $_SESSION = [];
    if ($scenario !== 'guest-token' && $scenario !== 'guest-get') {
        $_SESSION['user_id'] = 1;
        $_SESSION['user_tipe'] = 'mahasiswa';
    }
    $_SERVER['REQUEST_METHOD'] = in_array($scenario, ['get', 'guest-get'], true) ? 'GET' : 'POST';
    $_GET = ['id' => 7, 'aksi' => 'tolak', 'sig' => 'old-token'];
    $_POST = ['anggota_kelompok_id' => 7, 'aksi' => 'tolak', 'sig' => 'old-token'];
    if ($scenario === 'invalid') {
        $_POST['aksi'] = 'invalid';
    } elseif (in_array($scenario, ['accept', 'accept-tampered', 'accept-no-subtitle', 'accept-empty-title'], true)) {
        $_POST = [
            'anggota_kelompok_id' => 7, 'aksi' => 'terima', 'judul' => 'Judul',
            'sub_judul' => 'Sub judul',
        ];
        if ($scenario === 'accept-tampered') {
            $_POST += ['dosen_1' => 4, 'dosen_2' => 4, 'dosen_3' => 4];
        } elseif ($scenario === 'accept-no-subtitle') {
            unset($_POST['sub_judul']);
        } elseif ($scenario === 'accept-empty-title') {
            $_POST['judul'] = '  ';
        }
    } elseif ($scenario === 'submit') {
        $_SESSION['pengajuan_materi_draft'] = ['judul' => 'Judul'];
    }

    register_shutdown_function(static function () {
        echo json_encode(['calls' => $GLOBALS['testModel']->calls, 'flash' => $_SESSION['flash'] ?? null]);
    });
    $controller = new PengajuanMateri();
    if ($scenario === 'submit') {
        $controller->submit();
    } else {
        $controller->responUndangan();
    }
    exit();
}

function runScenario(string $scenario): array
{
    $command = [PHP_BINARY, __FILE__, $scenario];
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start test process.');
    }
    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($process) !== 0) {
        throw new RuntimeException($scenario . ': ' . $error);
    }
    $result = json_decode($output, true);
    if (!is_array($result)) {
        throw new RuntimeException($scenario . ': invalid output ' . $output . $error);
    }
    return $result;
}

function checkInvitation($condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

foreach (['guest-token', 'guest-get', 'get', 'invalid'] as $scenario) {
    $result = runScenario($scenario);
    checkInvitation($result['calls'] === [], $scenario . ' must not process an invitation.');
}
checkInvitation(runScenario('invalid')['flash']['type'] === 'danger', 'Invalid actions must show an error.');

$result = runScenario('reject');
checkInvitation($result['calls'] === [['respond', 7, 101, 'tolak', []]], 'Rejection must use the logged-in student, not the token.');

foreach (['accept', 'accept-tampered'] as $scenario) {
    $result = runScenario($scenario);
    checkInvitation($result['calls'] === [[
        'respond', 7, 101, 'terima', ['judul' => 'Judul', 'sub_judul' => 'Sub judul'],
    ]], 'Acceptance must ignore submitted supervisor choices.');
}
$result = runScenario('accept-no-subtitle');
checkInvitation($result['calls'] === [[
    'respond', 7, 101, 'terima', ['judul' => 'Judul', 'sub_judul' => ''],
]], 'Acceptance must allow a missing sub-title.');
$result = runScenario('accept-empty-title');
checkInvitation($result['calls'] === [] && $result['flash']['type'] === 'danger', 'Acceptance must require a title.');

$result = runScenario('submit');
checkInvitation($result['calls'] === [['submit', 101]], 'Group submission failed.');
checkInvitation(strpos($result['flash']['message'], 'web') !== false, 'Submission must direct members to the web.');

foreach (['view-form', 'view-status'] as $scenario) {
    $result = runScenario($scenario);
    $form = $result['form'];
    $positions = array_map(static function ($name) use ($form) {
        return strpos($form, $name);
    }, ['Dosen Ketiga', 'Dosen Pertama', 'Dosen Kedua']);
    checkInvitation($positions[0] !== false && $positions[0] < $positions[1] && $positions[1] < $positions[2], 'Invitation must show leader choices in order.');
    checkInvitation(strpos($form, 'name="dosen_') === false, 'Invitation must not let members select different supervisors.');
    preg_match('/<input\b[^>]*name="judul"[^>]*>/s', $form, $titleInput);
    preg_match('/<input\b[^>]*name="sub_judul"[^>]*>/s', $form, $subTitleInput);
    checkInvitation(!empty($titleInput[0]) && strpos($titleInput[0], 'required') !== false, 'Member title must be required.');
    checkInvitation(!empty($subTitleInput[0]) && strpos($subTitleInput[0], 'required') === false, 'Member sub-title must be optional.');
}
$result = runScenario('view-missing');
checkInvitation(strpos($result['form'], 'Pilihan dosen pembimbing pengaju tidak lengkap') !== false, 'Missing choices must be visible to the member.');

echo "Web invitation controller passed.\n";
