<?php

if (getenv('SIDANG_FLOW_TEST') !== '1') {
    fwrite(STDERR, "Set SIDANG_FLOW_TEST=1 to run this test in a new temporary database.\n");
    exit(1);
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../db/migrations/20261214120000_catat_penolakan_penugasan_pembimbing.php';
require_once __DIR__ . '/../models/PengajuanMateriModel.php';
require_once __DIR__ . '/../models/ManajemenSkripsiModel.php';
require_once __DIR__ . '/../models/ManajemenBimbinganModel.php';
require_once __DIR__ . '/../models/ManajemenSeminarModel.php';
require_once __DIR__ . '/../models/BimbinganMahasiswaModel.php';
require_once __DIR__ . '/../models/MahasiswaBimbinganModel.php';
require_once __DIR__ . '/../controllers/mahasiswa/PengajuanMateri.php';

function checkFlow($condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$sourceDb = (string) $conn->query('SELECT DATABASE()')->fetchColumn();
if (!preg_match('/^[a-zA-Z0-9_]+$/', $sourceDb)) {
    throw new RuntimeException('Invalid source database name.');
}
$testDb = 'sidang_flow_test_' . bin2hex(random_bytes(6));
$created = false;

try {
    $conn->exec("CREATE DATABASE `{$testDb}`");
    $created = true;
    foreach ([
        'akun', 'role', 'akun_role', 'dosen', 'mahasiswa', 'program_studi', 'kelas', 'periode_akademik',
        'topik', 'topik_dosen', 'pembahasan', 'referensi_pembahasan',
        'kelompok', 'anggota_kelompok', 'pendaftaran', 'pendaftaran_pembahasan', 'pendaftaran_sidang',
        'pilihan_dosen', 'bimbingan_mahasiswa', 'peserta_sidang', 'sidang',
    ] as $table) {
        $conn->exec("CREATE TABLE `{$testDb}`.`{$table}` LIKE `{$sourceDb}`.`{$table}`");
    }
    $conn->exec("USE `{$testDb}`");
    if ($conn->query("SHOW COLUMNS FROM bimbingan_mahasiswa LIKE 'ditolak_pada'")->fetch()) {
        $conn->exec('ALTER TABLE bimbingan_mahasiswa DROP COLUMN ditolak_pada');
    }
    $adapter = new Phinx\Db\Adapter\MysqlAdapter(['connection' => $conn, 'name' => $testDb]);
    $migration = new CatatPenolakanPenugasanPembimbing('testing', 20261214120000);
    $migration->setAdapter($adapter);
    $migration->change();
    $conn->exec("CREATE TRIGGER test_pendaftaran_bi BEFORE INSERT ON pendaftaran FOR EACH ROW
        BEGIN
          IF NEW.status NOT IN ('draft', 'menunggu_konfirmasi') THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pendaftaran harus dimulai dari draft';
          END IF;
        END");
    $trigger = $conn->prepare(
        'SELECT ACTION_STATEMENT FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = ? AND TRIGGER_NAME = ?'
    );
    $trigger->execute([$sourceDb, 'trg_pendaftaran_bu']);
    $updateTrigger = $trigger->fetchColumn();
    if ($updateTrigger !== false) {
        $conn->exec("CREATE TRIGGER test_pendaftaran_bu BEFORE UPDATE ON pendaftaran FOR EACH ROW {$updateTrigger}");
    }

    $conn->exec("INSERT INTO program_studi (id, jurusan_id, kode, nama) VALUES (1, 1, 'TI', 'Teknik Informatika')");
    $conn->exec("INSERT INTO periode_akademik (id, tahun_ajaran, semester, tanggal_mulai, tanggal_selesai, status)
                 VALUES (1, '2026/2027', 'ganjil', '2026-01-01', '2027-01-01', 'aktif')");
    $conn->exec("INSERT INTO akun (id, username, email, password, tipe_profil, status) VALUES
        (1, 'm1', 'm1@example.test', 'x', 'mahasiswa', 'aktif'),
        (2, 'm2', 'm2@example.test', 'x', 'mahasiswa', 'aktif'),
        (3, 'm3', 'm3@example.test', 'x', 'mahasiswa', 'aktif'),
        (4, 'm4', 'm4@example.test', 'x', 'mahasiswa', 'aktif'),
        (5, 'm5', 'm5@example.test', 'x', 'mahasiswa', 'aktif'),
        (11, 'd1', 'd1@example.test', 'x', 'dosen', 'aktif'),
        (12, 'd2', 'd2@example.test', 'x', 'dosen', 'aktif'),
        (13, 'd3', 'd3@example.test', 'x', 'dosen', 'aktif'),
        (14, 'd4', 'd4@example.test', 'x', 'dosen', 'aktif'),
        (15, 'd5', 'd5@example.test', 'x', 'dosen', 'aktif')");
    $conn->exec("INSERT INTO role (id, nama, deskripsi, status) VALUES
        (2, 'dosen', 'Dosen', 'aktif'),
        (3, 'pembimbing', 'Pembimbing', 'aktif'),
        (4, 'penguji', 'Penguji', 'aktif')");
    $conn->exec("INSERT INTO akun_role (akun_id, role_id) VALUES
        (11, 2), (11, 3),
        (12, 2), (12, 3),
        (13, 2), (13, 3),
        (14, 2), (14, 3),
        (15, 2), (15, 4)");
    $conn->exec("INSERT INTO mahasiswa (id, akun_id, nim, nama, program_studi_id, status_mahasiswa) VALUES
        (1, 1, '10001', 'Mahasiswa Satu', 1, 'aktif'),
        (2, 2, '10002', 'Mahasiswa Dua', 1, 'aktif'),
        (3, 3, '10003', 'Mahasiswa Tiga', 1, 'aktif'),
        (4, 4, '10004', 'Mahasiswa Empat', 1, 'aktif'),
        (5, 5, '10005', 'Mahasiswa Lima', 1, 'aktif')");
    $conn->exec("INSERT INTO dosen (id, akun_id, nip, nama) VALUES
        (1, 11, '10000001', 'Dosen Satu'), (2, 12, '10000002', 'Dosen Dua'),
        (3, 13, '10000003', 'Dosen Tiga'), (4, 14, '10000004', 'Dosen Empat'),
        (5, 15, '10000005', 'Dosen Penguji Saja')");

    $student = new PengajuanMateriModel();
    $committee = new ManajemenSkripsiModel();
    $assignments = new ManajemenBimbinganModel();
    $supervision = new BimbinganMahasiswaModel();
    $lecturer = new MahasiswaBimbinganModel();
    $controller = (new ReflectionClass(PengajuanMateri::class))->newInstanceWithoutConstructor();
    $stepMethod = new ReflectionMethod(PengajuanMateri::class, 'buildAccSteps');
    $data = [
        'dosen_ids' => [1, 2, 3], 'anggota_ids' => [], 'topik_usulan' => 'Topik Uji',
        'judul' => 'Judul Uji', 'abstrak' => 'Abstrak Uji',
        'referensi_nasional' => [], 'referensi_internasional' => [],
    ];

    $student->submitPengajuan(1, $data);
    $first = $student->getExistingPengajuan(1);
    checkFlow($first['status_pendaftaran'] === 'diajukan', 'Submission must await committee review.');
    $applications = $committee->getAll();
    checkFlow(count($applications) === 1 && $applications[0]['topik'] === 'Topik Uji'
        && $applications[0]['judul_pembahasan'] === 'Judul Uji', 'Proposal list must retain distinct topic and research title.');
    checkFlow(!$assignments->createPembagianBimbingan(1, [1]), 'Assignment before committee approval must fail.');
    $conn->exec("INSERT INTO bimbingan_mahasiswa (mahasiswa_id, dosen_id, status) VALUES (1, 1, 'diajukan')");
    checkFlow(!$assignments->updatePembagianBimbingan(1, [1]), 'Unapproved legacy assignment must not be activated.');
    checkFlow($conn->query("SELECT status FROM bimbingan_mahasiswa WHERE mahasiswa_id = 1")->fetchColumn() === 'diajukan', 'Unapproved assignment must remain pending.');
    $conn->exec('DELETE FROM bimbingan_mahasiswa WHERE mahasiswa_id = 1');
    try {
        $student->submitPengajuan(1, $data);
        throw new RuntimeException('Duplicate submission was accepted.');
    } catch (RuntimeException $e) {
        checkFlow(strpos($e->getMessage(), 'masih memiliki pengajuan') !== false, $e->getMessage());
    }
    checkFlow($committee->tolak($first['pendaftaran_id'], 'Perbaiki topik'), 'Committee rejection failed.');
    checkFlow(!$assignments->createPembagianBimbingan(1, [1]), 'Rejected submission must not be assigned.');

    $student->submitPengajuan(1, $data);
    $second = $student->getExistingPengajuan(1);
    checkFlow($second['pendaftaran_id'] !== $first['pendaftaran_id'], 'Resubmission must create a separate registration.');
    checkFlow($committee->terima($second['pendaftaran_id']), 'Committee approval failed.');
    $theses = $committee->getAllPembahasan();
    checkFlow(count($theses) === 1 && $theses[0]['topik'] === 'Topik Uji'
        && $theses[0]['judul_pembahasan'] === 'Judul Uji', 'Thesis list must retain distinct topic and research title.');
    checkFlow(!$assignments->createPembagianBimbingan(5, [1]), 'Penguji-only lecturer must not be assigned as Pembimbing.');
    $conn->exec("INSERT INTO bimbingan_mahasiswa (mahasiswa_id, dosen_id, status) VALUES (1, 1, 'diajukan'), (1, 2, 'aktif')");
    checkFlow(!$assignments->updatePembagianBimbingan(1, [1]), 'Conflicting legacy assignments must not be activated.');
    $conn->exec("DELETE FROM bimbingan_mahasiswa WHERE mahasiswa_id = 1 AND dosen_id = 2");
    checkFlow($assignments->updatePembagianBimbingan(1, [1]), 'Saving a legacy assignment must activate it.');
    checkFlow($conn->query("SELECT status FROM bimbingan_mahasiswa WHERE mahasiswa_id = 1")->fetchColumn() === 'aktif', 'Legacy assignment must become active.');
    checkFlow($assignments->getLastAddedMahasiswaIds() === [1], 'Activated student must be included in notifications.');
    checkFlow((int) $supervision->getAdvisorForMahasiswa(1)['id'] === 1, 'Activated legacy assignment must be visible to the student.');
    checkFlow($assignments->updatePembagianBimbingan(1, [1]) && !$assignments->getLastAddedMahasiswaIds(), 'Saving again must not reactivate or renotify.');
    checkFlow($assignments->updatePembagianBimbingan(1, []), 'Activated assignment must remain individually removable.');
    $steps = $stepMethod->invoke($controller, $student->getExistingPengajuan(1));
    checkFlow(count($steps) === 2 && $steps[1]['state'] === 'active', 'Approved registration must show two steps and await assignment.');
    checkFlow($assignments->createPembagianBimbingan(4, [1]), 'Committee must be able to assign any active Pembimbing even outside student preferences.');
    checkFlow($student->getExistingPengajuan(1)['pembimbing'][0]['status'] === 'aktif', 'Committee assignment must be active immediately.');
    checkFlow((int) $supervision->getAdvisorForMahasiswa(1)['id'] === 4, 'Student must immediately see the assigned advisor in bimbingan.');
    checkFlow($lecturer->getStudentNimById(4, 1) === '10001', 'Assigned lecturer must immediately see the student.');
    $conn->exec("UPDATE dosen SET kuota_bimbingan = 1 WHERE id = 4");
    $conn->exec("INSERT INTO bimbingan_mahasiswa (mahasiswa_id, dosen_id, status) VALUES (2, 4, 'diajukan')");
    $quotaMethod = new ReflectionMethod(ManajemenBimbinganModel::class, 'assertKuotaDosen');
    $quotaMethod->invoke($assignments, 4, 0);
    $conn->exec("DELETE FROM bimbingan_mahasiswa WHERE mahasiswa_id = 2 AND dosen_id = 4");
    $steps = $stepMethod->invoke($controller, $student->getExistingPengajuan(1));
    checkFlow(count($steps) === 2 && $steps[1]['badge'] === 'DITETAPKAN', 'Student must see completed assignment in step two.');
    checkFlow(!$assignments->createPembagianBimbingan(2, [1]), 'A second assignment was allowed.');
    checkFlow(!$assignments->createPembagianBimbingan(3, [1]), 'A second active assignment was allowed.');
    checkFlow((int) $conn->query("SELECT COUNT(*) FROM pendaftaran_pembahasan WHERE pendaftaran_id = " . (int) $first['pendaftaran_id'])->fetchColumn() === 1, 'Old registration history was lost.');

    $groupData = $data;
    $groupData['anggota_ids'] = [3];
    $groupData['dosen_ids'] = [3, 1, 2];
    $invitations = $student->submitPengajuan(2, $groupData);
    checkFlow(count($invitations) === 1, 'Group invitation was not created.');
    $group = $student->getExistingPengajuan(2);
    checkFlow($group['status_pendaftaran'] === 'menunggu_konfirmasi', 'Group submission must await member response.');
    $steps = $stepMethod->invoke($controller, $group);
    checkFlow(count($steps) === 2 && $steps[0]['badge'] === 'MENUNGGU ANGGOTA', 'Group confirmation must remain visible.');
    checkFlow(!$committee->terima($group['pendaftaran_id']), 'Committee cannot approve before member confirmation.');
    $pending = $student->getPendingInvitations(3);
    checkFlow(count($pending) === 1, 'Invited member must see the pending invitation.');
    checkFlow(array_map('intval', array_column($pending[0]['pilihan_dosen'], 'id')) === [3, 1, 2], 'Invitation must show the leader choices in order.');
    try {
        $student->respondInvitation($invitations[0]['anggota_kelompok_id'], 4, 'tolak');
        throw new RuntimeException('Another student responded to the invitation.');
    } catch (RuntimeException $e) {
        checkFlow(strpos($e->getMessage(), 'tidak ditemukan') !== false, $e->getMessage());
    }
    checkFlow(count($student->getPendingInvitations(3)) === 1, 'Unauthorized response changed the invitation.');
    try {
        $student->submitPengajuan(3, $data);
        throw new RuntimeException('Pending invitation was bypassed.');
    } catch (RuntimeException $e) {
        checkFlow(strpos($e->getMessage(), 'undangan kelompok') !== false, $e->getMessage());
    }
    foreach ([
        ['judul' => '  ', 'error' => 'wajib diisi'],
        ['judul' => '  Judul Uji  ', 'error' => 'berbeda dari judul pengaju'],
    ] as $invalidTitle) {
        try {
            $student->respondInvitation($invitations[0]['anggota_kelompok_id'], 3, 'terima', [
                'judul' => $invalidTitle['judul'],
            ]);
            throw new RuntimeException('Invalid member title was accepted.');
        } catch (RuntimeException $e) {
            checkFlow(strpos($e->getMessage(), $invalidTitle['error']) !== false, $e->getMessage());
        }
    }
    checkFlow(count($student->getPendingInvitations(3)) === 1, 'Invalid titles must leave the invitation pending.');
    try {
        $student->respondInvitation($invitations[0]['anggota_kelompok_id'], 3, 'terima', [
            'judul' => 'Judul Anggota', 'sub_judul' => str_repeat('a', 256),
        ]);
        throw new RuntimeException('Overlong optional sub-title was accepted.');
    } catch (RuntimeException $e) {
        checkFlow(strpos($e->getMessage(), 'Sub judul maksimal') !== false, $e->getMessage());
    }
    $stmt = $conn->prepare('DELETE FROM pilihan_dosen WHERE pendaftaran_id = ? AND mahasiswa_id = 2 AND dosen_id = 2');
    $stmt->execute([$group['pendaftaran_id']]);
    try {
        $student->respondInvitation($invitations[0]['anggota_kelompok_id'], 3, 'terima', [
            'judul' => 'Judul Anggota', 'sub_judul' => 'Sub Judul Anggota',
        ]);
        throw new RuntimeException('Incomplete leader choices were accepted.');
    } catch (RuntimeException $e) {
        checkFlow(strpos($e->getMessage(), 'tidak lengkap') !== false, $e->getMessage());
    }
    checkFlow(count($student->getPendingInvitations(3)) === 1, 'Incomplete leader choices must leave the invitation pending.');
    $stmt = $conn->prepare('INSERT INTO pilihan_dosen (pendaftaran_id, mahasiswa_id, dosen_id) VALUES (?, 2, 2)');
    $stmt->execute([$group['pendaftaran_id']]);
    $conn->exec("UPDATE akun SET status = 'nonaktif' WHERE id = 13");
    try {
        $student->respondInvitation($invitations[0]['anggota_kelompok_id'], 3, 'terima', [
            'judul' => 'Judul Anggota', 'sub_judul' => 'Sub Judul Anggota',
        ]);
        throw new RuntimeException('Inactive leader choice was accepted.');
    } catch (RuntimeException $e) {
        checkFlow(strpos($e->getMessage(), 'tidak tersedia') !== false, $e->getMessage());
    }
    $conn->exec("UPDATE akun SET status = 'aktif' WHERE id = 13");
    checkFlow($student->respondInvitation($invitations[0]['anggota_kelompok_id'], 3, 'terima', [
        'judul' => 'Judul Anggota',
    ]) === 'disetujui', 'Member acceptance failed.');
    $memberSubmission = $student->getExistingPengajuan(3);
    checkFlow($memberSubmission['pembahasan']['judul'] === 'Judul Anggota' && $memberSubmission['pembahasan']['sub_judul'] === null, 'Member title and empty optional sub-title must be saved.');
    checkFlow(array_map('intval', array_column($memberSubmission['dosen_pilihan'], 'id')) === [3, 1, 2], 'Member must inherit leader choices in order.');
    checkFlow($student->getExistingPengajuan(2)['status_pendaftaran'] === 'diajukan', 'Confirmed group must be sent to committee.');
    checkFlow($committee->tolak($group['pendaftaran_id'], 'Perbaiki pengajuan'), 'Group rejection failed.');
    $student->submitPengajuan(2, $data);
    $newIndividual = $student->getExistingPengajuan(2);
    checkFlow($newIndividual['pendaftaran_id'] !== $group['pendaftaran_id'], 'Group resubmission must be a new registration.');
    $stmt = $conn->prepare('SELECT mahasiswa_id FROM pendaftaran_pembahasan WHERE pendaftaran_id = ?');
    $stmt->execute([$newIndividual['pendaftaran_id']]);
    checkFlow(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)) === [2], 'Old group members leaked into the new individual submission.');

    $groupData['anggota_ids'] = [5];
    $rejectedInvitations = $student->submitPengajuan(4, $groupData);
    checkFlow($student->respondInvitation($rejectedInvitations[0]['anggota_kelompok_id'], 5, 'tolak') === 'ditolak', 'Member rejection failed.');
    checkFlow(count($student->getPendingInvitations(5)) === 0, 'Rejected invitation must no longer be pending.');
    $stmtRejected = $conn->prepare('SELECT status FROM pendaftaran WHERE kelompok_id = ?');
    $stmtRejected->execute([$rejectedInvitations[0]['kelompok_id']]);
    checkFlow($stmtRejected->fetchColumn() === 'dibatalkan', 'Rejected group must not proceed to committee.');

    $invitations = $student->submitPengajuan(4, $groupData);
    checkFlow($student->respondInvitation($invitations[0]['anggota_kelompok_id'], 5, 'terima', [
        'judul' => 'Judul Anggota Dua', 'sub_judul' => 'Sub Judul Anggota Dua', 'dosen_ids' => [2, 3, 4],
    ]) === 'disetujui', 'Second group confirmation failed.');
    checkFlow($student->getExistingPengajuan(5)['pembahasan']['sub_judul'] === 'Sub Judul Anggota Dua', 'Provided optional sub-title must be saved.');
    checkFlow(array_map('intval', array_column($student->getExistingPengajuan(5)['dosen_pilihan'], 'id')) === [3, 1, 2], 'Submitted choices must not override leader choices.');
    $group = $student->getExistingPengajuan(4);
    checkFlow($committee->terima($group['pendaftaran_id']), 'Committee approval of a confirmed group failed.');
    $seminar = new ManajemenSeminarModel();
    $stmtPds = $conn->prepare(
        "INSERT INTO pendaftaran_sidang
            (pendaftaran_id, mahasiswa_id, jenis_sidang, percobaan_ke, status)
         VALUES (?, ?, 'proposal', 1, 'diajukan')"
    );
    $stmtPds->execute([$group['pendaftaran_id'], 4]);
    $stmtPds->execute([$group['pendaftaran_id'], 5]);
    $groupReadyMethod = new ReflectionMethod(ManajemenSeminarModel::class, 'assertKelompokSiap');
    try {
        $groupReadyMethod->invoke($seminar, [4], 'proposal');
        throw new RuntimeException('Partial group scheduling was accepted.');
    } catch (RuntimeException $e) {
        checkFlow(strpos($e->getMessage(), 'dijadwalkan bersama') !== false, $e->getMessage());
    }
    $groupReadyMethod->invoke($seminar, [4, 5], 'proposal');
    $conn->exec("UPDATE dosen SET kuota_bimbingan = 1 WHERE id = 1");
    $conn->exec("INSERT INTO bimbingan_mahasiswa (mahasiswa_id, dosen_id, status) VALUES (4, 1, 'diajukan'), (5, 1, 'diajukan')");
    try {
        $assignments->updatePembagianBimbingan(1, [4, 5]);
        throw new RuntimeException('Activating legacy assignments exceeded lecturer quota.');
    } catch (RuntimeException $e) {
        checkFlow(strpos($e->getMessage(), 'Kuota') !== false, $e->getMessage());
    }
    checkFlow((int) $conn->query("SELECT COUNT(*) FROM bimbingan_mahasiswa WHERE dosen_id = 1 AND status = 'diajukan'")->fetchColumn() === 2, 'Quota failure must not partially activate assignments.');
    $conn->exec("DELETE FROM bimbingan_mahasiswa WHERE dosen_id = 1 AND mahasiswa_id IN (4, 5)");
    $conn->exec("UPDATE dosen SET kuota_bimbingan = 10 WHERE id = 1");
    checkFlow($assignments->createPembagianBimbingan(1, [5]), 'Committee can assign a group member to any active Pembimbing.');
    $conn->exec("UPDATE dosen SET kuota_bimbingan = 1 WHERE id = 1");
    try {
        $assignments->updatePembagianBimbingan(1, [4, 5]);
        throw new RuntimeException('Update exceeded lecturer quota.');
    } catch (RuntimeException $e) {
        checkFlow(strpos($e->getMessage(), 'Kuota') !== false, $e->getMessage());
    }
    checkFlow($student->getExistingPengajuan(4)['pembimbing'] === [], 'Quota failure must not add another assignment.');
    checkFlow($assignments->updatePembagianBimbingan(1, [4]), 'Replacing an active student must respect the released quota.');
    checkFlow($assignments->updatePembagianBimbingan(1, [5]), 'The original group member can be reassigned.');
    $conn->exec("UPDATE dosen SET kuota_bimbingan = 10 WHERE id = 1");
    try {
        $assignments->createPembagianBimbingan(4, [4]);
        throw new RuntimeException('Full lecturer quota was exceeded.');
    } catch (RuntimeException $e) {
        checkFlow(strpos($e->getMessage(), 'Kuota') !== false, $e->getMessage());
    }
    checkFlow($assignments->updatePembagianBimbingan(1, [4, 5]), 'Committee can add a group member in edit.');
    checkFlow($student->getExistingPengajuan(4)['pembimbing'][0]['status'] === 'aktif', 'Added member must become active immediately.');
    checkFlow($assignments->updatePembagianBimbingan(1, [5]), 'Committee can remove one group member.');
    checkFlow($assignments->createPembagianBimbingan(2, [4]), 'Removed member can be assigned another supervisor.');
    checkFlow($student->getExistingPengajuan(4)['pembimbing'][0]['status'] === 'aktif'
        && (int) $student->getExistingPengajuan(5)['pembimbing'][0]['id'] === 1,
        'Group members must remain active with different supervisors.');

    echo "Pengajuan topik workflow passed.\n";
} finally {
    if ($created) {
        $conn->exec("DROP DATABASE `{$testDb}`");
    }
}
