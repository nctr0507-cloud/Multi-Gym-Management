<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

if ($cu = current_user()) {
    redirect(home_by_role($cu));
}

// Hash bcrypt hợp lệ của chuỗi ngẫu nhiên: để thời gian phản hồi như nhau dù tài khoản có tồn tại hay không.
const DUMMY_HASH = '$2y$10$abcdefghijklmnopqrstuuJ3mYJ8Q1c1m8F0o9m3R7a9Zp8W2Nn6e';

$error = null;
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = trim((string)($_POST['login'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');
    $ident = str_contains($login, '@') ? strtolower($login) : normalize_phone($login);
    $cfg   = app_config();

    if (login_blocked($ident)) {
        $error = 'Bạn đã thử quá nhiều lần. Vui lòng quay lại sau ' . $cfg['lock_minutes'] . ' phút.';
    } else {
        $col = str_contains($ident, '@') ? 'email' : 'phone';
        $st  = db()->prepare("SELECT id, password_hash, status FROM users WHERE $col = ?");
        $st->execute([$ident]);
        $u = $st->fetch();

        $ok = password_verify($pass, $u ? $u['password_hash'] : DUMMY_HASH) && $u;

        if (!$ok) {
            audit_log($u ? (int)$u['id'] : null, 'LOGIN_FAILED', ['login' => $ident]);
            $error = 'Tài khoản hoặc mật khẩu chưa đúng.';
        } elseif ($u['status'] === 'banned') {
            $error = 'Tài khoản đã bị khóa. Hãy liên hệ quản lý cơ sở của bạn.';
        } elseif ($u['status'] === 'inactive') {
            $error = 'Tài khoản đang ngưng hoạt động.';
        } else {
            if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
            }
            session_regenerate_id(true);   // chống session fixation
            $_SESSION['uid'] = (int)$u['id'];
            audit_log((int)$u['id'], 'LOGIN', ['login' => $ident]);

            // current_user() cache bằng static nên chưa dùng được; tự lấy roles
            $rs = db()->prepare(
                'SELECT r.name FROM roles r JOIN user_roles ur ON ur.role_id = r.id WHERE ur.user_id = ?'
            );
            $rs->execute([$u['id']]);
            $roles = array_column($rs->fetchAll(), 'name');

            // chỉ cho quay lại đường dẫn nội bộ (chống open redirect)
            $next = (string)($_GET['next'] ?? '');
            if ($next === '' || $next[0] !== '/' || str_starts_with($next, '//')) {
                $next = home_by_role(['roles' => $roles]);
            }
            redirect($next);
        }
    }
}

page_start('Đăng nhập');
?>
<div class="card">
  <h1>Đăng nhập</h1>
  <?php if ($error): ?><div id="login-error" class="msg error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label for="login">Email hoặc số điện thoại</label>
    <input id="login" name="login" required autocomplete="username" value="<?= e($login) ?>">
    <label for="password">Mật khẩu</label>
    <input id="password" name="password" type="password" required autocomplete="current-password">
    <button type="submit">Đăng nhập</button>
  </form>
 <p class="sub">Chưa có tài khoản?
  <a href="<?= e(base_url('/modules/auth/register.php')) ?>">Đăng ký hội viên</a>
  <p class="sub">Là huấn luyện viên? <a href="<?= e(base_url('/modules/pt/signup.php')) ?>">Đăng ký làm PT</a></p>
</div>
<?php if ($error): ?>
<style>
  #login-error { transition: opacity .3s ease; }
  #login-error.is-hiding { opacity: 0; }
  @media (prefers-reduced-motion: reduce) {
    #login-error { transition: none; }
  }
</style>
<script>
  (() => {
    const message = document.getElementById('login-error');
    window.setTimeout(() => {
      message.classList.add('is-hiding');
      window.setTimeout(() => message.remove(), 300);
    }, 5000);
  })();
</script>
<?php endif; ?>
<?php page_end();