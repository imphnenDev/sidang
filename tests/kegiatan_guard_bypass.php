<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/KegiatanGuard.php';

function checkTestingBypass($condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

putenv('SIDANG_TESTING_MODE=1');
putenv('APP_ENV=');
putenv('TESTING_MODE=');

checkTestingBypass(KegiatanGuard::isTestingModeBypass(), 'SIDANG_TESTING_MODE belum dikenali.');
checkTestingBypass(!KegiatanGuard::isEnforcementEnabled(), 'Mode testing belum melewati validasi jadwal.');

$check = KegiatanGuard::checkModule('mahasiswa/pengajuan-materi');
checkTestingBypass($check['allowed'], 'Mode testing belum melewati aksi pengajuan materi.');
checkTestingBypass($check['enforcement_enabled'] === false, 'Status enforcement mode testing tidak sesuai.');

putenv('SIDANG_TESTING_MODE=');
putenv('APP_ENV=testing');
checkTestingBypass(KegiatanGuard::isTestingModeBypass(), 'APP_ENV=testing belum dikenali.');

echo "Mode testing bypass berhasil.\n";
