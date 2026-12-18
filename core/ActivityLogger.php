<?php

require_once __DIR__ . '/../config/database.php';

class ActivityLogger
{
    private static $detailColumnChecked = false;
    private static $hasDetailColumn = false;

    public static function log($aktivitas, $modul, $deskripsi = '', $akunId = null, $username = null, $role = null, $detailError = null)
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

            $detailStr = self::normalizeDetail($detailError);
            $includeDetail = $detailStr !== null && self::ensureDetailColumn($conn);

            if ($includeDetail) {
                $stmt = $conn->prepare(
                    "INSERT INTO log_aktivitas
                        (akun_id, username, role, aktivitas, modul, deskripsi, detail_error, method, url, ip_address, user_agent)
                     VALUES
                        (:akun_id, :username, :role, :aktivitas, :modul, :deskripsi, :detail_error, :method, :url, :ip_address, :user_agent)"
                );
                $stmt->bindValue(':detail_error', $detailStr, PDO::PARAM_STR);
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO log_aktivitas
                        (akun_id, username, role, aktivitas, modul, deskripsi, method, url, ip_address, user_agent)
                     VALUES
                        (:akun_id, :username, :role, :aktivitas, :modul, :deskripsi, :method, :url, :ip_address, :user_agent)"
                );
            }

            $stmt->bindValue(':akun_id', ($akunId !== null && (int) $akunId > 0) ? (int) $akunId : null, ($akunId !== null && (int) $akunId > 0) ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':username', $username !== '' ? substr($username, 0, 100) : null, $username !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindValue(':role', $role !== '' ? substr(strtolower($role), 0, 50) : null, $role !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindValue(':aktivitas', substr((string) $aktivitas, 0, 50), PDO::PARAM_STR);
            $stmt->bindValue(':modul', substr((string) $modul, 0, 100), PDO::PARAM_STR);
            $stmt->bindValue(':deskripsi', $deskripsi !== '' ? (string) $deskripsi : null, $deskripsi !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindValue(':method', substr($method, 0, 10), PDO::PARAM_STR);
            $stmt->bindValue(':url', $url, PDO::PARAM_STR);
            $stmt->bindValue(':ip_address', $ip !== '' ? $ip : null, $ip !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindValue(':user_agent', $ua !== '' ? $ua : null, $ua !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->execute();
        } catch (\Throwable $e) {
            // Jangan gagalkan request utama jika logging gagal atau tabel belum dimigrasi
        }
    }

    public static function logError($modul, $deskripsi, $exceptionOrDetail = null, $statusCode = 500)
    {
        $detail = self::formatErrorDetail($exceptionOrDetail, $statusCode);
        self::log('error', $modul, $deskripsi, null, null, null, $detail);
    }

    private static function formatErrorDetail($exceptionOrDetail, $statusCode = 500)
    {
        $lines = [
            'HTTP Status : ' . (int) $statusCode,
            'Method      : ' . strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'CLI')),
            'Request URI : ' . (string) ($_SERVER['REQUEST_URI'] ?? '-'),
        ];

        if ($exceptionOrDetail instanceof \Throwable) {
            $lines[] = 'Exception   : ' . get_class($exceptionOrDetail);
            $lines[] = 'Code        : ' . (string) $exceptionOrDetail->getCode();
            $lines[] = 'Message     : ' . $exceptionOrDetail->getMessage();
            $lines[] = 'Location    : ' . $exceptionOrDetail->getFile() . ':' . $exceptionOrDetail->getLine();
            $lines[] = '';
            $lines[] = 'Stack Trace:';
            $lines[] = $exceptionOrDetail->getTraceAsString();

            $prev = $exceptionOrDetail->getPrevious();
            if ($prev instanceof \Throwable) {
                $lines[] = '';
                $lines[] = 'Caused By   : ' . get_class($prev) . ' (' . $prev->getMessage() . ') at ' . $prev->getFile() . ':' . $prev->getLine();
            }
        } elseif (is_array($exceptionOrDetail)) {
            $json = json_encode($exceptionOrDetail, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json !== false) {
                $lines[] = '';
                $lines[] = 'Context:';
                $lines[] = $json;
            }
        } elseif (is_string($exceptionOrDetail) && trim($exceptionOrDetail) !== '') {
            $lines[] = '';
            $lines[] = 'Detail:';
            $lines[] = trim($exceptionOrDetail);
        }

        return implode("\n", $lines);
    }

    private static function normalizeDetail($detailError)
    {
        if ($detailError === null) {
            return null;
        }
        if ($detailError instanceof \Throwable) {
            return self::formatErrorDetail($detailError);
        }
        if (is_array($detailError)) {
            $json = json_encode($detailError, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return $json !== false ? $json : null;
        }
        $str = trim((string) $detailError);
        return $str !== '' ? substr($str, 0, 65000) : null;
    }

    private static function ensureDetailColumn(PDO $conn)
    {
        if (self::$detailColumnChecked) {
            return self::$hasDetailColumn;
        }
        self::$detailColumnChecked = true;

        try {
            $stmt = $conn->query("SHOW COLUMNS FROM log_aktivitas LIKE 'detail_error'");
            if ($stmt !== false && $stmt->fetchColumn() !== false) {
                self::$hasDetailColumn = true;
                return true;
            }

            $conn->exec("ALTER TABLE log_aktivitas ADD COLUMN detail_error LONGTEXT NULL AFTER deskripsi");
            self::$hasDetailColumn = true;
            return true;
        } catch (\Throwable $e) {
            self::$hasDetailColumn = false;
            return false;
        }
    }
}
