<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$user['id']]);
    redirect(base_url('/modules/auth/notifications.php'));
}
$st = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50');
$st->execute([$user['id']]);
$list = $st->fetchAll();

page_start('Thông báo', true);
?>
<div class="card">
  <h1>Thông báo</h1>
  <form method="post"><?= csrf_field() ?><button style="width:auto;padding:8px 16px;margin:0">Đánh dấu đã đọc tất cả</button></form>
</div>
<?php foreach ($list as $n): ?>
  <div class="card" style="<?= $n['is_read'] ? '' : 'border-width:3px' ?>">
    <h2><?= e($n['title']) ?> <?php if (!$n['is_read']): ?><span class="chip">Mới</span><?php endif; ?></h2>
    <p><?= e($n['message']) ?></p>
    <p class="mut"><?= e($n['created_at']) ?>
      <?php if (str_starts_with((string)$n['reference_url'], '/modules/')): ?>
        · <a href="<?= e(base_url($n['reference_url'])) ?>">Xem</a>
      <?php endif; ?></p>
  </div>
<?php endforeach; ?>
<?php if (!$list): ?><div class="card mut">Chưa có thông báo.</div><?php endif; ?>
<?php page_end();