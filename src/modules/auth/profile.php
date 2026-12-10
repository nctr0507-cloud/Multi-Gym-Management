<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_login();
$pdo  = db();
$self = base_url('/modules/auth/profile.php');
$avatar = trim((string)($_POST['avatar_url'] ?? ''));
if ($avatar !== '' && !preg_match('#^https?://#i', $avatar)) { flash('error', 'Link ảnh phải bắt đầu bằng http(s)://'); redirect($self); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['action'] ?? 'info');

    if ($act === 'password') {
        $cur = (string)($_POST['current'] ?? '');
        $new = (string)($_POST['new'] ?? '');
        $st = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $st->execute([$user['id']]);
        if (!password_verify($cur, (string)$st->fetchColumn())) {
            flash('error', 'Mật khẩu hiện tại chưa đúng.');
        } elseif (strlen($new) < 8 || strlen($new) > 72 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) {
            flash('error', 'Mật khẩu mới cần 8–72 ký tự, gồm cả chữ và số.');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            audit_log((int)$user['id'], 'PASSWORD_CHANGE');
            flash('success', 'Đã đổi mật khẩu.');
        }
    } else {
        $name   = trim((string)($_POST['full_name'] ?? ''));
        $phone  = normalize_phone((string)($_POST['phone'] ?? ''));
$avatar = trim((string)($_POST['avatar_url'] ?? ''));
if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
    flash('error', 'Họ và tên cần từ 2 đến 150 ký tự.'); 
} elseif ($phone !== '' && !preg_match('/^0\d{9}$/', $phone)) {
    flash('error', 'Số điện thoại cần 10 chữ số.');
} elseif ($avatar !== '' && !preg_match('#^https?://#i', $avatar)) {
    flash('error', 'Link ảnh phải bắt đầu bằng http:// hoặc https://');
} else {
    try {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET phone = ? WHERE id = ?')->execute([$phone ?: null, $user['id']]);
        $pdo->prepare('INSERT INTO user_profiles (user_id, full_name, avatar_url) VALUES (?, ?, ?)
                       ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), avatar_url = VALUES(avatar_url)')
            ->execute([$user['id'], $name, $avatar ?: null]);
        $pdo->commit();
        flash('success', 'Đã cập nhật hồ sơ.');
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', 'Không lưu được (số điện thoại có thể đã được dùng).');
    }
}
    }
    redirect($self);
}

page_start('Hồ sơ của tôi');
?>
<div class="card">
  <div class="media" style="margin-bottom:12px">
    <?= img_tag($user['avatar_url'] ?? null, $user['full_name'], 'avatar') ?>
    <div>
      <h1 style="margin:0"><?= e($user['full_name']) ?></h1>
      <p class="mut" style="margin:0"><?= e($user['email']) ?><br>
        <?php foreach ($user['role_labels'] as $label): ?><span class="chip"><?= e($label) ?></span><?php endforeach; ?></p>
    </div>
  </div>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="info">
    <label>Họ và tên</label><input name="full_name" required value="<?= e($user['full_name']) ?>">
    <label>Số điện thoại</label><input name="phone" value="<?= e($user['phone'] ?? '') ?>">
    <label>Link ảnh đại diện</label>
    <input name="avatar_url" type="url" value="<?= e($user['avatar_url'] ?? '') ?>" placeholder="https://...">
    <button>Lưu hồ sơ</button>
  </form>
</div>
<div class="card">
  <h2>Đổi mật khẩu</h2>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="password">
    <label>Mật khẩu hiện tại</label><input name="current" type="password" required>
    <label>Mật khẩu mới</label><input name="new" type="password" required minlength="8">
    <button>Đổi mật khẩu</button>
  </form>
</div>
<?php page_end();