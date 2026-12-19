<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$admin = require_role('admin');
$pdo = db();
$self = base_url('/modules/system/gyms.php');

function gym_slug(string $name): string
{
    $name = mb_strtolower($name, 'UTF-8');
    $groups = [
        'a' => 'àáạảãăằắặẳẵâầấậẩẫ',
        'e' => 'èéẹẻẽêềếệểễ',
        'i' => 'ìíịỉĩ',
        'o' => 'òóọỏõôồốộổỗơờớợởỡ',
        'u' => 'ùúụủũưừứựửữ',
        'y' => 'ỳýỵỷỹ',
        'd' => 'đ',
    ];
    $transliteration = [];
    foreach ($groups as $replacement => $characters) {
        foreach (mb_str_split($characters, 1, 'UTF-8') as $character) {
            $transliteration[$character] = $replacement;
        }
    }

    $slug = preg_replace('/[^a-z0-9]+/', '-', strtr($name, $transliteration));
    return trim((string)$slug, '-') ?: 'gym';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['action'] ?? '');
    $id  = (int)($_POST['id'] ?? 0);

    if ($act === 'save') {
        $f = [
            trim((string)($_POST['name'] ?? '')),
            trim((string)($_POST['address'] ?? '')),
            trim((string)($_POST['phone'] ?? '')),
            trim((string)($_POST['opening_hours'] ?? '')) ?: null,
            trim((string)($_POST['description'] ?? '')) ?: null,
        ];
        if (mb_strlen($f[0]) < 2 || mb_strlen($f[0]) > 200
            || $f[1] === '' || mb_strlen($f[1]) > 300
            || $f[2] === '' || mb_strlen($f[2]) > 20) {
            flash('error', 'Cần nhập tên, địa chỉ và số điện thoại hợp lệ.');
        } elseif ($id > 0) {
            $pdo->prepare("UPDATE gyms SET name=?, address=?, phone=?, opening_hours=?, description=? WHERE id=?")
                ->execute([...$f, $id]);
            audit_log((int)$admin['id'], 'GYM_UPDATE', ['gym_id' => $id]);
            flash('success', 'Đã cập nhật Gym.');
        } else {
            $baseSlug = gym_slug($f[0]);
            $slug = $baseSlug;
            $suffix = 2;
            $checkSlug = $pdo->prepare('SELECT 1 FROM gyms WHERE slug = ?');
            do {
                $checkSlug->execute([$slug]);
                if (!$checkSlug->fetchColumn()) {
                    break;
                }
                $slug = $baseSlug . '-' . $suffix++;
            } while (true);

            $pdo->prepare("INSERT INTO gyms (name, slug, address, phone, opening_hours, description, status)
                           VALUES (?, ?, ?, ?, ?, ?, 'active')")->execute([$f[0], $slug, ...array_slice($f, 1)]);
            audit_log((int)$admin['id'], 'GYM_CREATE', ['gym_id' => (int)$pdo->lastInsertId()]);
            flash('success', 'Đã tạo Gym mới.');
        }
    } elseif ($act === 'toggle' && $id > 0) {
        $pdo->prepare("UPDATE gyms SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?")->execute([$id]);
        audit_log((int)$admin['id'], 'GYM_TOGGLE', ['gym_id' => $id]);
        flash('success', 'Đã đổi trạng thái Gym.');
    }
    redirect($self);
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare("SELECT * FROM gyms WHERE id = ?");
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
$gyms = $pdo->query("SELECT * FROM gyms ORDER BY name")->fetchAll();

page_start('Quản lý Gym', true);
?>
<div class="card">
  <h1>Quản lý Gym</h1>
  <p class="mut"><a href="<?= e(base_url('/modules/system/index.php')) ?>">← Trang quản trị</a></p>
  <h2><?= $edit ? 'Sửa Gym' : 'Thêm Gym mới' ?></h2>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <label>Tên Gym</label><input name="name" maxlength="200" required value="<?= e($edit['name'] ?? '') ?>">
    <label>Địa chỉ</label><input name="address" maxlength="300" required value="<?= e($edit['address'] ?? '') ?>">
    <label>Điện thoại</label><input name="phone" maxlength="20" required value="<?= e($edit['phone'] ?? '') ?>">
    <label>Giờ mở cửa</label><input name="opening_hours" placeholder="06:00 - 22:00" value="<?= e($edit['opening_hours'] ?? '') ?>">
    <label>Mô tả</label><input name="description" value="<?= e($edit['description'] ?? '') ?>">
    <button><?= $edit ? 'Lưu thay đổi' : 'Tạo Gym' ?></button>
  </form>
</div>

<div class="card">
  <h2>Danh sách (<?= count($gyms) ?>)</h2>
  <table>
    <?php foreach ($gyms as $g): ?>
    <tr>
      <td><strong><?= e($g['name']) ?></strong><br><span class="mut"><?= e($g['address']) ?></span></td>
      <td><span class="chip"><?= e($g['status']) ?></span></td>
      <td>
        <a href="?edit=<?= (int)$g['id'] ?>">Sửa</a>
        <form method="post" style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="toggle">
          <input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
          <button style="margin:0;padding:4px 10px;width:auto"><?= $g['status'] === 'active' ? 'Khóa' : 'Kích hoạt' ?></button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php page_end();