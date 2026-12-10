<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('manager', 'admin');
$pdo = db();
[$gyms, $gymId] = pick_gym($user);
$self = base_url('/modules/facilities/index.php?gym_id=' . $gymId);

$cats   = enum_values('equipments', 'category', ['Cardio', 'Strength']);
$states = enum_values('equipments', 'condition_status', ['operational', 'needs_maintenance', 'under_maintenance', 'broken', 'retired']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['action'] ?? '');
    try {
        if ($act === 'add') {
            $name = trim((string)($_POST['name'] ?? ''));
            $code = trim((string)($_POST['code'] ?? ''));
            $cat  = (string)($_POST['category'] ?? '');
            if ($name === '' || $code === '' || !in_array($cat, $cats, true)) {
                flash('error', 'Cần nhập tên, mã và loại thiết bị.');
            } else {
                $pdo->prepare(
                    'INSERT INTO equipments (gym_id, name, code, category, quantity, location_area, condition_status, purchase_date, warranty_until)
                     VALUES (?,?,?,?,?,?,?,?,?)'
                )->execute([
                    $gymId, $name, $code, $cat, max(1, (int)($_POST['quantity'] ?? 1)),
                    trim((string)($_POST['location_area'] ?? '')) ?: null, $states[0] ?? 'operational',
                    ($_POST['purchase_date'] ?? '') ?: null, ($_POST['warranty_until'] ?? '') ?: null,
                ]);
                flash('success', 'Đã thêm thiết bị.');
            }
        } elseif ($act === 'update') {
            $st = (string)($_POST['condition_status'] ?? '');
            if (in_array($st, $states, true)) {
                $pdo->prepare('UPDATE equipments SET condition_status = ?, last_maintenance_date = COALESCE(?, last_maintenance_date) WHERE id = ? AND gym_id = ?')
                    ->execute([$st, ($_POST['last_maintenance_date'] ?? '') ?: null, (int)($_POST['id'] ?? 0), $gymId]);
                audit_log((int)$user['id'], 'EQUIPMENT_UPDATE', ['id' => (int)($_POST['id'] ?? 0)]);
                flash('success', 'Đã cập nhật tình trạng.');
            }
        }
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        flash('error', 'Không lưu được (mã thiết bị có thể bị trùng).');
    }
    redirect($self);
}

$q = $pdo->prepare('SELECT * FROM equipments WHERE gym_id = ? ORDER BY condition_status, name');
$q->execute([$gymId]);
$list = $q->fetchAll();

page_start('Thiết bị', true);
?>
<div class="card">
  <h1>Thiết bị & tình trạng</h1>
  <?= gym_switcher($gyms, $gymId) ?>
  <p class="mut" style="margin-top:12px"><a href="<?= e(base_url('/modules/gyms/manage.php?gym_id=' . $gymId)) ?>">← Bảng điều khiển</a>
    · <a href="<?= e(base_url('/modules/facilities/reports.php?gym_id=' . $gymId)) ?>">Phản hồi từ hội viên</a></p>
</div>

<div class="card">
  <h2>Thêm thiết bị</h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div class="row2">
      <div><label>Tên</label><input name="name" required></div>
      <div><label>Mã</label><input name="code" required placeholder="FL-CB-03"></div>
      <div><label>Loại</label><select name="category"><?php foreach ($cats as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></div>
      <div><label>Số lượng</label><input name="quantity" type="number" min="1" value="1"></div>
      <div><label>Khu vực</label><input name="location_area"></div>
      <div><label>Ngày mua</label><input name="purchase_date" type="date"></div>
      <div><label>Bảo hành đến</label><input name="warranty_until" type="date"></div>
    </div>
    <button>Thêm</button>
  </form>
</div>

<div class="card">
  <h2>Danh sách (<?= count($list) ?>)</h2>
  <div style="overflow-x:auto"><table>
    <?php foreach ($list as $q): ?>
    <tr>
      <td style="width:110px"><?= img_tag($q['image_url'] ?? null, $q['name'], 'img banner') ?></td>
      <td><strong><?= e($q['name']) ?></strong><br><span class="mut"><?= e($q['code']) ?> · <?= e($q['category']) ?> · SL <?= (int)$q['quantity'] ?><br><?= e($q['location_area']) ?></span></td>
      <td>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$q['id'] ?>">
          <select name="condition_status"><?php foreach ($states as $s): ?><option <?= $s === $q['condition_status'] ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
          <input type="date" name="last_maintenance_date" value="<?= e($q['last_maintenance_date']) ?>" title="Ngày bảo trì gần nhất" style="margin-top:6px">
          <button style="margin-top:6px;padding:7px">Cập nhật</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
</div>
<?php page_end();