<?php

require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('customer');
$pdo = db();

$st = $pdo->prepare(
  "SELECT m.id AS membership_id, m.gym_id, m.end_date, g.name AS gym_name
     FROM memberships m JOIN gyms g ON g.id = m.gym_id
    WHERE m.user_id = ? AND m.status = 'active' AND m.end_date >= CURDATE()"
);
$st->execute([$user['id']]);
$mems = $st->fetchAll();
usort($mems, fn($a, $b) => strcmp($b['end_date'], $a['end_date']));
$mems = array_values(array_reduce($mems, function ($c, $m) { $c[$m['gym_id']] ??= $m; return $c; }, []));
$tst = $pdo->prepare(
  "SELECT gt.id AS gym_trainer_id, gt.specialization, gt.bio, gt.hourly_rate, gt.rating, p.full_name
     FROM gym_trainers gt JOIN user_profiles p ON p.user_id = gt.user_id
    WHERE gt.gym_id = ? AND gt.status = 'active'"
);

page_start('Đăng ký PT', true);
?>
<div class="card"><h1>Đăng ký huấn luyện viên</h1>
  <p class="mut">
    <a href="my.php">Xem lịch tập PT của tôi</a> ·
    <a href="<?= e(base_url('/modules/gyms/index.php')) ?>">Phòng gym</a>
  </p></div>

<?php foreach ($mems as $m):
  $tst->execute([$m['gym_id']]);
  $trainers = $tst->fetchAll(); ?>
  <div class="media" style="flex-wrap:wrap;margin:10px 0">
  <?php foreach ($trainers as $t): ?>
    <div style="text-align:center;width:90px">
      <?= img_tag($t['avatar_url'] ?? null, $t['full_name'], 'avatar') ?>
      <div class="mut"><?= e($t['full_name']) ?></div>
    </div>
  <?php endforeach; ?>
</div>
  <div class="card">
    <h2><?= e($m['gym_name']) ?></h2>
    <p class="mut">Gói tập còn hạn đến <?= e($m['end_date']) ?></p>
    <?php if (!$trainers): ?>
      <p class="mut">Cơ sở này chưa có PT.</p>
    <?php else: ?>
    <form method="post" action="register.php">
      <?= csrf_field() ?>
      <input type="hidden" name="membership_id" value="<?= (int)$m['membership_id'] ?>">
      <label>Huấn luyện viên</label>
      <select name="trainer_id" style="width:100%;padding:10px">
        <?php foreach ($trainers as $t): ?>
          <option value="<?= (int)$t['gym_trainer_id'] ?>"><?= e($t['full_name']) ?> – <?= e($t['specialization']) ?> · <?= e($t['rating']) ?>★ · <?= money($t['hourly_rate']) ?>/buổi</option>
        <?php endforeach; ?>
      </select>
      <label>Số buổi</label>
      <select name="sessions" style="width:100%;padding:10px">
        <option value="5">5 buổi</option><option value="10">10 buổi</option><option value="20">20 buổi</option>
      </select>
      <label>Mục tiêu luyện tập</label>
      <input name="goal" maxlength="255" placeholder="VD: giảm mỡ bụng, tăng cơ">
      <button>Đăng ký PT</button>
    </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$mems): ?>
  <div class="card mut">
    Bạn cần có gói tập còn hiệu lực để đăng ký PT.
    <a href="<?= e(base_url('/modules/gyms/index.php')) ?>">Xem các phòng gym</a>
  </div>
<?php endif; ?>
<?php page_end();
