<?php
declare(strict_types=1);
require __DIR__ . '/config/bootstrap.php';

$cu = current_user();
if ($cu && !has_role($cu, 'customer')) {
    redirect(home_by_role($cu));
}
$pdo = db();
$gyms = $pdo->query("SELECT id, name, address, opening_hours FROM gyms WHERE status = 'active' ORDER BY name LIMIT 6")->fetchAll();$gyms = $pdo->query(
    "SELECT id, name, address, opening_hours, banner_url FROM gyms
      WHERE status = 'active' ORDER BY name LIMIT 6"
)->fetchAll();
$promos = $pdo->query(
    "SELECT p.title, p.code, p.description, p.discount_type, p.discount_value, p.banner_url, g.name AS gym
       FROM promotions p JOIN gyms g ON g.id = p.gym_id
      WHERE p.status = 'active' AND (p.start_date IS NULL OR p.start_date <= CURDATE())
        AND (p.end_date IS NULL OR p.end_date >= CURDATE()) LIMIT 4"
)->fetchAll();
$stat = [
    'Phòng gym'      => $pdo->query("SELECT COUNT(*) FROM gyms WHERE status = 'active'")->fetchColumn(),
    'Huấn luyện viên' => $pdo->query("SELECT COUNT(*) FROM gym_trainers WHERE status = 'active'")->fetchColumn(),
    'Hội viên'       => $pdo->query("SELECT COUNT(DISTINCT user_id) FROM memberships WHERE status = 'active' AND end_date >= CURDATE()")->fetchColumn(),
];
$u = current_user();

page_start('Trang chủ', true);
?>
<div class="hero">
  <h1>Tập luyện. Theo dõi. Tiến bộ.</h1>
  <p>Hệ thống quản lý nhiều phòng gym: đăng ký gói tập, đặt lịch cùng PT, theo dõi chỉ số cơ thể và phản hồi thiết bị.</p>
  <a class="btn" href="<?= e(base_url('/modules/gyms/index.php')) ?>">Tìm phòng gym</a>
  <?php if ($u): ?>
    <a class="btn" href="<?= e(home_by_role($u)) ?>">Vào trang của tôi</a>
  <?php else: ?>
    <a class="btn" href="<?= e(base_url('/modules/auth/register.php')) ?>">Đăng ký hội viên</a>
    <a class="btn" href="<?= e(base_url('/modules/pt/signup.php')) ?>">Tôi là PT</a>
  <?php endif; ?>
</div>

<div class="grid">
  <?php foreach ($stat as $k => $v): ?>
    <div class="card stat"><b><?= (int)$v ?></b><span class="mut"><?= e($k) ?></span></div>
  <?php endforeach; ?>
</div>

<div class="card">
  <h2>Phòng gym nổi bật</h2>
  <table>
    <?php foreach ($gyms as $g): ?>
    <tr>
      <td style="width:110px"><?= img_tag($g['banner_url'], $g['name'], 'img banner') ?></td>
      <td><strong><?= e($g['name']) ?></strong><br><span class="mut"><?= e($g['address']) ?></span></td>
      <td class="mut"><?= e($g['opening_hours']) ?></td>
      <td><a href="<?= e(base_url('/modules/gyms/detail.php?id=' . (int)$g['id'])) ?>">Chi tiết →</a></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>

<?php if ($promos): ?>
<div class="card">
  <h2>Khuyến mãi đang chạy</h2>
  <?php foreach ($promos as $p): ?>
  <div class="media" style="margin-bottom:14px">
    <div style="width:200px;flex:none"><?= img_tag($p['banner_url'], $p['title'], 'img banner') ?></div>
    <div><span class="chip"><?= e($p['code']) ?></span> <strong><?= e($p['title']) ?></strong><br>
      <span class="mut"><?= e($p['gym']) ?></span><br><?= e($p['description']) ?></div>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php page_end();