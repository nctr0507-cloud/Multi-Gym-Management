<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('customer');
$pdo = db();
$self = base_url('/modules/facilities/report.php');

// Chỉ báo ở Gym mà khách có gói còn hạn
$g = $pdo->prepare(
    "SELECT DISTINCT g.id, g.name FROM memberships m JOIN gyms g ON g.id = m.gym_id
      WHERE m.user_id = ? AND m.status = 'active' AND m.end_date >= CURDATE() ORDER BY g.name"
);
$g->execute([$user['id']]);
$gyms = $g->fetchAll();
$gymId = (int)($_GET['gym_id'] ?? $_POST['gym_id'] ?? ($gyms[0]['id'] ?? 0));
if (!in_array($gymId, array_map('intval', array_column($gyms, 'id')), true)) $gymId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $gymId > 0) {
    csrf_check();
    $title = trim((string)($_POST['title'] ?? ''));
    $desc  = trim((string)($_POST['description'] ?? ''));
    $eq    = (int)($_POST['equipment_id'] ?? 0);
    $img   = trim((string)($_POST['image_url'] ?? ''));
    if ($eq > 0) {
        $ck = $pdo->prepare('SELECT 1 FROM equipments WHERE id = ? AND gym_id = ?');
        $ck->execute([$eq, $gymId]);
        if (!$ck->fetchColumn()) $eq = 0;
    }
    if (mb_strlen($title) < 3 || $desc === '') {
        flash('error', 'Cần nhập tiêu đề và mô tả sự cố.');
    } elseif ($img !== '' && !filter_var($img, FILTER_VALIDATE_URL)) {
        flash('error', 'Link ảnh không hợp lệ.');
    } else {
        $pdo->prepare('INSERT INTO gym_reports (gym_id, user_id, equipment_id, title, description, image_url) VALUES (?,?,?,?,?,?)')
            ->execute([$gymId, $user['id'], $eq ?: null, substr($title, 0, 200), $desc, $img ?: null]);
        audit_log((int)$user['id'], 'GYM_REPORT', ['gym_id' => $gymId]);
        flash('success', 'Đã gửi phản hồi. Quản lý phòng gym sẽ xử lý.');
    }
    redirect($self . '?gym_id=' . $gymId);
}

$eqs = [];
if ($gymId) {
    $e = $pdo->prepare('SELECT id, name, code FROM equipments WHERE gym_id = ? ORDER BY name');
    $e->execute([$gymId]);
    $eqs = $e->fetchAll();
}
$mine = $pdo->prepare(
    'SELECT r.*, g.name AS gym_name, q.name AS eq_name FROM gym_reports r JOIN gyms g ON g.id = r.gym_id
       LEFT JOIN equipments q ON q.id = r.equipment_id WHERE r.user_id = ? ORDER BY r.id DESC LIMIT 20'
);
$mine->execute([$user['id']]);
$mine = $mine->fetchAll();

page_start('Báo sự cố thiết bị', true);
?>
<div class="card">
  <h1>Phản hồi thiết bị</h1>
  <?php if (!$gyms): ?>
    <p class="mut">Bạn cần có gói tập còn hiệu lực để gửi phản hồi.</p>
  <?php else: ?>
  <form method="get"><label>Phòng gym</label>
    <select name="gym_id" onchange="this.form.submit()">
      <?php foreach ($gyms as $x): ?><option value="<?= (int)$x['id'] ?>" <?= (int)$x['id'] === $gymId ? 'selected' : '' ?>><?= e($x['name']) ?></option><?php endforeach; ?>
    </select></form>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="gym_id" value="<?= $gymId ?>">
    <label>Thiết bị (nếu có)</label>
    <select name="equipment_id"><option value="0">-- Không chọn --</option>
      <?php foreach ($eqs as $q): ?><option value="<?= (int)$q['id'] ?>"><?= e($q['name']) ?> (<?= e($q['code']) ?>)</option><?php endforeach; ?>
    </select>
    <label>Tiêu đề</label><input name="title" maxlength="200" required>
    <label>Mô tả sự cố</label><textarea name="description" required></textarea>
    <label>Link ảnh (tùy chọn)</label><input name="image_url" type="url" placeholder="https://...">
    <button>Gửi phản hồi</button>
  </form>
  <?php endif; ?>
</div>

<?php foreach ($mine as $r): ?>
<div class="card">
  <h2><?= e($r['title']) ?> <span class="chip"><?= e($r['status']) ?></span></h2>
  <p class="mut"><?= e($r['gym_name']) ?><?= $r['eq_name'] ? ' · ' . e($r['eq_name']) : '' ?></p>
  <p><?= e($r['description']) ?></p>
  <?php if ($r['resolution_note']): ?><p><strong>Phản hồi:</strong> <?= e($r['resolution_note']) ?></p><?php endif; ?>
</div>
<?php endforeach; ?>
<?php page_end();