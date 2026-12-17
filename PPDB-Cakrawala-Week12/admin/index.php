<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

$u = require_login();
$stat = q("SELECT status, COUNT(*) c FROM pendaftar GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$total = array_sum($stat);
$omzet = q("SELECT COALESCE(SUM(jumlah),0) s FROM pembayaran WHERE status = 'settlement'")->fetch()['s'];
$perJur = q(
    "SELECT j.kode, j.nama, j.kuota, COUNT(p.id) jml
     FROM jurusan j
     LEFT JOIN pendaftar p ON p.jurusan_id = j.id AND p.status <> 'ditolak'
     GROUP BY j.id
     ORDER BY j.id"
)->fetchAll();
$pengumuman = setting('pengumuman_dibuka') === '1';

page_header('Dashboard', true);
?>
<div class="page-intro">
  <h2>Ringkasan PPDB Cakrawala</h2>
  <p>Selamat datang, <strong><?= e($u['nama']) ?></strong> (<?= e($u['role']) ?>) · Pengumuman hasil saat ini:
    <strong><?= $pengumuman ? 'DIBUKA' : 'Belum Dibuka' ?></strong>
  </p>
</div>

<div class="kpi-grid">
  <div class="kpi-card kpi-navy">
    <div class="kpi-label">Total Pendaftar</div>
    <div class="kpi-value"><?= (int)$total ?></div>
  </div>
  <div class="kpi-card kpi-warn">
    <div class="kpi-label">Menunggu Pembayaran</div>
    <div class="kpi-value"><?= (int)($stat['menunggu_pembayaran'] ?? 0) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Perlu Verifikasi</div>
    <div class="kpi-value"><?= (int)($stat['terbayar'] ?? 0) ?></div>
  </div>
  <div class="kpi-card kpi-teal">
    <div class="kpi-label">Terverifikasi</div>
    <div class="kpi-value"><?= (int)($stat['terverifikasi'] ?? 0) ?></div>
  </div>
  <?php if (in_array($u['role'], ['superadmin', 'keuangan'], true)): ?>
  <div class="kpi-card kpi-teal">
    <div class="kpi-label">Dana Terkumpul</div>
    <div class="kpi-value"><?= e(rupiah($omzet)) ?></div>
  </div>
  <?php endif; ?>
</div>

<div class="surface">
  <div class="section-head">
    <h3>Distribusi Pendaftar per Kompetensi Keahlian</h3>
    <p>Tidak termasuk pendaftar berstatus ditolak.</p>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Kompetensi Keahlian</th>
          <th>Kuota</th>
          <th>Pendaftar</th>
          <th>Keterisian</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($perJur as $j):
          $kuota = (int)$j['kuota'];
          $jml = (int)$j['jml'];
          $pct = $kuota > 0 ? min(100, (int)round(($jml / $kuota) * 100)) : 0;
        ?>
        <tr>
          <td><strong><?= e($j['kode']) ?></strong> — <?= e($j['nama']) ?></td>
          <td class="num"><?= $kuota ?></td>
          <td class="num"><?= $jml ?></td>
          <td>
            <progress class="progress-bar" value="<?= $pct ?>" max="100"></progress>
            <small class="num"><?= $kuota > 0 ? round(($jml / $kuota) * 100) : 0 ?>%</small>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php page_footer();
