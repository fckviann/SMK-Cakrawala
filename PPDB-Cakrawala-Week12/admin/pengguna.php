<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

$me = require_login(['superadmin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = (string)($_POST['aksi'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    try {
        if ($aksi === 'tambah') {
            $un = trim((string)($_POST['username'] ?? ''));
            $pw = (string)($_POST['password'] ?? '');
            $nama = trim((string)($_POST['nama'] ?? ''));
            $role = (string)($_POST['role'] ?? '');
            if ($nama === '') {
                throw new RuntimeException('Nama pengguna wajib diisi.');
            }
            if (!preg_match('/^[a-z0-9_]{3,30}$/', $un)) {
                throw new RuntimeException('Username 3–30 karakter (huruf kecil, angka, underscore).');
            }
            if (strlen($pw) < 8) {
                throw new RuntimeException('Password minimal 8 karakter.');
            }
            if (!in_array($role, ['superadmin', 'panitia', 'keuangan'], true)) {
                throw new RuntimeException('Peran pengguna tidak valid.');
            }
            q(
                "INSERT INTO users (nama, username, password, role) VALUES (?,?,?,?)",
                [$nama, $un, password_hash($pw, PASSWORD_DEFAULT), $role]
            );
            audit('user_tambah', $un);
            flash('ok', 'Pengguna administrasi berhasil ditambahkan.');
        } elseif ($aksi === 'toggle') {
            if ($id === (int)$me['id']) {
                throw new RuntimeException('Tidak dapat menonaktifkan akun yang sedang digunakan.');
            }
            q("UPDATE users SET aktif = 1 - aktif WHERE id = ?", [$id]);
            audit('user_toggle', (string)$id);
            flash('ok', 'Status aktif pengguna berhasil diubah.');
        } elseif ($aksi === 'reset') {
            $pw = (string)($_POST['password'] ?? '');
            if (strlen($pw) < 8) {
                throw new RuntimeException('Password baru minimal 8 karakter.');
            }
            q("UPDATE users SET password = ? WHERE id = ?", [password_hash($pw, PASSWORD_DEFAULT), $id]);
            audit('user_reset', (string)$id);
            flash('ok', 'Password pengguna berhasil diperbarui.');
        }
    } catch (RuntimeException $ex) {
        flash('err', $ex->getMessage());
    } catch (PDOException $ex) {
        flash('err', 'Username sudah digunakan oleh akun lain.');
    }
    redirect('admin/pengguna.php');
}

$rows = q("SELECT * FROM users ORDER BY id")->fetchAll();
page_header('Pengguna & Peran', true);
?>
<div class="alert alert-info">
  <strong>Hak Akses:</strong> <strong>superadmin</strong> (seluruh menu) · <strong>panitia</strong> (pendaftar, verifikasi, seleksi, ekspor CSV) · <strong>keuangan</strong> (dashboard &amp; rekap pembayaran).
</div>

<div class="surface">
  <h2>Daftar Pengguna Administrasi</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Nama</th>
          <th>Username</th>
          <th>Peran</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= e($r['nama']) ?></td>
            <td class="num"><?= e($r['username']) ?></td>
            <td><span class="role-pill"><?= e($r['role']) ?></span></td>
            <td><?= $r['aktif'] ? '<span class="badge badge-terverifikasi">Aktif</span>' : '<span class="badge badge-ditolak">Nonaktif</span>' ?></td>
            <td>
              <div class="inline-form">
                <form method="POST" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <button name="aksi" value="toggle" class="btn-sm btn-outline">Aktif/Nonaktif</button>
                </form>
                <form method="POST" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <input class="input-compact w-md" type="password" name="password" placeholder="Password baru">
                  <button name="aksi" value="reset" class="btn-sm">Reset</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="surface">
  <h3>Tambah Pengguna Baru</h3>
  <form method="POST" class="row2">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="tambah">
    <div class="field">
      <label for="u-nama">Nama Lengkap</label>
      <input type="text" id="u-nama" name="nama" required>
    </div>
    <div class="field">
      <label for="u-username">Username</label>
      <input type="text" id="u-username" name="username" placeholder="huruf kecil, angka, _" required>
    </div>
    <div class="field">
      <label for="u-password">Password (minimal 8 karakter)</label>
      <input type="password" id="u-password" name="password" required>
    </div>
    <div class="field">
      <label for="u-role">Peran</label>
      <select id="u-role" name="role">
        <option value="panitia">panitia</option>
        <option value="keuangan">keuangan</option>
        <option value="superadmin">superadmin</option>
      </select>
    </div>
    <div class="actions-row">
      <button type="submit" class="btn-teal">Tambah Pengguna</button>
    </div>
  </form>
</div>
<?php page_footer();
