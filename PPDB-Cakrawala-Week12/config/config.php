<?php
declare(strict_types=1);

$detectedBase = '/PPDB-Cakrawala-Week12';
if (!empty($_SERVER['DOCUMENT_ROOT'])) {
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT']);
    $projRoot = realpath(__DIR__ . '/..');
    if ($docRoot !== false && $projRoot !== false) {
        $docNorm = rtrim(str_replace('\\', '/', $docRoot), '/');
        $projNorm = rtrim(str_replace('\\', '/', $projRoot), '/');
        if (stripos($projNorm, $docNorm) === 0) {
            $detectedBase = substr($projNorm, strlen($docNorm));
        }
    }
}

$baseUrl = getenv('PPDB_BASE') !== false ? (string)getenv('PPDB_BASE') : $detectedBase;
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$defaultAppUrl = $scheme . '://' . $host . rtrim($baseUrl, '/');

return [
    'db' => [
        'host' => getenv('PPDB_DB_HOST') ?: 'localhost',
        'name' => getenv('PPDB_DB_NAME') ?: 'ppdb_cakrawala',
        'user' => getenv('PPDB_DB_USER') ?: 'root',
        'pass' => getenv('PPDB_DB_PASS') ?: '',
    ],
    'base_url' => $baseUrl,
    'app_url'  => getenv('PPDB_APP_URL') ?: $defaultAppUrl,
    'app_name' => 'PPDB Cakrawala',
    'sekolah'  => 'SMK Cakrawala',
    'payment' => [
        'mode'          => getenv('PPDB_PAY_MODE') ?: 'simulator',
        'server_key'    => getenv('MIDTRANS_SERVER_KEY') ?: 'SB-Mid-server-ISI-DI-SINI',
        'is_production' => false,
    ],
    'upload_max_bytes'  => 2 * 1024 * 1024,
    'batas_login_gagal' => 5,
];
