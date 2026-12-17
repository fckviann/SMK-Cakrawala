<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

require_login(['superadmin', 'panitia']);
$buka = setting('pengumuman_dibuka') === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = (string)($_POST['aksi'] ?? '');
    if ($aksi === 'jalankan') {
        if ($buka) {
            flash('err', 'Pengumuman sudah dibuka; tutup terlebih dahulu sebelum menjalankan seleksi ulang.');
        } else {
            $h = jalankan_seleksi();
            audit('seleksi', json_encode($h));
            flash('ok', 'Proses seleksi otomatis selesai dijalankan.');
        }
    } elseif ($aksi === 'pengumuman') {
        set_setting('pengumuman_dibuka', $buka ? '0' : '1');
        audit('pengumuman', $buka ? 'ditutup' : 'dibuka');
        flash('ok', $buka ? 'Pengumuman hasil seleksi ditutup.' : 'Pengumuman hasil seleksi dibuka untuk publik.');
    }
    redirect('admin/seleksi.php');
}

$jur = q("SELECT * FROM jurusan WHERE aktif = 1 ORDER BY id")->fetchAll();
page_header('Seleksi & Pengumuman', true);
?>
<div class="alert alert-info">
  <strong>Aturan Seleksi:</strong> Peringkat dihitung per jurusan berdasarkan <strong>nilai rata-rata rapor</strong> (jika seri, diprioritaskan pendaftar lebih awal). Sebanyak <strong>kuota</strong> teratas dinyatakan Lulus, <strong>20% kuota</strong> berikutnya menjadi Cadangan, dan sisanya Tidak Lulus. Hanya peserta berstatus <em>Terverifikasi</em> yang diikutsertakan.
</div>

<div class="surface">
  <div class="section-head">
    <h2>Kontrol Seleksi &amp; Pengumuman</h2>
    <p>Status pengumuman saat ini: <strong><?= $buka ? 'DIBUKA' : 'DITUTUP' ?></strong></p>
  </div>
  <div class="actions-row">
    <form method="POST" class="inline-form" data-confirm="Jalankan seleksi otomatis? Status peserta terverifikasi akan diperbarui.">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="jalankan">
      <button type="submit" class="btn-teal">Jalankan Seleksi Otomatis</button>
    </form>
    <form method="POST" class="inline-form" data-confirm="Ubah status publikasi pengumuman hasil seleksi?">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="pengumuman">
      <button type="submit" class="<?= $buka ? 'btn-danger' : 'btn-navy' ?>">
        <?= $buka ? 'Tutup Pengumuman' : 'Buka Pengumuman Publik' ?>
      </button>
    </form>
  </div>
</div>

<?php foreach ($jur as $j):
    $rows = q(
        "SELECT no_pendaftaran, nama, nilai_rata, status
         FROM pendaftar
         WHERE jurusan_id = ? AND status IN ('terverifikasi','lulus','cadangan','tidak_lulus')
         ORDER BY nilai_rata DESC, created_at ASC, id ASC",
        [$j['id']]
    )->fetchAll();
?>
<div class="surface">
  <div class="section-head">
    <h3><?= e($j['kode'] . ' — ' . $j['nama']) ?></h3>
    <p>Kuota <?= (int)$j['kuota'] ?> · Peserta terverifikasi <?= count($rows) ?></p>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Peringkat</th>
          <th>No. Pendaftaran</th>
          <th>Nama Lengkap</th>
          <th>Nilai</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $i => $r): ?>
          <tr>
            <td class="num"><?= $i + 1 ?></td>
            <td class="num"><?= e($r['no_pendaftaran']) ?></td>
            <td><?= e($r['nama']) ?></td>
            <td class="num"><strong><?= e($r['nilai_rata']) ?></strong></td>
            <td><?= status_badge($r['status']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
          <tr><td colspan="5" class="empty-cell">Belum ada peserta terverifikasi pada jurusan ini.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endforeach; ?>
<?php page_footer();
