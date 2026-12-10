<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('customer');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('/modules/gyms/index.php'));
}
csrf_check();


$pdo = db();
$st = $pdo->prepare("SELECT * FROM packages WHERE id = ? AND status = 'active'");
$st->execute([(int)($_POST['package_id'] ?? 0)]);
$pkg = $st->fetch();
if (!$pkg) {
    flash('error', 'Gói tập không tồn tại.');
    redirect(base_url('/modules/gyms/index.php'));
}

try {
    $pdo->beginTransaction();

    
    // Chỉ tính gói đang active tại gym này
    $st = $pdo->prepare(
        "SELECT MAX(end_date) FROM memberships
          WHERE user_id = ? AND gym_id = ? AND status = 'active' AND end_date >= CURDATE()"
    );
    $st->execute([$user['id'], $pkg['gym_id']]);
    $current = $st->fetchColumn();

    $start = $current ? date('Y-m-d', strtotime($current . ' +1 day')) : date('Y-m-d');
    $end   = date('Y-m-d', strtotime($start . ' +' . ((int)$pkg['duration_days'] - 1) . ' days'));

    $pdo->prepare(
        "INSERT INTO memberships (membership_code, user_id, gym_id, package_id, start_date, end_date, price_paid, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'active')"
    )->execute([
        'MB-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2))),
        $user['id'], $pkg['gym_id'], $pkg['id'], $start, $end, $pkg['price'],
    ]);
    $membershipId = (int)$pdo->lastInsertId();

    // TODO: đối chiếu tên cột thật của bảng payments trong phpMyAdmin
    // $pdo->prepare("INSERT INTO payments (membership_id, user_id, amount, method, status)
    //                VALUES (?, ?, ?, 'cash', 'pending')")
    //     ->execute([$membershipId, $user['id'], $pkg['price']]);

    $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($ex->getMessage());
    flash('error', 'Không thể đăng ký gói tập. Vui lòng thử lại.');
    redirect(base_url('/modules/gyms/index.php'));
}

audit_log((int)$user['id'], 'MEMBERSHIP_BUY', ['package_id' => (int)$pkg['id']]);
flash('success', 'Đăng ký gói tập thành công. Bạn có thể đăng ký PT ngay.');
redirect(base_url('/modules/pt/index.php'));