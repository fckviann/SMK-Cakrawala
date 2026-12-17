<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$p = pendaftar_by_token((string)($_GET['no'] ?? ''), (string)($_GET['t'] ?? ''));
if (!$p) {
    http_response_code(404);
    exit('Data pendaftaran tidak ditemukan.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($p['status'] !== 'menunggu_pembayaran') {
        redirect('cek-status.php?no=' . urlencode($p['no_pendaftaran']) . '&token=' . urlencode($p['token_akses']));
    }
    $pay = buat_pembayaran($p);
    redirect($pay['redirect_url']);
}

page_header('Pembayaran Pendaftaran');
?>
<div class="page-intro">
  <h2>Pendaftaran Berhasil Dikirim</h2>
  <p>Simpan Nomor Pendaftaran dan Token Akses Anda untuk memantau status seleksi dan mengunduh bukti pendaftaran.</p>
</div>

<div class="token-callout">
  <div class="token-pairs">
    <div class="token-item">
      <span>No. Pendaftaran</span>
      <strong><?= e($p['no_pendaftaran']) ?></strong>
    </div>
    <div class="token-item">
      <span>Token Akses</span>
      <strong><?= e($p['token_akses']) ?></strong>
    </div>
  </div>
  <button type="button" class="btn btn-outline btn-sm" data-copy="No. Pendaftaran: <?= e($p['no_pendaftaran']) ?> | Token: <?= e($p['token_akses']) ?>">Salin Kredensial</button>
</div>

<div class="surface">
  <h3>Ringkasan Pendaftar</h3>
  <div class="table-wrap">
    <table class="kv-table">
      <tr><th>Nama Lengkap</th><td><?= e($p['nama']) ?></td></tr>
      <tr><th>Kompetensi Keahlian</th><td><?= e($p['kode_jurusan'] . ' — ' . $p['jurusan']) ?></td></tr>
      <tr><th>Gelombang</th><td><?= e($p['gelombang']) ?></td></tr>
      <tr><th>Biaya Pendaftaran</th><td class="num"><strong><?= e(rupiah($p['biaya'])) ?></strong></td></tr>
      <tr><th>Status Saat Ini</th><td><?= status_badge($p['status']) ?></td></tr>
    </table>
  </div>

  <?php if ($p['status'] === 'menunggu_pembayaran'): ?>
    <div class="actions-row">
      <form method="POST">
        <?= csrf_field() ?>
        <button type="submit" class="btn-teal btn-lg">Bayar Sekarang</button>
      </form>
      <a class="btn btn-outline" href="<?= e(url('cek-status.php?no=' . urlencode($p['no_pendaftaran']) . '&token=' . urlencode($p['token_akses']))) ?>">Cek Status Nanti</a>
    </div>
    <p class="label-hint">Anda akan diarahkan ke halaman pembayaran (mode: <?= e($config['payment']['mode']) ?>). Status berubah otomatis setelah pembayaran terkonfirmasi.</p>
  <?php else: ?>
    <div class="actions-row">
      <a class="btn" href="<?= e(url('cek-status.php?no=' . urlencode($p['no_pendaftaran']) . '&token=' . urlencode($p['token_akses']))) ?>">Lihat Status Pendaftaran</a>
      <a class="btn btn-outline" href="<?= e(url('bukti.php?no=' . urlencode($p['no_pendaftaran']) . '&t=' . urlencode($p['token_akses']))) ?>">Cetak Bukti Pendaftaran</a>
    </div>
  <?php endif; ?>
</div>
<?php page_footer();
