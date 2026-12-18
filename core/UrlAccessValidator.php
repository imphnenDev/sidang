<?php

class UrlAccessValidator
{
    public static function assertAccessible($url, $timeoutSeconds = 5)
    {
        $url = trim((string) $url);
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new InvalidArgumentException('Link file wajib berupa URL yang valid.');
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Link file harus menggunakan HTTP atau HTTPS.');
        }

        if (!function_exists('curl_init')) {
            throw new RuntimeException('Ekstensi CURL tidak tersedia untuk memeriksa link file.');
        }

        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_NOBODY => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => min(3, (int) $timeoutSeconds),
            CURLOPT_TIMEOUT => (int) $timeoutSeconds,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERAGENT => 'SIDANG-URL-Validator/1.0',
        ]);
        curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($status >= 200 && $status < 400) {
            self::assertFileResourceUrl($url);
            return;
        }

        if ($status === 405 || $status === 501) {
            $curl = curl_init($url);
            curl_setopt_array($curl, [
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_CONNECTTIMEOUT => min(3, (int) $timeoutSeconds),
                CURLOPT_TIMEOUT => (int) $timeoutSeconds,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_USERAGENT => 'SIDANG-URL-Validator/1.0',
                CURLOPT_RANGE => '0-0',
            ]);
            curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $error = curl_error($curl);
            curl_close($curl);

            if ($status >= 200 && $status < 400) {
                self::assertFileResourceUrl($url);
                return;
            }
        }

        if (in_array($status, [401, 403], true)) {
            throw new RuntimeException('Link file tidak dapat diakses publik (HTTP ' . $status . '). Pastikan izin berbagi file diatur agar dapat dilihat oleh dosen.');
        }

        $detail = $error !== '' ? ': ' . $error : '';
        throw new RuntimeException('Link file tidak dapat diakses (HTTP ' . $status . ')' . $detail);
    }

    private static function assertFileResourceUrl(string $url): void
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        $query = trim((string) parse_url($url, PHP_URL_QUERY));
        if ($host === '' || ($path === '' && $query === '')) {
            throw new InvalidArgumentException('Link wajib mengarah langsung ke file atau dokumen laporan, bukan hanya halaman utama situs.');
        }
    }
}
