<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';
$user = current_user();
$isCustomer = $user && has_role($user, 'customer');
$q = trim($_GET['q'] ?? '');
$sql = "SELECT id, name, address, phone, opening_hours, banner_url FROM gyms WHERE status = 'active'";
$args = [];
if ($q !== '') {
    $sql .= " AND (name LIKE ? OR address LIKE ?)";
    $args = ["%$q%", "%$q%"];
}
$st = db()->prepare($sql . " ORDER BY name");
$st->execute($args);
$gyms = $st->fetchAll();

page_start('Danh sách phòng Gym', true);
?>
<div class="card">
  <h1>Tìm phòng Gym</h1>
  <form method="get">
    <input name="q" placeholder="Tên hoặc khu vực" value="<?= e($q) ?>">
    <button>Tìm kiếm</button>
  </form>
</div>
<?php foreach ($gyms as $g): ?>
  <div class="card">
  <?= img_tag($g['banner_url'], $g['name']) ?>
  <h2 style="margin-top:14px">...
    <h2><a href="<?= e(base_url('/modules/gyms/detail.php?id=' . (int)$g['id'])) ?>"><?= e($g['name']) ?></a></h2>
    <p class="mut"><?= e($g['address']) ?> · <?= e($g['opening_hours']) ?></p>
    <p>
      <a href="<?= e(base_url('/modules/gyms/detail.php?id=' . (int)$g['id'])) ?>">Xem chi tiết</a>
      <?php if ($isCustomer): ?>
        · <a href="<?= e(base_url('/modules/memberships/index.php?gym_id=' . (int)$g['id'])) ?>">Mua gói tập</a>
        · <a href="<?= e(base_url('/modules/pt/index.php')) ?>">Đăng ký PT</a>
      <?php elseif (!$user): ?>
        · <a href="<?= e(base_url('/modules/auth/login.php?next=' . urlencode('/modules/gyms/index.php'))) ?>">Đăng nhập để đăng ký</a>
      <?php endif; ?>
    </p>
  </div>
<?php endforeach; ?>
<?php if (!$gyms): ?><div class="card mut">Không tìm thấy phòng gym phù hợp.</div><?php endif; ?>
<?php page_end();
