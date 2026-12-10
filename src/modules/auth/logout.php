<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

session_start();
flash('success', 'Bạn đã đăng xuất.');
redirect(base_url('/modules/auth/login.php'));