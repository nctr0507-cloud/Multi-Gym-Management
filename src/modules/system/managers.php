<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$admin = require_role('admin');
$pdo = db();
$self = base_url('/modules/system/managers.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['action'] ?? '');

    if ($act === 'create') {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $name  = trim((string)($_POST['full_name'] ?? ''));
        $pass  = (string)($_POST['password'] ?? '');
        $gymId = (int)($_POST['gym_id'] ?? 0);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($name) < 2 || strlen($pass) < 8 || $gymId <= 0) {
            flash('error', 'Kiểm tra lại email, họ tên, mật khẩu (từ 8 ký tự) và Gym.');
        } else {
            try {
                $pdo->beginTransaction();
                $pdo->prepare("INSERT INTO users (email, password_hash, status) VALUES (?, ?, 'active')")
                    ->execute([$email, password_hash($pass, PASSWORD_DEFAULT)]);
                $uid = (int)$pdo->lastInsertId();
                $pdo->prepare("INSERT INTO user_profiles (user_id, full_name) VALUES (?, ?)")->execute([$uid, $name]);
                $pdo->prepare("INSERT INTO user_roles (user_id, role_id) SELECT ?, id FROM roles WHERE name = 'manager'")->execute([$uid]);
                $pdo->prepare("INSERT INTO gym_managers (user_id, gym_id, status) VALUES (?, ?, 'active')")->execute([$uid, $gymId]);
                $pdo->commit();
                audit_log((int)$admin['id'], 'MANAGER_CREATE', ['user_id' => $uid, 'gym_id' => $gymId]);
                flash('success', 'Đã tạo tài khoản Manager.');
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log($ex->getMessage());
                flash('error', 'Không tạo được (email có thể đã tồn tại).');
            }
        }
    } elseif ($act === 'assign') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $gymId = (int)($_POST['gym_id'] ?? 0);
        $ck = $pdo->prepare("SELECT 1 FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ? AND r.name = 'manager'");
        $ck->execute([$uid]);
        if (!$ck->fetchColumn()) {
            flash('error', 'Người này chưa có vai trò manager.');
        } else {
            $pdo->prepare(
                "INSERT INTO gym_managers (user_id, gym_id, status) VALUES (?, ?, 'active')
                 ON DUPLICATE KEY UPDATE status = 'active', assigned_at = CURRENT_TIMESTAMP"
            )->execute([$uid, $gymId]);
            audit_log((int)$admin['id'], 'MANAGER_ASSIGN', ['user_id' => $uid, 'gym_id' => $gymId]);
            flash('success', 'Đã gán Manager vào Gym.');
        }
    } elseif ($act === 'unassign') {
        $pdo->prepare("UPDATE gym_managers SET status = 'inactive' WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        flash('success', 'Đã gỡ Manager khỏi Gym.');
    }
    redirect($self);
}

$gyms = $pdo->query("SELECT id, name FROM gyms WHERE status = 'active' ORDER BY name")->fetchAll();
$managers = $pdo->query(
    "SELECT u.id, u.email, COALESCE(p.full_name, u.email) AS full_name
       FROM users u
       JOIN user_roles ur ON ur.user_id = u.id
       JOIN roles r ON r.id = ur.role_id AND r.name = 'manager'
       LEFT JOIN user_profiles p ON p.user_id = u.id ORDER BY full_name"
)->fetchAll();
$links = $pdo->query(
    "SELECT gm.id, gm.status, u.email, COALESCE(p.full_name, u.email) AS full_name, g.name AS gym_name
       FROM gym_managers gm
       JOIN users u ON u.id = gm.user_id
       JOIN gyms g ON g.id = gm.gym_id
       LEFT JOIN user_profiles p ON p.user_id = u.id
      ORDER BY g.name, full_name"
)->fetchAll();

page_start('Manager', true);
?>
<div class="card">
  <h1>Manager</h1>
  <p class="mut"><a href="<?= e(base_url('/modules/system/index.php')) ?>">← Trang quản trị</a></p>
  <h2>Cấp tài khoản Manager mới</h2>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="create">
    <label>Họ tên</label><input name="full_name" required>
    <label>Email</label><input name="email" type="email" required>
    <label>Mật khẩu tạm (từ 8 ký tự)</label><input name="password" type="password" required minlength="8">
    <label>Gym phụ trách</label>
    <select name="gym_id" style="width:100%;padding:10px">
      <?php foreach ($gyms as $g): ?><option value="<?= (int)$g['id'] ?>"><?= e($g['name']) ?></option><?php endforeach; ?>
    </select>
    <button>Tạo Manager</button>
  </form>
</div>

<div class="card">
  <h2>Gán Manager có sẵn vào thêm Gym</h2>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="assign">
    <select name="user_id" style="width:100%;padding:10px">
      <?php foreach ($managers as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['full_name']) ?> (<?= e($m['email']) ?>)</option><?php endforeach; ?>
    </select>
    <label>Gym</label>
    <select name="gym_id" style="width:100%;padding:10px">
      <?php foreach ($gyms as $g): ?><option value="<?= (int)$g['id'] ?>"><?= e($g['name']) ?></option><?php endforeach; ?>
    </select>
    <button>Gán</button>
  </form>
</div>

<div class="card">
  <h2>Phân công hiện tại</h2>
  <table>
    <?php foreach ($links as $l): ?>
    <tr>
      <td><strong><?= e($l['full_name']) ?></strong><br><span class="mut"><?= e($l['email']) ?></span></td>
      <td><?= e($l['gym_name']) ?></td>
      <td><span class="chip"><?= e($l['status']) ?></span></td>
      <td>
        <?php if ($l['status'] === 'active'): ?>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="action" value="unassign">
          <input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
          <button style="margin:0;padding:4px 10px;width:auto;background:#b3261e">Gỡ</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php page_end();