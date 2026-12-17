<?php
declare(strict_types=1);

$config = require __DIR__ . '/../config/config.php';
define('BASE', rtrim((string)$config['base_url'], '/'));
define('UPLOAD_DIR', __DIR__ . '/../storage/uploads');

date_default_timezone_set('Asia/Jakarta');

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; font-src 'self'; frame-ancestors 'none'; form-action 'self' https://app.sandbox.midtrans.com https://app.midtrans.com");

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_name('PPDBCAKRAWALASESS');
session_start();

set_exception_handler(function (Throwable $t) {
    error_log('[PPDB Cakrawala] ' . $t->getMessage() . ' @ ' . $t->getFile() . ':' . $t->getLine());
    http_response_code(500);
    exit('Terjadi kesalahan pada server. Silakan coba lagi.');
});

function db(): PDO
{
    static $pdo = null;
    global $config;
    if (!$pdo) {
        $c = $config['db'];
        $pdo = new PDO(
            "mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4",
            $c['user'],
            $c['pass'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    $target = str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
        ? $path
        : url($path);
    header('Location: ' . $target);
    exit;
}

function rupiah($n): string
{
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function flash(?string $type = null, ?string $msg = null): ?array
{
    if ($type !== null) {
        $_SESSION['flash'] = [$type, $msg];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function setting(string $k, string $default = ''): string
{
    $r = q("SELECT v FROM settings WHERE k = ?", [$k])->fetch();
    return $r ? (string)$r['v'] : $default;
}

function set_setting(string $k, string $v): void
{
    q("INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)", [$k, $v]);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['_csrf'] ?? ''))) {
        http_response_code(419);
        exit('Token CSRF tidak valid atau kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

function auth_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(array $roles = []): array
{
    $u = auth_user();
    if (!$u) {
        redirect('admin/login.php');
    }
    if ($roles && !in_array($u['role'], $roles, true)) {
        http_response_code(403);
        exit('Akses ditolak: peran Anda tidak diizinkan membuka halaman ini.');
    }
    return $u;
}

function audit(string $aksi, string $detail = ''): void
{
    q(
        "INSERT INTO audit_log (user_id, aksi, detail, ip) VALUES (?,?,?,?)",
        [auth_user()['id'] ?? null, $aksi, mb_substr($detail, 0, 255), client_ip()]
    );
}

function login_terkunci(): bool
{
    global $config;
    $n = q(
        "SELECT COUNT(*) c FROM login_attempts WHERE ip = ? AND waktu > (NOW() - INTERVAL 15 MINUTE)",
        [client_ip()]
    )->fetch()['c'];
    return (int)$n >= (int)$config['batas_login_gagal'];
}

require_once __DIR__ . '/ppdb.php';
require_once __DIR__ . '/PaymentGateway.php';
require_once __DIR__ . '/layout.php';
