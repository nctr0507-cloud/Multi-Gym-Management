<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$pending = $_SESSION['pending_user'] ?? null;

// Nếu không có dữ liệu đăng ký tạm -> đẩy về trang đăng ký
if (!$pending) {
    flash('error', 'Phiên xác thực không hợp lệ hoặc đã hết hạn.');
    redirect('register.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $inputOtp = trim((string)($_POST['otp'] ?? ''));

    if (time() > $pending['expires_at']) {
        unset($_SESSION['pending_user']);
        flash('error', 'Mã OTP đã hết hạn. Vui lòng thực hiện đăng ký lại!');
        redirect('register.php');
    } elseif ($inputOtp !== $pending['otp']) {
        $error = 'Mã OTP không chính xác. Vui lòng thử lại!';
    } else {
        // OTP ĐÚNG -> Thực hiện lưu vào Database
        $pdo = db();
        try {
            $pdo->beginTransaction();

            $pdo->prepare(
                "INSERT INTO users (email, phone, password_hash, status) VALUES (?, ?, ?, 'active')"
            )->execute([$pending['email'], $pending['phone'], $pending['password_hash']]);
            $uid = (int)$pdo->lastInsertId();

            $pdo->prepare('INSERT INTO user_profiles (user_id, full_name) VALUES (?, ?)')
                ->execute([$uid, $pending['full_name']]);

            $role = $pdo->prepare(
                "INSERT INTO user_roles (user_id, role_id) SELECT ?, id FROM roles WHERE name = 'customer'"
            );
            $role->execute([$uid]);

            $pdo->commit();
            
            // Xóa session đăng ký tạm
            unset($_SESSION['pending_user']);

            audit_log($uid, 'REGISTER_OTP_VERIFIED', ['email' => $pending['email']]);
            flash('success', 'Xác thực tài khoản thành công! Bạn có thể đăng nhập ngay.');
            redirect('login.php');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($ex->getMessage());
            $error = 'Có lỗi xảy ra khi tạo tài khoản. Vui lòng thử lại!';
        }
    }
}

page_start('Xác minh OTP');
?>
<div class="card">
  <h1>Xác minh Mã OTP</h1>
  <p class="mut">Mã xác thực đã được gửi tới email: <strong><?= e($pending['email']) ?></strong></p>
  
  <?php if ($error): ?><div class="msg error" role="alert"><?= e($error) ?></div><?php endif; ?>
  
  <form method="post">
    <?= csrf_field() ?>
    <label for="otp">Nhập mã OTP (6 chữ số)</label>
    <input id="otp" name="otp" type="text" maxlength="6" required placeholder="123456" autocomplete="off" autofocus>
    <button type="submit">Xác nhận Đăng ký</button>
  </form>
  <p class="sub"><a href="register.php">Quay lại đăng ký</a></p>
</div>
<?php page_end(); ?>
