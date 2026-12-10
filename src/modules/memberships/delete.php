<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('customer');
$back = base_url('/modules/memberships/my.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect($back);
csrf_check();

$pdo = db();
$ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['ids'] ?? [])))));
if (!$ids) { flash('error', 'Bạn chưa chọn gói nào.'); redirect($back); }

// Chỉ gói của chính khách, và đã hủy hoặc đã hết hạn
$in = implode(',', array_fill(0, count($ids), '?'));
$st = $pdo->prepare(
    "SELECT id FROM memberships
      WHERE user_id = ? AND id IN ($in) AND (status <> 'active' OR end_date < CURDATE())"
);
$st->execute([$user['id'], ...$ids]);
$ok = array_map('intval', array_column($st->fetchAll(), 'id'));
if (!$ok) { flash('error', 'Chỉ xóa được gói đã hủy hoặc đã hết hạn.'); redirect($back); }

$in2 = implode(',', array_fill(0, count($ok), '?'));
try {
    $pdo->beginTransaction();
    $pdo->prepare("DELETE FROM pt_appointments WHERE pt_registration_id IN (SELECT id FROM pt_registrations WHERE membership_id IN ($in2))")->execute($ok);
    $pdo->prepare("DELETE FROM pt_registrations WHERE membership_id IN ($in2)")->execute($ok);
    try { $pdo->prepare("DELETE FROM payments WHERE membership_id IN ($in2)")->execute($ok); } catch (PDOException $ex) { /* bảng payments khác cột: bỏ qua */ }
    $pdo->prepare("DELETE FROM memberships WHERE id IN ($in2)")->execute($ok);
    $pdo->commit();
    audit_log((int)$user['id'], 'MEMBERSHIP_DELETE', ['ids' => $ok]);
    flash('success', 'Đã xóa ' . count($ok) . ' gói tập.');
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($ex->getMessage());
    flash('error', 'Không xóa được (dữ liệu còn liên kết ở bảng khác).');
}
redirect($back);