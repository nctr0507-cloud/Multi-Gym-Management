<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

if ($user = current_user()) {
    redirect(home_by_role($user));
}

flash('error', 'Tài khoản hội viên được tạo sau khi thanh toán demo. Hãy chọn Gym và gói tập trước.');
redirect(base_url('/modules/gyms/index.php'));
