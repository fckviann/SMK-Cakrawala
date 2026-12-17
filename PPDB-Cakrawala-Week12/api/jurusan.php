<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit(json_encode(['error' => 'Method not allowed']));
}

$rows = q(
    "SELECT j.kode, j.nama, j.kuota,
            (SELECT COUNT(*) FROM pendaftar p WHERE p.jurusan_id = j.id AND p.status <> 'ditolak') AS jumlah_pendaftar
     FROM jurusan j WHERE j.aktif = 1 ORDER BY j.id"
)->fetchAll();
$g = gelombang_aktif();

echo json_encode([
    'sekolah'         => $config['sekolah'],
    'tahun_ajaran'    => setting('tahun_ajaran', '2027/2028'),
    'gelombang_aktif' => $g ? $g['nama'] : null,
    'data'            => $rows,
], JSON_UNESCAPED_UNICODE);
