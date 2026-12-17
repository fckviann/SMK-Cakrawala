<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

require_login(['superadmin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = (string)($_POST['aksi'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $kode = strtoupper(trim((string)($_POST['kode'] ?? '')));
    $nama = trim((string)($_POST['nama'] ?? ''));
    $kuota = (int)($_POST['kuota'] ?? 0);
    $aktif = isset($_POST['aktif']) ? 1 : 0;

    try {
        if ($aksi === 'hapus') {
            if ((int)q("SELECT COUNT(*) c FROM pendaftar WHERE jurusan_id = ?", [$id])->fetch()['c'] > 0) {
                throw new RuntimeException('Jurusan sudah memiliki pendaftar, nonaktifkan saja.');
            }
            q("DELETE FROM jurusan WHERE id = ?", [$id]);
            audit('jurusan_hapus', (string)$id);
            flash('ok', 'Jurusan berhasil dihapus.');
        } else {
            if (!preg_match('/^[A-Z0-9]{2,10}$/', $kode) || $nama === '' || $kuota < 1) {
                throw new RuntimeException('Kode (2–10 huruf/angka), nama jurusan, dan kuota (minimal 1) wajib valid.');
            }
            if ($aksi === 'tambah') {
                q("INSERT INTO jurusan (kode, nama, kuota, aktif) VALUES (?,?,?,?)", [$kode, $nama, $kuota, $aktif]);
            } else {
                q("UPDATE jurusan SET kode = ?, nama = ?, kuota = ?, aktif = ? WHERE id = ?", [$kode, $nama, $kuota, $aktif, $id]);
            }
            audit('jurusan_' . $aksi, $kode);
            flash('ok', 'Data jurusan berhasil disimpan.');
        }
    } catch (RuntimeException $ex) {
        flash('err', $ex->getMessage());
    } catch (PDOException $ex) {
        flash('err', 'Gagal menyimpan jurusan (kode mungkin sudah digunakan).');
    }
    redirect('admin/jurusan.php');
}

$rows = q("SELECT * FROM jurusan ORDER BY id")->fetchAll();
page_header('Jurusan & Kuota', true);
?>
<div class="surface">
  <h2>Kelola Kompetensi Keahlian &amp; Kuota</h2>
  <p class="muted">Atur daftar kompetensi keahlian aktif dan daya tampung kursi SMK Cakrawala.</p>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Kode</th>
          <th>Nama Kompetensi Keahlian</th>
          <th>Kuota</th>
          <th>Aktif</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): $f = 'f' . (int)$r['id']; ?>
        <tr>
          <td>
            <form id="<?= $f ?>" method="POST"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"></form>
            <input form="<?= $f ?>" class="input-compact w-sm" type="text" name="kode" value="<?= e($r['kode']) ?>" required>
          </td>
          <td><input form="<?= $f ?>" class="input-compact" type="text" name="nama" value="<?= e($r['nama']) ?>" required></td>
          <td><input form="<?= $f ?>" class="input-compact w-sm" type="number" name="kuota" value="<?= (int)$r['kuota'] ?>" min="1" required></td>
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
            <input form="fnew" class="input-compact w-sm" type="text" name="kode" placeholder="KODE" required>
          </td>
          <td><input form="fnew" class="input-compact" type="text" name="nama" placeholder="Nama jurusan baru" required></td>
          <td><input form="fnew" class="input-compact w-sm" type="number" name="kuota" value="36" min="1" required></td>
          <td><input form="fnew" type="checkbox" name="aktif" checked></td>
          <td><button form="fnew" name="aksi" value="tambah" class="btn-sm btn-teal">+ Tambah</button></td>
        </tr>
      </tbody>
    </table>
  </div>
</div>
<?php page_footer();
