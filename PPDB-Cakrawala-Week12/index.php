<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$g = gelombang_aktif();
$tahunAjaran = setting('tahun_ajaran', '2027/2028');
$pengumuman = setting('pengumuman_dibuka') === '1';
$jurusan = q(
    "SELECT j.*, (SELECT COUNT(*) FROM pendaftar p WHERE p.jurusan_id = j.id AND p.status <> 'ditolak') AS pendaftar
     FROM jurusan j WHERE j.aktif = 1 ORDER BY j.id"
)->fetchAll();
$totalKuota = array_sum(array_map(fn($j) => (int)$j['kuota'], $jurusan));
$totalPendaftar = array_sum(array_map(fn($j) => (int)$j['pendaftar'], $jurusan));

page_header('Beranda');
?>
<section class="hero">
  <div>
    <span class="hero-eyebrow">PPDB Tahun Ajaran <?= e($tahunAjaran) ?></span>
    <h1>Penerimaan Peserta Didik Baru SMK Cakrawala</h1>
    <p class="hero-lead">Daftar daring secara terstruktur, unggah pas foto 3x4 dengan validasi otomatis, selesaikan pembayaran digital, dan pantau status seleksi secara transparan.</p>
    <div class="hero-actions">
      <?php if ($g): ?>
        <a class="btn btn-teal btn-lg" href="<?= e(url('daftar.php')) ?>">Daftar Sekarang</a>
      <?php endif; ?>
      <a class="btn btn-hero-outline btn-lg" href="<?= e(url('cek-status.php')) ?>">Cek Status Pendaftaran</a>
    </div>
  </div>

  <div class="hero-panel">
    <div class="hero-panel-label">Informasi Gelombang</div>
    <?php if ($g): ?>
      <div class="hero-panel-title"><?= e($g['nama']) ?> · Sedang Dibuka</div>
      <ul class="hero-meta-list">
        <li><span>Periode Pendaftaran</span><strong><?= e(format_tanggal_id($g['tgl_mulai'])) ?> – <?= e(format_tanggal_id($g['tgl_selesai'])) ?></strong></li>
        <li><span>Biaya Pendaftaran</span><strong><?= e(rupiah($g['biaya'])) ?></strong></li>
        <li><span>Total Kuota Tersedia</span><strong class="num"><?= (int)$totalKuota ?> Kursi</strong></li>
        <li><span>Status Pengumuman</span><strong><?= $pengumuman ? 'Sudah Dibuka' : 'Belum Dibuka' ?></strong></li>
      </ul>
    <?php else: ?>
      <div class="hero-panel-title">Pendaftaran Belum Dibuka</div>
      <p class="muted">Saat ini belum ada gelombang pendaftaran yang aktif. Silakan pantau informasi terbaru atau cek status pendaftaran Anda.</p>
    <?php endif; ?>
  </div>
</section>

<section class="section-block">
  <div class="info-strip">
    <div>
      <h2>Tentang SMK Cakrawala</h2>
      <p>SMK Cakrawala menyelenggarakan pendidikan kejuruan berbasis teknologi dan industri dengan fokus pada kesiapan kerja, penguasaan praktik laboratorium, serta pembinaan karakter peserta didik.</p>
      <p class="muted">Seluruh proses administrasi PPDB dilaksanakan secara daring mulai dari pengisian biodata, pengolahan pas foto 3x4 standar, hingga verifikasi berkas oleh panitia.</p>
    </div>
    <div class="info-facts">
      <div class="fact-box">
        <strong class="num"><?= count($jurusan) ?></strong>
        <span>Kompetensi Keahlian</span>
      </div>
      <div class="fact-box">
        <strong class="num"><?= (int)$totalKuota ?></strong>
        <span>Total Daya Tampung</span>
      </div>
      <div class="fact-box">
        <strong class="num"><?= (int)$totalPendaftar ?></strong>
        <span>Pendaftar Aktif</span>
      </div>
      <div class="fact-box">
        <strong>354 &times; 472 px</strong>
        <span>Standar Pas Foto 3x4</span>
      </div>
    </div>
  </div>
</section>

<section class="section-block">
  <div class="section-head">
    <h2>Kompetensi Keahlian</h2>
    <p>Pilihan program keahlian aktif beserta kapasitas kursi tahun ajaran <?= e($tahunAjaran) ?>.</p>
  </div>
  <div class="grid-auto">
    <?php foreach ($jurusan as $j):
      $kuota = max(1, (int)$j['kuota']);
      $terisi = (int)$j['pendaftar'];
      $rasio = min(100, (int)round(($terisi / $kuota) * 100));
    ?>
      <article class="jurusan-card">
        <div class="jurusan-top">
          <span class="jurusan-code"><?= e($j['kode']) ?></span>
          <span class="jurusan-quota">Kuota <?= (int)$j['kuota'] ?></span>
        </div>
        <div class="jurusan-name"><?= e($j['nama']) ?></div>
        <progress class="progress-bar" value="<?= $rasio ?>" max="100"></progress>
        <small class="num">Pendaftar: <?= $terisi ?> dari <?= (int)$j['kuota'] ?> kursi (<?= $rasio ?>%)</small>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="section-block">
  <div class="section-head">
    <h2>Alur Pendaftaran</h2>
    <p>Lima tahapan ringkas dari registrasi hingga pengumuman hasil seleksi.</p>
  </div>
  <ol class="steps-list">
    <li class="step-item">
      <span class="step-num">1</span>
      <strong>Isi Formulir &amp; Dokumen</strong>
      <p>Lengkapi identitas diri, pilih jurusan, dan unggah pas foto 3x4 beserta 3 dokumen pendukung.</p>
    </li>
    <li class="step-item">
      <span class="step-num">2</span>
      <strong>Pembayaran Digital</strong>
      <p>Selesaikan biaya pendaftaran melalui layanan pembayaran yang terhubung otomatis.</p>
    </li>
    <li class="step-item">
      <span class="step-num">3</span>
      <strong>Verifikasi Panitia</strong>
      <p>Panitia PPDB SMK Cakrawala memeriksa kesesuaian data dan kelengkapan berkas unggahan.</p>
    </li>
    <li class="step-item">
      <span class="step-num">4</span>
      <strong>Proses Seleksi</strong>
      <p>Pemeringkatan peserta terverifikasi berdasarkan nilai rata-rata rapor dan kuota jurusan.</p>
    </li>
    <li class="step-item">
      <span class="step-num">5</span>
      <strong>Pengumuman Hasil</strong>
      <p>Pantau status kelulusan dan cetak bukti pendaftaran melalui halaman Cek Status.</p>
    </li>
  </ol>
</section>
<?php page_footer();
