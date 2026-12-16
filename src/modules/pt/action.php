<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('customer');
$back = base_url('/modules/pt/my.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect($back);
csrf_check();

$pdo = db();
$act = (string)($_POST['action'] ?? '');
$fail = function (string $m) use ($back) { flash('error', $m); redirect($back); };

try {
    if ($act === 'book') {
        $date = (string)($_POST['date'] ?? '');
        $time = (string)($_POST['time'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time)) $fail('Ngày giờ không hợp lệ.');

        $st = $pdo->prepare("SELECT * FROM pt_registrations WHERE id = ? AND customer_id = ? AND status = 'in_progress'");
        $st->execute([(int)($_POST['reg_id'] ?? 0), $user['id']]);
        $r = $st->fetch();
        if (!$r) $fail('Đăng ký PT không hợp lệ.');
        if ($date < date('Y-m-d') || $date > $r['end_date']) $fail('Ngày tập phải từ hôm nay đến hết hạn gói.');
        if ($time < '05:00' || $time > '21:00') $fail('Giờ tập từ 05:00 đến 21:00.');

        $start = $time . ':00';
        $end   = date('H:i:s', strtotime("$date $time +60 minutes"));
        if ($date === date('Y-m-d') && $start <= date('H:i:s')) $fail('Giờ đã qua.');

        $c = $pdo->prepare("SELECT COUNT(*) FROM pt_appointments WHERE pt_registration_id = ? AND status = 'scheduled'");
        $c->execute([$r['id']]);
        if ((int)$r['remaining_sessions'] - (int)$c->fetchColumn() <= 0) $fail('Bạn đã đặt hết số buổi.');

        $ov = $pdo->prepare(
            "SELECT 1 FROM pt_appointments WHERE appointment_date = ? AND status = 'scheduled'
               AND start_time < ? AND end_time > ? AND (trainer_id = ? OR customer_id = ?)"
        );
        $ov->execute([$date, $end, $start, $r['trainer_id'], $user['id']]);
        if ($ov->fetchColumn()) $fail('Khung giờ này đã có lịch (của PT hoặc của bạn).');

        $pdo->prepare(
            "INSERT INTO pt_appointments (pt_registration_id, trainer_id, customer_id, gym_id, appointment_date, start_time, end_time, status)
             VALUES (?,?,?,?,?,?,?, 'scheduled')"
        )->execute([$r['id'], $r['trainer_id'], $user['id'], $r['gym_id'], $date, $start, $end]);

        $t = $pdo->prepare('SELECT user_id FROM gym_trainers WHERE id = ?');
        $t->execute([$r['trainer_id']]);
        if ($tu = $t->fetchColumn()) {
            notify((int)$tu, 'Có lịch tập mới', $user['full_name'] . " đặt lịch $date lúc " . substr($start, 0, 5), 'appointment_reminder', '/modules/pt/dashboard.php');
        }
        flash('success', 'Đã đặt lịch.');
    } elseif ($act === 'cancel') {
        $u = $pdo->prepare("UPDATE pt_appointments SET status = 'cancelled_by_customer' WHERE id = ? AND customer_id = ? AND status = 'scheduled' AND appointment_date >= CURDATE()");
        $u->execute([(int)($_POST['appointment_id'] ?? 0), $user['id']]);
        flash($u->rowCount() ? 'success' : 'error', $u->rowCount() ? 'Đã hủy lịch.' : 'Không thể hủy buổi này.');
    } elseif ($act === 'rate') {
        $rt = (int)($_POST['rating'] ?? 0);
        $fb = substr(trim((string)($_POST['feedback'] ?? '')), 0, 500);
        if ($rt < 1 || $rt > 5) $fail('Số sao không hợp lệ.');
        $id = (int)($_POST['appointment_id'] ?? 0);
        $u = $pdo->prepare("UPDATE pt_appointments SET rating = ?, feedback = ? WHERE id = ? AND customer_id = ? AND status = 'completed' AND rating IS NULL");
        $u->execute([$rt, $fb ?: null, $id, $user['id']]);
        if ($u->rowCount()) {
            $pdo->prepare(
                "UPDATE gym_trainers SET rating = (SELECT ROUND(AVG(a.rating), 2) FROM pt_appointments a WHERE a.trainer_id = gym_trainers.id AND a.rating IS NOT NULL)
                  WHERE id = (SELECT trainer_id FROM pt_appointments WHERE id = ?)"
            )->execute([$id]);
            flash('success', 'Cảm ơn bạn đã đánh giá.');
        } else {
            flash('error', 'Không thể đánh giá buổi này.');
        }
    } elseif ($act === 'delete_reg') {
    $id = (int)($_POST['reg_id'] ?? 0);
    $ck = $pdo->prepare("SELECT 1 FROM pt_registrations WHERE id = ? AND customer_id = ? AND status <> 'in_progress'");
    $ck->execute([$id, $user['id']]);
    if ($ck->fetchColumn()) {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM pt_appointments WHERE pt_registration_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM pt_registrations WHERE id = ?')->execute([$id]);
        $pdo->commit();
        flash('success', 'Đã xóa đăng ký PT.');
    } else {
        flash('error', 'Chỉ xóa được đăng ký đã kết thúc hoặc đã hủy.');
    }
}
} catch (Throwable $ex) {
    error_log($ex->getMessage());
    flash('error', 'Có lỗi xảy ra, vui lòng thử lại.');
}
redirect($back);