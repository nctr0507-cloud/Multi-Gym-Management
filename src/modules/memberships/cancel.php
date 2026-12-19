<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('customer');
$back = base_url('/modules/memberships/my.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect($back);
csrf_check();

$id = (int)(((array)($_POST['ids'] ?? []))[0] ?? 0);
$pdo = db();
$u = $pdo->prepare("UPDATE memberships SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status = 'active'");
$u->execute([$id, $user['id']]);
if ($u->rowCount()) {
    $pdo->prepare("UPDATE pt_registrations SET status = 'cancelled' WHERE membership_id = ? AND status = 'in_progress'")->execute([$id]);
    audit_log((int)$user['id'], 'MEMBERSHIP_CANCEL', ['id' => $id]);
    flash('success', 'Đã hủy gói. Bạn có thể xóa gói này khỏi danh sách.');
} else {
    flash('error', 'Không thể hủy gói này.');
}
redirect($back);