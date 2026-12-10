<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('manager', 'admin');
$pdo = db();
[$gyms, $gymId] = pick_gym($user);
$self = base_url('/modules/gyms/trainers.php?gym_id=' . $gymId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id  = (int)($_POST['id'] ?? 0);
    $act = (string)($_POST['action'] ?? '');
    if ($act === 'approve') {
        $pdo->prepare("UPDATE gym_trainers SET status = 'active' WHERE id = ? AND gym_id = ?")->execute([$id, $gymId]);
        flash('success', 'Đã duyệt PT.');
    } elseif ($act === 'suspend') {
        $pdo->prepare("UPDATE gym_trainers SET status = 'inactive' WHERE id = ? AND gym_id = ?")->execute([$id, $gymId]);
        flash('success', 'Đã ngưng PT.');
    } elseif ($act === 'rate') {
        $rate = max(0, (float)($_POST['hourly_rate'] ?? 0));
        $pdo->prepare('UPDATE gym_trainers SET hourly_rate = ? WHERE id = ? AND gym_id = ?')->execute([$rate, $id, $gymId]);
        flash('success', 'Đã cập nhật thù lao mỗi buổi.');
    }
    audit_log((int)$user['id'], 'TRAINER_' . strtoupper($act), ['gym_trainer_id' => $id]);
    redirect($self);
}

$q = $pdo->prepare(
    "SELECT gt.*, COALESCE(p.full_name, u.email) AS full_name, u.email, u.phone
       FROM gym_trainers gt JOIN users u ON u.id = gt.user_id LEFT JOIN user_profiles p ON p.user_id = u.id
      WHERE gt.gym_id = ? ORDER BY gt.status = 'pending' DESC, full_name"
);
$q->execute([$gymId]);
$list = $q->fetchAll();

page_start('PT của Gym', true);
?>
<div class="card">
  <h1>Huấn luyện viên</h1><?= gym_switcher($gyms, $gymId) ?>
  <p class="mut" style="margin-top:12px"><a href="<?= e(base_url('/modules/gyms/manage.php?gym_id=' . $gymId)) ?>">← Bảng điều khiển</a></p>
</div>
<?php foreach ($list as $t): ?>
<div class="card">
  <h2><?= e($t['full_name']) ?> <span class="chip"><?= e($t['status']) ?></span></h2>
  <p class="mut"><?= e($t['email']) ?> · <?= e($t['phone'] ?? '') ?> · <?= (int)$t['experience_years'] ?> năm · <?= e($t['rating']) ?>★</p>
  <p><?= e($t['specialization']) ?><br><span class="mut"><?= e($t['certificate_info']) ?></span></p>
  <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:end">
    <form method="post" style="flex:1;min-width:220px"><?= csrf_field() ?><input type="hidden" name="action" value="rate"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
      <label>Thù lao / buổi (đ)</label><input type="number" name="hourly_rate" min="0" step="1000" value="<?= e((string)(int)$t['hourly_rate']) ?>">
      <button style="padding:8px">Lưu thù lao</button></form>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
      <?php if ($t['status'] !== 'active'): ?><button name="action" value="approve" style="padding:8px">Duyệt</button>
      <?php else: ?><button name="action" value="suspend" style="padding:8px;background:#b3261e">Ngưng</button><?php endif; ?></form>
  </div>
</div>
<?php endforeach; ?>
<?php if (!$list): ?><div class="card mut">Gym này chưa có PT.</div><?php endif; ?>
<?php page_end();