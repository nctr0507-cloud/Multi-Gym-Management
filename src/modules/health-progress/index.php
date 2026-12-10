<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('customer', 'trainer');
$pdo = db();
$isCustomer = has_role($user, 'customer');
$self = base_url('/modules/health-progress/index.php');

$students = [];
if (!$isCustomer) {
    $s = $pdo->prepare(
        "SELECT DISTINCT r.customer_id AS id, COALESCE(p.full_name, u.email) AS name
           FROM pt_registrations r JOIN gym_trainers gt ON gt.id = r.trainer_id
           JOIN users u ON u.id = r.customer_id LEFT JOIN user_profiles p ON p.user_id = u.id
          WHERE gt.user_id = ? ORDER BY name"
    );
    $s->execute([$user['id']]);
    $students = $s->fetchAll();
}
$target = $isCustomer ? (int)$user['id'] : (int)($_GET['student'] ?? $_POST['student'] ?? ($students[0]['id'] ?? 0));
if (!$isCustomer && !in_array($target, array_map('intval', array_column($students, 'id')), true)) $target = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $target > 0) {
    csrf_check();
    $num = function (string $k, float $min, float $max) {
        $v = trim((string)($_POST[$k] ?? ''));
        if ($v === '') return null;
        return (is_numeric($v) && $v >= $min && $v <= $max) ? (float)$v : false;
    };
    $date = (string)($_POST['measurement_date'] ?? date('Y-m-d'));
    $w = $num('weight_kg', 20, 300); $h = $num('height_cm', 100, 250);
    $bf = $num('body_fat_percentage', 2, 70); $mm = $num('muscle_mass_kg', 5, 150);
    $ch = $num('chest_cm', 40, 200); $ws = $num('waist_cm', 40, 200);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > date('Y-m-d')) {
        flash('error', 'Ngày đo không hợp lệ.');
    } elseif (!$w || !$h || in_array(false, [$bf, $mm, $ch, $ws], true)) {
        flash('error', 'Cần nhập cân nặng và chiều cao hợp lệ; các số còn lại kiểm tra lại giá trị.');
    } else {
        $pdo->prepare(
            'INSERT INTO body_measurements (user_id, recorded_by, measurement_date, weight_kg, height_cm, body_fat_percentage, muscle_mass_kg, chest_cm, waist_cm)
             VALUES (?,?,?,?,?,?,?,?,?)'
        )->execute([$target, $user['id'], $date, $w, $h, $bf, $mm, $ch, $ws]);
        flash('success', 'Đã lưu số đo.');
    }
    redirect($self . ($isCustomer ? '' : '?student=' . $target));
}

$rows = [];
if ($target > 0) {
    $q = $pdo->prepare('SELECT * FROM body_measurements WHERE user_id = ? ORDER BY measurement_date DESC, id DESC LIMIT 30');
    $q->execute([$target]);
    $rows = $q->fetchAll();
}
$chart = array_reverse(array_slice($rows, 0, 10));
$maxW = $chart ? max(array_map(fn($r) => (float)$r['weight_kg'], $chart)) : 1;

page_start('Tiến độ cơ thể', true);
?>
<div class="card">
  <h1><?= $isCustomer ? 'Tiến độ của tôi' : 'Số đo học viên' ?></h1>
  <?php if (!$isCustomer): ?>
    <form method="get"><select name="student" onchange="this.form.submit()">
      <?php foreach ($students as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $target ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
    </select></form>
    <?php if (!$students): ?><p class="mut">Chưa có học viên nào đăng ký bạn.</p><?php endif; ?>
  <?php endif; ?>
</div>

<?php if ($target > 0): ?>
<div class="card">
  <h2>Thêm số đo</h2>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="student" value="<?= $target ?>">
    <div class="row2">
      <div><label>Ngày đo</label><input type="date" name="measurement_date" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></div>
      <div><label>Cân nặng (kg)</label><input name="weight_kg" type="number" step="0.1" required></div>
      <div><label>Chiều cao (cm)</label><input name="height_cm" type="number" step="0.1" required></div>
      <div><label>Mỡ cơ thể (%)</label><input name="body_fat_percentage" type="number" step="0.1"></div>
      <div><label>Khối cơ (kg)</label><input name="muscle_mass_kg" type="number" step="0.1"></div>
      <div><label>Vòng ngực (cm)</label><input name="chest_cm" type="number" step="0.1"></div>
      <div><label>Vòng eo (cm)</label><input name="waist_cm" type="number" step="0.1"></div>
    </div>
    <button>Lưu số đo</button>
  </form>
</div>

<?php if ($chart): ?>
<div class="card">
  <h2>Cân nặng gần đây (kg)</h2>
  <div class="bars">
    <?php foreach ($chart as $c): ?>
      <div style="height:<?= max(12, (int)round((float)$c['weight_kg'] / $maxW * 100)) ?>%" title="<?= e($c['measurement_date']) ?>"><?= e(rtrim(rtrim((string)$c['weight_kg'], '0'), '.')) ?></div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <h2>Lịch sử</h2>
  <div style="overflow-x:auto"><table>
    <tr><th>Ngày</th><th>Cân nặng</th><th>BMI</th><th>Mỡ</th><th>Cơ</th><th>Ngực</th><th>Eo</th></tr>
    <?php foreach ($rows as $r): $bmi = $r['height_cm'] > 0 ? (float)$r['weight_kg'] / (($r['height_cm'] / 100) ** 2) : 0; ?>
    <tr>
      <td><?= e($r['measurement_date']) ?></td><td><?= e($r['weight_kg']) ?></td><td><?= number_format($bmi, 1) ?></td>
      <td><?= e($r['body_fat_percentage'] ?? '–') ?></td><td><?= e($r['muscle_mass_kg'] ?? '–') ?></td>
      <td><?= e($r['chest_cm'] ?? '–') ?></td><td><?= e($r['waist_cm'] ?? '–') ?></td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <?php if (!$rows): ?><p class="mut">Chưa có số đo.</p><?php endif; ?>
</div>
<?php endif; ?>
<?php page_end();