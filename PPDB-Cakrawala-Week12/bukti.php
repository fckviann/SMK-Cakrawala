<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$p = pendaftar_by_token((string)($_GET['no'] ?? ''), (string)($_GET['t'] ?? ''));
if (!$p || $p['status'] === 'menunggu_pembayaran') {
    http_response_code(404);
    exit('Bukti pendaftaran hanya tersedia setelah pembayaran terkonfirmasi.');
}

$statusTampil = in_array($p['status'], ['lulus', 'cadangan', 'tidak_lulus'], true)
    ? (setting('pengumuman_dibuka') === '1' ? $p['status'] : 'terverifikasi')
    : $p['status'];

page_header('Bukti Pendaftaran');
?>
<div class="bukti-sheet">
  <div class="bukti-head">
    <div class="bukti-title">
      <h2>BUKTI PENDAFTARAN PPDB <?= e(setting('tahun_ajaran', '2027/2028')) ?></h2>
      <p>SMK CAKRAWALA · Sistem Penerimaan Peserta Didik Baru</p>
      <p>Status saat ini: <?= status_badge($statusTampil) ?></p>
    </div>
    <img
      class="foto-detail"
      alt="Pas foto <?= e($p['nama']) ?>"
      src="<?= e(url('foto.php?no=' . urlencode($p['no_pendaftaran']) . '&t=' . urlencode($p['token_akses']))) ?>"
    >
  </div>

  <div class="table-wrap">
    <table class="kv-table">
      <tr><th>No. Pendaftaran</th><td class="num"><strong><?= e($p['no_pendaftaran']) ?></strong></td></tr>
      <tr><th>Nama Lengkap</th><td><?= e($p['nama']) ?></td></tr>
      <tr><th>NIK</th><td class="num"><?= e(substr($p['nik'], 0, 6) . '******' . substr($p['nik'], -4)) ?></td></tr>
      <tr><th>Tempat, Tanggal Lahir</th><td><?= e($p['tempat_lahir'] . ', ' . format_tanggal_id($p['tgl_lahir'])) ?></td></tr>
      <tr><th>Sekolah Asal</th><td><?= e($p['sekolah_asal']) ?></td></tr>
      <tr><th>Pilihan Jurusan</th><td><?= e($p['kode_jurusan'] . ' — ' . $p['jurusan']) ?></td></tr>
      <tr><th>Gelombang</th><td><?= e($p['gelombang']) ?></td></tr>
      <tr><th>Tanggal Daftar</th><td class="num"><?= e($p['created_at']) ?></td></tr>
    </table>
  </div>

  <p class="label-hint">Dokumen ini dicetak secara elektronik melalui portal PPDB Cakrawala (SMK Cakrawala). Simpan bukti ini untuk keperluan verifikasi dan daftar ulang.</p>

  <div class="actions-row no-print">
    <button type="button" class="btn-navy" data-print>Cetak Bukti Pendaftaran</button>
    <a class="btn btn-outline" href="<?= e(url('cek-status.php?no=' . urlencode($p['no_pendaftaran']) . '&token=' . urlencode($p['token_akses']))) ?>">Kembali ke Cek Status</a>
  </div>
</div>
<?php page_footer();
