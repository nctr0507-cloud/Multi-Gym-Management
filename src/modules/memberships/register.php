<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = current_user();
if ($user && !has_role($user, 'customer')) {
    flash('error', 'Chỉ hội viên mới có thể mua gói tập.');
    redirect(home_by_role($user));
}
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'POST') csrf_check();

$pdo = db();
$packageId = (int)($_POST['package_id'] ?? $_GET['package_id'] ?? 0);
$st = $pdo->prepare("SELECT p.*, g.name AS gym_name FROM packages p JOIN gyms g ON g.id = p.gym_id
                      WHERE p.id = ? AND p.status = 'active' AND g.status = 'active'");
$st->execute([$packageId]);
$pkg = $st->fetch();
if (!$pkg) {
    flash('error', 'Gói tập không tồn tại.');
    redirect(base_url('/modules/gyms/index.php'));
}

$errors = [];
$old = ['full_name' => trim((string)($_POST['full_name'] ?? '')),
        'email' => strtolower(trim((string)($_POST['email'] ?? ''))),
        'phone' => normalize_phone((string)($_POST['phone'] ?? ''))];

if ($method === 'POST' && ($_POST['action'] ?? '') === 'pay_demo') {
    $password = (string)($_POST['password'] ?? '');
    if (!$user) {
        if (mb_strlen($old['full_name']) < 2 || mb_strlen($old['full_name']) > 150) $errors[] = 'Họ và tên cần từ 2 đến 150 ký tự.';
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Email chưa đúng định dạng.';
        if ($old['phone'] !== '' && !preg_match('/^0\d{9}$/', $old['phone'])) $errors[] = 'Số điện thoại cần 10 chữ số.';
        if (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password))
            $errors[] = 'Mật khẩu cần 8–72 ký tự, gồm cả chữ và số.';
        if ($password !== (string)($_POST['password_confirm'] ?? '')) $errors[] = 'Mật khẩu nhập lại chưa khớp.';
        if (!$errors) {
            $d = $pdo->prepare('SELECT 1 FROM users WHERE email = ? OR (phone IS NOT NULL AND phone = ?)');
            $d->execute([$old['email'], $old['phone'] ?: null]);
            if ($d->fetchColumn()) $errors[] = 'Email hoặc số điện thoại đã được đăng ký. Hãy đăng nhập để mua gói.';
        }
    }
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            if ($user) {
                $cid = (int)$user['id'];
            } else {
                $pdo->prepare("INSERT INTO users (email, phone, password_hash, status) VALUES (?, ?, ?, 'active')")
                    ->execute([$old['email'], $old['phone'] ?: null, password_hash($password, PASSWORD_DEFAULT)]);
                $cid = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO user_profiles (user_id, full_name) VALUES (?, ?)')->execute([$cid, $old['full_name']]);
                $r = $pdo->prepare("INSERT INTO user_roles (user_id, role_id) SELECT ?, id FROM roles WHERE name = 'customer'");
                $r->execute([$cid]);
                if ($r->rowCount() !== 1) throw new RuntimeException('Thiếu vai trò customer.');
            }
            $c = $pdo->prepare("SELECT MAX(end_date) FROM memberships WHERE user_id = ? AND gym_id = ? AND status = 'active' AND end_date >= CURDATE()");
            $c->execute([$cid, $pkg['gym_id']]);
            $cur = $c->fetchColumn();
            $start = $cur ? date('Y-m-d', strtotime($cur . ' +1 day')) : date('Y-m-d');
            $end = date('Y-m-d', strtotime($start . ' +' . ((int)$pkg['duration_days'] - 1) . ' days'));

            $pdo->prepare("INSERT INTO memberships (membership_code, user_id, gym_id, package_id, start_date, end_date, price_paid, status)
                           VALUES (?, ?, ?, ?, ?, ?, ?, 'active')")
                ->execute(['MB-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4))), $cid, $pkg['gym_id'], $pkg['id'], $start, $end, $pkg['price']]);
            $mid = (int)$pdo->lastInsertId();

            $inv = 'DEMO-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(6)));
            $pdo->prepare("INSERT INTO payments (invoice_code, gym_id, user_id, membership_id, amount, payment_method, payment_status, transaction_reference, paid_at, notes)
                           VALUES (?, ?, ?, ?, ?, 'demo', 'completed', ?, NOW(), 'DEMO')")
                ->execute([$inv, $pkg['gym_id'], $cid, $mid, $pkg['price'], $inv]);
            $pdo->commit();

            if (!$user) { session_regenerate_id(true); $_SESSION['uid'] = $cid; }
            audit_log($cid, 'MEMBERSHIP_BUY', ['package_id' => (int)$pkg['id'], 'payment_method' => 'demo']);
            flash('success', 'Thanh toán demo thành công. Bạn đã là hội viên!');
            redirect(base_url('/modules/memberships/my.php'));
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($ex->getMessage());
            $errors[] = 'Không thể hoàn tất thanh toán demo. Vui lòng thử lại.';
        }
    }
}

page_start('Thanh toán gói tập', true);
?>
<div class="card">
  <h1>Thanh toán gói tập</h1>
  <p><strong><?= e($pkg['gym_name']) ?></strong> · <?= e($pkg['name']) ?></p>
  <p><?= (int)$pkg['duration_days'] ?> ngày · Tổng tiền: <strong><?= money($pkg['price']) ?></strong></p>
  <p class="msg">Đây là thanh toán mô phỏng để kiểm thử. Không có khoản tiền thật nào được thu.</p>
  <?php foreach ($errors as $er): ?><div class="msg error"><?= e($er) ?></div><?php endforeach; ?>
  <?php if ($user): ?><p>Đang mua bằng tài khoản <?= e($user['email']) ?>.</p><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="pay_demo"><input type="hidden" name="package_id" value="<?= (int)$pkg['id'] ?>">
    <?php if (!$user): ?>
      <label>Họ và tên</label><input name="full_name" required value="<?= e($old['full_name']) ?>">
      <label>Email</label><input name="email" type="email" required value="<?= e($old['email']) ?>">
      <label>Số điện thoại (không bắt buộc)</label><input name="phone" type="tel" value="<?= e($old['phone']) ?>">
      <label>Mật khẩu</label><input name="password" type="password" required minlength="8">
      <label>Nhập lại mật khẩu</label><input name="password_confirm" type="password" required minlength="8">
    <?php endif; ?>
    <button>Thanh toán demo · <?= money($pkg['price']) ?></button>
  </form>
</div>
<?php page_end();
