

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS promotions;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS gym_reports;
DROP TABLE IF EXISTS equipments;
DROP TABLE IF EXISTS body_measurements;
DROP TABLE IF EXISTS workout_plans;
DROP TABLE IF EXISTS pt_appointments;
DROP TABLE IF EXISTS pt_registrations;
DROP TABLE IF EXISTS memberships;
DROP TABLE IF EXISTS packages;
DROP TABLE IF EXISTS gym_trainers;
DROP TABLE IF EXISTS gym_managers;
DROP TABLE IF EXISTS gyms;
DROP TABLE IF EXISTS user_profiles;
DROP TABLE IF EXISTS user_roles;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;
SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- 1. BẢNG PHÂN QUYỀN (RBAC) & TÀI KHOẢN
-- -----------------------------------------------------------------------------

-- Bảng Roles: Định nghĩa các vai trò trong hệ thống
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE COMMENT 'admin, manager, trainer, customer',
    display_name VARCHAR(100) NOT NULL COMMENT 'Tên hiển thị tiếng Việt',
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Bảng Users: Lưu thông tin tài khoản đăng nhập (Dùng chung toàn hệ thống)
CREATE TABLE users (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    phone VARCHAR(20) UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    status ENUM('active', 'inactive', 'banned') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Bảng User_Roles: Gán vai trò cho người dùng
CREATE TABLE user_roles (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NOT NULL,
    role_id INT NOT NULL,
    assigned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_role (user_id, role_id),
    CONSTRAINT fk_ur_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_ur_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng User_Profiles: Thông tin cá nhân chi tiết của người dùng
CREATE TABLE user_profiles (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    gender ENUM('male', 'female', 'other') DEFAULT 'other',
    date_of_birth DATE,
    address VARCHAR(255),
    avatar_url VARCHAR(500),
    emergency_contact VARCHAR(100),
    bio TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_profile_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. BẢNG CƠ SỞ GYM & PHÂN QUYỀN QUẢN LÝ (GYM SCOPE)
-- -----------------------------------------------------------------------------

-- Bảng Gyms: Đối tượng trung tâm để phân tách dữ liệu Multi-Gym
CREATE TABLE gyms (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    address VARCHAR(300) NOT NULL,
    latitude DECIMAL(10, 8) NULL COMMENT 'Tọa độ Leaflet / OpenStreetMap',
    longitude DECIMAL(11, 8) NULL COMMENT 'Tọa độ Leaflet / OpenStreetMap',
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(255),
    opening_hours VARCHAR(100) DEFAULT '06:00 - 22:00',
    description TEXT,
    logo_url VARCHAR(500),
    banner_url VARCHAR(500),
    status ENUM('active', 'inactive', 'locked') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng Gym_Managers: Gán tài khoản Manager quản lý cơ sở cụ thể
CREATE TABLE gym_managers (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    gym_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    assigned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_gym_manager (gym_id, user_id),
    CONSTRAINT fk_gm_gym FOREIGN KEY (gym_id) REFERENCES gyms(id) ON DELETE CASCADE,
    CONSTRAINT fk_gm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng Gym_Trainers: PT làm việc tại phòng gym nào kèm hồ sơ chuyên môn
CREATE TABLE gym_trainers (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    gym_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,
    specialization VARCHAR(255) NOT NULL COMMENT 'Chuyên môn: Thể hình, Giảm mỡ, Yoga...',
    experience_years INT DEFAULT 1,
    certificate_info TEXT COMMENT 'Bằng cấp, chứng chỉ chuyên môn',
    bio TEXT,
    hourly_rate DECIMAL(12, 2) DEFAULT 0.00,
    rating DECIMAL(3, 2) DEFAULT 5.00,
    status ENUM('pending', 'active', 'inactive', 'on_leave') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_gym_trainer (gym_id, user_id),
    CONSTRAINT fk_gt_gym FOREIGN KEY (gym_id) REFERENCES gyms(id) ON DELETE CASCADE,
    CONSTRAINT fk_gt_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. BẢNG GÓI TẬP & HỘI VIÊN (PACKAGES & MEMBERSHIPS)
-- -----------------------------------------------------------------------------

-- Bảng Packages: Gói tập do từng Gym tự định nghĩa
CREATE TABLE packages (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    gym_id BIGINT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    duration_days INT NOT NULL COMMENT 'Số ngày tập (vd: 30, 90, 180, 365)',
    price DECIMAL(12, 2) NOT NULL,
    benefits TEXT COMMENT 'Quyền lợi gói tập',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_package_gym (gym_id),
    CONSTRAINT fk_pkg_gym FOREIGN KEY (gym_id) REFERENCES gyms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng Memberships: Đăng ký tham gia Gym của Customer thông qua Gói tập
CREATE TABLE memberships (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    membership_code VARCHAR(50) NOT NULL UNIQUE COMMENT 'Mã hội viên / Barcode / QR',
    user_id BIGINT NOT NULL,
    gym_id BIGINT NOT NULL,
    package_id BIGINT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    price_paid DECIMAL(12, 2) NOT NULL,
    status ENUM('pending', 'active', 'expired', 'cancelled', 'frozen') NOT NULL DEFAULT 'active',
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_membership_gym (gym_id),
    KEY idx_membership_user (user_id),
    KEY idx_membership_status (status),
    CONSTRAINT fk_mem_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_mem_gym FOREIGN KEY (gym_id) REFERENCES gyms(id) ON DELETE CASCADE,
    CONSTRAINT fk_mem_package FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. BẢNG HUẤN LUYỆN VIÊN CÁ NHÂN (PT REGISTRATIONS & APPOINTMENTS)
-- -----------------------------------------------------------------------------

-- Bảng PT_Registrations: Hội viên đăng ký dịch vụ kèm PT
CREATE TABLE pt_registrations (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    membership_id BIGINT NULL,
    customer_id BIGINT NOT NULL,
    gym_id BIGINT NOT NULL,
    trainer_id BIGINT NOT NULL,
    total_sessions INT NOT NULL COMMENT 'Tổng số buổi đã đăng ký',
    remaining_sessions INT NOT NULL COMMENT 'Số buổi còn lại',
    price_paid DECIMAL(12, 2) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    customer_goal TEXT COMMENT 'Mục tiêu tập luyện',
    status ENUM('pending', 'confirmed', 'in_progress', 'completed', 'cancelled') NOT NULL DEFAULT 'in_progress',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_ptr_gym (gym_id),
    KEY idx_ptr_cust (customer_id),
    KEY idx_ptr_trainer (trainer_id),
    CONSTRAINT fk_ptr_membership FOREIGN KEY (membership_id) REFERENCES memberships(id) ON DELETE SET NULL,
    CONSTRAINT fk_ptr_cust FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_ptr_gym FOREIGN KEY (gym_id) REFERENCES gyms(id) ON DELETE CASCADE,
    CONSTRAINT fk_ptr_trainer FOREIGN KEY (trainer_id) REFERENCES gym_trainers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng PT_Appointments: Lịch hẹn tập giữa PT và học viên
CREATE TABLE pt_appointments (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    pt_registration_id BIGINT NOT NULL,
    trainer_id BIGINT NOT NULL,
    customer_id BIGINT NOT NULL,
    gym_id BIGINT NOT NULL,
    appointment_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('scheduled', 'confirmed', 'completed', 'cancelled_by_trainer', 'cancelled_by_customer', 'no_show') NOT NULL DEFAULT 'scheduled',
    session_notes TEXT COMMENT 'Nội dung buổi tập',
    feedback TEXT COMMENT 'Đánh giá từ học viên',
    rating INT NULL COMMENT 'Chấm sao 1-5',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_pta_date (appointment_date, gym_id),
    KEY idx_pta_trainer (trainer_id),
    KEY idx_pta_customer (customer_id),
    CONSTRAINT fk_pta_registration FOREIGN KEY (pt_registration_id) REFERENCES pt_registrations(id) ON DELETE CASCADE,
    CONSTRAINT fk_pta_trainer FOREIGN KEY (trainer_id) REFERENCES gym_trainers(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pta_cust FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_pta_gym FOREIGN KEY (gym_id) REFERENCES gyms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng Workout_Plans: Lộ trình và giáo án luyện tập do PT xây dựng cho học viên
CREATE TABLE workout_plans (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    pt_registration_id BIGINT NOT NULL,
    trainer_id BIGINT NOT NULL,
    customer_id BIGINT NOT NULL,
    gym_id BIGINT NOT NULL,
    title VARCHAR(200) NOT NULL,
    target_goal TEXT,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    schedule_details JSON NULL COMMENT 'Lịch trình bài tập, reps, sets, dinh dưỡng theo cấu trúc JSON',
    status ENUM('draft', 'active', 'completed', 'adjusted') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_wp_reg FOREIGN KEY (pt_registration_id) REFERENCES pt_registrations(id) ON DELETE CASCADE,
    CONSTRAINT fk_wp_trainer FOREIGN KEY (trainer_id) REFERENCES gym_trainers(id) ON DELETE RESTRICT,
    CONSTRAINT fk_wp_cust FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_wp_gym FOREIGN KEY (gym_id) REFERENCES gyms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. BẢNG TIẾN ĐỘ THỂ CHẤT HỘI VIÊN (BODY PROGRESS)
-- -----------------------------------------------------------------------------

-- Bảng Body_Measurements: Theo dõi sự thay đổi cơ thể của hội viên (FR-15, NFR-27)
CREATE TABLE body_measurements (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NOT NULL,
    recorded_by BIGINT NULL COMMENT 'Tự nhập hoặc PT đo',
    measurement_date DATE NOT NULL,
    weight_kg DECIMAL(5, 2) NOT NULL,
    height_cm DECIMAL(5, 2) NOT NULL,
    bmi DECIMAL(4, 2) NULL,
    body_fat_percentage DECIMAL(4, 2) NULL,
    muscle_mass_kg DECIMAL(5, 2) NULL,
    chest_cm DECIMAL(5, 2) NULL,
    waist_cm DECIMAL(5, 2) NULL,
    hips_cm DECIMAL(5, 2) NULL,
    biceps_cm DECIMAL(5, 2) NULL,
    photo_front_url VARCHAR(500) NULL,
    photo_side_url VARCHAR(500) NULL,
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    KEY idx_bm_user (user_id),
    CONSTRAINT fk_bm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_bm_recorder FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. BẢNG THIẾT BỊ & PHẢN HỒI SỰ CỐ (EQUIPMENTS & REPORTS)
-- -----------------------------------------------------------------------------

-- Bảng Equipments: Quản lý cơ sở vật chất, thiết bị phòng gym (FR-35, UC-32)
CREATE TABLE equipments (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    gym_id BIGINT NOT NULL,
    name VARCHAR(200) NOT NULL,
    code VARCHAR(50) NOT NULL COMMENT 'Mã định danh máy',
    category VARCHAR(100) NOT NULL COMMENT 'Cardio, Free Weight, Machine...',
    quantity INT DEFAULT 1,
    location_area VARCHAR(100) COMMENT 'Vị trí đặt trong phòng gym',
    condition_status ENUM('operational', 'needs_maintenance', 'under_repair', 'broken', 'disposed') NOT NULL DEFAULT 'operational',
    purchase_date DATE NULL,
    warranty_until DATE NULL,
    last_maintenance_date DATE NULL,
    image_url VARCHAR(500) NULL,
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_gym_equip_code (gym_id, code),
    KEY idx_equip_gym (gym_id),
    KEY idx_equip_status (condition_status),
    CONSTRAINT fk_eq_gym FOREIGN KEY (gym_id) REFERENCES gyms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng Gym_Reports: Hội viên gửi phản hồi sự cố máy móc / cơ sở vật chất (FR-19, FR-36, 7.1)
CREATE TABLE gym_reports (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    gym_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,
    equipment_id BIGINT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    image_url VARCHAR(500) NULL COMMENT 'Kèm 1 hình ảnh hiện trường sự cố',
    status ENUM('pending', 'investigating', 'in_progress', 'resolved', 'rejected') NOT NULL DEFAULT 'pending',
    resolution_note TEXT COMMENT 'Ghi chú xử lý từ phòng quản lý',
    handled_by BIGINT NULL COMMENT 'Manager phụ trách xử lý',
    resolved_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_report_gym (gym_id),
    KEY idx_report_user (user_id),
    KEY idx_report_status (status),
    CONSTRAINT fk_gr_gym FOREIGN KEY (gym_id) REFERENCES gyms(id) ON DELETE CASCADE,
    CONSTRAINT fk_gr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_gr_equipment FOREIGN KEY (equipment_id) REFERENCES equipments(id) ON DELETE SET NULL,
    CONSTRAINT fk_gr_handler FOREIGN KEY (handled_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. BẢNG DOANH THU & GIAO DỊCH (PAYMENTS & TRANSACTIONS)
-- -----------------------------------------------------------------------------

-- Bảng Payments: Ghi nhận giao dịch thanh toán gói tập hoặc thuê PT (FR-37, NFR-19)
CREATE TABLE payments (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    invoice_code VARCHAR(60) NOT NULL UNIQUE,
    gym_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,
    membership_id BIGINT NULL,
    pt_registration_id BIGINT NULL,
    amount DECIMAL(12, 2) NOT NULL,
    payment_method ENUM('cash', 'bank_transfer', 'credit_card', 'momo', 'vnpay', 'zalopay', 'demo') NOT NULL,
    payment_status ENUM('pending', 'completed', 'failed', 'refunded') NOT NULL DEFAULT 'completed',
    transaction_reference VARCHAR(150),
    paid_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    cashier_id BIGINT NULL COMMENT 'Nhân viên thu ngân / Manager tiếp nhận',
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    KEY idx_pay_gym (gym_id),
    KEY idx_pay_user (user_id),
    KEY idx_pay_paid_at (paid_at),
    CONSTRAINT fk_pay_gym FOREIGN KEY (gym_id) REFERENCES gyms(id) ON DELETE CASCADE,
    CONSTRAINT fk_pay_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_pay_mem FOREIGN KEY (membership_id) REFERENCES memberships(id) ON DELETE SET NULL,
    CONSTRAINT fk_pay_ptr FOREIGN KEY (pt_registration_id) REFERENCES pt_registrations(id) ON DELETE SET NULL,
    CONSTRAINT fk_pay_cashier FOREIGN KEY (cashier_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 8. BẢNG KHUYẾN MÃI & DỊCH VỤ (PROMOTIONS)
-- -----------------------------------------------------------------------------

-- Bảng Promotions: Chương trình ưu đãi, khuyến mãi của từng Gym (FR-6, UC-06)
CREATE TABLE promotions (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    gym_id BIGINT NOT NULL,
    title VARCHAR(200) NOT NULL,
    code VARCHAR(50) NULL,
    description TEXT,
    discount_type ENUM('percentage', 'fixed_amount') NOT NULL,
    discount_value DECIMAL(12, 2) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    banner_url VARCHAR(500) NULL,
    status ENUM('active', 'expired', 'disabled') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_promo_gym (gym_id),
    CONSTRAINT fk_promo_gym FOREIGN KEY (gym_id) REFERENCES gyms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 9. BẢNG NHẬT KÝ HỆ THỐNG & THÔNG BÁO (AUDIT LOGS & NOTIFICATIONS)
-- -----------------------------------------------------------------------------

-- Bảng Audit_Logs: Ghi log hoạt động hệ thống (FR-48, NFR-22)
CREATE TABLE audit_logs (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NULL,
    gym_id BIGINT NULL,
    action VARCHAR(100) NOT NULL COMMENT 'CREATE_GYM, UPDATE_PACKAGE, RESOLVE_REPORT...',
    entity_name VARCHAR(100) NOT NULL,
    entity_id VARCHAR(50) NULL,
    ip_address VARCHAR(50) NULL,
    user_agent TEXT NULL,
    old_values JSON NULL,
    new_values JSON NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_gym (gym_id),
    KEY idx_audit_user (user_id),
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_audit_gym FOREIGN KEY (gym_id) REFERENCES gyms(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng Notifications: Thông báo tự động gửi đến người dùng (NFR-26)
CREATE TABLE notifications (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50) NOT NULL COMMENT 'membership_expiry, appointment_reminder, report_update...',
    reference_url VARCHAR(300) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    KEY idx_noti_user (user_id, is_read),
    CONSTRAINT fk_noti_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
