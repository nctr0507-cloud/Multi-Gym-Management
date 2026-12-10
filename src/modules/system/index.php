<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$admin = require_role('admin');
$pdo = db();

$stats = [
    'Phòng gym'            => $pdo->query("SELECT COUNT(*) FROM gyms")->fetchColumn(),
    'Tài khoản người dùng' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'Manager đang gán'     => $pdo->query("SELECT COUNT(*) FROM gym_managers WHERE status = 'active'")->fetchColumn(),
    'Gói tập còn hạn'      => $pdo->query("SELECT COUNT(*) FROM memberships WHERE status = 'active' AND end_date >= CURDATE()")->fetchColumn(),
];

page_start('Quản trị hệ thống', true);
?>
<div class="card">
  <h1>Quản trị hệ thống</h1>
  <p class="mut">Xin chào, <?= e($admin['full_name']) ?></p>
  <p>
    <a href="<?= e(base_url('/modules/system/gyms.php')) ?>">Quản lý Gym</a> ·
    <a href="<?= e(base_url('/modules/system/managers.php')) ?>">Cấp tài khoản Manager</a> ·
    <a href="<?= e(base_url('/modules/system/users.php')) ?>">Người dùng & vai trò</a>
  </p>
</div>
<div class="card">
  <table>
    <?php foreach ($stats as $label => $n): ?>
      <tr><td><?= e($label) ?></td><td><strong><?= (int)$n ?></strong></td></tr>
    <?php endforeach; ?>
  </table>
</div>
<?php page_end();