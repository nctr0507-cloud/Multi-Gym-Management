<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('trainer');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(base_url('/modules/pt/dashboard.php'));
csrf_check();

$pdo = db();
$apptId = (int)($_POST['appointment_id'] ?? 0);
$action = (string)($_POST['action'] ?? '');
$notes  = substr(trim((string)($_POST['notes'] ?? '')), 0, 500);

// Buổi tập phải thuộc học viên của chính PT này
$st = $pdo->prepare(
    "SELECT a.id, a.status, a.pt_registration_id
       FROM pt_appointments a
       JOIN pt_registrations r ON r.id = a.pt_registration_id
       JOIN gym_trainers gt ON gt.id = r.trainer_id
      WHERE a.id = ? AND gt.user_id = ?"
);
$st->execute([$apptId, $user['id']]);
$a = $st->fetch();

if (!$a || $a['status'] !== 'scheduled' || !in_array($action, ['complete', 'cancel'], true)) {
    flash('error', 'Buổi tập không hợp lệ.');
    redirect(base_url('/modules/pt/dashboard.php'));
}

try {
    $pdo->beginTransaction();
    if ($action === 'complete') {
        $pdo->prepare("UPDATE pt_appointments SET status = 'completed', session_notes = ? WHERE id = ?")
            ->execute([$notes ?: null, $apptId]);
        $pdo->prepare("UPDATE pt_registrations SET remaining_sessions = GREATEST(remaining_sessions - 1, 0) WHERE id = ?")
            ->execute([$a['pt_registration_id']]);
        $pdo->prepare("UPDATE pt_registrations SET status = 'completed' WHERE id = ? AND remaining_sessions = 0")
            ->execute([$a['pt_registration_id']]);
    } else {
        $pdo->prepare("UPDATE pt_appointments SET status = 'cancelled_by_trainer', session_notes = ? WHERE id = ?")
            ->execute([$notes ?: null, $apptId]);
    }
    $pdo->commit();
    flash('success', 'Đã cập nhật buổi tập.');
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($ex->getMessage());
    flash('error', 'Không cập nhật được.');
}
redirect(base_url('/modules/pt/dashboard.php'));
