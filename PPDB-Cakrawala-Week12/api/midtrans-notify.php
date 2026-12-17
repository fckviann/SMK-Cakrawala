<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['error' => 'POST only']));
}

$n = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($n)) {
    http_response_code(400);
    exit(json_encode(['error' => 'Invalid JSON']));
}

[$ok, $msg, $code] = proses_notifikasi($n);
http_response_code($code);
echo json_encode(['ok' => $ok, 'message' => $msg]);
