<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

require_login(['superadmin', 'panitia']);

$d = q("SELECT * FROM dokumen WHERE id = ?", [(int)($_GET['id'] ?? 0)])->fetch();
$path = $d ? UPLOAD_DIR . '/' . basename((string)$d['nama_file']) : '';

if (!$d || !is_file($path)) {
    http_response_code(404);
    exit('File dokumen tidak ditemukan.');
}

header('Content-Type: ' . $d['mime']);
header('Content-Disposition: inline; filename="' . preg_replace('/[^\w.\-]/', '_', (string)$d['nama_asli']) . '"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
