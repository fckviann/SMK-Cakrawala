<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
$p = pendaftar_by_token((string)($_GET['no'] ?? ''), (string)($_GET['token'] ?? ''));
if (!$p) {
    http_response_code(404);
    exit(json_encode(['error' => 'Data tidak ditemukan']));
}

$status = $p['status'];
if (in_array($status, ['lulus', 'cadangan', 'tidak_lulus'], true) && setting('pengumuman_dibuka') !== '1') {
    $status = 'terverifikasi';
}

echo json_encode([
    'no_pendaftaran' => $p['no_pendaftaran'],
    'nama'           => $p['nama'],
    'status'         => $status,
    'label'          => STATUS_LABEL[$status] ?? $status,
], JSON_UNESCAPED_UNICODE);
