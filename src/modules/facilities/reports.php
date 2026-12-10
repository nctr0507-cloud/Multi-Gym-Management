<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('manager', 'admin');
$pdo = db();
[$gyms, $gymId] = pick_gym($user);
$self = base_url('/modules/facilities/reports.php?gym_id=' . $gymId);
$states = enum_values('gym_reports', 'status', ['pending', 'in_progress', 'resolved']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id   = (int)($_POST['id'] ?? 0);
    $st   = (string)($_POST['status'] ?? '');
    $note = trim((string)($_POST['resolution_note'] ?? ''));
    $r = $pdo->prepare('SELECT * FROM gym_reports WHERE id = ? AND gym_id = ?');
    $r->execute([$id, $gymId]);
    $rep = $r->fetch();
    if ($rep && in_array($st, $states, true)) {
        $done = $st === 'resolved';
        $pdo->prepare('UPDATE gym_reports SET status = ?, resolution_note = ?, handled_by = ?, resolved_at = ? WHERE id = ?')
            ->execute([$st, $note ?: null, $user['id'], $done ? date('Y-m-d H:i:s') : null, $id]);
        if ($done && !empty($_POST['fix_equipment']) && $rep['equipment_id']) {
            $pdo->prepare("UPDATE equipments SET condition_status = 'operational', last_maintenance_date = CURDATE() WHERE id = ? AND gym_id = ?")
                ->execute([$rep['equipment_id'], $gymId]);
        }
        notify((int)$rep['user_id'], 'Phản hồi sự cố được cập nhật', '"' . $rep['title'] . '" → ' . $st, 'report_update', '/modules/facilities/report.php');
        flash('success', 'Đã cập nhật phản hồi.');
    }
    redirect($self);
}

$q = $pdo->prepare(
    "SELECT r.*, COALESCE(p.full_name, u.email) AS who, e.name AS eq_name
       FROM gym_reports r JOIN users u ON u.id = r.user_id LEFT JOIN user_profiles p ON p.user_id = u.id
       LEFT JOIN equipments e ON e.id = r.equipment_id WHERE r.gym_id = ? ORDER BY r.id DESC LIMIT 50"
);
$q->execute([$gymId]);
$list = $q->fetchAll();

page_start('Phản hồi thiết bị', true);
?>
<div class="card">
  <h1>Phản hồi từ hội viên</h1>
  <?= gym_switcher($gyms, $gymId) ?>
  <p class="mut" style="margin-top:12px"><a href="<?= e(base_url('/modules/facilities/index.php?gym_id=' . $gymId)) ?>">← Thiết bị</a></p>
</div>
<?php foreach ($list as $r): ?>
<div class="card">
  <h2><?= e($r['title']) ?> <span class="chip"><?= e($r['status']) ?></span></h2>
  <p class="mut"><?= e($r['who']) ?><?= $r['eq_name'] ? ' · ' . e($r['eq_name']) : '' ?></p>
  <p><?= e($r['description']) ?></p>
  <?php if ($r['image_url']): ?><p><a href="<?= e($r['image_url']) ?>" target="_blank" rel="noopener">Xem ảnh đính kèm</a></p><?php endif; ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
    <select name="status"><?php foreach ($states as $s): ?><option <?= $s === $r['status'] ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
    <input name="resolution_note" placeholder="Ghi chú xử lý" value="<?= e($r['resolution_note']) ?>" style="margin-top:6px">
    <?php if ($r['equipment_id']): ?><label style="text-transform:none;font-weight:400"><input type="checkbox" name="fix_equipment" value="1" style="width:auto"> Khi đóng: đặt thiết bị về hoạt động tốt</label><?php endif; ?>
    <button style="padding:8px">Lưu</button>
  </form>
</div>
<?php endforeach; ?>
<?php if (!$list): ?><div class="card mut">Chưa có phản hồi nào.</div><?php endif; ?>
<?php page_end();