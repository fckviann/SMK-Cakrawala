<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

require_login(['superadmin']);
$rows = q(
    "SELECT l.*, u.username
     FROM audit_log l
     LEFT JOIN users u ON u.id = l.user_id
     ORDER BY l.id DESC
     LIMIT 200"
)->fetchAll();

page_header('Audit Log', true);
?>
<div class="surface">
  <h2>Log Aktivitas Administrasi (200 Terakhir)</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Waktu</th>
          <th>Pengguna</th>
          <th>Aksi</th>
          <th>Detail</th>
          <th>Alamat IP</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="num"><?= e($r['waktu']) ?></td>
            <td><?= e($r['username'] ?? '-') ?></td>
            <td><strong><?= e($r['aksi']) ?></strong></td>
            <td><?= e($r['detail'] ?: '-') ?></td>
            <td class="num"><?= e($r['ip']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
          <tr><td colspan="5" class="empty-cell">Belum ada catatan aktivitas.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php page_footer();
