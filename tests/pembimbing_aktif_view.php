<?php

if (isset($argv[1])) {
    session_start();
    define('BASE_URL', '');

    if ($argv[1] === 'mahasiswa') {
        require_once __DIR__ . '/../controllers/mahasiswa/PengajuanMateri.php';
        $controller = (new ReflectionClass(PengajuanMateri::class))->newInstanceWithoutConstructor();
        $buildSteps = new ReflectionMethod(PengajuanMateri::class, 'buildAccSteps');
        $step = 'status';
        $mahasiswa = ['id' => 1, 'nama' => 'Mahasiswa', 'nim' => '123'];
        $existing = [
            'status_pendaftaran' => 'diterima',
            'pembimbing' => [['nama' => 'Dosen Uji', 'status' => 'aktif', 'ditolak_pada' => null]],
        ];
        $accSteps = $buildSteps->invoke($controller, $existing);
        require __DIR__ . '/../views/mahasiswa/pengajuanMateri/index.php';
    } elseif ($argv[1] === 'dosen') {
        $mahasiswaList = [[
            'mahasiswa_id' => 1, 'nama' => 'Mahasiswa', 'nim' => '123',
            'judul_skripsi' => 'Judul', 'topik' => '', 'status_bimbingan' => 'aktif',
            'prodi_kelas' => 'TI', 'prodi' => 'TI', 'kelas' => '', 'email' => '', 'telepon' => '',
        ]];
        require __DIR__ . '/../views/dosen/mahasiswaBimbingan/index.php';
    }
    exit;
}

function renderPembimbingView(string $view): string
{
    $process = proc_open([PHP_BINARY, __FILE__, $view], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('Proses uji tampilan tidak dapat dimulai.');
    }
    $html = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($process) !== 0 || $errors !== '') {
        throw new RuntimeException($view . ': ' . $errors);
    }
    return $html;
}

$studentHtml = renderPembimbingView('mahasiswa');
if (substr_count($studentHtml, 'class="pm-acc-node state-') !== 2
    || strpos($studentHtml, 'Penetapan Dosen Pembimbing') === false
    || strpos($studentHtml, 'Anda kini dapat memulai proses bimbingan') === false
    || strpos($studentHtml, 'Persetujuan Dosen Pembimbing') !== false) {
    throw new RuntimeException('Tampilan mahasiswa harus menunjukkan dua tahap dan bimbingan aktif.');
}

$lecturerHtml = renderPembimbingView('dosen');
if (strpos($lecturerHtml, 'Mahasiswa</div>') === false
    || strpos($lecturerHtml, '/accept') !== false
    || strpos($lecturerHtml, 'menunggu persetujuan (ACC) Anda') !== false) {
    throw new RuntimeException('Tampilan dosen tidak boleh meminta persetujuan penugasan.');
}

require_once __DIR__ . '/../controllers/dosen/MahasiswaBimbingan.php';
$controller = (new ReflectionClass(MahasiswaBimbingan::class))->newInstanceWithoutConstructor();
ob_start();
$controller->accept(1);
ob_end_clean();
if (http_response_code() !== 410) {
    throw new RuntimeException('Endpoint penerimaan lama harus dinonaktifkan.');
}

echo "Tampilan penugasan pembimbing aktif passed.\n";
