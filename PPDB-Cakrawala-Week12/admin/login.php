<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

if (auth_user()) {
    redirect('admin/');
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim((string)($_POST['username'] ?? ''));
    if (login_terkunci()) {
        $err = 'Terlalu banyak percobaan gagal. Silakan coba lagi dalam 15 menit.';
    } else {
        $u = q("SELECT * FROM users WHERE username = ? AND aktif = 1", [$username])->fetch();
        $hash = $u['password'] ?? '$2y$10$usesomesillystringforsaltuQ2k8V2o0m1m4N7e3q9vZp0x6l7y1G';
        if ($u && password_verify((string)($_POST['password'] ?? ''), $hash)) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'       => (int)$u['id'],
                'username' => $u['username'],
                'nama'     => $u['nama'],
                'role'     => $u['role'],
            ];
            q("DELETE FROM login_attempts WHERE ip = ?", [client_ip()]);
            audit('login', $u['username']);
            redirect('admin/');
        }
        q("INSERT INTO login_attempts (ip, username) VALUES (?,?)", [client_ip(), mb_substr($username, 0, 50)]);
        $err = 'Username atau password salah.';
    }
}

page_header('Login Administrasi', true);
?>
<div class="auth-card">
  <h2>Login Panitia PPDB</h2>
  <p class="auth-sub">Masuk menggunakan akun administrasi SMK Cakrawala.</p>
  <?php if ($err): ?>
    <div class="alert alert-err" role="alert"><?= e($err) ?></div>
  <?php endif; ?>
  <form method="POST" autocomplete="off">
    <?= csrf_field() ?>
    <div class="field">
      <label for="username">Username</label>
      <input type="text" id="username" name="username" value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required>
    </div>
    <button type="submit" class="btn-navy btn-lg btn-block">Masuk ke Dashboard</button>
  </form>
</div>
<?php page_footer();
