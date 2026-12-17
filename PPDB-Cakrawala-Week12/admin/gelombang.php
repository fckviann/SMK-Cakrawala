<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

require_login(['superadmin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = (string)($_POST['aksi'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $nama = trim((string)($_POST['nama'] ?? ''));
    $m = (string)($_POST['tgl_mulai'] ?? '');
    $s = (string)($_POST['tgl_selesai'] ?? '');
    $biaya = (int)($_POST['biaya'] ?? 0);
    $aktif = isset($_POST['aktif']) ? 1 : 0;

    try {
        if ($aksi === 'hapus') {
            if ((int)q("SELECT COUNT(*) c FROM pendaftar WHERE gelombang_id = ?", [$id])->fetch()['c'] > 0) {
                throw new RuntimeException('Gelombang sudah memiliki pendaftar, nonaktifkan saja.');
            }
            q("DELETE FROM gelombang WHERE id = ?", [$id]);
            flash('ok', 'Gelombang berhasil dihapus.');
        } else {
            if ($nama === '' || !strtotime($m) || !strtotime($s) || $m > $s || $biaya < 0) {
                throw new RuntimeException('Nama, rentang tanggal (mulai <= selesai), dan biaya (>= 0) wajib valid.');
            }
            if ($aksi === 'tambah') {
                q("INSERT INTO gelombang (nama, tgl_mulai, tgl_selesai, biaya, aktif) VALUES (?,?,?,?,?)", [$nama, $m, $s, $biaya, $aktif]);
            } else {
                q("UPDATE gelombang SET nama = ?, tgl_mulai = ?, tgl_selesai = ?, biaya = ?, aktif = ? WHERE id = ?", [$nama, $m, $s, $biaya, $aktif, $id]);
            }
            flash('ok', 'Data gelombang berhasil disimpan.');
        }
        audit('gelombang_' . $aksi, $nama ?: (string)$id);
    } catch (RuntimeException $ex) {
        flash('err', $ex->getMessage());
    }
    redirect('admin/gelombang.php');
}

$rows = q("SELECT * FROM gelombang ORDER BY tgl_mulai")->fetchAll();
page_header('Gelombang Pendaftaran', true);
?>
<div class="alert alert-info">Pendaftaran publik hanya dibuka apabila terdapat gelombang berstatus <strong>aktif</strong> dan tanggal hari ini berada dalam rentang tanggal mulai–selesai.</div>

<div class="surface">
  <h2>Kelola Gelombang Pendaftaran</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Nama Gelombang</th>
          <th>Tanggal Mulai</th>
          <th>Tanggal Selesai</th>
          <th>Biaya (Rp)</th>
          <th>Aktif</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): $f = 'f' . (int)$r['id']; ?>
        <tr>
          <td>
            <form id="<?= $f ?>" method="POST"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"></form>
            <input form="<?= $f ?>" class="input-compact" type="text" name="nama" value="<?= e($r['nama']) ?>" required>
          </td>
          <td><input form="<?= $f ?>" class="input-compact" type="date" name="tgl_mulai" value="<?= e($r['tgl_mulai']) ?>" required></td>
          <td><input form="<?= $f ?>" class="input-compact" type="date" name="tgl_selesai" value="<?= e($r['tgl_selesai']) ?>" required></td>
          <td><input form="<?= $f ?>" class="input-compact w-md" type="number" name="biaya" value="<?= (int)$r['biaya'] ?>" min="0" required></td>
          <td><input form="<?= $f ?>" type="checkbox" name="aktif" <?= $r['aktif'] ? 'checked' : '' ?>></td>
          <td>
            <div class="inline-form">
              <button form="<?= $f ?>" name="aksi" value="ubah" class="btn-sm">Simpan</button>
              <button form="<?= $f ?>" name="aksi" value="hapus" class="btn-sm btn-danger" formnovalidate>Hapus</button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <tr>
          <td>
            <form id="fnew" method="POST"><?= csrf_field() ?></form>
            <input form="fnew" class="input-compact" type="text" name="nama" placeholder="Gelombang 2" required>
          </td>
          <td><input form="fnew" class="input-compact" type="date" name="tgl_mulai" required></td>
          <td><input form="fnew" class="input-compact" type="date" name="tgl_selesai" required></td>
          <td><input form="fnew" class="input-compact w-md" type="number" name="biaya" value="250000" min="0" required></td>
          <td><input form="fnew" type="checkbox" name="aktif" checked></td>
          <td><button form="fnew" name="aksi" value="tambah" class="btn-sm btn-teal">+ Tambah</button></td>
        </tr>
      </tbody>
    </table>
  </div>
</div>
<?php page_footer();
