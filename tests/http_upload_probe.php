<?php

require_once __DIR__ . '/../core/UploadEvidenceValidator.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'POST required']);
    exit();
}

try {
    $validated = UploadEvidenceValidator::validate(
        is_array($_FILES['bukti_foto'] ?? null) ? $_FILES['bukti_foto'] : []
    );
    echo json_encode([
        'ok' => true,
        'mime' => $validated['mime'],
        'name' => $validated['name'],
        'bytes' => strlen($validated['bytes']),
    ]);
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
