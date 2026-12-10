<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

if ($cu = current_user()) {
    redirect(home_by_role($cu));
}

$pdo = db();
$gyms = $pdo->query("SELECT id, name FROM gyms WHERE status = 'active' ORDER BY name")->fetchAll();
$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => '', 'specialization' => '', 'gym_id' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old = [
        'full_name'      => trim((string)($_POST['full_name'] ?? '')),
        'email'          => strtolower(trim((string)($_POST['email'] ?? ''))),
        'phone'          => normalize_phone((string)($_POST['phone'] ?? '')),
        'specialization' => substr(trim((string)($_POST['specialization'] ?? '')), 0, 255),
        'gym_id'         => (int)($_POST['gym_id'] ?? 0),
    ];
    $pass    = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');

    if (mb_strlen($old['full_name']) < 2 || mb_strlen($old['full_name']) > 150) $errors[] = 'Họ và tên cần từ 2 đến 150 ký tự.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Email chưa đúng định dạng.';
    if ($old['phone'] !== '' && !preg_match('/^0\d{9}$/', $old['phone'])) $errors[] = 'Số điện thoại cần 10 chữ số.';
    if (strlen($pass) < 8 || strlen($pass) > 72 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) $errors[] = 'Mật khẩu cần 8–72 ký tự, gồm cả chữ và số.';
    if ($pass !== $confirm) $errors[] = 'Mật khẩu nhập lại chưa khớp.';
    if (!in_array($old['gym_id'], array_map('intval', array_column($gyms, 'id')), true)) $errors[] = 'Hãy chọn phòng gym.';

    $phone = $old['phone'] !== '' ? $old['phone'] : null;
    if (!$errors) {
        $dup = $pdo->prepare('SELECT 1 FROM users WHERE email = ? OR (phone IS NOT NULL AND phone = ?)');
        $dup->execute([$old['email'], $phone]);
        if ($dup->fetchColumn()) $errors[] = 'Email hoặc số điện thoại đã được đăng ký.';
    }

        if (!$errors) {
        $otp = (string)random_int(100000, 999999);
        $_SESSION['pending_pt'] = [
            'full_name'      => $old['full_name'],
            'email'          => $old['email'],
            'phone'          => $phone,
            'specialization' => $old['specialization'] ?: null,
            'gym_id'         => $old['gym_id'],
            'password_hash'  => password_hash($pass, PASSWORD_DEFAULT),
            'otp_hash'       => password_hash($otp, PASSWORD_DEFAULT),
            'expires_at'     => time() + 300,
            'tries'          => 0,
            'sent_at'        => time(),
        ];
        if (send_otp_email($old['email'], $otp)) {
            flash('success', 'Mã OTP đã được gửi tới email của bạn.');
            redirect(base_url('/modules/pt/signup_verify.php'));
        }
        unset($_SESSION['pending_pt']);
        $errors[] = 'Không thể gửi email OTP. Vui lòng thử lại.';
    }
}

page_start('Đăng ký PT');
?>
<div class="card">
  <h1>Đăng ký làm PT</h1>
  <?php foreach ($errors as $er): ?><div class="msg error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <label>Họ và tên</label><input name="full_name" required value="<?= e($old['full_name']) ?>">
    <label>Email</label><input name="email" type="email" required value="<?= e($old['email']) ?>">
    <label>Số điện thoại</label><input name="phone" type="tel" value="<?= e($old['phone']) ?>">
    <label>Chuyên môn</label><input name="specialization" maxlength="255" placeholder="VD: Boxing, giảm mỡ, tăng cơ" value="<?= e($old['specialization']) ?>">
    <label>Phòng gym làm việc</label>
    <select name="gym_id" required>
      <option value="">-- Chọn --</option>
      <?php foreach ($gyms as $g): ?><option value="<?= (int)$g['id'] ?>" <?= (int)$g['id'] === $old['gym_id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option><?php endforeach; ?>
    </select>
    <label>Mật khẩu</label><input name="password" type="password" required minlength="8">
    <label>Nhập lại mật khẩu</label><input name="password_confirm" type="password" required>
    <button>Tạo tài khoản PT</button>
  </form>
  <p class="sub">Đã có tài khoản? <a href="<?= e(base_url('/modules/auth/login.php')) ?>">Đăng nhập</a></p>
</div>
<?php page_end();