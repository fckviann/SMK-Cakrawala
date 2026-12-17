<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

require_login(['superadmin', 'keuangan']);

$f = (string)($_GET['status'] ?? '');
$par = [];
$w = '1=1';
$allowed = ['pending', 'settlement', 'expire', 'cancel', 'deny'];
if (in_array($f, $allowed, true)) {
    $w = 'b.status = ?';
    $par[] = $f;
}

$rows = q(
    "SELECT b.*, p.nama, p.no_pendaftaran
     FROM pembayaran b
     JOIN pendaftar p ON p.id = b.pendaftar_id
     WHERE $w
     ORDER BY b.id DESC
     LIMIT 200",
    $par
)->fetchAll();

$sum = q("SELECT COALESCE(SUM(jumlah),0) s, COUNT(*) c FROM pembayaran WHERE status = 'settlement'")->fetch();

page_header('Rekap Pembayaran', true);
?>
<div class="kpi-grid">
  <div class="kpi-card kpi-teal">
    <div class="kpi-label">Total Dana Settlement</div>
    <div class="kpi-value"><?= e(rupiah($sum['s'])) ?></div>
  </div>
  <div class="kpi-card kpi-navy">
    <div class="kpi-label">Transaksi Sukses</div>
    <div class="kpi-value"><?= (int)$sum['c'] ?></div>
  </div>
</div>

<div class="surface">
  <h2>Daftar Transaksi Pembayaran</h2>
  <form method="GET" class="filter-bar-simple">
    <div class="field">
      <label for="pay-status">Filter Status Transaksi</label>
      <select id="pay-status" name="status">
        <option value="">Semua Status</option>
        <?php foreach ($allowed as $s): ?>
          <option value="<?= e($s) ?>" <?= $f === $s ? 'selected' : '' ?>><?= e(strtoupper($s)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit">Terapkan</button>
  </form>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Order ID</th>
          <th>Pendaftar</th>
          <th>Jumlah</th>
          <th>Status</th>
          <th>Gateway</th>
          <th>Metode</th>
          <th>Waktu Bayar</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="num"><?= e($r['order_id']) ?></td>
            <td><?= e($r['nama']) ?><br><small class="num"><?= e($r['no_pendaftaran']) ?></small></td>
            <td class="num"><?= e(rupiah($r['jumlah'])) ?></td>
            <td><?= pay_badge($r['status']) ?></td>
            <td><?= e($r['gateway']) ?></td>
            <td><?= e($r['metode'] ?: '-') ?></td>
            <td class="num"><?= e($r['paid_at'] ?: '-') ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
          <tr><td colspan="7" class="empty-cell">Belum ada data transaksi pembayaran.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php page_footer();
