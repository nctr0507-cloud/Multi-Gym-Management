<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('trainer');
$pdo = db();
$self = base_url('/modules/pt/profile.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name  = trim((string)($_POST['full_name'] ?? ''));
    $phone = normalize_phone((string)($_POST['phone'] ?? ''));
    $spec  = substr(trim((string)($_POST['specialization'] ?? '')), 0, 255);
    $cert  = substr(trim((string)($_POST['certificate_info'] ?? '')), 0, 255);
    $bio   = substr(trim((string)($_POST['bio'] ?? '')), 0, 1000);
    $exp   = max(0, min(60, (int)($_POST['experience_years'] ?? 0)));

    if (mb_strlen($name) < 2) {
        flash('error', 'Họ tên quá ngắn.');
    } elseif ($phone !== '' && !preg_match('/^0\d{9}$/', $phone)) {
        flash('error', 'Số điện thoại cần 10 chữ số.');
    } else {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE users SET phone = ? WHERE id = ?')->execute([$phone ?: null, $user['id']]);
            $pdo->prepare('INSERT INTO user_profiles (user_id, full_name) VALUES (?, ?) ON DUPLICATE KEY UPDATE full_name = VALUES(full_name)')
                ->execute([$user['id'], $name]);
            $pdo->prepare('UPDATE gym_trainers SET specialization = ?, certificate_info = ?, bio = ?, experience_years = ? WHERE user_id = ?')
                ->execute([$spec ?: null, $cert ?: null, $bio ?: null, $exp, $user['id']]);
            $pdo->commit();
            flash('success', 'Đã cập nhật hồ sơ PT.');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('error', 'Không lưu được (số điện thoại có thể đã được dùng).');
        }
    }
    redirect($self);
}

$st = $pdo->prepare('SELECT gt.*, g.name AS gym_name FROM gym_trainers gt JOIN gyms g ON g.id = gt.gym_id WHERE gt.user_id = ? ORDER BY gt.id');
$st->execute([$user['id']]);
$rows = $st->fetchAll();
$p = $rows[0] ?? [];

page_start('Hồ sơ PT', true);
?>
<div class="card">
  <h1>Hồ sơ PT</h1>
  <?php foreach ($rows as $r): ?>
    <p class="mut"><?= e($r['gym_name']) ?> · <span class="chip"><?= e($r['status']) ?></span>
      · Đánh giá <?= e($r['rating']) ?>★ · Thù lao <?= money($r['hourly_rate']) ?>/buổi</p>
  <?php endforeach; ?>
  <?php if (!$rows): ?><p class="mut">Tài khoản chưa được gán vào Gym nào.</p><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Họ và tên</label><input name="full_name" required value="<?= e($user['full_name']) ?>">
    <label>Số điện thoại</label><input name="phone" value="<?= e($user['phone'] ?? '') ?>">
    <label>Chuyên môn</label><input name="specialization" value="<?= e($p['specialization'] ?? '') ?>">
    <div class="row2">
      <div><label>Năm kinh nghiệm</label><input name="experience_years" type="number" min="0" max="60" value="<?= (int)($p['experience_years'] ?? 0) ?>"></div>
      <div><label>Chứng chỉ</label><input name="certificate_info" value="<?= e($p['certificate_info'] ?? '') ?>"></div>
    </div>
    <label>Giới thiệu</label><textarea name="bio"><?= e($p['bio'] ?? '') ?></textarea>
    <button>Lưu hồ sơ</button>
  </form>
</div>
<?php page_end();