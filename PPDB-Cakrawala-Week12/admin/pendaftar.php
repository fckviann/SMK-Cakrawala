<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

require_login(['superadmin', 'panitia']);

$perPage = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$where = ['1=1'];
$par = [];

$qs = trim((string)($_GET['q'] ?? ''));
if ($qs !== '') {
    $where[] = '(p.nama LIKE ? OR p.no_pendaftaran LIKE ? OR p.nik LIKE ?)';
    array_push($par, "%$qs%", "%$qs%", "%$qs%");
}
if (!empty($_GET['status']) && isset(STATUS_LABEL[$_GET['status']])) {
    $where[] = 'p.status = ?';
    $par[] = (string)$_GET['status'];
}
if (!empty($_GET['jurusan'])) {
    $where[] = 'p.jurusan_id = ?';
    $par[] = (int)$_GET['jurusan'];
}

$w = implode(' AND ', $where);
$total = (int)q("SELECT COUNT(*) c FROM pendaftar p WHERE $w", $par)->fetch()['c'];
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$st = db()->prepare(
    "SELECT p.*, j.kode
     FROM pendaftar p
     JOIN jurusan j ON j.id = p.jurusan_id
     WHERE $w
     ORDER BY p.id DESC
     LIMIT $perPage OFFSET $offset"
);
$st->execute($par);
$rows = $st->fetchAll();
$jur = q("SELECT id, kode, nama FROM jurusan ORDER BY id")->fetchAll();
$qsBase = http_build_query(array_filter([
    'q'       => $qs,
    'status'  => $_GET['status'] ?? '',
    'jurusan' => $_GET['jurusan'] ?? '',
]));

page_header('Data Pendaftar', true);
?>
<div class="surface">
  <div class="section-head">
    <h2>Data Pendaftar (<?= $total ?>)</h2>
    <p>Cari berdasarkan nama, nomor pendaftaran, atau NIK.</p>
  </div>

  <form method="GET" class="filter-bar">
    <div>
      <label for="filter-q">Cari Pendaftar</label>
      <input type="text" id="filter-q" name="q" value="<?= e($qs) ?>" placeholder="Nama / No. Pendaftaran / NIK">
    </div>
    <div>
      <label for="filter-status">Status</label>
      <select id="filter-status" name="status">
        <option value="">Semua Status</option>
        <?php foreach (STATUS_LABEL as $k => $l): ?>
          <option value="<?= e($k) ?>" <?= ($_GET['status'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="filter-jurusan">Jurusan</label>
      <select id="filter-jurusan" name="jurusan">
        <option value="">Semua Jurusan</option>
        <?php foreach ($jur as $j): ?>
          <option value="<?= (int)$j['id'] ?>" <?= (int)($_GET['jurusan'] ?? 0) === (int)$j['id'] ? 'selected' : '' ?>><?= e($j['kode']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <button type="submit">Terapkan</button>
    </div>
  </form>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>No. Pendaftaran</th>
          <th>Nama Lengkap</th>
          <th>Jurusan</th>
          <th>Nilai</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="num"><strong><?= e($r['no_pendaftaran']) ?></strong></td>
            <td><?= e($r['nama']) ?></td>
            <td><span class="jurusan-code"><?= e($r['kode']) ?></span></td>
            <td class="num"><?= e($r['nilai_rata']) ?></td>
            <td><?= status_badge($r['status']) ?></td>
            <td><a class="btn btn-sm" href="<?= e(url('admin/detail.php?id=' . (int)$r['id'])) ?>">Detail</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
          <tr><td colspan="6" class="empty-cell">Tidak ada data pendaftar yang sesuai filter.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="paging">
    <span>Halaman <?= $page ?> dari <?= $pages ?></span>
    <div class="paging-links">
      <?php $prefix = $qsBase !== '' ? '?' . $qsBase . '&page=' : '?page='; ?>
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <?php if ($i === $page): ?>
          <span class="current"><?= $i ?></span>
        <?php else: ?>
          <a href="<?= e($prefix . $i) ?>"><?= $i ?></a>
        <?php endif; ?>
      <?php endfor; ?>
    </div>
  </div>
</div>
<?php page_footer();
