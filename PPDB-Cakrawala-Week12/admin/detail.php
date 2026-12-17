<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

require_login(['superadmin', 'panitia']);

$id = (int)($_GET['id'] ?? 0);
$p = q(
    "SELECT p.*, j.kode AS kode_jurusan, j.nama AS jurusan, g.nama AS gelombang
     FROM pendaftar p
     JOIN jurusan j ON j.id = p.jurusan_id
     JOIN gelombang g ON g.id = p.gelombang_id
     WHERE p.id = ?",
    [$id]
)->fetch();

if (!$p) {
    http_response_code(404);
    exit('Data pendaftar tidak ditemukan.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = (string)($_POST['aksi'] ?? '');
    if ($aksi === 'verifikasi') {
        [$ok, $why] = bisa_diverifikasi($id);
        if ($ok) {
            q("UPDATE pendaftar SET status = 'terverifikasi', catatan = NULL WHERE id = ?", [$id]);
            audit('verifikasi', $p['no_pendaftaran']);
            flash('ok', 'Berkas pendaftar berhasil diverifikasi.');
        } else {
            flash('err', $why);
        }
    } elseif ($aksi === 'tolak') {
        $cat = trim((string)($_POST['catatan'] ?? ''));
        if ($cat === '') {
            flash('err', 'Alasan penolakan wajib diisi.');
        } elseif (!in_array($p['status'], ['menunggu_pembayaran', 'terbayar'], true)) {
            flash('err', 'Status pendaftar saat ini tidak dapat ditolak.');
        } else {
            q("UPDATE pendaftar SET status = 'ditolak', catatan = ? WHERE id = ?", [$cat, $id]);
            audit('tolak', $p['no_pendaftaran'] . ': ' . $cat);
            flash('ok', 'Pendaftar ditolak dengan catatan.');
        }
    }
    redirect('admin/detail.php?id=' . $id);
}

$docs = q("SELECT * FROM dokumen WHERE pendaftar_id = ? ORDER BY id", [$id])->fetchAll();
$pays = q("SELECT * FROM pembayaran WHERE pendaftar_id = ? ORDER BY id DESC", [$id])->fetchAll();
$fotoDoc = null;
foreach ($docs as $d0) {
    if ($d0['jenis'] === 'foto') {
        $fotoDoc = $d0;
        break;
    }
}

page_header('Detail Pendaftar', true);
?>
<div class="surface">
  <div class="detail-header">
    <div class="detail-identity">
      <?php if ($fotoDoc): ?>
        <img
          class="foto-detail"
          alt="Pas foto <?= e($p['nama']) ?>"
          src="<?= e(url('admin/dokumen.php?id=' . (int)$fotoDoc['id'])) ?>"
        >
      <?php endif; ?>
      <div>
        <h2><?= e($p['nama']) ?></h2>
        <p class="num"><strong><?= e($p['no_pendaftaran']) ?></strong> · <?= status_badge($p['status']) ?></p>
        <p class="muted"><?= e($p['kode_jurusan'] . ' — ' . $p['jurusan']) ?> · <?= e($p['gelombang']) ?></p>
        <?php if ($fotoDoc): ?>
          <small>Pas foto 3x4 standar (354&times;472 px · <?= round((int)$fotoDoc['ukuran'] / 1024) ?> KB · JPEG)</small>
        <?php endif; ?>
      </div>
    </div>
    <div>
      <a class="btn btn-outline btn-sm" href="<?= e(url('admin/pendaftar.php')) ?>">&larr; Kembali ke Daftar</a>
    </div>
  </div>

  <?php if ($p['catatan']): ?>
    <div class="alert alert-info"><strong>Catatan Panitia:</strong> <?= e($p['catatan']) ?></div>
  <?php endif; ?>

  <h3>Biodata Pendaftar</h3>
  <div class="table-wrap">
    <table class="kv-table">
      <tr><th>NIK</th><td class="num"><?= e($p['nik']) ?></td></tr>
      <tr><th>Tempat, Tanggal Lahir</th><td><?= e($p['tempat_lahir'] . ', ' . format_tanggal_id($p['tgl_lahir'])) ?> (usia <?= hitung_usia($p['tgl_lahir']) ?> tahun)</td></tr>
      <tr><th>Jenis Kelamin / Agama</th><td><?= $p['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?> / <?= e($p['agama']) ?></td></tr>
      <tr><th>Kontak</th><td><?= e($p['no_hp']) ?> · <?= e($p['email']) ?></td></tr>
      <tr><th>Sekolah Asal</th><td><?= e($p['sekolah_asal']) ?></td></tr>
      <tr><th>Nilai Rata-rata Rapor</th><td class="num"><strong><?= e($p['nilai_rata']) ?></strong></td></tr>
      <tr><th>Alamat Lengkap</th><td><?= e($p['alamat']) ?></td></tr>
      <tr><th>Waktu Pendaftaran</th><td class="num"><?= e($p['created_at']) ?></td></tr>
    </table>
  </div>

  <h3>Berkas &amp; Dokumen Unggahan</h3>
  <ul class="doc-list">
    <?php foreach ($docs as $d): ?>
      <li class="doc-item">
        <div class="doc-item-info">
          <strong><?= e(JENIS_DOKUMEN[$d['jenis']] ?? $d['jenis']) ?></strong>
          <small><?= e($d['nama_asli']) ?> (<?= max(1, (int)round((int)$d['ukuran'] / 1024)) ?> KB)</small>
        </div>
        <a class="btn btn-outline btn-sm" target="_blank" rel="noopener" href="<?= e(url('admin/dokumen.php?id=' . (int)$d['id'])) ?>">Lihat</a>
      </li>
    <?php endforeach; ?>
  </ul>

  <h3>Riwayat Pembayaran</h3>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Order ID</th>
          <th>Jumlah</th>
          <th>Status</th>
          <th>Metode</th>
          <th>Waktu Bayar</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pays as $b): ?>
          <tr>
            <td class="num"><?= e($b['order_id']) ?></td>
            <td class="num"><?= e(rupiah($b['jumlah'])) ?></td>
            <td><?= pay_badge($b['status']) ?></td>
            <td><?= e($b['metode'] ?: '-') ?></td>
            <td class="num"><?= e($b['paid_at'] ?: '-') ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$pays): ?>
          <tr><td colspan="5" class="empty-cell">Belum ada tagihan pembayaran.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($p['status'] === 'terbayar' || $p['status'] === 'menunggu_pembayaran'): ?>
    <div class="verify-box">
      <h3>Tindakan Verifikasi Panitia</h3>
      <?php if ($p['status'] === 'terbayar'): ?>
        <form method="POST" class="actions-row" data-confirm="Verifikasi berkas pendaftar ini?">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="verifikasi">
          <button type="submit" class="btn-teal">Verifikasi Berkas</button>
        </form>
      <?php endif; ?>

      <form method="POST" class="form-section" data-confirm="Tolak pendaftaran ini?">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="tolak">
        <div class="field">
          <label for="catatan-tolak">Alasan Penolakan</label>
          <input type="text" id="catatan-tolak" name="catatan" placeholder="Tuliskan alasan penolakan berkas dengan jelas">
        </div>
        <button type="submit" class="btn-danger">Tolak Pendaftar</button>
      </form>
    </div>
  <?php endif; ?>
</div>
<?php page_footer();
