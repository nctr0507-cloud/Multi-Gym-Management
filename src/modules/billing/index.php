<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('manager', 'admin');
$pdo = db();
[$gyms, $gymId] = pick_gym($user);

$s = $pdo->prepare(
    "SELECT DATE_FORMAT(paid_at, '%Y-%m') AS ym,
            SUM(CASE WHEN membership_id IS NOT NULL THEN amount ELSE 0 END) AS membership_total,
            SUM(CASE WHEN membership_id IS NULL AND pt_registration_id IS NOT NULL THEN amount ELSE 0 END) AS pt_total,
            COUNT(DISTINCT membership_id) AS membership_count,
            COUNT(DISTINCT CASE WHEN membership_id IS NULL THEN pt_registration_id END) AS pt_count
       FROM payments
      WHERE gym_id = ? AND payment_status = 'completed' AND payment_method <> 'demo'
        AND (membership_id IS NOT NULL OR pt_registration_id IS NOT NULL)
      GROUP BY ym ORDER BY ym DESC LIMIT 6"
);
$s->execute([$gymId]);
$months = $s->fetchAll();
$grand = 0;
foreach ($months as $m) $grand += (float)$m['membership_total'] + (float)$m['pt_total'];

$top = $pdo->prepare(
    "SELECT pk.name, COUNT(DISTINCT m.id) AS n, SUM(p.amount) AS total
       FROM payments p
       JOIN memberships m ON m.id = p.membership_id
       JOIN packages pk ON pk.id = m.package_id
      WHERE p.gym_id = ? AND p.payment_status = 'completed' AND p.payment_method <> 'demo'
      GROUP BY m.package_id ORDER BY n DESC LIMIT 5"
);
$top->execute([$gymId]);
$top = $top->fetchAll();

page_start('Doanh thu', true);
?>
<div class="card">
  <h1>Doanh thu & thống kê</h1><?= gym_switcher($gyms, $gymId) ?>
  <p class="mut" style="margin-top:12px"><a href="<?= e(base_url('/modules/gyms/manage.php?gym_id=' . $gymId)) ?>">← Bảng điều khiển</a></p>
</div>
<div class="card stat"><b><?= money($grand) ?></b><span class="mut">Tổng 6 tháng gần nhất (không tính giao dịch demo)</span></div>
<div class="card">
  <h2>Theo tháng</h2>
  <table>
    <tr><th>Tháng</th><th>Gói tập</th><th>PT</th><th>Tổng</th></tr>
    <?php foreach ($months as $m): $a = (float)$m['membership_total']; $b = (float)$m['pt_total']; ?>
    <tr><td><?= e($m['ym']) ?></td><td><?= money($a) ?> <span class="mut">(<?= (int)$m['membership_count'] ?>)</span></td>
      <td><?= money($b) ?> <span class="mut">(<?= (int)$m['pt_count'] ?>)</span></td><td><strong><?= money($a + $b) ?></strong></td></tr>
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