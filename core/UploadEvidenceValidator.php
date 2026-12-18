<?php

class UploadEvidenceValidator
{
    public const MAX_BYTES = 2 * 1024 * 1024;

    public static function validate(array $file)
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Foto bukti bimbingan wajib dipilih.');
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size < 1 || $size > self::MAX_BYTES) {
            throw new InvalidArgumentException('Foto bukti bimbingan maksimal 2 MB.');
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_file($tmpName)) {
            throw new InvalidArgumentException('Foto bukti bimbingan tidak dapat dibaca.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new InvalidArgumentException('Foto bukti harus berformat JPG, PNG, atau WebP.');
        }

        $bytes = file_get_contents($tmpName);
        if ($bytes === false) {
            throw new InvalidArgumentException('Foto bukti bimbingan gagal dibaca. Silakan pilih ulang.');
        }

        return [
            'bytes' => $bytes,
            'base64' => base64_encode($bytes),
            'mime' => $mime,
            'name' => basename((string) ($file['name'] ?? 'bukti-bimbingan')),
        ];
    }

    public static function encodeForStorage($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        $str = (string) $value;
        if (self::isValidBase64ImagePayload($str)) {
            return $str;
        }
        return base64_encode($str);
    }

    public static function decodeStoredPhoto($stored)
    {
        if ($stored === null || $stored === '') {
            return '';
        }
        $str = (string) $stored;
        if (strpos($str, 'data:') === 0 && strpos($str, ';base64,') !== false) {
            $str = substr($str, strpos($str, ';base64,') + 8);
        }
        if (self::isValidBase64ImagePayload($str)) {
            $decoded = base64_decode($str, true);
            if ($decoded !== false) {
                return $decoded;
            }
        }
        return $str;
    }

    private static function isValidBase64ImagePayload(string $value): bool
    {
        if ($value === '' || !preg_match('/^[A-Za-z0-9+\/=\r\n]+$/', $value)) {
            return false;
        }
        $clean = preg_replace('/\s+/', '', $value);
        if ($clean === '' || strlen($clean) % 4 !== 0) {
            return false;
        }
        $decoded = base64_decode($clean, true);
        if ($decoded === false || $decoded === '') {
            return false;
        }
        // Cek signature JPEG/PNG/WebP agar data binary mentah tidak salah dianggap base64
        return strncmp($decoded, "\xFF\xD8\xFF", 3) === 0
            || strncmp($decoded, "\x89PNG\r\n\x1A\n", 8) === 0
            || (strlen($decoded) >= 12 && substr($decoded, 0, 4) === 'RIFF' && substr($decoded, 8, 4) === 'WEBP');
    }
}
