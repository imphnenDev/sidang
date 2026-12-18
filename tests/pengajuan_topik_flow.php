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
    $lecturer = new MahasiswaBimbinganModel();
    $data = [
        'dosen_ids' => [1, 2, 3], 'anggota_ids' => [], 'topik_usulan' => 'Topik Uji',
        'judul' => 'Judul Uji', 'abstrak' => 'Abstrak Uji',
        'referensi_nasional' => [], 'referensi_internasional' => [],
    ];

    $student->submitPengajuan(1, $data);
    $first = $student->getExistingPengajuan(1);
    checkFlow($first['status_pendaftaran'] === 'diajukan', 'Submission must await committee review.');
    checkFlow(!$assignments->createPembagianBimbingan(1, [1]), 'Assignment before committee approval must fail.');
    $conn->exec("INSERT INTO bimbingan_mahasiswa (mahasiswa_id, dosen_id, status) VALUES (1, 1, 'diajukan')");
    checkFlow(!$lecturer->acceptPendingAssignment(1, 1), 'Unapproved submission was accepted by lecturer.');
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
    checkFlow(!$assignments->createPembagianBimbingan(5, [1]), 'Penguji-only lecturer must not be assigned as Pembimbing.');
    $conn->exec("INSERT INTO bimbingan_mahasiswa (mahasiswa_id, dosen_id, status) VALUES (1, 5, 'diajukan')");
    checkFlow(!$lecturer->acceptPendingAssignment(5, 1), 'Penguji-only lecturer must not accept a bimbingan assignment.');
    $conn->exec('DELETE FROM bimbingan_mahasiswa WHERE mahasiswa_id = 1');
    checkFlow($assignments->createPembagianBimbingan(4, [1]), 'Committee must be able to assign any active Pembimbing even outside student preferences.');
    $statusAktif = (string) $conn->query("SELECT status FROM bimbingan_mahasiswa WHERE mahasiswa_id = 1 AND dosen_id = 4 ORDER BY id DESC LIMIT 1")->fetchColumn();
    checkFlow($statusAktif === 'aktif', 'Committee assignment must immediately become aktif without lecturer ACC.');
    try {
        $lecturer->rejectPendingAssignment(4, 1);
        throw new RuntimeException('Assigned lecturer rejected the assignment.');
    } catch (RuntimeException $e) {
        checkFlow(strpos($e->getMessage(), 'tidak dapat menolak') !== false, $e->getMessage());
    }
    $conn->exec("UPDATE dosen SET kuota_bimbingan = 1 WHERE id = 4");
    $quotaMethod = new ReflectionMethod(ManajemenBimbinganModel::class, 'assertKuotaDosen');
    $quotaMethod->invoke($assignments, 4, 0);
    try {
        $quotaMethod->invoke($assignments, 4, 1);
        throw new RuntimeException('Quota overflow was allowed.');
    } catch (RuntimeException $e) {
        checkFlow(strpos($e->getMessage(), 'Kuota bimbingan') !== false, $e->getMessage());
    }
    $controller = (new ReflectionClass(PengajuanMateri::class))->newInstanceWithoutConstructor();
    $stepMethod = new ReflectionMethod(PengajuanMateri::class, 'buildAccSteps');
    $steps = $stepMethod->invoke($controller, $student->getExistingPengajuan(1));
    checkFlow($steps[2]['badge'] === 'DISETUJUI', 'Student must see lecturer approval.');
    checkFlow(!$assignments->createPembagianBimbingan(2, [1]), 'A second assignment was allowed after lecturer approval.');
    $steps = $stepMethod->invoke($controller, $student->getExistingPengajuan(1));
    checkFlow($steps[2]['badge'] === 'DISETUJUI', 'Student must see lecturer approval.');
    checkFlow(!$assignments->createPembagianBimbingan(3, [1]), 'A second active assignment was allowed.');
    checkFlow((int) $conn->query("SELECT COUNT(*) FROM pendaftaran_pembahasan WHERE pendaftaran_id = " . (int) $first['pendaftaran_id'])->fetchColumn() === 1, 'Old registration history was lost.');

    $groupData = $data;
    $groupData['anggota_ids'] = [3];
    try {
        $student->submitPengajuan(2, $groupData);
        throw new RuntimeException('Group leader submission without sub-title was accepted.');
    } catch (InvalidArgumentException $e) {
        checkFlow(strpos($e->getMessage(), 'Sub judul') !== false, $e->getMessage());
    }
    $groupData['sub_judul'] = 'Sub Judul Ketua';
    $invitations = $student->submitPengajuan(2, $groupData);
    checkFlow(count($invitations) === 1, 'Group invitation was not created.');
    $group = $student->getExistingPengajuan(2);
    checkFlow($group['status_pendaftaran'] === 'menunggu_konfirmasi', 'Group submission must await member response.');
    checkFlow(!$committee->terima($group['pendaftaran_id']), 'Committee cannot approve before member confirmation.');
    try {
        $student->submitPengajuan(3, $data);
        throw new RuntimeException('Pending invitation was bypassed.');
    } catch (RuntimeException $e) {
        checkFlow(strpos($e->getMessage(), 'undangan kelompok') !== false, $e->getMessage());
    }
    try {
        $student->respondInvitation($invitations[0]['anggota_kelompok_id'], 3, 'terima', [
            'judul' => 'Judul Anggota', 'dosen_ids' => [1, 2, 3],
        ]);
        throw new RuntimeException('Member acceptance without sub-title was accepted.');
    } catch (RuntimeException $e) {
        checkFlow(strpos($e->getMessage(), 'Sub judul') !== false, $e->getMessage());
    }
    checkFlow($student->respondInvitation($invitations[0]['anggota_kelompok_id'], 3, 'terima', [
        'judul' => 'Judul Anggota', 'sub_judul' => 'Sub Judul Anggota', 'dosen_ids' => [1, 2, 3],
    ]) === 'disetujui', 'Member acceptance failed.');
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
    $stmtRejected = $conn->prepare('SELECT status FROM pendaftaran WHERE kelompok_id = ?');
    $stmtRejected->execute([$rejectedInvitations[0]['kelompok_id']]);
    checkFlow($stmtRejected->fetchColumn() === 'dibatalkan', 'Rejected group must not proceed to committee.');

    $invitations = $student->submitPengajuan(4, $groupData);
    checkFlow($student->respondInvitation($invitations[0]['anggota_kelompok_id'], 5, 'terima', [
        'judul' => 'Judul Anggota Dua', 'sub_judul' => 'Sub Judul Anggota Dua', 'dosen_ids' => [2, 3, 4],
    ]) === 'disetujui', 'Second group confirmation failed.');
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
    checkFlow($assignments->createPembagianBimbingan(1, [5]), 'Committee can assign a group member to any active Pembimbing.');
    $statusGroupMember = (string) $conn->query("SELECT status FROM bimbingan_mahasiswa WHERE mahasiswa_id = 5 AND dosen_id = 1 ORDER BY id DESC LIMIT 1")->fetchColumn();
    checkFlow($statusGroupMember === 'aktif', 'Assigned group member must immediately become aktif.');

    echo "Pengajuan topik workflow passed.\n";
} finally {
    if ($created) {
        $conn->exec("DROP DATABASE `{$testDb}`");
    }
}
