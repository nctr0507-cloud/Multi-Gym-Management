<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('manager', 'admin');
$pdo = db();
[$gyms, $gymId] = pick_gym($user);

$by = function (string $table) use ($pdo, $gymId): array {
    $s = $pdo->prepare("SELECT DATE_FORMAT(start_date, '%Y-%m') AS ym, SUM(price_paid) AS total, COUNT(*) AS n
                          FROM $table WHERE gym_id = ? GROUP BY ym ORDER BY ym DESC LIMIT 6");
    $s->execute([$gymId]);
    return array_column($s->fetchAll(), null, 'ym');
};
$mem = $by('memberships');
$pt  = $by('pt_registrations');
$months = array_unique(array_merge(array_keys($mem), array_keys($pt)));
rsort($months);
$months = array_slice($months, 0, 6);
$grand = 0;
foreach ($months as $m) $grand += (float)($mem[$m]['total'] ?? 0) + (float)($pt[$m]['total'] ?? 0);

$top = $pdo->prepare(
    "SELECT pk.name, COUNT(*) AS n, SUM(m.price_paid) AS total FROM memberships m
       LEFT JOIN packages pk ON pk.id = m.package_id WHERE m.gym_id = ? GROUP BY m.package_id ORDER BY n DESC LIMIT 5"
);
$top->execute([$gymId]);
$top = $top->fetchAll();

page_start('Doanh thu', true);
?>
<div class="card">
  <h1>Doanh thu & thống kê</h1><?= gym_switcher($gyms, $gymId) ?>
  <p class="mut" style="margin-top:12px"><a href="<?= e(base_url('/modules/gyms/manage.php?gym_id=' . $gymId)) ?>">← Bảng điều khiển</a></p>
</div>
<div class="card stat"><b><?= money($grand) ?></b><span class="mut">Tổng 6 tháng gần nhất (gói tập + PT)</span></div>
<div class="card">
  <h2>Theo tháng</h2>
  <table>
    <tr><th>Tháng</th><th>Gói tập</th><th>PT</th><th>Tổng</th></tr>
    <?php foreach ($months as $m): $a = (float)($mem[$m]['total'] ?? 0); $b = (float)($pt[$m]['total'] ?? 0); ?>
    <tr><td><?= e($m) ?></td><td><?= money($a) ?> <span class="mut">(<?= (int)($mem[$m]['n'] ?? 0) ?>)</span></td>
      <td><?= money($b) ?> <span class="mut">(<?= (int)($pt[$m]['n'] ?? 0) ?>)</span></td><td><strong><?= money($a + $b) ?></strong></td></tr>
    <?php endforeach; ?>
  </table>
  <?php if (!$months): ?><p class="mut">Chưa có dữ liệu.</p><?php endif; ?>
</div>
<div class="card">
  <h2>Gói bán chạy</h2>
  <table>
    <?php foreach ($top as $t): ?><tr><td><?= e($t['name'] ?? 'Không rõ') ?></td><td><?= (int)$t['n'] ?> lượt</td><td><?= money($t['total']) ?></td></tr><?php endforeach; ?>
  </table>
</div>
<?php page_end();