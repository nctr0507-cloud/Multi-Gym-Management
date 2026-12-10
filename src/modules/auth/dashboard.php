<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_login();

$memberships = [];
if (has_role($user, 'customer')) {
    $st = db()->prepare(
        'SELECT m.membership_code, m.end_date, m.status, g.name AS gym_name, p.name AS package_name
           FROM memberships m
           JOIN gyms g ON g.id = m.gym_id
           JOIN packages p ON p.id = m.package_id
          WHERE m.user_id = ? ORDER BY m.end_date DESC LIMIT 5'
    );
    $st->execute([$user['id']]);
    $memberships = $st->fetchAll();
}

page_start('Trang chủ', true);
?>
<div class="card">
  <h1>Xin chào, <?= e($user['full_name']) ?></h1>
  <p class="mut"><?= e($user['email']) ?><?= $user['phone'] ? ' · ' . e($user['phone']) : '' ?></p>
  <p>
    <?php foreach ($user['role_labels'] as $label): ?><span class="chip"><?= e($label) ?></span><?php endforeach; ?>
    <?php if (!$user['roles']): ?><span class="mut">Tài khoản chưa có vai trò nào.</span><?php endif; ?>
  </p>
</div>

<?php if (has_role($user, 'admin')): ?>
<div class="card">
  <h2>Quản trị hệ thống</h2>
  <p class="mut">Bạn có quyền trên tất cả cơ sở.</p>
</div>
<?php endif; ?>

<?php if (has_role($user, 'manager')): ?>
<div class="card">
  <h2>Cơ sở bạn quản lý</h2>
  <?php foreach ($user['managed_gyms'] as $g): ?><span class="chip"><?= e($g['name']) ?></span><?php endforeach; ?>
  <?php if (!$user['managed_gyms']): ?><p class="mut">Bạn chưa được gán cơ sở nào (bảng gym_managers).</p><?php endif; ?>
</div>
<?php endif; ?>

<?php if (has_role($user, 'trainer')): ?>
<div class="card">
  <h2>Cơ sở bạn đang huấn luyện</h2>
  <?php foreach ($user['trainer_gyms'] as $g): ?><span class="chip"><?= e($g['name']) ?></span><?php endforeach; ?>
  <?php if (!$user['trainer_gyms']): ?><p class="mut">Bạn chưa được gán cơ sở nào (bảng gym_trainers).</p><?php endif; ?>
</div>
<?php endif; ?>

<?php if (has_role($user, 'customer')): ?>
<div class="card">
  <h2>Gói tập của tôi</h2>
  <?php if ($memberships): ?>
  <table>
    <thead><tr><th>Mã</th><th>Cơ sở</th><th>Gói</th><th>Hết hạn</th><th>Trạng thái</th></tr></thead>
    <tbody>
    <?php foreach ($memberships as $m): ?>
      <tr><td><?= e($m['membership_code']) ?></td><td><?= e($m['gym_name']) ?></td><td><?= e($m['package_name']) ?></td>
          <td><?= e(date('d/m/Y', strtotime($m['end_date']))) ?></td><td><?= e($m['status']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?>
    <p class="mut">Bạn chưa đăng ký gói tập nào.</p>
  <?php endif; ?>
</div>
<?php endif; ?>

<form method="post" action="logout.php">
  <?= csrf_field() ?>
  <button type="submit">Đăng xuất</button>
</form>
<?php page_end();