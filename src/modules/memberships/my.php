<?php
declare(strict_types=1);
require __DIR__ . '/../../config/bootstrap.php';

$user = require_role('customer');
$st = db()->prepare(
    "SELECT m.*, g.name AS gym_name, pk.name AS package_name, DATEDIFF(m.end_date, CURDATE()) AS days_left
       FROM memberships m JOIN gyms g ON g.id = m.gym_id LEFT JOIN packages pk ON pk.id = m.package_id
      WHERE m.user_id = ? ORDER BY m.end_date DESC"
);
$st->execute([$user['id']]);
$list = $st->fetchAll();

page_start('Gói tập của tôi', true);
?>
<div class="card"><h1>Gói tập của tôi</h1></div>
<form method="post" action="delete.php" onsubmit="return confirm('Xóa các gói đã chọn?')">
  <?= csrf_field() ?>
  <div class="card" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
    <label style="margin:0;text-transform:none"><input type="checkbox" id="all" style="width:auto"> Chọn tất cả</label>
    <button style="width:auto;margin:0;padding:8px 18px">Xóa các gói đã chọn</button>
  </div>

  <?php foreach ($list as $m): $active = $m['status'] === 'active' && (int)$m['days_left'] >= 0; ?>
    <div class="card">
      <?php if (!$active): ?>
  <label style="margin:0;text-transform:none;float:right">
    <input type="checkbox" name="ids[]" value="<?= (int)$m['id'] ?>" class="pick" style="width:auto"> Chọn
  </label>
<?php endif; ?>
      <h2><?= e($m['gym_name']) ?> <span class="chip"><?= $active ? 'Đang hiệu lực' : e($m['status']) ?></span></h2>
      <p><?= e($m['package_name'] ?? '') ?> · <?= e($m['membership_code']) ?></p>
      <p class="mut"><?= e($m['start_date']) ?> → <?= e($m['end_date']) ?> · <?= money($m['price_paid']) ?>
        <?php if ($active): ?> · <strong>còn <?= (int)$m['days_left'] ?> ngày</strong><?php endif; ?></p>
   
   <div class="actions">
  <a class="btn" href="<?= e(base_url('/modules/gyms/detail.php?id=' . (int)$m['gym_id'])) ?>"><?= $active ? 'Gia hạn' : 'Đăng ký lại' ?></a>
  <?php if ($active): ?>
    <button type="submit" formaction="cancel.php" name="ids[]" value="<?= (int)$m['id'] ?>"
            formnovalidate onclick="return confirm('Hủy gói này?')"
            style="background:#b3261e">Hủy gói</button>
  <?php endif; ?>
</div>
</div>
  <?php endforeach; ?>
</form>
<script>
document.getElementById('all')?.addEventListener('change', e =>
  document.querySelectorAll('.pick').forEach(c => c.checked = e.target.checked));
</script>