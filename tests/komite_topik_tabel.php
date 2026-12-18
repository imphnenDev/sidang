<?php

if (isset($argv[1])) {
    define('BASE_URL', '');
    $rows = [[
        'id' => 1, 'mahasiswa_id' => 1, 'mahasiswa' => 'Mahasiswa Uji', 'nim' => '123',
        'tipe' => 'individu', 'tanggal' => '2026-01-01', 'topik' => 'Topik <Uji>',
        'judul' => 'Alias Lama', 'judul_pembahasan' => 'Judul Penelitian Berbeda',
        'topik_usulan' => 'Topik <Uji>', 'anggota' => [], 'dosen' => [], 'referensi' => [],
    ]];
    $view = $argv[1] === 'proposal' ? 'pendaftaranPembahasan' : 'pembahasanSkripsi';
    ob_start();
    require __DIR__ . '/../views/komite/' . $view . '/index.php';
    $html = ob_get_clean();
    preg_match('/<table\b[^>]*>.*?<\/table>/s', $html, $table);
    echo json_encode(['table' => $table[0] ?? '', 'html' => $html]);
    exit();
}

foreach (['proposal', 'skripsi'] as $page) {
    $process = proc_open([PHP_BINARY, __FILE__, $page], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start view test.');
    }
    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($process) !== 0 || $error !== '') {
        throw new RuntimeException($page . ': ' . $error);
    }
    $result = json_decode($output, true);
    if (!is_array($result)
        || !preg_match('/<th\b[^>]*>\s*Topik\s*<\/th>/', $result['table'])
        || strpos($result['table'], 'Topik &lt;Uji&gt;') === false
        || strpos($result['table'], 'Judul Penelitian Berbeda') !== false
        || strpos($result['table'], 'Alias Lama') !== false
        || strpos($result['html'], 'Judul Penelitian Berbeda') === false) {
        throw new RuntimeException($page . ': table must show the topic while details retain the research title.');
    }
}

echo "Committee topic tables passed.\n";
