<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('manager', 'admin');
$pdo = db();
[$gyms, $gymId] = pick_gym($user);
$self = base_url('/modules/gyms/promotions.php?gym_id=' . $gymId);
$types = enum_values('promotions', 'discount_type', ['percentage', 'fixed_amount']);
$stat  = enum_values('promotions', 'status', ['active', 'inactive']);
$off   = array_values(array_diff($stat, ['active']))[0] ?? 'inactive';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['action'] ?? '');
    try {
        if ($act === 'add') {
            $title = trim((string)($_POST['title'] ?? ''));
            $code  = strtoupper(trim((string)($_POST['code'] ?? '')));
            $type  = (string)($_POST['discount_type'] ?? '');
            $val   = (float)($_POST['discount_value'] ?? 0);
            $s = ($_POST['start_date'] ?? '') ?: null; $e = ($_POST['end_date'] ?? '') ?: null;
            if ($title === '' || $code === '' || !in_array($type, $types, true) || $val <= 0
                || ($type === 'percentage' && $val > 100) || ($s && $e && $e < $s)) {
                flash('error', 'Kiểm tra lại tiêu đề, mã, loại và giá trị giảm.');
            } else {
                $pdo->prepare(
                    "INSERT INTO promotions (gym_id, title, code, description, discount_type, discount_value, start_date, end_date, status)
                     VALUES (?,?,?,?,?,?,?,?, 'active')"
                )->execute([$gymId, $title, $code, trim((string)($_POST['description'] ?? '')) ?: null, $type, $val, $s, $e]);
                flash('success', 'Đã tạo khuyến mãi.');
            }
        } elseif ($act === 'toggle') {
            $pdo->prepare("UPDATE promotions SET status = IF(status = 'active', ?, 'active') WHERE id = ? AND gym_id = ?")
                ->execute([$off, (int)($_POST['id'] ?? 0), $gymId]);
            flash('success', 'Đã đổi trạng thái.');
        }
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        flash('error', 'Không lưu được (mã khuyến mãi có thể bị trùng).');
    }
    redirect($self);
}

$q = $pdo->prepare('SELECT * FROM promotions WHERE gym_id = ? ORDER BY id DESC');
$q->execute([$gymId]);
$list = $q->fetchAll();

page_start('Khuyến mãi', true);
?>
<div class="card">
  <h1>Khuyến mãi</h1><?= gym_switcher($gyms, $gymId) ?>
  <p class="mut" style="margin-top:12px"><a href="<?= e(base_url('/modules/gyms/manage.php?gym_id=' . $gymId)) ?>">← Bảng điều khiển</a></p>
</div>
<div class="card">
  <h2>Tạo khuyến mãi</h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div class="row2">
      <div><label>Tiêu đề</label><input name="title" required></div>
      <div><label>Mã</label><input name="code" required></div>
      <div><label>Loại giảm</label><select name="discount_type"><?php foreach ($types as $t): ?><option><?= e($t) ?></option><?php endforeach; ?></select></div>
      <div><label>Giá trị (% hoặc đ)</label><input name="discount_value" type="number" step="0.01" min="0.01" required></div>
      <div><label>Bắt đầu</label><input name="start_date" type="date"></div>
      <div><label>Kết thúc</label><input name="end_date" type="date"></div>
    </div>
    <label>Mô tả</label><input name="description">
    <button>Tạo</button>
  </form>
</div>
<div class="card">
  <table>
    <?php foreach ($list as $p): ?>
    <tr>
      <td><span class="chip"><?= e($p['code']) ?></span> <strong><?= e($p['title']) ?></strong><br>
        <span class="mut"><?= $p['discount_type'] === 'percentage' ? (float)$p['discount_value'] . '%' : money($p['discount_value']) ?>
        · <?= e($p['start_date'] ?? '…') ?> → <?= e($p['end_date'] ?? '…') ?></span></td>
      <td><span class="chip"><?= e($p['status']) ?></span></td>
      <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
        <button style="margin:0;padding:6px 12px;width:auto"><?= $p['status'] === 'active' ? 'Tắt' : 'Bật' ?></button></form></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php if (!$list): ?><p class="mut">Chưa có khuyến mãi.</p><?php endif; ?>
</div>
<?php page_end();