

-- 1. ROLES
INSERT INTO roles (id, name, display_name, description) VALUES
(1, 'admin', 'Quản trị viên toàn hệ thống', 'Quản trị nền tảng, tạo phòng gym và cấp tài khoản Manager'),
(2, 'manager', 'Quản lý phòng gym', 'Quản lý hội viên, PT, gói tập, thiết bị và doanh thu của Gym được giao'),
(3, 'trainer', 'Huấn luyện viên (PT)', 'Quản lý học viên, lịch tập và lộ trình tập luyện tại phòng gym'),
(4, 'customer', 'Hội viên / Khách hàng', 'Đăng ký gói tập, thuê PT, đặt lịch hẹn và theo dõi tiến độ cơ thể');

-- 2. USERS
-- Password hash là bcrypt của 'password123'
INSERT INTO users (id, email, phone, password_hash, status) VALUES
(1, 'admin@multigym.com', '0901000001', '$2y$10$hFo4UX2BJM/ukHXEvTCxZuA6/UadrVkzgE7pIF0AUgXW75VCkOdnK', 'active'),
(2, 'manager.q1@fitlife.vn', '0901000002', '$2y$10$hFo4UX2BJM/ukHXEvTCxZuA6/UadrVkzgE7pIF0AUgXW75VCkOdnK', 'active'),
(3, 'manager.badinh@elite.vn', '0901000003', '$2y$10$hFo4UX2BJM/ukHXEvTCxZuA6/UadrVkzgE7pIF0AUgXW75VCkOdnK', 'active'),
(4, 'pt.nam@fitlife.vn', '0901000004', '$2y$10$hFo4UX2BJM/ukHXEvTCxZuA6/UadrVkzgE7pIF0AUgXW75VCkOdnK', 'active'),
(5, 'pt.lan@fitlife.vn', '0901000005', '$2y$10$hFo4UX2BJM/ukHXEvTCxZuA6/UadrVkzgE7pIF0AUgXW75VCkOdnK', 'active'),
(6, 'pt.hung@elite.vn', '0901000006', '$2y$10$hFo4UX2BJM/ukHXEvTCxZuA6/UadrVkzgE7pIF0AUgXW75VCkOdnK', 'active'),
(7, 'customer.minhanh@gmail.com', '0901000007', '$2y$10$hFo4UX2BJM/ukHXEvTCxZuA6/UadrVkzgE7pIF0AUgXW75VCkOdnK', 'active'),
(8, 'customer.hoanglong@gmail.com', '0901000008', '$2y$10$hFo4UX2BJM/ukHXEvTCxZuA6/UadrVkzgE7pIF0AUgXW75VCkOdnK', 'active');

-- 3. USER ROLES
INSERT INTO user_roles (user_id, role_id) VALUES
(1, 1), -- Admin
(2, 2), -- Manager FitLife
(3, 2), -- Manager Elite
(4, 3), -- PT Nam
(5, 3), -- PT Lan
(6, 3), -- PT Hùng
(7, 4), -- Customer Minh Anh
(8, 4); -- Customer Hoàng Long

