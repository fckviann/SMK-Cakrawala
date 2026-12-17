<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

require_login(['superadmin', 'panitia']);

$st = (string)($_GET['status'] ?? '');
if (!empty($_GET['unduh'])) {
    $params = [];
    $w = '';
    if (isset(STATUS_LABEL[$st])) {
        $w = 'WHERE p.status = ?';
        $params[] = $st;
    }

    $rows = q(
        "SELECT p.no_pendaftaran, p.nama, p.nik, p.tgl_lahir, p.jenis_kelamin,
                p.sekolah_asal, p.nilai_rata, j.kode AS jurusan, p.status, p.created_at
         FROM pendaftar p
         JOIN jurusan j ON j.id = p.jurusan_id
         $w
         ORDER BY p.id",
        $params
    )->fetchAll();

    audit('export_csv', $st ?: 'semua');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ppdb-cakrawala-pendaftar-' . date('Ymd-His') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['No Pendaftaran', 'Nama', 'NIK', 'Tgl Lahir', 'JK', 'Sekolah Asal', 'Nilai', 'Jurusan', 'Status', 'Waktu Daftar']);
    foreach ($rows as $r) {
        fputcsv($o, array_map(
            fn($v) => (is_string($v) && preg_match('/^[=+\-@]/', $v)) ? "'" . $v : $v,
            array_values($r)
        ));
    }
    exit;
}

page_header('Ekspor CSV', true);
?>
<div class="surface">
  <h2>Ekspor Data Pendaftar (CSV)</h2>
  <p class="muted">Unduh rekap data pendaftar dalam format CSV ber-encoding UTF-8 yang siap dibuka di spreadsheet.</p>
  <form method="GET" class="filter-bar-simple">
    <input type="hidden" name="unduh" value="1">
    <div class="field">
      <label for="export-status">Filter Status Pendaftar</label>
      <select id="export-status" name="status">
        <option value="">Semua Status</option>
        <?php foreach (STATUS_LABEL as $k => $l): ?>
          <option value="<?= e($k) ?>"><?= e($l) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn-navy">Unduh CSV</button>
  </form>
</div>
<?php page_footer();
