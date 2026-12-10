<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user   = require_role('customer');
$gymId  = (int)($_GET['gym_id'] ?? 0);

$g = db()->prepare("SELECT id, name FROM gyms WHERE id = ? AND status = 'active'");
$g->execute([$gymId]);
$gym = $g->fetch();
if (!$gym) {
    flash('error', 'Phòng gym không tồn tại.');
    redirect(base_url('/modules/gyms/index.php'));
}

$p = db()->prepare("SELECT * FROM packages WHERE gym_id = ? AND status = 'active' ORDER BY price");
$p->execute([$gymId]);
$packages = $p->fetchAll();

page_start('Mua gói tập', true);
?>
<div class="card">
  <h1>Gói tập – <?= e($gym['name']) ?></h1>
  <p class="mut"><a href="<?= e(base_url('/modules/gyms/index.php')) ?>">← Quay lại danh sách</a></p>
</div>
<?php foreach ($packages as $k): ?>
  <div class="card">
    <h2><?= e($k['name'] ?? ('Gói ' . $k['duration_days'] . ' ngày')) ?></h2>
    <p class="mut"><?= (int)$k['duration_days'] ?> ngày · <?= number_format((float)$k['price'], 0, ',', '.') ?> đ</p>
    <form method="post" action="register.php">
      <?= csrf_field() ?>
      <input type="hidden" name="package_id" value="<?= (int)$k['id'] ?>">
      <button>Đăng ký gói này</button>
    </form>
  </div>
<?php endforeach; ?>
<?php if (!$packages): ?><div class="card mut">Cơ sở này chưa có gói tập.</div><?php endif; ?>
<?php page_end();