<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('trainer');
$pdo = db();

// Các dòng gym_trainers.id của PT này (trainer_id trong pt_registrations trỏ tới đây)
$gt = $pdo->prepare("SELECT id FROM gym_trainers WHERE user_id = ? AND status = 'active'");
$gt->execute([$user['id']]);
$gtIds = array_map('intval', array_column($gt->fetchAll(), 'id'));

$regs = [];
if ($gtIds) {
    $in = implode(',', array_fill(0, count($gtIds), '?'));
    $st = $pdo->prepare(
        "SELECT r.*, COALESCE(p.full_name, u.email) AS customer_name, u.phone AS customer_phone, g.name AS gym_name
           FROM pt_registrations r
           JOIN users u ON u.id = r.customer_id
           LEFT JOIN user_profiles p ON p.user_id = u.id
           JOIN gyms g ON g.id = r.gym_id
          WHERE r.trainer_id IN ($in) ORDER BY r.status = 'in_progress' DESC, r.created_at DESC"
    );
    $st->execute($gtIds);
    $regs = $st->fetchAll();
}
$ast = $pdo->prepare("SELECT * FROM pt_appointments WHERE pt_registration_id = ? ORDER BY appointment_date DESC, start_time DESC");

page_start('Bảng điều khiển PT', true);
?>
<div class="card">
  <h1>Học viên của tôi</h1>
  <p class="mut"><a href="<?= e(base_url('/modules/pt/profile.php')) ?>">Hồ sơ & chuyên môn</a></p>
  <?php if (!$gtIds): ?><p class="mut">Tài khoản chưa được Manager duyệt vào Gym nào.</p><?php endif; ?>
</div>

<?php foreach ($regs as $r): $ast->execute([$r['id']]); $apps = $ast->fetchAll(); ?>
<div class="card">
  <h2><?= e($r['customer_name']) ?> <span class="chip"><?= e($r['status']) ?></span></h2>
  <p class="mut"><?= e($r['gym_name']) ?> · <?= e($r['customer_phone'] ?? '') ?> · Còn <?= (int)$r['remaining_sessions'] ?>/<?= (int)$r['total_sessions'] ?> buổi · Hạn <?= e($r['end_date']) ?><br>
    Mục tiêu: <?= e($r['customer_goal']) ?></p>
  <?php if ($apps): ?>
  <table>
    <?php foreach ($apps as $a): ?>
    <tr>
      <td><?= e($a['appointment_date']) ?><br><span class="mut"><?= e(substr($a['start_time'], 0, 5)) ?>–<?= e(substr($a['end_time'], 0, 5)) ?></span></td>
      <td><span class="chip"><?= e($a['status']) ?></span><br><span class="mut"><?= e($a['session_notes']) ?></span></td>
      <td>
        <?php if ($a['status'] === 'scheduled'): ?>
        <form method="post" action="trainer_action.php">
          <?= csrf_field() ?>
          <input type="hidden" name="appointment_id" value="<?= (int)$a['id'] ?>">
          <input name="notes" maxlength="500" placeholder="Nhận xét / điều chỉnh lộ trình">
          <button name="action" value="complete" style="margin:6px 0 0;padding:6px">Hoàn thành</button>
          <button name="action" value="cancel" style="margin:6px 0 0;padding:6px;background:#b3261e">Hủy</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php else: ?><p class="mut">Chưa có buổi tập nào được đặt.</p><?php endif; ?>
</div>
<?php endforeach; ?>
<?php if (!$regs && $gtIds): ?><div class="card mut">Chưa có học viên đăng ký.</div><?php endif; ?>
<?php page_end();