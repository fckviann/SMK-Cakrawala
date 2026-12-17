<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

if ($config['payment']['mode'] !== 'simulator') {
    http_response_code(404);
    exit('Not found');
}

$orderId = (string)($_GET['order_id'] ?? $_POST['order_id'] ?? '');
$pay = q(
    "SELECT b.*, p.nama, p.no_pendaftaran
     FROM pembayaran b
     JOIN pendaftar p ON p.id = b.pendaftar_id
     WHERE b.order_id = ?",
    [$orderId]
)->fetch();

if (!$pay) {
    http_response_code(404);
    exit('Order tidak ditemukan');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = (string)($_POST['aksi'] ?? '');
    $gw = new PaymentGateway($config['payment']);
    $gross = number_format((float)$pay['jumlah'], 2, '.', '');
    $n = [
        'order_id'           => $orderId,
        'status_code'        => '200',
        'gross_amount'       => $gross,
        'transaction_status' => $aksi === 'bayar' ? 'settlement' : 'expire',
        'payment_type'       => 'simulator',
        'fraud_status'       => 'accept',
    ];
    $n['signature_key'] = $gw->signature($n['order_id'], $n['status_code'], $n['gross_amount']);
    proses_notifikasi($n);
    redirect('selesai.php?order_id=' . urlencode($orderId));
}

page_header('Simulator Pembayaran');
?>
<div class="page-intro">
  <h2>Simulator Payment Gateway</h2>
  <p>Halaman simulasi pengganti Midtrans Snap untuk pengujian lokal XAMPP tanpa transaksi uang nyata.</p>
</div>

<div class="alert alert-info">Pilih salah satu aksi di bawah untuk mengirim notifikasi pembayaran bertanda tangan SHA-512 ke sistem PPDB Cakrawala.</div>

<div class="surface">
  <div class="table-wrap">
    <table class="kv-table">
      <tr><th>Order ID</th><td class="num"><?= e($pay['order_id']) ?></td></tr>
      <tr><th>Atas Nama</th><td><?= e($pay['nama']) ?> (<span class="num"><?= e($pay['no_pendaftaran']) ?></span>)</td></tr>
      <tr><th>Jumlah Tagihan</th><td class="num"><strong><?= e(rupiah($pay['jumlah'])) ?></strong></td></tr>
      <tr><th>Status Saat Ini</th><td><?= pay_badge($pay['status']) ?></td></tr>
    </table>
  </div>

  <?php if ($pay['status'] === 'pending'): ?>
    <div class="actions-row">
      <form method="POST" class="inline-form">
        <?= csrf_field() ?>
        <input type="hidden" name="order_id" value="<?= e($orderId) ?>">
        <input type="hidden" name="aksi" value="bayar">
        <button type="submit" class="btn-teal">Bayar (Simulasi Sukses)</button>
      </form>
      <form method="POST" class="inline-form">
        <?= csrf_field() ?>
        <input type="hidden" name="order_id" value="<?= e($orderId) ?>">
        <input type="hidden" name="aksi" value="expire">
        <button type="submit" class="btn-danger">Simulasi Kedaluwarsa</button>
      </form>
    </div>
  <?php else: ?>
    <div class="actions-row">
      <a class="btn" href="<?= e(url('selesai.php?order_id=' . urlencode($orderId))) ?>">Lihat Ringkasan Pembayaran</a>
    </div>
  <?php endif; ?>
</div>
<?php page_footer();
