<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$admin = require_role('admin');
$pdo = db();
$self = base_url('/modules/system/users.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['action'] ?? '');
    $uid = (int)($_POST['user_id'] ?? 0);

    if ($uid === (int)$admin['id']) {
        flash('error', 'Không thể thao tác trên chính tài khoản của bạn.');
    } elseif ($act === 'lock' || $act === 'unlock') {
        // login.php dùng 'banned'; nếu DB của bạn dùng 'suspended' thì đổi lại cho đồng nhất
        $pdo->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$act === 'lock' ? 'banned' : 'active', $uid]);
        audit_log((int)$admin['id'], 'USER_' . strtoupper($act), ['user_id' => $uid]);
        flash('success', $act === 'lock' ? 'Đã khóa tài khoản.' : 'Đã mở khóa tài khoản.');
    } elseif ($act === 'role') {
        $role = (string)($_POST['role'] ?? '');
        if (!in_array($role, ['admin', 'manager', 'trainer', 'customer'], true)) {
            flash('error', 'Vai trò không hợp lệ.');
        } else {
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM user_roles WHERE user_id = ?")->execute([$uid]);
            $pdo->prepare("INSERT INTO user_roles (user_id, role_id) SELECT ?, id FROM roles WHERE name = ?")->execute([$uid, $role]);
            $pdo->commit();
            audit_log((int)$admin['id'], 'USER_ROLE', ['user_id' => $uid, 'role' => $role]);
            flash('success', 'Đã đổi vai trò.');
        }
          } elseif ($act === 'make_trainer') {
        $gymId = (int)($_POST['gym_id'] ?? 0);
        $ck = $pdo->prepare("SELECT 1 FROM gyms WHERE id = ? AND status = 'active'");
        $ck->execute([$gymId]);
        if (!$ck->fetchColumn()) {
            flash('error', 'Hãy chọn một phòng gym hợp lệ.');
        } else {
            try {
                $pdo->beginTransaction();
                // GIỮ vai trò hiện có, chỉ thêm 'trainer' nếu chưa có
                $pdo->prepare("INSERT IGNORE INTO user_roles (user_id, role_id)
                               SELECT ?, id FROM roles WHERE name = 'trainer'")->execute([$uid]);

                $has = $pdo->prepare('SELECT id FROM gym_trainers WHERE user_id = ? AND gym_id = ?');
                $has->execute([$uid, $gymId]);
                if ($gtId = $has->fetchColumn()) {
                    $pdo->prepare("UPDATE gym_trainers SET status = 'active' WHERE id = ?")->execute([$gtId]);
                } else {
                    $pdo->prepare("INSERT INTO gym_trainers (gym_id, user_id, status) VALUES (?, ?, 'active')")
                        ->execute([$gymId, $uid]);
                }
                $pdo->commit();
                audit_log((int)$admin['id'], 'MAKE_TRAINER', ['user_id' => $uid, 'gym_id' => $gymId]);
                flash('success', 'Đã cấp quyền PT.');
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log($ex->getMessage());
                flash('error', 'Không cấp được quyền PT.');
            }
        }
    }
        
      
    redirect($self . '?q=' . urlencode((string)($_GET['q'] ?? '')));
}

$q = trim((string)($_GET['q'] ?? ''));
$sql = "SELECT u.id, u.email, u.phone, u.status, COALESCE(p.full_name, u.email) AS full_name,
               GROUP_CONCAT(r.name) AS roles
          FROM users u
          LEFT JOIN user_profiles p ON p.user_id = u.id
          LEFT JOIN user_roles ur ON ur.user_id = u.id
          LEFT JOIN roles r ON r.id = ur.role_id";
$args = [];
if ($q !== '') {
    $sql .= " WHERE u.email LIKE ? OR u.phone LIKE ? OR p.full_name LIKE ?";
    $args = ["%$q%", "%$q%", "%$q%"];
}
$st = $pdo->prepare($sql . " GROUP BY u.id ORDER BY u.id DESC LIMIT 100");
$st->execute($args);
$users = $st->fetchAll();
$gymList = $pdo->query("SELECT id, name FROM gyms WHERE status = 'active' ORDER BY name")->fetchAll();
page_start('Người dùng', true);
?>
<div class="card">
  <h1>Người dùng & vai trò</h1>
  <p class="mut"><a href="<?= e(base_url('/modules/system/index.php')) ?>">← Trang quản trị</a></p>
  <form method="get"><input name="q" placeholder="Tìm email, SĐT, tên" value="<?= e($q) ?>"><button>Tìm</button></form>
</div>
<div class="card">
  <table>
    <?php foreach ($users as $u): ?>
    <tr>
      <td><strong><?= e($u['full_name']) ?></strong><br><span class="mut"><?= e($u['email']) ?></span></td>
      <td><span class="chip"><?= e($u['roles'] ?? '—') ?></span><br><span class="mut"><?= e($u['status']) ?></span></td>
      <td>
        <?php if ((int)$u['id'] !== (int)$admin['id']): ?>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
          <select name="role" style="padding:6px">
            <?php foreach (['customer', 'trainer', 'manager', 'admin'] as $r): ?>
              <option <?= $r === $u['roles'] ? 'selected' : '' ?>><?= $r ?></option>
            <?php endforeach; ?>
          </select>
          <button name="action" value="role" style="margin:4px 0;padding:4px 10px;width:auto">Đổi vai trò</button>
          <?php if ($u['status'] === 'active'): ?>
            <button name="action" value="lock" style="margin:4px 0;padding:4px 10px;width:auto;background:#b3261e">Khóa</button>
          <?php else: ?>
            <button name="action" value="unlock" style="margin:4px 0;padding:4px 10px;width:auto">Mở khóa</button>
          <?php endif; ?>
        </form>

        <form method="post" style="margin-top:8px">
          <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
          <select name="gym_id" style="padding:6px">
            <?php foreach ($gymList as $g): ?>
              <option value="<?= (int)$g['id'] ?>"><?= e($g['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <button name="action" value="make_trainer" style="margin:4px 0;padding:4px 10px;width:auto">Cấp quyền PT</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php page_end();