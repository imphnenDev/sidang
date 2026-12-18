<?php

class KegiatanGuard
{
    private const SETTING_KEY = 'validasi_jadwal_kegiatan';
    private static $tableEnsured = false;
    private static $enforcementCache = null;

    public static function jenisOptions()
    {
        return [
            'pendaftaran'            => 'Pengajuan Materi / Pendaftaran',
            'pendaftaran_pembahasan' => 'Pengajuan Proposal / Pembahasan',
            'bimbingan_proposal'     => 'Bimbingan Proposal',
            'bimbingan_skripsi'      => 'Bimbingan Skripsi',
            'seminar_proposal'       => 'Seminar Proposal',
            'sidang_skripsi'         => 'Sidang Skripsi',
            'umum'                   => 'Kegiatan Umum / Lainnya',
        ];
    }

    public static function moduleToJenisMap()
    {
        return [
            'mahasiswa/pengajuan-materi'         => 'pendaftaran',
            'komite/pendaftaran-pembahasan'      => 'pendaftaran_pembahasan',
            'komite/pembahasan-skripsi'          => 'pendaftaran_pembahasan',
            'mahasiswa/bimbingan-proposal'       => 'bimbingan_proposal',
            'dosen/bimbingan-proposal'           => 'bimbingan_proposal',
            'komite/pembagian-bimbingan'         => 'bimbingan_proposal',
            'mahasiswa/bimbingan-skripsi'        => 'bimbingan_skripsi',
            'dosen/bimbingan-skripsi'            => 'bimbingan_skripsi',
            'dosen/pengajuan-seminar-proposal'   => 'seminar_proposal',
            'komite/pengajuan-seminar'           => 'seminar_proposal',
            'komite/seminar'                     => 'seminar_proposal',
            'dosen/penilaian-proposal'           => 'seminar_proposal',
            'dosen/revisi-proposal-pembimbing'   => 'seminar_proposal',
            'dosen/revisi-proposal-penguji'      => 'seminar_proposal',
            'mahasiswa/revisi-proposal'          => 'seminar_proposal',
            'dosen/pengajuan-sidang-skripsi'     => 'sidang_skripsi',
            'komite/pengajuan-sidang'            => 'sidang_skripsi',
            'komite/sidang'                      => 'sidang_skripsi',
            'dosen/penilaian-skripsi-pembimbing' => 'sidang_skripsi',
            'dosen/penilaian-skripsi-penguji'    => 'sidang_skripsi',
            'dosen/revisi-skripsi-pembimbing'    => 'sidang_skripsi',
            'dosen/revisi-skripsi-penguji'       => 'sidang_skripsi',
            'mahasiswa/revisi-skripsi'           => 'sidang_skripsi',
        ];
    }

    public static function isEnforcementEnabled()
    {
        if (self::isTestingModeBypass()) {
            return false;
        }

        if (self::$enforcementCache !== null) {
            return self::$enforcementCache;
        }

        global $conn;
        if (!($conn instanceof PDO)) {
            return true;
        }

        self::ensureTable($conn);

        $stmt = $conn->prepare(
            "SELECT nilai FROM pengaturan_sistem WHERE kunci = ? LIMIT 1"
        );
        $stmt->execute([self::SETTING_KEY]);
        $val = $stmt->fetchColumn();

        self::$enforcementCache = ($val === false) ? true : ((string) $val === '1');
        return self::$enforcementCache;
    }

    public static function isTestingModeBypass()
    {
        $testingMode = strtolower(trim((string) getenv('SIDANG_TESTING_MODE')));
        $appEnv = strtolower(trim((string) getenv('APP_ENV')));
        $legacyTestingMode = strtolower(trim((string) getenv('TESTING_MODE')));

        return in_array($testingMode, ['1', 'true', 'yes', 'on'], true)
            || in_array($legacyTestingMode, ['1', 'true', 'yes', 'on'], true)
            || $appEnv === 'testing';
    }

    public static function setEnforcementEnabled($enabled)
    {
        global $conn;
        self::ensureTable($conn);

        $val = $enabled ? '1' : '0';
        $stmt = $conn->prepare(
            "INSERT INTO pengaturan_sistem (kunci, nilai, deskripsi)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)"
        );
        $stmt->execute([
            self::SETTING_KEY,
            $val,
            'Aktifkan pembatasan akses modul berdasarkan jadwal kegiatan akademik (nonaktifkan untuk mode testing)',
        ]);

        self::$enforcementCache = (bool) $enabled;
    }

    public static function checkModule($module)
    {
        $module = trim((string) $module, '/');
        $map = self::moduleToJenisMap();
        $jenis = $map[$module] ?? null;
        $enforcementEnabled = self::isEnforcementEnabled();

        if ($jenis === null) {
            return [
                'gated' => false,
                'enforcement_enabled' => $enforcementEnabled,
                'allowed' => true,
                'jenis_kegiatan' => null,
                'jenis_label' => null,
                'active_schedule' => null,
                'latest_schedule' => null,
                'message' => '',
            ];
        }

        if (!$enforcementEnabled) {
            $options = self::jenisOptions();
            return [
                'gated' => true,
                'enforcement_enabled' => false,
                'allowed' => true,
                'jenis_kegiatan' => $jenis,
                'jenis_label' => $options[$jenis] ?? $jenis,
                'active_schedule' => null,
                'latest_schedule' => null,
                'message' => '',
            ];
        }

        $status = self::getJenisStatus($jenis);
        $allowed = $status['is_open'];

        return [
            'gated' => true,
            'enforcement_enabled' => true,
            'allowed' => $allowed,
            'jenis_kegiatan' => $jenis,
            'jenis_label' => $status['label'],
            'active_schedule' => $status['active_schedule'],
            'latest_schedule' => $status['latest_schedule'],
            'message' => $allowed ? '' : $status['closed_message'],
        ];
    }

