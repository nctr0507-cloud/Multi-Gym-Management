<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

unset($_SESSION['pending_user']);
flash('error', 'Tài khoản hội viên chỉ được tạo sau khi hoàn tất thanh toán demo.');
redirect(base_url('/modules/gyms/index.php'));
