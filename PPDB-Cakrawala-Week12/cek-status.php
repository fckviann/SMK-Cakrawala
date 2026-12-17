<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$p = null;
$pesan = '';
if (isset($_GET['no']) && isset($_GET['token'])) {
    $p = pendaftar_by_token(trim((string)$_GET['no']), trim((string)$_GET['token']));
    if (!$p) {
        $pesan = 'Nomor pendaftaran atau token akses tidak sesuai.';
    }
}
$buka = setting('pengumuman_dibuka') === '1';

page_header('Cek Status Pendaftaran');
?>
<div class="page-intro">
  <h2>Cek Status Pendaftaran</h2>
  <p>Masukkan Nomor Pendaftaran dan Token Akses yang diperoleh saat registrasi.</p>
</div>

<div class="surface">
  <form method="GET" class="row2">
    <div class="field">
      <label for="no">Nomor Pendaftaran</label>
      <input type="text" id="no" name="no" value="<?= e($_GET['no'] ?? '') ?>" placeholder="PPDB-2027-0001" required>
    </div>
    <div class="field">
      <label for="token">Token Akses</label>
      <input type="text" id="token" name="token" value="<?= e($_GET['token'] ?? '') ?>" placeholder="10 karakter token" required>
    </div>
    <div class="actions-row">
      <button type="submit">Periksa Status</button>
    </div>
  </form>
</div>

<?php if ($pesan): ?>
  <div class="alert alert-err" role="alert"><?= e($pesan) ?></div>
<?php endif; ?>

<?php if ($p):
    $status = $p['status'];
    $hasilFinal = in_array($status, ['lulus', 'cadangan', 'tidak_lulus'], true);
    $tampil = ($hasilFinal && !$buka) ? 'terverifikasi' : $status;
    $pay = q("SELECT * FROM pembayaran WHERE pendaftar_id = ? ORDER BY id DESC LIMIT 1", [$p['id']])->fetch();
?>
<div class="surface">
  <h3>Hasil Pencarian Pendaftaran</h3>
  <div class="table-wrap">
    <table class="kv-table">
      <tr><th>No. Pendaftaran</th><td class="num"><strong><?= e($p['no_pendaftaran']) ?></strong></td></tr>
      <tr><th>Nama Lengkap</th><td><?= e($p['nama']) ?></td></tr>
      <tr><th>Kompetensi Keahlian</th><td><?= e($p['kode_jurusan'] . ' — ' . $p['jurusan']) ?></td></tr>
      <tr><th>Gelombang</th><td><?= e($p['gelombang']) ?></td></tr>
      <tr>
        <th>Status Pendaftaran</th>
        <td>
          <?= status_badge($tampil) ?>
          <?php if ($hasilFinal && !$buka): ?>
            <small class="muted"> (Hasil seleksi belum diumumkan secara publik)</small>
          <?php endif; ?>
        </td>
      </tr>
      <tr>
        <th>Status Pembayaran</th>
        <td>
          <?php if ($pay): ?>
            <?= pay_badge($pay['status']) ?> · <span class="num"><?= e(rupiah($pay['jumlah'])) ?></span>
          <?php else: ?>
            <span class="muted">Belum ada tagihan pembayaran</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php if ($p['status'] === 'ditolak' && $p['catatan']): ?>
        <tr><th>Catatan Panitia</th><td><?= e($p['catatan']) ?></td></tr>
      <?php endif; ?>
    </table>
  </div>

  <?php if ($buka && $status === 'lulus'): ?>
    <div class="alert alert-ok">Selamat! Anda dinyatakan <strong>LULUS</strong> seleksi PPDB SMK Cakrawala Tahun Ajaran <?= e(setting('tahun_ajaran', '2027/2028')) ?>.</div>
  <?php elseif ($buka && $status === 'cadangan'): ?>
    <div class="alert alert-info">Anda masuk dalam <strong>daftar cadangan</strong>. Silakan pantau informasi daftar ulang dari panitia SMK Cakrawala.</div>
  <?php elseif ($buka && $status === 'tidak_lulus'): ?>
    <div class="alert alert-err">Mohon maaf, Anda belum lulus seleksi pada gelombang ini.</div>
  <?php endif; ?>

  <div class="actions-row">
    <?php if ($p['status'] === 'menunggu_pembayaran'): ?>
      <a class="btn btn-teal" href="<?= e(url('bayar.php?no=' . urlencode($p['no_pendaftaran']) . '&t=' . urlencode($p['token_akses']))) ?>">Lanjutkan Pembayaran</a>
    <?php else: ?>
      <a class="btn btn-navy" href="<?= e(url('bukti.php?no=' . urlencode($p['no_pendaftaran']) . '&t=' . urlencode($p['token_akses']))) ?>">Lihat &amp; Cetak Bukti Pendaftaran</a>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
<?php page_footer();
