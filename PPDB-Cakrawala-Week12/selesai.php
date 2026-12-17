<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$pay = q(
    "SELECT b.status, b.order_id, b.jumlah, p.no_pendaftaran, p.nama
     FROM pembayaran b
     JOIN pendaftar p ON p.id = b.pendaftar_id
     WHERE b.order_id = ?",
    [(string)($_GET['order_id'] ?? '')]
)->fetch();

page_header('Status Pembayaran');
?>
<div class="surface">
  <h2>Informasi Pembayaran</h2>
  <?php if ($pay): ?>
    <div class="table-wrap">
      <table class="kv-table">
        <tr><th>Order ID</th><td class="num"><?= e($pay['order_id']) ?></td></tr>
        <tr><th>No. Pendaftaran</th><td class="num"><strong><?= e($pay['no_pendaftaran']) ?></strong></td></tr>
        <tr><th>Nama Pendaftar</th><td><?= e($pay['nama']) ?></td></tr>
        <tr><th>Nominal</th><td class="num"><?= e(rupiah($pay['jumlah'])) ?></td></tr>
        <tr><th>Status Pembayaran</th><td><?= pay_badge($pay['status']) ?></td></tr>
      </table>
    </div>
    <?php if ($pay['status'] === 'pending'): ?>
      <div class="alert alert-info">Pembayaran sedang diproses. Status pendaftaran akan diperbarui otomatis setelah notifikasi gateway diterima.</div>
    <?php elseif ($pay['status'] === 'settlement'): ?>
      <div class="alert alert-ok">Pembayaran berhasil dikonfirmasi. Berkas Anda kini masuk antrean verifikasi panitia PPDB SMK Cakrawala.</div>
    <?php else: ?>
      <div class="alert alert-err">Transaksi berstatus <?= e(strtoupper($pay['status'])) ?>. Anda dapat mencoba pembayaran kembali melalui halaman Cek Status.</div>
    <?php endif; ?>
  <?php else: ?>
    <div class="alert alert-err">Transaksi pembayaran tidak ditemukan.</div>
  <?php endif; ?>

  <div class="actions-row">
    <a class="btn" href="<?= e(url('cek-status.php' . ($pay ? '?no=' . urlencode($pay['no_pendaftaran']) : ''))) ?>">Cek Status Pendaftaran</a>
    <a class="btn btn-outline" href="<?= e(url('')) ?>">Kembali ke Beranda</a>
  </div>
</div>
<?php page_footer();
