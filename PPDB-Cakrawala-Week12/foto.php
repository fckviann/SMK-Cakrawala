<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$p = pendaftar_by_token((string)($_GET['no'] ?? ''), (string)($_GET['t'] ?? ''));
$d = $p ? q("SELECT * FROM dokumen WHERE pendaftar_id = ? AND jenis = 'foto'", [$p['id']])->fetch() : null;
$path = $d ? UPLOAD_DIR . '/' . basename((string)$d['nama_file']) : '';

if (!$d || !is_file($path)) {
    http_response_code(404);
    exit('Foto tidak ditemukan');
}

header('Content-Type: image/jpeg');
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=300');
header('X-Content-Type-Options: nosniff');
readfile($path);
