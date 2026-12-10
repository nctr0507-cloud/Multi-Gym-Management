<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('manager', 'admin');
$pdo = db();
[$gyms, $gymId] = pick_gym($user);
$self = base_url('/modules/gyms/packages.php?gym_id=' . $gymId);


if (!can_manage_gym($user, $gymId)) {
    http_response_code(403);
    exit('Bạn không quản lý cơ sở này.');
}
$self = base_url('/modules/gyms/packages.php?gym_id=' . $gymId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['action'] ?? '');
    $id  = (int)($_POST['id'] ?? 0);

    if ($act === 'save') {
        $name = trim((string)($_POST['name'] ?? ''));
        $ben  = trim((string)($_POST['benefits'] ?? '')) ?: null;
        $price = (float)($_POST['price'] ?? 0);
        $days  = (int)($_POST['duration_days'] ?? 0);
        if ($name === '' || $price <= 0 || $days <= 0) {
            flash('error', 'Cần nhập tên, giá và số ngày hợp lệ.');
        } elseif ($id > 0) {
            // ràng buộc gym_id để manager không sửa gói của Gym khác
            $pdo->prepare("UPDATE packages SET name=?, benefits=?, price=?, duration_days=? WHERE id=? AND gym_id=?")
                ->execute([$name, $ben, $price, $days, $id, $gymId]);
            flash('success', 'Đã cập nhật gói.');
        } else {
            $pdo->prepare("INSERT INTO packages (gym_id, name, benefits, price, duration_days, status) VALUES (?, ?, ?, ?, ?, 'active')")
                ->execute([$gymId, $name, $ben, $price, $days]);
            flash('success', 'Đã thêm gói tập.');
        }
        audit_log((int)$user['id'], 'PACKAGE_SAVE', ['gym_id' => $gymId, 'package_id' => $id]);
    } elseif ($act === 'toggle' && $id > 0) {
        $pdo->prepare("UPDATE packages SET status = IF(status='active','inactive','active') WHERE id=? AND gym_id=?")
            ->execute([$id, $gymId]);
        flash('success', 'Đã đổi trạng thái gói.');
    }
    redirect($self);
}

$edit = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare("SELECT * FROM packages WHERE id = ? AND gym_id = ?");
    $s->execute([(int)$_GET['edit'], $gymId]);
    $edit = $s->fetch() ?: null;
}
$s = $pdo->prepare("SELECT * FROM packages WHERE gym_id = ? ORDER BY price");
$s->execute([$gymId]);
$packages = $s->fetchAll();

page_start('Gói tập', true);
?>
<div class="card">
  <h1>Gói tập & mức giá</h1>
  <?= gym_switcher($gyms, $gymId) ?>
  <p class="mut"><a href="<?= e(base_url('/modules/gyms/manage.php?gym_id=' . $gymId)) ?>">← Bảng điều khiển</a></p>
  <h2><?= $edit ? 'Sửa gói' : 'Thêm gói mới' ?></h2>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="gym_id" value="<?= $gymId ?>">
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <label>Tên gói</label><input name="name" required value="<?= e($edit['name'] ?? '') ?>">
    <label>Quyền lợi</label><input name="benefits" value="<?= e($edit['benefits'] ?? '') ?>">
    <label>Giá (đ)</label><input name="price" type="number" min="1" step="1000" required value="<?= e($edit['price'] ?? '') ?>">
    <label>Thời hạn (ngày)</label><input name="duration_days" type="number" min="1" required value="<?= e($edit['duration_days'] ?? '') ?>">
    <button><?= $edit ? 'Lưu' : 'Thêm gói' ?></button>
  </form>
</div>
<div class="card">
  <table>
    <?php foreach ($packages as $p): ?>
    <tr>
      <td><strong><?= e($p['name']) ?></strong><br><span class="mut"><?= e($p['benefits']) ?></span></td>
      <td><?= number_format((float)$p['price'], 0, ',', '.') ?> đ<br><span class="mut"><?= (int)$p['duration_days'] ?> ngày</span></td>
      <td><span class="chip"><?= e($p['status']) ?></span></td>
      <td>
        <a href="?gym_id=<?= $gymId ?>&edit=<?= (int)$p['id'] ?>">Sửa</a>
        <form method="post" style="display:inline">
          <?= csrf_field() ?><input type="hidden" name="action" value="toggle">
          <input type="hidden" name="gym_id" value="<?= $gymId ?>"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <button style="margin:0;padding:4px 10px;width:auto"><?= $p['status'] === 'active' ? 'Ẩn' : 'Hiện' ?></button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php page_end();