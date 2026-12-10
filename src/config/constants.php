<?php
// src/config/constants.php

// 1. Phân quyền người dùng (Roles) - Khớp với bảng roles
define('ROLE_ADMIN', 1);
define('ROLE_MANAGER', 2);
define('ROLE_TRAINER', 3);
define('ROLE_MEMBER', 4);

// 2. Trạng thái tài khoản người dùng
define('USER_STATUS_ACTIVE', 'active');
define('USER_STATUS_INACTIVE', 'inactive');
define('USER_STATUS_SUSPENDED', 'suspended');

// 3. Trạng thái thẻ hội viên (Memberships)
define('MEMBERSHIP_STATUS_ACTIVE', 'active');
define('MEMBERSHIP_STATUS_EXPIRED', 'expired');
define('MEMBERSHIP_STATUS_CANCELLED', 'cancelled');
define('MEMBERSHIP_STATUS_PENDING', 'pending');

// 4. Trạng thái đăng ký PT & Lịch hẹn (PT Appointments)
define('APPOINTMENT_STATUS_SCHEDULED', 'scheduled');
define('APPOINTMENT_STATUS_COMPLETED', 'completed');
define('APPOINTMENT_STATUS_CANCELLED', 'cancelled');

// 5. Trạng thái bảo trì thiết bị (Equipments)
define('EQUIPMENT_STATUS_OPERATIONAL', 'operational');
define('EQUIPMENT_STATUS_UNDER_MAINTENANCE', 'under_maintenance');
define('EQUIPMENT_STATUS_BROKEN', 'broken');
define('EQUIPMENT_STATUS_RETIRED', 'retired');

// 6. Thanh toán & Cổng thanh toán (Payments)
define('PAYMENT_STATUS_SUCCESS', 'completed');
define('PAYMENT_STATUS_PENDING', 'pending');
define('PAYMENT_STATUS_FAILED', 'failed');
define('PAYMENT_STATUS_REFUNDED', 'refunded');

define('PAYMENT_METHOD_CASH', 'cash');
define('PAYMENT_METHOD_BANK_TRANSFER', 'bank_transfer');
define('PAYMENT_METHOD_CREDIT_CARD', 'credit_card');
define('PAYMENT_METHOD_MOMO', 'momo');
define('PAYMENT_METHOD_VNPAY', 'vnpay');

// 7. Cấu hình JWT (Json Web Token)
define('JWT_SECRET_KEY', $_ENV['JWT_SECRET'] ?? 'multi_gym_secret_key_2026');
define('JWT_EXPIRATION_TIME', 86400); // 24 giờ (tính theo giây)

// 8. Cấu hình Upload File
define('UPLOAD_DIR_AVATARS', __DIR__ . '/../../public/uploads/avatars/');
define('UPLOAD_DIR_REPORTS', __DIR__ . '/../../public/uploads/reports/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

// 9. Cấu hình Phân trang (Pagination)
define('DEFAULT_PAGE_SIZE', 10);
define('MAX_PAGE_SIZE', 100);


// Ví dụ nội dung cần có trong file cấu hình
$GLOBALS['cfg'] = [
    'timezone' => 'Asia/Ho_Chi_Minh', // Khai báo múi giờ
    'db' => [
        'host' => 'localhost',
        'name' => 'multigym',
        'user' => 'root',
        'pass' => ''
    ]
];