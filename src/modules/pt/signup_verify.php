<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$p = $_SESSION['pending_pt'] ?? null;
if (!$p) {
    flash('error', 'Phiên xác thực không hợp lệ hoặc đã hết hạn.');
    redirect(base_url('/modules/pt/signup.php'));
}
$self = base_url('/modules/pt/signup_verify.php');
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // Gửi lại mã (cách nhau tối thiểu 60 giây)
    if (($_POST['action'] ?? '') === 'resend') {
        if (time() - (int)$p['sent_at'] < 60) {
            flash('error', 'Vui lòng đợi 60 giây trước khi gửi lại.');
        } else {
            $otp = (string)random_int(100000, 999999);
            $_SESSION['pending_pt'] = array_merge($p, [
                'otp_hash' => password_hash($otp, PASSWORD_DEFAULT),
                'expires_at' => time() + 300, 'tries' => 0, 'sent_at' => time(),
            ]);
            send_otp_email($p['email'], $otp);
            flash('success', 'Đã gửi lại mã OTP.');
        }
        redirect($self);
    }

    $code = trim((string)($_POST['otp'] ?? ''));
    if (time() > (int)$p['expires_at']) {
        unset($_SESSION['pending_pt']);
        flash('error', 'Mã OTP đã hết hạn. Vui lòng đăng ký lại.');
        redirect(base_url('/modules/pt/signup.php'));
    } elseif (!password_verify($code, $p['otp_hash'])) {
        $_SESSION['pending_pt']['tries'] = (int)$p['tries'] + 1;
        if ($_SESSION['pending_pt']['tries'] >= 5) {
            unset($_SESSION['pending_pt']);
            flash('error', 'Nhập sai quá nhiều lần. Vui lòng đăng ký lại.');
            redirect(base_url('/modules/pt/signup.php'));
        }
        $error = 'Mã OTP không chính xác.';
    } else {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO users (email, phone, password_hash, status) VALUES (?, ?, ?, 'active')")
                ->execute([$p['email'], $p['phone'], $p['password_hash']]);
            $uid = (int)$pdo->lastInsertId();

            $pdo->prepare('INSERT INTO user_profiles (user_id, full_name) VALUES (?, ?)')
                ->execute([$uid, $p['full_name']]);
            $pdo->prepare("INSERT INTO user_roles (user_id, role_id) SELECT ?, id FROM roles WHERE name = 'trainer'")
                ->execute([$uid]);
            $pdo->prepare("INSERT INTO gym_trainers (gym_id, user_id, specialization, status) VALUES (?, ?, ?, 'pending')")
                ->execute([$p['gym_id'], $uid, $p['specialization']]);
            $pdo->commit();

            unset($_SESSION['pending_pt']);
            audit_log($uid, 'TRAINER_SIGNUP', ['gym_id' => $p['gym_id']]);
            flash('success', 'Xác thực thành công. Hãy đăng nhập; hồ sơ sẽ hiện cho khách sau khi Manager duyệt.');
            redirect(base_url('/modules/auth/login.php'));
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($ex->getMessage());
            if ($ex instanceof PDOException && ($ex->errorInfo[1] ?? 0) === 1062) {
                unset($_SESSION['pending_pt']);
                flash('error', 'Email hoặc số điện thoại vừa được đăng ký.');
                redirect(base_url('/modules/auth/login.php'));
            }
            $error = 'Có lỗi khi tạo tài khoản. Vui lòng thử lại.';
        }
    }
}

page_start('Xác minh OTP');
?>
<div class="card">
  <h1>Xác minh email</h1>
  <p class="mut">Mã 6 số đã gửi tới <strong><?= e($p['email']) ?></strong>, có hiệu lực 5 phút.</p>
  <?php if ($error): ?><div class="msg error"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Mã OTP</label>
    <input name="otp" maxlength="6" inputmode="numeric" autocomplete="one-time-code" required autofocus>
    <button>Xác nhận đăng ký PT</button>
  </form>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="resend">
    <button style="background:#fff;color:#000">Gửi lại mã</button>
  </form>
  <p class="sub"><a href="<?= e(base_url('/modules/pt/signup.php')) ?>">← Quay lại</a></p>
</div>
<?php page_end();