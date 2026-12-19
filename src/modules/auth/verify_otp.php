<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$pending = $_SESSION['pending_user'] ?? null;
if (!$pending) {
    flash('error', 'Phiên xác thực không hợp lệ hoặc đã hết hạn.');
    redirect(base_url('/modules/auth/register.php'));
}

$self  = base_url('/modules/auth/verify_otp.php');
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $input = trim((string)($_POST['otp'] ?? ''));

    if (time() > (int)$pending['expires_at']) {
        unset($_SESSION['pending_user']);
        flash('error', 'Mã OTP đã hết hạn. Vui lòng đăng ký lại.');
        redirect(base_url('/modules/auth/register.php'));
    } elseif (!password_verify($input, (string)$pending['otp_hash'])) {
        $_SESSION['pending_user']['tries'] = (int)($pending['tries'] ?? 0) + 1;
        if ($_SESSION['pending_user']['tries'] >= 5) {
            unset($_SESSION['pending_user']);
            flash('error', 'Nhập sai quá nhiều lần. Vui lòng đăng ký lại.');
            redirect(base_url('/modules/auth/register.php'));
        }
        $error = 'Mã OTP không chính xác. Vui lòng thử lại!';
    } else {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO users (email, phone, password_hash, status) VALUES (?, ?, ?, 'active')")
                ->execute([$pending['email'], $pending['phone'], $pending['password_hash']]);
            $uid = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO user_profiles (user_id, full_name) VALUES (?, ?)')
                ->execute([$uid, $pending['full_name']]);
            $r = $pdo->prepare("INSERT INTO user_roles (user_id, role_id) SELECT ?, id FROM roles WHERE name = 'customer'");
            $r->execute([$uid]);
            if ($r->rowCount() !== 1) throw new RuntimeException('Thiếu vai trò customer.');
            $pdo->commit();

            unset($_SESSION['pending_user']);
            audit_log($uid, 'REGISTER_OTP_VERIFIED', ['email' => $pending['email']]);
            session_regenerate_id(true);
            $_SESSION['uid'] = $uid;
            flash('success', 'Xác thực thành công! Hãy chọn gói tập đầu tiên của bạn.');
            redirect(base_url('/modules/gyms/index.php'));
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($ex->getMessage());
            if ($ex instanceof PDOException && ($ex->errorInfo[1] ?? 0) === 1062) {
                unset($_SESSION['pending_user']);
                flash('error', 'Email hoặc số điện thoại vừa được đăng ký. Hãy đăng nhập.');
                redirect(base_url('/modules/auth/login.php'));
            }
            $error = 'Có lỗi khi tạo tài khoản. Vui lòng thử lại!';
        }
    }
}

page_start('Xác minh OTP');
?>
<div class="card">
  <h1>Xác minh mã OTP</h1>
  <p class="mut">Mã 6 số đã gửi tới <strong><?= e($pending['email']) ?></strong>, có hiệu lực 5 phút.</p>
  <?php if ($error): ?><div class="msg error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label for="otp">Mã OTP</label>
    <input id="otp" name="otp" maxlength="6" inputmode="numeric" autocomplete="one-time-code" required autofocus>
    <button type="submit">Xác nhận đăng ký</button>
  </form>
  <p class="sub"><a href="<?= e(base_url('/modules/auth/register.php')) ?>">← Quay lại đăng ký</a></p>
</div>
<?php page_end();