-- 4. USER PROFILES
INSERT INTO user_profiles (user_id, full_name, gender, date_of_birth, address, avatar_url, bio) VALUES
(1, 'Super Admin', 'male', '1990-01-01', 'Tòa nhà Central Plaza, Hà Nội', 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200', 'Quản trị viên cấp cao toàn nền tảng Multi-Gym.'),
(2, 'Nguyễn Văn Quản', 'male', '1988-05-15', '12 Lê Duẩn, Bến Nghé, Quận 1, TP.HCM', 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=200', 'Giám đốc vận hành FitLife Center Sài Gòn.'),
(3, 'Trần Thị Hà', 'female', '1992-08-20', '56 Kim Mã, Ba Đình, Hà Nội', 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=200', 'Quản lý cơ sở Elite Fitness Ba Đình.'),
(4, 'Phạm Nam PT', 'male', '1995-03-10', '15 Bùi Viện, Phạm Ngũ Lão, Quận 1, TP.HCM', 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=200', 'HLV chuyên sâu về Thể hình, Giảm mỡ và Tăng cơ hypertrophy. 5 năm kinh nghiệm.'),
(5, 'Lê Thị Lan PT', 'female', '1997-11-22', '88 Hai Bà Trưng, Quận 1, TP.HCM', 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=200', 'HLV Pilates, Giãn cơ và Định hình vóc dáng nữ.'),
(6, 'Đỗ Hùng PT', 'male', '1994-07-04', '10 Liễu Giai, Ba Đình, Hà Nội', 'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?w=200', 'HLV Boxing và Thể lực cường độ cao HIIT.'),
(7, 'Trần Minh Anh', 'female', '2001-09-12', '120 Nguyễn Đình Chiểu, Quận 3, TP.HCM', 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=200', 'Học viên đam mê tập luyện giữ dáng.'),
(8, 'Vũ Hoàng Long', 'male', '1999-12-05', '35 Đội Cấn, Ba Đình, Hà Nội', 'https://images.unsplash.com/photo-1522075469751-3a6694fb2f61?w=200', 'Học viên muốn tăng cơ và cải thiện thể lực.');

-- 5. GYMS (Cơ sở phòng tập)
INSERT INTO gyms (id, name, slug, address, latitude, longitude, phone, email, opening_hours, description, logo_url, banner_url, status) VALUES
(1, 'FitLife Fitness & Yoga Sài Gòn', 'fitlife-saigon', 'Số 20 Nguyễn Thị Minh Khai, Đa Kao, Quận 1, TP.HCM', 10.78541200, 106.69985400, '02838999888', 'contact@fitlife-sg.vn', '05:30 - 22:30', 'Phòng tập chuẩn quốc tế với đầy đủ máy móc hiện đại từ Technogym, bể bơi và khu vực xông hơi sang trọng.', 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?w=200', 'https://images.unsplash.com/photo-1540497077202-7c8a3999166f?w=1200', 'active'),
(2, 'Elite Fitness Center Ba Đình', 'elite-badinh-hanoi', 'Số 51 Xuân Diệu, Quảng An, Tây Hồ / Ba Đình, Hà Nội', 21.06012400, 105.82745100, '02437199999', 'support@elite-badinh.vn', '06:00 - 22:00', 'Không gian luyện tập cao cấp với các lớp GroupX, võ thuật Boxing và đội ngũ HLV chuyên nghiệp tận tâm.', 'https://images.unsplash.com/photo-1517838277536-f5f99be501cd?w=200', 'https://images.unsplash.com/photo-1571902943202-507ec2618e8f?w=1200', 'active');

-- 6. GYM MANAGERS (Phân quyền quản lý cơ sở)
INSERT INTO gym_managers (gym_id, user_id, status) VALUES
(1, 2, 'active'), -- User 2 quản lý FitLife Sài Gòn
(2, 3, 'active'); -- User 3 quản lý Elite Ba Đình

-- 7. GYM TRAINERS
INSERT INTO gym_trainers (id, gym_id, user_id, specialization, experience_years, certificate_info, bio, hourly_rate, rating, status) VALUES
(1, 1, 4, 'Thể hình & Tăng cơ chuyên sâu', 5, 'Chứng chỉ NASM CPT, First Aid CPR', 'Kinh nghiệm huấn luyện hơn 200 học viên đạt mục tiêu thể hình lý tưởng.', 350000.00, 4.95, 'active'),
(2, 1, 5, 'Pilates & Giảm mỡ thẩm mỹ', 4, 'Chứng chỉ Pilates Mat Level 2 quốc tế', 'Tập trung vào vóc dáng, cột sống khỏe và đường cong cơ thể cho nữ.', 400000.00, 4.90, 'active'),
(3, 2, 6, 'Boxing & Sức bền thể lực HIIT', 6, 'Huy chương Bạc Boxing toàn quốc 2018', 'Đốt cháy calo tối đa, rèn luyện phản xạ và sự dẻo dai linh hoạt.', 380000.00, 4.88, 'active');

-- 8. PACKAGES (Gói tập tại từng Gym)
INSERT INTO packages (id, gym_id, name, description, duration_days, price, benefits, status) VALUES
(1, 1, 'Gói Tháng Cơ Bản - FitLife', 'Tập luyện không giới hạn trong 30 ngày tại mọi khung giờ', 30, 850000.00, 'Tự do dùng khu tạ và máy chạy bộ, tủ locker cá nhân', 'active'),
(2, 1, 'Gói Quý 3 Tháng VIP - FitLife', '3 tháng tập luyện kèm dịch vụ xông hơi đá muối Himalaya', 90, 2200000.00, 'Bao gồm xông hơi, bể sục Jacuzzi, đo chỉ số InBody miễn phí hàng tháng', 'active'),
(3, 1, 'Gói Năm Hội Viên Vàng - FitLife', '12 tháng trọn gói trải nghiệm cao cấp nhất', 365, 7500000.00, 'Full tiện ích, tặng 2 buổi tập PT 1-1, giữ xe miễn phí', 'active'),
(4, 2, 'Gói Bạc 1 Tháng - Elite', 'Thẻ tập cơ bản 30 ngày tại Elite Ba Đình', 30, 950000.00, 'Tự do tập gym, tham gia các lớp Yoga sáng', 'active'),
(5, 2, 'Gói Kim Cương 6 Tháng - Elite', 'Gói tập 180 ngày đẳng cấp kèm lớp GroupX không giới hạn', 180, 4800000.00, 'Tất cả các lớp Yoga, Zumba, Boxing, tủ gửi đồ riêng', 'active');

-- 9. MEMBERSHIPS
INSERT INTO memberships (id, membership_code, user_id, gym_id, package_id, start_date, end_date, price_paid, status, notes) VALUES
(1, 'MB-SG-001', 7, 1, 2, '2026-10-01', '2027-01-01', 2200000.00, 'active', 'Học viên Minh Anh đăng ký gói 3 tháng FitLife'),
(2, 'MB-HN-001', 8, 2, 5, '2026-10-15', '2027-04-15', 4800000.00, 'active', 'Học viên Hoàng Long đăng ký gói 6 tháng Elite');

-- 10. PT REGISTRATIONS
INSERT INTO pt_registrations (id, membership_id, customer_id, gym_id, trainer_id, total_sessions, remaining_sessions, price_paid, start_date, end_date, customer_goal, status) VALUES
(1, 1, 7, 1, 2, 12, 10, 4800000.00, '2026-10-05', '2026-12-05', 'Giảm 3kg mỡ bụng và cải thiện tư thế vai gáy', 'in_progress'),
(2, 2, 8, 2, 3, 20, 18, 7600000.00, '2026-10-18', '2027-01-18', 'Tăng sức bền, học kỹ thuật đấm boxing cơ bản', 'in_progress');

-- 11. PT APPOINTMENTS
INSERT INTO pt_appointments (id, pt_registration_id, trainer_id, customer_id, gym_id, appointment_date, start_time, end_time, status, session_notes, feedback, rating) VALUES
(1, 1, 2, 7, 1, '2026-10-10', '09:00:00', '10:00:00', 'completed', 'Khởi động giãn cơ, bài tập thảm Pilates core cơ bản', 'PT Lan hướng dẫn rất ân cần, dễ hiểu', 5),
(2, 1, 2, 7, 1, '2026-10-12', '09:00:00', '10:00:00', 'completed', 'Tập với bóng thể lực và dây kháng lực', 'Rất mỏi nhưng thấy cơ thể nhẹ nhõm hơn', 5),
(3, 1, 2, 7, 1, '2026-11-02', '09:00:00', '10:00:00', 'scheduled', 'Dự kiến: Tập vùng hông đùi và siết eo', NULL, NULL),
(4, 2, 3, 8, 2, '2026-10-20', '18:00:00', '19:00:00', 'completed', 'Bài tập chân di chuyển Boxing cơ bản và đòn Jab, Cross', 'HLV Hùng tập rất xung, nhiệt tình', 5),
(5, 2, 3, 8, 2, '2026-11-03', '18:30:00', '19:30:00', 'scheduled', 'Dự kiến: Đòn móc Hook và Uppercut kết hợp cardio', NULL, NULL);

-- 12. BODY MEASUREMENTS
INSERT INTO body_measurements (id, user_id, recorded_by, measurement_date, weight_kg, height_cm, bmi, body_fat_percentage, muscle_mass_kg, chest_cm, waist_cm, hips_cm, biceps_cm, notes) VALUES
(1, 7, 5, '2026-10-05', 52.50, 160.00, 20.51, 24.50, 22.00, 84.00, 68.00, 92.00, 24.00, 'Đo chỉ số ban đầu khi bắt đầu khóa tập PT'),
(2, 7, 5, '2026-10-25', 51.20, 160.00, 20.00, 23.20, 22.40, 84.00, 66.50, 91.50, 23.80, 'Sau 2 tuần tập: Vòng eo giảm 1.5cm, mỡ giảm 1.3%'),
(3, 8, 6, '2026-10-18', 73.00, 175.00, 23.84, 19.00, 34.50, 96.00, 82.00, 98.00, 32.00, 'Chỉ số đo khởi đầu học viên Hoàng Long');

-- 13. EQUIPMENTS
INSERT INTO equipments (id, gym_id, name, code, category, quantity, location_area, condition_status, purchase_date, warranty_until, last_maintenance_date) VALUES
(1, 1, 'Máy chạy bộ cao cấp Impulse RT700', 'FL-CB-01', 'Cardio', 5, 'Tầng 1 - Khu Cardio', 'operational', '2025-01-10', '2028-01-10', '2026-09-15'),
(2, 1, 'Máy chạy bộ Impulse RT700 #2', 'FL-CB-02', 'Cardio', 1, 'Tầng 1 - Khu Cardio', 'needs_maintenance', '2025-01-10', '2028-01-10', '2026-09-15'),
(3, 1, 'Giàn tạ đa năng Dual Adjustable Pulley', 'FL-ST-01', 'Strength', 2, 'Tầng 2 - Khu Máy Tạ', 'operational', '2025-03-20', '2028-03-20', '2026-10-01'),
(4, 2, 'Bao cát Boxing Everlast Pro', 'EL-BX-01', 'Boxing & Martial Arts', 4, 'Khu Võ Thuật Lầu 2', 'operational', '2025-05-12', '2027-05-12', '2026-08-20'),
(5, 2, 'Máy chèo thuyền WaterRower', 'EL-CR-01', 'Cardio', 3, 'Khu Thể Lực Lầu 1', 'operational', '2025-06-01', '2027-06-01', '2026-10-10');

-- 14. GYM REPORTS (Phản ánh sự cố thiết bị)
INSERT INTO gym_reports (id, gym_id, user_id, equipment_id, title, description, image_url, status, resolution_note, handled_by, resolved_at) VALUES
(1, 1, 7, 2, 'Máy chạy bộ FL-CB-02 bị kẹt thảm khi chạy dốc', 'Khi điều chỉnh độ dốc trên 5 độ, băng tải phát ra tiếng kêu két két và có dấu hiệu bị khựng lại giật cục.', 'https://images.unsplash.com/photo-1576678927484-cc907957088c?w=500', 'resolved', 'Đội kỹ thuật đã kiểm tra, tra dầu bôi trơn băng tải và căn chỉnh lại độ căng của trục rulo. Máy đã hoạt động êm ái bình thường.', 2, '2026-10-26 14:30:00');

-- 15. PAYMENTS (Doanh thu phòng tập)
INSERT INTO payments (id, invoice_code, gym_id, user_id, membership_id, pt_registration_id, amount, payment_method, payment_status, transaction_reference, paid_at, cashier_id, notes) VALUES
(1, 'INV-SG-20261001-001', 1, 7, 1, NULL, 2200000.00, 'vnpay', 'completed', 'VNP20261001091523', '2026-10-01 09:15:23', NULL, 'Thanh toán online Gói Quý FitLife'),
(2, 'INV-SG-20261005-002', 1, 7, NULL, 1, 4800000.00, 'bank_transfer', 'completed', 'FT262788912', '2026-10-05 10:20:00', 2, 'Thanh toán 12 buổi PT cùng HLV Lan'),
(3, 'INV-HN-20261015-001', 2, 8, 2, NULL, 4800000.00, 'credit_card', 'completed', 'POS-ELITE-8947', '2026-10-15 15:30:00', 3, 'Quẹt thẻ thanh toán gói 6 tháng Elite'),
(4, 'INV-HN-20261018-002', 2, 8, NULL, 2, 7600000.00, 'momo', 'completed', 'MOMO9928172312', '2026-10-18 16:45:00', 3, 'Thanh toán khóa tập Boxing cùng HLV Hùng');

-- 16. PROMOTIONS
INSERT INTO promotions (id, gym_id, title, code, description, discount_type, discount_value, start_date, end_date, banner_url, status) VALUES
(1, 1, 'Chào Đón Hội Viên Mới - Giảm 20% Gói Quý', 'FITLIFE20', 'Giảm trực tiếp 20% khi đăng ký thẻ tập 3 tháng trở lên cho khách hàng lần đầu tham gia.', 'percentage', 20.00, '2026-10-01', '2026-11-30', 'https://images.unsplash.com/photo-1517838277536-f5f99be501cd?w=600', 'active'),
(2, 2, 'Tặng Khóa Boxing Trải Nghiệm Cùng HLV', 'ELITEBOX', 'Tặng 2 buổi trải nghiệm boxing 1-1 khi đăng ký thẻ thành viên từ 6 tháng.', 'fixed_amount', 700000.00, '2026-10-15', '2026-12-15', 'https://images.unsplash.com/photo-1549060279-7e168fcee0c2?w=600', 'active');

-- 17. NOTIFICATIONS
INSERT INTO notifications (id, user_id, title, message, type, reference_url, is_read) VALUES
(1, 7, 'Phản hồi sự cố đã được xử lý', 'Sự cố máy chạy bộ FL-CB-02 bạn gửi đã được phòng kỹ thuật FitLife khắc phục hoàn tất.', 'report_update', '/reports/1', 1),
(2, 7, 'Nhắc nhở lịch tập PT sắp tới', 'Bạn có lịch hẹn tập cùng HLV Lê Thị Lan vào lúc 09:00 ngày 02/11/2026.', 'appointment_reminder', '/appointments/3', 0),
(3, 8, 'Chào mừng đến với Elite Ba Đình', 'Thẻ hội viên MB-HN-001 của bạn đã được kích hoạt thành công.', 'membership_expiry', '/memberships/2', 1);
