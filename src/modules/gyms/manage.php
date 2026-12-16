<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('manager', 'admin');
$pdo = db();

$gyms = has_role($user, 'admin')
    ? $pdo->query("SELECT id, name FROM gyms WHERE status = 'active' ORDER BY name")->fetchAll()
    : $user['managed_gyms'];

if (!$gyms) {
    page_start('Quản lý Gym', true);
    echo '<div class="card mut">Bạn chưa được gán quản lý Gym nào. Hãy liên hệ Admin.</div>';
    page_end();
    exit;
}

$gymId = (int)($_GET['gym_id'] ?? $gyms[0]['id']);
if (!can_manage_gym($user, $gymId)) {
    http_response_code(403);
    exit('Bạn không quản lý cơ sở này.');
}
$gymName = '';
foreach ($gyms as $g) { if ((int)$g['id'] === $gymId) $gymName = $g['name']; }

$one = function (string $sql, array $a) use ($pdo) {
    $s = $pdo->prepare($sql); $s->execute($a); return $s->fetchColumn();
};
$members  = (int)$one("SELECT COUNT(DISTINCT user_id) FROM memberships WHERE gym_id = ? AND status = 'active' AND end_date >= CURDATE()", [$gymId]);
$revMonth = (float)$one(
    "SELECT COALESCE(SUM(amount),0) FROM payments
      WHERE gym_id = ? AND payment_status = 'completed' AND payment_method <> 'demo'
        AND paid_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
        AND paid_at < DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-01')",
    [$gymId]
);
$revTotal = (float)$one("SELECT COALESCE(SUM(amount),0) FROM payments WHERE gym_id = ? AND payment_status = 'completed' AND payment_method <> 'demo'", [$gymId]);
$trainers = (int)$one("SELECT COUNT(*) FROM gym_trainers WHERE gym_id = ? AND status = 'active'", [$gymId]);

$st = $pdo->prepare(
    "SELECT m.membership_code, m.start_date, m.end_date, m.status, m.price_paid,
            COALESCE(p.full_name, u.email) AS full_name, u.phone, pk.name AS package_name
       FROM memberships m
       JOIN users u ON u.id = m.user_id
       LEFT JOIN user_profiles p ON p.user_id = u.id
       LEFT JOIN packages pk ON pk.id = m.package_id
      WHERE m.gym_id = ? ORDER BY m.end_date DESC LIMIT 100"
);
$st->execute([$gymId]);
$list = $st->fetchAll();

$exp = $pdo->prepare(
    "SELECT COALESCE(p.full_name, u.email) AS full_name, u.phone, m.end_date
       FROM memberships m JOIN users u ON u.id = m.user_id
       LEFT JOIN user_profiles p ON p.user_id = u.id
      WHERE m.gym_id = ? AND m.status = 'active'
        AND m.end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
      ORDER BY m.end_date"
);
$exp->execute([$gymId]);
$expiring = $exp->fetchAll();

page_start('Quản lý Gym', true);
?>
<div class="card">
  <h1>Quản lý: <?= e($gymName) ?></h1>
  <form method="get">
    <select name="gym_id" style="width:100%;padding:10px" onchange="this.form.submit()">
      <?php foreach ($gyms as $g): ?>
        <option value="<?= (int)$g['id'] ?>" <?= (int)$g['id'] === $gymId ? 'selected' : '' ?>><?= e($g['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </form>
  <p class="mut" style="margin-top:12px">
  <?php foreach ([
    'packages.php' => 'Gói tập & giá', 'trainers.php' => 'PT của Gym', 'promotions.php' => 'Khuyến mãi',
  ] as $f => $t): ?><a class="btn" href="<?= e(base_url('/modules/gyms/' . $f . '?gym_id=' . $gymId)) ?>"><?= e($t) ?></a><?php endforeach; ?>
  <a class="btn" href="<?= e(base_url('/modules/facilities/index.php?gym_id=' . $gymId)) ?>">Thiết bị</a>
  <a class="btn" href="<?= e(base_url('/modules/facilities/reports.php?gym_id=' . $gymId)) ?>">Phản hồi thiết bị</a>
  <a class="btn" href="<?= e(base_url('/modules/billing/index.php?gym_id=' . $gymId)) ?>">Doanh thu</a>
</p>
</div>

<div class="card">
  <h2>Thống kê</h2>
  <table>
    <tr><td>Hội viên đang hoạt động</td><td><strong><?= $members ?></strong></td></tr>
    <tr><td>PT đang làm việc</td><td><strong><?= $trainers ?></strong></td></tr>
    <tr><td>Doanh thu tháng này</td><td><strong><?= number_format($revMonth, 0, ',', '.') ?> đ</strong></td></tr>
    <tr><td>Tổng doanh thu</td><td><strong><?= number_format($revTotal, 0, ',', '.') ?> đ</strong></td></tr>
  </table>
</div>

<div class="card">
  <h2>Sắp hết hạn (7 ngày tới)</h2>
  <?php foreach ($expiring as $x): ?>
    <p><strong><?= e($x['full_name']) ?></strong> · <?= e($x['phone'] ?? '') ?> · hết hạn <?= e($x['end_date']) ?></p>
  <?php endforeach; ?>
  <?php if (!$expiring): ?><p class="mut">Không có hội viên sắp hết hạn.</p><?php endif; ?>
</div>

<div class="card">
  <h2>Hội viên & đăng ký gói</h2>
  <table>
    <?php foreach ($list as $m): ?>
    <tr>
      <td><strong><?= e($m['full_name']) ?></strong><br><span class="mut"><?= e($m['membership_code']) ?></span></td>
      <td><?= e($m['package_name'] ?? '') ?><br><span class="mut"><?= e($m['start_date']) ?> → <?= e($m['end_date']) ?></span></td>
      <td><span class="chip"><?= e($m['status']) ?></span><br><?= number_format((float)$m['price_paid'], 0, ',', '.') ?> đ</td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php if (!$list): ?><p class="mut">Chưa có hội viên.</p><?php endif; ?>
</div>
<?php page_end();