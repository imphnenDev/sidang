<?php

require_once __DIR__ . '/../config/database.php';

class ActivityLogger
{
    public static function log($aktivitas, $modul, $deskripsi = '', $akunId = null, $username = null, $role = null)
    {
        try {
            global $conn;
            if (!($conn instanceof PDO)) {
                return;
            }

            if ($akunId === null && !empty($_SESSION['user_id'])) {
                $akunId = (int) $_SESSION['user_id'];
            }
            if ($username === null) {
                $username = trim((string) ($_SESSION['user_nama'] ?? $_SESSION['user_email'] ?? ''));
            }
            if ($role === null) {
                $role = trim((string) ($_SESSION['user_tipe'] ?? ''));
            }

            $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'CLI'));
            $url    = substr((string) ($_SERVER['REQUEST_URI'] ?? ''), 0, 255);
            $ip     = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
            $ua     = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

            $stmt = $conn->prepare(
                "INSERT INTO log_aktivitas
                    (akun_id, username, role, aktivitas, modul, deskripsi, method, url, ip_address, user_agent)
                 VALUES
                    (:akun_id, :username, :role, :aktivitas, :modul, :deskripsi, :method, :url, :ip_address, :user_agent)"
            );
            $stmt->execute([
                ':akun_id'    => ($akunId !== null && (int) $akunId > 0) ? (int) $akunId : null,
                ':username'   => $username !== '' ? substr($username, 0, 100) : null,
                ':role'       => $role !== '' ? substr(strtolower($role), 0, 50) : null,
                ':aktivitas'  => substr((string) $aktivitas, 0, 50),
                ':modul'      => substr((string) $modul, 0, 100),
                ':deskripsi'  => $deskripsi !== '' ? (string) $deskripsi : null,
                ':method'     => substr($method, 0, 10),
                ':url'        => $url,
                ':ip_address' => $ip !== '' ? $ip : null,
                ':user_agent' => $ua !== '' ? $ua : null,
            ]);
        } catch (\Throwable $e) {
            // Jangan gagalkan request utama jika logging gagal atau tabel belum dimigrasi
        }
    }
}