    public static function getAllJenisStatus()
    {
        $result = [];
        foreach (self::jenisOptions() as $jenis => $label) {
            if ($jenis === 'umum') {
                continue;
            }
            $result[] = self::getJenisStatus($jenis);
        }
        return $result;
    }

    public static function getJenisStatus($jenis)
    {
        global $conn;
        $options = self::jenisOptions();
        $label = $options[$jenis] ?? $jenis;

        if (!($conn instanceof PDO)) {
            return [
                'jenis' => $jenis,
                'label' => $label,
                'is_open' => false,
                'active_schedule' => null,
                'latest_schedule' => null,
                'closed_message' => "Koneksi database tidak tersedia untuk memeriksa jadwal {$label}.",
            ];
        }

        $today = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');

        $stmtActive = $conn->prepare(
            "SELECT jk.id, jk.nama, jk.periode_akademik_id,
                    DATE_FORMAT(jk.tanggal_mulai, '%Y-%m-%d') AS mulai,
                    DATE_FORMAT(jk.tanggal_selesai, '%Y-%m-%d') AS selesai,
                    jk.status
             FROM jadwal_kegiatan jk
             LEFT JOIN periode_akademik p ON p.id = jk.periode_akademik_id
             WHERE jk.jenis_kegiatan = ?
               AND jk.status = 'aktif'
               AND ? BETWEEN DATE(jk.tanggal_mulai) AND DATE(jk.tanggal_selesai)
             ORDER BY (p.status = 'aktif') DESC, jk.tanggal_mulai DESC, jk.id DESC
             LIMIT 1"
        );
        $stmtActive->execute([$jenis, $today]);
        $active = $stmtActive->fetch(PDO::FETCH_ASSOC) ?: null;

        if ($active !== null) {
            return [
                'jenis' => $jenis,
                'label' => $label,
                'is_open' => true,
                'active_schedule' => $active,
                'latest_schedule' => $active,
                'closed_message' => '',
            ];
        }

        $stmtLatest = $conn->prepare(
            "SELECT jk.id, jk.nama, jk.periode_akademik_id,
                    DATE_FORMAT(jk.tanggal_mulai, '%Y-%m-%d') AS mulai,
                    DATE_FORMAT(jk.tanggal_selesai, '%Y-%m-%d') AS selesai,
                    jk.status
             FROM jadwal_kegiatan jk
             LEFT JOIN periode_akademik p ON p.id = jk.periode_akademik_id
             WHERE jk.jenis_kegiatan = ?
             ORDER BY (jk.status = 'aktif') DESC, (p.status = 'aktif') DESC, jk.tanggal_mulai DESC, jk.id DESC
             LIMIT 1"
        );
        $stmtLatest->execute([$jenis]);
        $latest = $stmtLatest->fetch(PDO::FETCH_ASSOC) ?: null;

        if ($latest === null) {
            $closedMessage = "Jadwal kegiatan {$label} belum dibuat oleh Komite.";
        } elseif (($latest['status'] ?? '') !== 'aktif') {
            $closedMessage = "Jadwal kegiatan {$label} sedang dinonaktifkan oleh Komite.";
        } elseif ($today < ($latest['mulai'] ?? '')) {
            $closedMessage = "Jadwal kegiatan {$label} belum dimulai (dibuka mulai " . self::formatDateIndo($latest['mulai']) . ").";
        } else {
            $closedMessage = "Jadwal kegiatan {$label} telah berakhir pada " . self::formatDateIndo($latest['selesai']) . ".";
        }

        return [
            'jenis' => $jenis,
            'label' => $label,
            'is_open' => false,
            'active_schedule' => null,
            'latest_schedule' => $latest,
            'closed_message' => $closedMessage,
        ];
    }

    private static function formatDateIndo($ymd)
    {
        $ts = strtotime((string) $ymd);
        if (!$ts) {
            return (string) $ymd;
        }
        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        return date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    }

    private static function ensureTable(PDO $conn)
    {
        if (self::$tableEnsured) {
            return;
        }

        $conn->exec(
            "CREATE TABLE IF NOT EXISTS pengaturan_sistem (
                kunci VARCHAR(100) NOT NULL PRIMARY KEY,
                nilai VARCHAR(255) NOT NULL,
                deskripsi VARCHAR(255) NULL,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $stmt = $conn->prepare(
            "INSERT IGNORE INTO pengaturan_sistem (kunci, nilai, deskripsi) VALUES (?, ?, ?)"
        );
        $stmt->execute([
            self::SETTING_KEY,
            '1',
            'Aktifkan pembatasan akses modul berdasarkan jadwal kegiatan akademik (nonaktifkan untuk mode testing)',
        ]);

        self::$tableEnsured = true;
    }
}
