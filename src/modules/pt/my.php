<?php
require __DIR__ . '/../../config/bootstrap.php';
$user = require_role('customer');
$pdo = db();

$st = $pdo->prepare(
  "SELECT r.*, p.full_name AS trainer_name, g.name AS gym_name
     FROM pt_registrations r
     JOIN gym_trainers gt ON gt.id = r.trainer_id
     JOIN user_profiles p ON p.user_id = gt.user_id
     JOIN gyms g ON g.id = r.gym_id
    WHERE r.customer_id = ? ORDER BY r.created_at DESC"
);
$st->execute([$user['id']]);
$regs = $st->fetchAll();
$seen = [];
$regs = array_values(array_filter($regs, function ($r) use (&$seen) {
    $k = $r['gym_id'] . '-' . $r['trainer_id'] . '-' . $r['status'];
    if (isset($seen[$k])) return false;
    return $seen[$k] = true;
}));
$ast = $pdo->prepare(
  "SELECT * FROM pt_appointments WHERE pt_registration_id = ?
    ORDER BY appointment_date DESC, start_time DESC"
);

page_start('PT của tôi', true);
?>
<div class="card"><h1>Lịch tập PT của tôi</h1>
  <a class="btn" href="<?= e(base_url('/modules/pt/index.php')) ?>">+ Đăng ký PT mới</a></div>
  <a href="<?= e(base_url('/modules/gyms/index.php')) ?>">Về trang chủ</a></p>
<?php foreach ($regs as $r):
  $ast->execute([$r['id']]); $apps = $ast->fetchAll();
  $scheduled = count(array_filter($apps, fn($a) => $a['status'] === 'scheduled'));
  $canBook = $r['status'] === 'in_progress' && ($r['remaining_sessions'] - $scheduled) > 0; ?>
  <div class="card">
    <h2><?= e($r['trainer_name']) ?> <span class="chip"><?= e($r['status']) ?></span></h2>
    <p class="mut"><?= e($r['gym_name']) ?> · Còn <?= (int)$r['remaining_sessions'] ?>/<?= (int)$r['total_sessions'] ?> buổi
      · Hạn <?= e($r['end_date']) ?><br>Mục tiêu: <?= e($r['customer_goal']) ?></p>

    <?php if ($canBook): ?>
    <form method="post" action="action.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="book">
      <input type="hidden" name="reg_id" value="<?= (int)$r['id'] ?>">
      <label>Ngày tập</label><input type="date" name="date" min="<?= date('Y-m-d') ?>" max="<?= e($r['end_date']) ?>" required>
      <label>Giờ bắt đầu (mỗi buổi 60 phút)</label><input type="time" name="time" min="05:00" max="21:00" required>
      <button>Đặt lịch</button>
    </form>
    <?php endif; ?>

    <?php if ($apps): ?>
    <table style="margin-top:14px">
      <?php foreach ($apps as $a): ?>
      <tr>
        <td><?= e($a['appointment_date']) ?><br><span class="mut"><?= e(substr($a['start_time'],0,5)) ?>–<?= e(substr($a['end_time'],0,5)) ?></span></td>
        <td><span class="chip"><?= e($a['status']) ?></span><br><span class="mut"><?= e($a['session_notes']) ?></span></td>
        <td>
          <?php if ($a['status'] === 'scheduled' && $a['appointment_date'] >= date('Y-m-d')): ?>
            <form method="post" action="action.php">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="cancel">
              <input type="hidden" name="appointment_id" value="<?= (int)$a['id'] ?>">
              <button style="margin:0;padding:6px;background:#b3261e">Hủy</button>
            </form>
          <?php elseif ($a['status'] === 'completed' && $a['rating'] === null): ?>
            <form method="post" action="action.php">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="rate">
              <input type="hidden" name="appointment_id" value="<?= (int)$a['id'] ?>">
              <select name="rating" style="padding:6px">
                <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?> sao</option><?php endfor; ?>
              </select>
              <input name="feedback" maxlength="500" placeholder="Nhận xét">
              <button style="margin:6px 0 0;padding:6px">Gửi đánh giá</button>
            </form>
          <?php elseif ($a['rating'] !== null): ?>
            <span class="mut">Đã đánh giá <?= (int)$a['rating'] ?>★</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
    <?php endif; ?>
  </div>
  <?php if ($r['status'] !== 'in_progress'): ?>
<form method="post" action="action.php" onsubmit="return confirm('Xóa đăng ký PT này?')">
  <?= csrf_field() ?><input type="hidden" name="action" value="delete_reg">
  <input type="hidden" name="reg_id" value="<?= (int)$r['id'] ?>">
  <button style="width:auto;padding:8px 18px">Xóa</button>
</form>
<?php endif; ?>
<?php endforeach; ?>
<?php if (!$regs): ?><div class="card mut">Bạn chưa đăng ký PT nào.
  <a href="<?= e(base_url('/modules/pt/index.php')) ?>">Đăng ký ngay</a></div><?php endif; ?>
<?php page_end();
