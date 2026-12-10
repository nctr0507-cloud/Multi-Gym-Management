<?php
require __DIR__ . '/../../config/bootstrap.php';
$user = require_role('customer');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
csrf_check();

const PT_PRICE_PER_SESSION = 200000;   // GIẢ ĐỊNH: DB chưa có bảng giá PT, bạn sửa lại

$pdo = db();
$memId     = (int)($_POST['membership_id'] ?? 0);
$trainerId = (int)($_POST['trainer_id'] ?? 0);
$sessions  = (int)($_POST['sessions'] ?? 0);
$goal      = substr(trim($_POST['goal'] ?? ''), 0, 255);

if (!in_array($sessions, [5, 10, 20], true)) { flash('error', 'Số buổi không hợp lệ.'); redirect('index.php'); }

$st = $pdo->prepare("SELECT * FROM memberships WHERE id = ? AND user_id = ? AND status = 'active' AND end_date >= CURDATE()");
$st->execute([$memId, $user['id']]);
$mem = $st->fetch();
if (!$mem) { flash('error', 'Gói tập không hợp lệ hoặc đã hết hạn.'); redirect('index.php'); }

$st = $pdo->prepare("SELECT hourly_rate FROM gym_trainers WHERE id = ? AND gym_id = ? AND status = 'active'");
$st->execute([$trainerId, $mem['gym_id']]);
$rate = $st->fetchColumn();
if ($rate === false) { flash('error', 'PT không thuộc cơ sở này.'); redirect(base_url('/modules/pt/index.php')); }
// trong INSERT, thay  $sessions * PT_PRICE_PER_SESSION  bằng:  $sessions * (float)$rate


$st = $pdo->prepare("SELECT 1 FROM pt_registrations WHERE membership_id = ? AND trainer_id = ? AND status = 'in_progress'");
$st->execute([$memId, $trainerId]);
if ($st->fetchColumn()) { flash('error', 'Bạn đang có gói PT còn hiệu lực với huấn luyện viên này.'); redirect('my.php'); }

$pdo->prepare(
  "INSERT INTO pt_registrations
     (membership_id, customer_id, gym_id, trainer_id, total_sessions, remaining_sessions,
      price_paid, start_date, end_date, customer_goal, status)
   VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, ?, 'in_progress')"
)->execute([$memId, $user['id'], $mem['gym_id'], $trainerId, $sessions, $sessions,
            $sessions * PT_PRICE_PER_SESSION, $mem['end_date'], $goal ?: null]);

flash('success', 'Đăng ký PT thành công. Hãy đặt lịch buổi tập đầu tiên.');
redirect('my.php');
