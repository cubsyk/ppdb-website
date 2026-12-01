<?php
declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require_login();

$f = $_GET['f'] ?? '';
$f = str_replace(['..', "\0"], '', $f);
$f = ltrim($f, '/\\');

if ($f === '') {
    http_response_code(400);
    exit('Parameter file kosong.');
}

/* 1. Cek jika file fisik masih ada di disk */
$candidates = [
    __DIR__ . '/' . $f,
    __DIR__ . '/uploads/' . basename($f),
];

foreach ($candidates as $path) {
    if (is_file($path) && is_readable($path)) {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png'         => 'image/png',
            'webp'        => 'image/webp',
            'pdf'         => 'application/pdf',
            default       => mime_content_type($path) ?: 'application/octet-stream',
        };
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, max-age=3600');
        readfile($path);
        exit;
    }
}

/* 2. Fallback dari Database (Solusi permanen untuk Wasmer) */
try {
    $stmt = $pdo->prepare("SELECT file_data, mime_type, path_file FROM dokumen WHERE path_file = ? OR path_file LIKE ? LIMIT 1");
    $stmt->execute([$f, '%' . basename($f)]);
    $row = $stmt->fetch();

    if (!$row || empty($row['file_data'])) {
        $stmt2 = $pdo->prepare("SELECT file_data, mime_type, bukti_file AS path_file FROM pembayaran WHERE bukti_file = ? OR bukti_file LIKE ? LIMIT 1");
        $stmt2->execute([$f, '%' . basename($f)]);
        $row = $stmt2->fetch();
    }

    if ($row && !empty($row['file_data'])) {
        $ext = strtolower(pathinfo((string)$row['path_file'], PATHINFO_EXTENSION));
        $mime = !empty($row['mime_type']) ? $row['mime_type'] : match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png'         => 'image/png',
            'webp'        => 'image/webp',
            'pdf'         => 'application/pdf',
            default       => 'application/octet-stream',
        };
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . strlen($row['file_data']));
        readfile('data://application/octet-stream;base64,' . base64_encode($row['file_data']));
        exit;
    }
} catch (Throwable $e) {
    // Abaikan jika kolom belum ada
}

http_response_code(404);
exit('File tidak ditemukan di server maupun database.');
