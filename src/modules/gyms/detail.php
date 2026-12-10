<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = current_user();
$isCustomer = $user && has_role($user, 'customer');

$id  = (int)($_GET['id'] ?? 0);
$pdo = db();

$st = $pdo->prepare("SELECT * FROM gyms WHERE id = ? AND status = 'active'");
$st->execute([$id]);
$gym = $st->fetch();
if (!$gym) {
    flash('error', 'Không tìm thấy phòng gym.');
    redirect(base_url('/modules/gyms/index.php'));
}

$st = $pdo->prepare("SELECT * FROM packages WHERE gym_id = ? AND status = 'active' ORDER BY price");
$st->execute([$id]);
$packages = $st->fetchAll();

$st = $pdo->prepare(
  "SELECT p.full_name, p.avatar_url, gt.bio, gt.specialization, gt.rating
   FROM gym_trainers gt
   JOIN user_profiles p ON p.user_id = gt.user_id
  WHERE gt.gym_id = ? AND gt.status = 'active'"
);
$st->execute([$id]);
$trainers = $st->fetchAll();

$st = $pdo->prepare(
  "SELECT * FROM promotions
    WHERE gym_id = ? AND status = 'active'
      AND (start_date IS NULL OR start_date <= CURDATE())
      AND (end_date IS NULL OR end_date >= CURDATE())"
);
$st->execute([$id]);
$promos = $st->fetchAll();

page_start($gym['name'], true);
?>
<div class="card">
  <?= img_tag($gym['banner_url'] ?? null, $gym['name'], 'img') ?>
  <h1><?= e($gym['name']) ?></h1>
  <p class="mut"><?= e($gym['address']) ?> · <?= e($gym['phone']) ?></p>
  <p><?= nl2br(e($gym['description'])) ?></p>
  <p class="mut">Giờ mở cửa: <?= e($gym['opening_hours']) ?></p>
  <p class="sub" style="text-align:left"><a href="<?= e(base_url('/modules/gyms/index.php')) ?>">← Danh sách phòng gym</a></p>
</div>

<div class="card">
  <h2>Gói tập</h2>
  <table>
    <?php foreach ($packages as $p): ?>
    <tr>
      <td><strong><?= e($p['name']) ?></strong><br><span class="mut"><?= e($p['benefits']) ?></span></td>
      <td><?= number_format((float)$p['price']) ?>đ / <?= (int)$p['duration_days'] ?> ngày</td>
      <td>
        <?php if ($isCustomer): ?>
          <form method="post" action="<?= e(base_url('/modules/memberships/register.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="package_id" value="<?= (int)$p['id'] ?>">
            <button style="margin:0;padding:6px">Đăng ký</button>
          </form>
        <?php elseif (!$user): ?>
          <a href="<?= e(base_url('/modules/auth/login.php?next=' . urlencode('/modules/gyms/detail.php?id=' . $id))) ?>">Đăng nhập để đăng ký</a>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php if (!$packages): ?><p class="mut">Chưa có gói tập.</p><?php endif; ?>
</div>

<div class="card">
  <h2>Huấn luyện viên</h2>
  <?php foreach ($trainers as $t): ?>
  <div class="media" style="margin-bottom:14px">
    <?= img_tag($t['avatar_url'], $t['full_name'], 'avatar') ?>
    <div><strong><?= e($t['full_name']) ?></strong> <span class="mut">· <?= e($t['rating']) ?>★</span><br>
      <span class="mut"><?= e($t['specialization']) ?></span><br><?= e($t['bio']) ?></div>
  </div>
<?php endforeach; ?>
  <?php if (!$trainers): ?><p class="mut">Chưa có PT.</p><?php endif; ?>
</div>

<div class="card">
  <h2>Khuyến mãi</h2>
  <?php foreach ($promos as $pr): ?>
    <p><span class="chip"><?= e($pr['code']) ?></span> <strong><?= e($pr['title']) ?></strong><br>
    <span class="mut"><?= e($pr['description']) ?></span></p>
  <?php endforeach; ?>
  <?php if (!$promos): ?><p class="mut">Hiện không có khuyến mãi.</p><?php endif; ?>
</div>
<?php page_end();