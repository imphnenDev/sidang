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
            'bytes'  => $bytes,
            'base64' => base64_encode($bytes),
            'mime'   => $mime,
            'name'   => basename((string) ($file['name'] ?? 'bukti-bimbingan')),
        ];
    }
}
