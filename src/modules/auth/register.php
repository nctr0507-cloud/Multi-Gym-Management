<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

if ($cu = current_user()) {
    redirect(home_by_role($cu));
}

$pdo = db();
$errors = [];
$old    = ['full_name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $old = [
        'full_name' => trim((string)($_POST['full_name'] ?? '')),
        'email'     => strtolower(trim((string)($_POST['email'] ?? ''))),
        'phone'     => normalize_phone((string)($_POST['phone'] ?? '')),
    ];
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['password_confirm'] ?? '');

    if (mb_strlen($old['full_name']) < 2 || mb_strlen($old['full_name']) > 150) {
        $errors[] = 'Họ và tên cần từ 2 đến 150 ký tự.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 255) {
        $errors[] = 'Email chưa đúng định dạng.';
    }
    if ($old['phone'] !== '' && !preg_match('/^0\d{9}$/', $old['phone'])) {
        $errors[] = 'Số điện thoại cần 10 chữ số, ví dụ 0905123456.';
    }
    if (strlen($password) < 8 || strlen($password) > 72
        || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'Mật khẩu cần 8–72 ký tự, gồm cả chữ và số.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Mật khẩu nhập lại chưa khớp.';
    }

    $phone = $old['phone'] !== '' ? $old['phone'] : null;

    if (!$errors) {
        $dup = $pdo->prepare('SELECT email, phone FROM users WHERE email = ? OR phone = ?');
        $dup->execute([$old['email'], $phone]);
        foreach ($dup->fetchAll() as $d) {
            if ($d['email'] === $old['email']) {
                $errors[] = 'Email này đã được đăng ký. Hãy đăng nhập hoặc dùng email khác.';
            }
            if ($phone !== null && $d['phone'] === $phone) {
                $errors[] = 'Số điện thoại này đã được đăng ký.';
            }
        }
    }

    if (!$errors) {
        $otp = (string)random_int(100000, 999999);
        $_SESSION['pending_user'] = [
            'full_name'     => $old['full_name'],
            'email'         => $old['email'],
            'phone'         => $phone,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'otp'           => $otp,
            'expires_at'    => time() + 300,
        ];

        if (send_otp_email($old['email'], $otp)) {
            flash('success', 'Mã OTP đã được gửi về email của bạn. Vui lòng nhập mã để hoàn tất đăng ký.');
            redirect(base_url('/modules/auth/verify_otp.php'));
        } else {
            unset($_SESSION['pending_user']);
            $errors[] = 'Không thể gửi email OTP. Vui lòng kiểm tra lại cấu hình email!';
        }
    }
}

page_start('Đăng ký hội viên');
?>
<div class="card">
  <h1>Đăng ký hội viên</h1>
  <?php foreach ($errors as $er): ?><div class="msg error" role="alert"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <label for="full_name">Họ và tên</label>
    <input id="full_name" name="full_name" required autocomplete="name" value="<?= e($old['full_name']) ?>">

    <label for="email">Email</label>
    <input id="email" name="email" type="email" required autocomplete="email" value="<?= e($old['email']) ?>">

    <label for="phone">Số điện thoại (không bắt buộc)</label>
    <input id="phone" name="phone" type="tel" autocomplete="tel" value="<?= e($old['phone']) ?>">

    <label for="password">Mật khẩu</label>
    <input id="password" name="password" type="password" required autocomplete="new-password" minlength="8">

    <label for="password_confirm">Nhập lại mật khẩu</label>
    <input id="password_confirm" name="password_confirm" type="password" required autocomplete="new-password">

    <button type="submit">Tạo tài khoản</button>
    </button>
  </form>
  <p class="sub">Đã có tài khoản? <a href="<?= e(base_url('/modules/auth/login.php')) ?>">Đăng nhập</a></p>
  <p class="sub">Bạn là huấn luyện viên? <a href="<?= e(base_url('/modules/pt/signup.php')) ?>">Đăng ký làm PT</a></p>
</div>
<?php page_end(); ?>