<?php

class UrlAccessValidator
{
    public static function assertAccessible($url, $timeoutSeconds = 5)
    {
        $url = trim((string) $url);
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new InvalidArgumentException('Link file wajib berupa URL yang valid.');
        }

        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Link file harus menggunakan HTTP atau HTTPS.');
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '') {
            throw new InvalidArgumentException('Link file tidak memiliki host yang valid.');
        }

        // Proteksi SSRF: tolak localhost dan IP privat/reserved
        if ($host === 'localhost' || substr($host, -6) === '.local') {
            throw new InvalidArgumentException('Link file tidak boleh mengarah ke jaringan lokal.');
        }
        $resolvedIp = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
        if (filter_var($resolvedIp, FILTER_VALIDATE_IP) !== false
            && filter_var($resolvedIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            throw new InvalidArgumentException('Link file tidak dapat diakses (alamat IP privat atau lokal tidak diizinkan).');
        }

        // Wajib berupa tautan dokumen/file, bukan sekadar beranda situs
        $path = trim((string) ($parts['path'] ?? ''), '/');
        $query = trim((string) ($parts['query'] ?? ''));
        if ($path === '' && $query === '') {
            throw new InvalidArgumentException('Link file harus mengarah langsung ke dokumen laporan, bukan beranda situs.');
        }

        if (!function_exists('curl_init')) {
            throw new RuntimeException('Ekstensi CURL tidak tersedia untuk memeriksa link file.');
        }

        $response = self::probeUrl($url, $timeoutSeconds, true);
        if ($response['status'] === 405 || $response['status'] === 501 || $response['status'] === 403) {
            $response = self::probeUrl($url, $timeoutSeconds, false);
        }

        $finalHost = strtolower((string) parse_url((string) $response['effective_url'], PHP_URL_HOST));
        if ($finalHost === 'accounts.google.com') {
            throw new RuntimeException('Link Google Drive/Docs masih bersifat privat. Ubah akses berbagi menjadi "Siapa saja yang memiliki link" (Anyone with the link).');
        }

        if ($response['status'] >= 200 && $response['status'] < 400) {
            return;
        }

        $detail = $response['error'] !== '' ? ': ' . $response['error'] : '';
        throw new RuntimeException('Link file tidak dapat diakses (HTTP ' . $response['status'] . ')' . $detail);
    }

    private static function probeUrl($url, $timeoutSeconds, $headOnly)
    {
        $curl = curl_init($url);
        $opts = [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_CONNECTTIMEOUT => min(3, (int) $timeoutSeconds),
            CURLOPT_TIMEOUT        => (int) $timeoutSeconds,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; SIDANG-URL-Validator/1.0)',
        ];

        if ($headOnly) {
            $opts[CURLOPT_NOBODY] = true;
        } else {
            $opts[CURLOPT_RANGE] = '0-0';
        }

        // Di Windows/XAMPP lokal yang tidak memiliki CA bundle terkonfigurasi, fallback tanpa verifikasi CA jika SSL gagal
        curl_setopt_array($curl, $opts);
        curl_exec($curl);
        $errno = curl_errno($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        $effectiveUrl = (string) curl_getinfo($curl, CURLINFO_EFFECTIVE_URL);
        curl_close($curl);

        if ($status === 0 && in_array($errno, [60, 77], true)) {
            $curl = curl_init($url);
            $opts[CURLOPT_SSL_VERIFYPEER] = false;
            $opts[CURLOPT_SSL_VERIFYHOST] = 0;
            curl_setopt_array($curl, $opts);
            curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $error = curl_error($curl);
            $effectiveUrl = (string) curl_getinfo($curl, CURLINFO_EFFECTIVE_URL);
            curl_close($curl);
        }

        return [
            'status'        => $status,
            'error'         => $error,
            'effective_url' => $effectiveUrl,
        ];
    }
}
