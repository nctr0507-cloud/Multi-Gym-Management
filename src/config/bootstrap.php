<?php
declare(strict_types=1);
 
/* ---------- Cấu hình: dùng constants.php + database.php có sẵn của dự án ---------- */
require __DIR__ . '/constants.php';
require __DIR__ . '/database.php'; // Lưu ý tên file của bạn là databse.php chứ không phải database.php
 
if (!function_exists('app_config')) {
    function app_config(): array
    {
        static $c = null;
        if ($c === null) {
            $d = require __DIR__ . '/database.php';   // mảng cấu hình DB
            if (!is_array($d)) {
                $d = $GLOBALS['cfg']['db'] ?? [];      // dự phòng: cấu hình cũ trong constants.php
            }
            $c = [
                'db' => [
                    'host' => $d['host'] ?? '127.0.0.1',
                    'port' => $d['port'] ?? '3306',
                    'name' => $d['database'] ?? $d['name'] ?? 'multigym',
                    'user' => $d['username'] ?? $d['user'] ?? 'root',
                    'pass' => $d['password'] ?? $d['pass'] ?? '',
                ],
                'timezone'     => $GLOBALS['cfg']['timezone'] ?? 'Asia/Ho_Chi_Minh',
                'max_attempts' => 5,    // sai quá số lần này (theo email/SĐT) trong lock_minutes thì tạm khóa
                'max_ip'       => 30,
                'lock_minutes' => 15,
            ];
        }
        return $c;
    }
}
 
if (!function_exists('db')) {
    function db(): PDO
    {
        static $pdo = null;
        if ($pdo === null) {
            $c = app_config()['db'];
            $pdo = new PDO(
                "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4",
                $c['user'],
                $c['pass'],
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        }
        return $pdo;
    }
}
 
date_default_timezone_set(app_config()['timezone']);
 
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_name('multigym_sid');
    session_start();
}
 
/* ---------- Tiện ích ---------- */
function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
 
/** Chuyển hướng rồi dừng script. */
function redirect(string $to)
{
    header('Location: ' . $to);
    exit;
}
 
function client_ip(): ?string
{
    return $_SERVER['REMOTE_ADDR'] ?? null;   // không tin X-Forwarded-For nếu chưa có proxy tin cậy
}
 
/** Bỏ khoảng trắng/dấu chấm/gạch, đổi +84 thành 0. */
function normalize_phone(string $p): string
{
    $p = preg_replace('/[\s.\-()]/', '', $p) ?? '';
    return str_starts_with($p, '+84') ? '0' . substr($p, 3) : $p;
}
 
/* ---------- CSRF ---------- */
function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
 
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
 
function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Phiên làm việc không hợp lệ. Hãy quay lại và tải lại trang.');
    }
}
 
/* ---------- Flash ---------- */
function flash(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}
 
function flash_pull(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}
 
/* ---------- Nhật ký (bảng audit_logs) ---------- */
function audit_log(?int $userId, string $action, ?array $data = null): void
{
    try {
        db()->prepare(
            "INSERT INTO audit_logs (user_id, action, entity_name, entity_id, ip_address, user_agent, new_values)
             VALUES (?, ?, 'users', ?, ?, ?, ?)"
        )->execute([
            $userId,
            $action,
            $userId !== null ? (string)$userId : null,
            client_ip(),
            substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500) ?: null,
            $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null,
        ]);
    } catch (Throwable $ex) {
        error_log('audit_log: ' . $ex->getMessage());   // ghi log lỗi không được làm hỏng đăng nhập
    }
}
 
/* ---------- Chống dò mật khẩu: đếm các dòng LOGIN_FAILED trong audit_logs ---------- */
function login_blocked(string $ident): bool
{
    $cfg = app_config();
    $st = db()->prepare(
        "SELECT COALESCE(SUM(JSON_UNQUOTE(JSON_EXTRACT(new_values, '$.login')) = ?), 0) AS by_id,
                COALESCE(SUM(ip_address = ?), 0) AS by_ip
           FROM audit_logs
          WHERE action = 'LOGIN_FAILED' AND created_at > NOW() - INTERVAL " . (int)$cfg['lock_minutes'] . " MINUTE"
    );
    $st->execute([$ident, client_ip()]);
    $r = $st->fetch();
    return (int)$r['by_id'] >= $cfg['max_attempts'] || (int)$r['by_ip'] >= $cfg['max_ip'];
}
 
/* ---------- Người dùng hiện tại + phạm vi cơ sở ---------- */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (empty($_SESSION['uid'])) {
        return null;
    }
    $pdo = db();
    $st = $pdo->prepare(
        'SELECT u.id, u.email, u.phone, u.status,
                COALESCE(p.full_name, u.email) AS full_name, p.avatar_url
           FROM users u LEFT JOIN user_profiles p ON p.user_id = u.id
          WHERE u.id = ?'
    );
    $st->execute([$_SESSION['uid']]);
    $row = $st->fetch();
    if (!$row || $row['status'] !== 'active') {
        unset($_SESSION['uid']);   // tài khoản bị xóa/khóa → hủy phiên ngay
        return null;
    }
 
    $rs = $pdo->prepare(
        'SELECT r.name, r.display_name FROM roles r
           JOIN user_roles ur ON ur.role_id = r.id WHERE ur.user_id = ?'
    );
    $rs->execute([$row['id']]);
    $roles = $rs->fetchAll();
    $row['roles']       = array_column($roles, 'name');
    $row['role_labels'] = array_column($roles, 'display_name', 'name');
 
    $gm = $pdo->prepare(
        "SELECT g.id, g.name FROM gym_managers gm JOIN gyms g ON g.id = gm.gym_id
          WHERE gm.user_id = ? AND gm.status = 'active' AND g.status = 'active' ORDER BY g.name"
    );
    $gm->execute([$row['id']]);
    $row['managed_gyms'] = $gm->fetchAll();
 
    $gt = $pdo->prepare(
        "SELECT g.id, g.name FROM gym_trainers gt JOIN gyms g ON g.id = gt.gym_id
          WHERE gt.user_id = ? AND gt.status = 'active' AND g.status = 'active' ORDER BY g.name"
    );
    $gt->execute([$row['id']]);
    $row['trainer_gyms'] = $gt->fetchAll();
 
    return $user = $row;
}
 
function require_login(): array
{
    $u = current_user();
    if (!$u) {
        flash('error', 'Hãy đăng nhập để tiếp tục.');
        redirect(base_url('/modules/auth/login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '')));
    }
    return $u;
}
 
function has_role(array $user, string ...$names): bool
{
    return (bool)array_intersect($names, $user['roles']);
}
 
function require_role(string ...$names): array
{
    $u = require_login();
    if (!has_role($u, ...$names)) {
        flash('error', 'Trang này không dành cho tài khoản của bạn.');
        $home = home_by_role($u);
        // tránh vòng lặp nếu trang chủ của chính vai trò cũng bị chặn
        if (strtok($_SERVER['REQUEST_URI'] ?? '', '?') === strtok($home, '?')) {
            http_response_code(403);
            exit('Bạn không có quyền truy cập trang này.');
        }
        redirect($home);
    }
    return $u;
}
 
/** Admin: mọi cơ sở. Manager: chỉ cơ sở được gán trong gym_managers. */
function can_manage_gym(array $user, int $gymId): bool
{
    if (has_role($user, 'admin')) {
        return true;
    }
    return has_role($user, 'manager')
        && in_array($gymId, array_map('intval', array_column($user['managed_gyms'], 'id')), true);
}
 
/* ================= THEME ĐEN TRẮNG + HÀM DÙNG CHUNG ================= */
function theme_css(): string
{
    return <<<'CSS'
:root{
  --bg:#07070a;--bg2:#101015;--card:#14141a;--line:#26262e;--ink:#f4f4f6;--mut:#8d8d98;
  --acc:#d4ff3a;--acc2:#b6e019;--r:20px;
  --glow:0 0 0 1px rgba(212,255,58,.35),0 12px 40px rgba(212,255,58,.12)
}
*{box-sizing:border-box}
html{scroll-behavior:smooth}
body{margin:0;color:var(--ink);font:16px/1.65 "Inter",-apple-system,"Segoe UI",Roboto,sans-serif;
  -webkit-font-smoothing:antialiased;min-height:100vh;
  background:
   radial-gradient(900px 500px at 12% -5%,rgba(212,255,58,.10),transparent 60%),
   radial-gradient(800px 500px at 100% 10%,rgba(120,120,255,.08),transparent 60%),
   var(--bg)}
a{color:var(--acc);text-underline-offset:3px}
a:hover{color:#fff}
::selection{background:var(--acc);color:#000}

/* ===== Menu ===== */
.topbar{position:sticky;top:0;z-index:30;background:rgba(7,7,10,.72);
  backdrop-filter:saturate(180%) blur(18px);-webkit-backdrop-filter:saturate(180%) blur(18px);
  border-bottom:1px solid var(--line)}
.topbar .in{max-width:1120px;margin:auto;padding:12px 22px;display:flex;flex-wrap:wrap;gap:4px;align-items:center}
.brand{font-weight:900;font-size:17px;letter-spacing:.24em;text-transform:uppercase;color:#fff!important;
  text-decoration:none!important;margin-right:20px}
.brand::before{content:"";display:inline-block;width:10px;height:10px;border-radius:50%;background:var(--acc);
  margin-right:10px;box-shadow:0 0 14px var(--acc)}
.topbar a{color:#a8a8b3;text-decoration:none;font-size:14px;font-weight:500;padding:8px 14px;border-radius:999px;
  transition:.18s;display:inline-flex;align-items:center}
.topbar a:hover{color:#fff;background:rgba(255,255,255,.08)}
.topbar a.on{background:var(--acc);color:#000;font-weight:700}
.sp{flex:1}
.badge{background:var(--acc);color:#000;border-radius:999px;padding:0 7px;font-size:11px;font-weight:800;margin-left:6px;line-height:18px}
.topbar a.on .badge{background:#000;color:var(--acc)}

/* ===== Bố cục ===== */
main{margin:40px auto 60px;padding:0 22px}
main.wide{max-width:1000px}main.narrow{max-width:480px}
.card{position:relative;background:linear-gradient(180deg,var(--card),var(--bg2));border:1px solid var(--line);
  border-radius:var(--r);padding:30px;margin-bottom:20px;transition:.25s;animation:rise .6s both}
.card:hover{border-color:rgba(212,255,58,.4);box-shadow:var(--glow);transform:translateY(-3px)}
@keyframes rise{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:none}}
.card:nth-child(2){animation-delay:.06s}.card:nth-child(3){animation-delay:.12s}
.card:nth-child(4){animation-delay:.18s}.card:nth-child(5){animation-delay:.24s}
h1{margin:0 0 18px;font-size:clamp(30px,4.5vw,44px);line-height:1.08;letter-spacing:-.035em;font-weight:900}
h2{margin:0 0 10px;font-size:20px;letter-spacing:-.01em;font-weight:800;color:#fff}
p{margin:.45em 0}

/* ===== Form ===== */
label{display:block;margin:18px 0 7px;font-size:11px;font-weight:800;text-transform:uppercase;
  letter-spacing:.14em;color:var(--mut)}
input,select,textarea{width:100%;padding:13px 16px;border:1.5px solid var(--line);border-radius:14px;
  background:#0b0b10;color:#fff;font:inherit;transition:.18s}
input:hover,select:hover,textarea:hover{border-color:#3a3a45}
input:focus,select:focus,textarea:focus{outline:none;border-color:var(--acc);box-shadow:0 0 0 4px rgba(212,255,58,.14)}
select option{background:#14141a;color:#fff}
input[type=checkbox]{width:auto;accent-color:var(--acc)}
input[type=date],input[type=time]{color-scheme:dark}
textarea{min-height:100px;resize:vertical}
::placeholder{color:#5c5c68}

/* ===== Nút ===== */
button,.btn{margin-top:20px;width:100%;padding:14px 22px;border:0;border-radius:999px;
  background:var(--acc);color:#000;font:800 15px/1.2 inherit;font-family:inherit;letter-spacing:.01em;cursor:pointer;
  transition:.18s;position:relative}
.btn{display:inline-block;width:auto;text-decoration:none!important;padding:12px 26px;margin:0 10px 10px 0;text-align:center}
button:hover,.btn:hover{background:#fff;color:#000;transform:translateY(-2px);box-shadow:0 10px 28px rgba(212,255,58,.3)}
button:active,.btn:active{transform:scale(.97)}
button[style*="b3261e"]{background:transparent!important;color:#ff6b6b;border:1.5px solid #ff6b6b}
button[style*="b3261e"]:hover{background:#ff6b6b!important;color:#000}
button[style*="background:#fff"]{background:transparent!important;color:#fff;border:1.5px solid #3a3a45}
button[style*="background:#fff"]:hover{border-color:var(--acc);color:var(--acc)}

/* ===== Thông báo, nhãn ===== */
.msg{border-radius:14px;padding:14px 18px;margin-bottom:18px;background:rgba(212,255,58,.08);
  border:1px solid rgba(212,255,58,.35);color:var(--acc);animation:rise .4s both}
.msg.error{background:rgba(255,80,80,.1);border-color:rgba(255,80,80,.45);color:#ff8a8a}
.chip{display:inline-block;border:1px solid rgba(212,255,58,.5);color:var(--acc);border-radius:999px;
  padding:1px 12px;font-size:12px;font-weight:700;margin:0 5px 5px 0;background:rgba(212,255,58,.07);vertical-align:middle}

/* ===== Bảng ===== */
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{text-align:left;padding:14px 10px;border-bottom:1px solid var(--line);vertical-align:top}
th{font-size:11px;text-transform:uppercase;letter-spacing:.14em;color:var(--mut);font-weight:800}
tr:last-child td{border-bottom:0}
table tr:hover td{background:rgba(255,255,255,.025)}
.mut{color:var(--mut);font-size:14px}
.sub{margin-top:18px;font-size:14px;text-align:center;color:var(--mut)}

/* ===== Thống kê, hero ===== */
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:18px;margin-bottom:20px}
.grid .card{margin:0}
.stat b{font-size:56px;display:block;line-height:1;letter-spacing:-.05em;font-weight:900;
  background:linear-gradient(180deg,#fff,var(--acc));-webkit-background-clip:text;background-clip:text;color:transparent}
.hero{position:relative;overflow:hidden;border-radius:28px;padding:90px 48px;margin-bottom:24px;
  border:1px solid var(--line);
  background:radial-gradient(700px 360px at 90% 0,rgba(212,255,58,.22),transparent 65%),
   linear-gradient(135deg,#15151b,#0a0a0e)}
.hero::before{content:"";position:absolute;inset:0;opacity:.5;
  background-image:linear-gradient(var(--line) 1px,transparent 1px),linear-gradient(90deg,var(--line) 1px,transparent 1px);
  background-size:48px 48px;mask-image:radial-gradient(500px 300px at 85% 10%,#000,transparent 75%);
  -webkit-mask-image:radial-gradient(500px 300px at 85% 10%,#000,transparent 75%)}
.hero>*{position:relative}
.hero h1{font-size:clamp(36px,7vw,72px);max-width:760px;color:#fff;margin-bottom:18px;letter-spacing:-.045em}
.hero p{color:#b4b4bf;max-width:540px;font-size:18px}
.hero .btn{margin-top:26px}
.hero .btn+.btn{background:transparent;color:#fff;border:1.5px solid #3a3a45}
.hero .btn+.btn:hover{border-color:var(--acc);color:var(--acc);box-shadow:none}

/* ===== Ảnh ===== */
.img{display:block;width:100%;height:200px;object-fit:cover;border-radius:16px;border:1px solid var(--line);
  filter:grayscale(1) contrast(1.1) brightness(.85);transition:.4s}
.card:hover .img,.img:hover{filter:none;transform:scale(1.015)}
.img.ph{display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#1a1a22,#0e0e13);
  color:var(--acc);font-size:46px;font-weight:900;filter:none}
.banner{height:130px}
.avatar{width:78px;height:78px;border-radius:50%;object-fit:cover;border:2px solid var(--acc);
  box-shadow:0 0 0 4px rgba(212,255,58,.12);filter:grayscale(1);flex:none;transition:.3s}
.card:hover .avatar{filter:none}
.avatar.ph{display:flex;align-items:center;justify-content:center;background:var(--acc);color:#000;font-size:30px;font-weight:900;filter:none}
.media{display:flex;gap:18px;align-items:center}

/* ===== Biểu đồ, lưới 2 cột ===== */
.bars{display:flex;align-items:flex-end;gap:8px;height:150px;margin-top:14px}
.bars div{flex:1;background:linear-gradient(180deg,var(--acc),#3d4d00);color:#000;font-size:11px;font-weight:800;
  text-align:center;min-width:20px;border-radius:10px 10px 0 0;padding-top:5px}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:0 16px}
.actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:6px}
.actions .btn,.actions button{margin:0;width:auto;padding:12px 26px}
footer{text-align:center;color:#55555f;font-size:13px;padding:40px 20px 50px}

/* ===== Mobile ===== */
@media(max-width:720px){
  main{margin-top:22px}.card{padding:22px}.hero{padding:56px 26px}
  .row2{grid-template-columns:1fr}.topbar .in{padding:10px 14px}
  .brand{width:100%;margin:2px 0 6px}
}
@media(prefers-reduced-motion:reduce){*{transition:none!important;animation:none!important}}
CSS;
}

function money($n): string { return number_format((float)$n, 0, ',', '.') . ' đ'; }

/** Đọc danh sách giá trị ENUM của một cột (an toàn khi DB đổi giá trị). */
function enum_values(string $table, string $col, array $fallback = []): array
{
    try {
        $r = db()->query("SHOW COLUMNS FROM `$table` LIKE " . db()->quote($col))->fetch();
        if ($r && preg_match('/^enum\((.*)\)$/i', $r['Type'], $m)) {
            return str_getcsv($m[1], ',', "'");
        }
    } catch (Throwable $ex) {}
    return $fallback;
}

function notify(int $uid, string $title, string $msg, string $type, ?string $url = null): void
{
    try {
        db()->prepare('INSERT INTO notifications (user_id, title, message, type, reference_url) VALUES (?,?,?,?,?)')
            ->execute([$uid, $title, $msg, $type, $url]);
    } catch (Throwable $ex) { error_log('notify: ' . $ex->getMessage()); }
}

function unread_count(int $uid): int
{
    try {
        $s = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $s->execute([$uid]);
        return (int)$s->fetchColumn();
    } catch (Throwable $ex) { return 0; }
}

/** Chọn Gym cho Manager/Admin: trả về [danh sách gym, gym_id đang chọn]. */
function pick_gym(array $user): array
{
    $gyms = has_role($user, 'admin')
        ? db()->query("SELECT id, name FROM gyms WHERE status = 'active' ORDER BY name")->fetchAll()
        : $user['managed_gyms'];
    if (!$gyms) {
        page_start('Quản lý', true);
        echo '<div class="card mut">Bạn chưa được gán quản lý Gym nào. Hãy liên hệ Admin.</div>';
        page_end();
        exit;
    }
    $id = (int)($_GET['gym_id'] ?? $_POST['gym_id'] ?? $gyms[0]['id']);
    if (!can_manage_gym($user, $id)) {
        http_response_code(403);
        exit('Bạn không quản lý cơ sở này.');
    }
    return [$gyms, $id];
}

function gym_switcher(array $gyms, int $id): string
{
    $o = '';
    foreach ($gyms as $g) {
        $o .= '<option value="' . (int)$g['id'] . '"' . ((int)$g['id'] === $id ? ' selected' : '') . '>' . e($g['name']) . '</option>';
    }
    return '<form method="get"><select name="gym_id" onchange="this.form.submit()">' . $o . '</select></form>';
}

/** Vai trò chính: admin > manager > trainer > customer */
function primary_role(?array $u): string
{
    if (!$u) return 'guest';
    foreach (['admin', 'manager', 'trainer', 'customer'] as $r) {
        if (has_role($u, $r)) return $r;
    }
    return 'customer';
}

function nav_bar(): string
{
    $u = current_user();
    $role = primary_role($u);
    $L = fn(string $t, string $p) => '<a href="' . e(base_url($p)) . '">' . e($t) . '</a>';

    $menus = [
        'guest' => [
            'Phòng gym' => '/modules/gyms/index.php',
        ],
        'customer' => [
            'Phòng gym'      => '/modules/gyms/index.php',
            'Gói của tôi'    => '/modules/memberships/my.php',
            'Đăng ký PT'     => '/modules/pt/index.php',
            'Lịch PT'        => '/modules/pt/my.php',
            'Tiến độ'        => '/modules/health-progress/index.php',
            'Báo thiết bị'   => '/modules/facilities/report.php',
        ],
        'trainer' => [
            'Học viên'       => '/modules/pt/dashboard.php',
            'Số đo học viên' => '/modules/health-progress/index.php',
            'Hồ sơ PT'       => '/modules/pt/profile.php',
        ],
        'manager' => [
            'Tổng quan'      => '/modules/gyms/manage.php',
            'Gói tập'        => '/modules/gyms/packages.php',
            'PT'             => '/modules/gyms/trainers.php',
            'Khuyến mãi'     => '/modules/gyms/promotions.php',
            'Thiết bị'       => '/modules/facilities/index.php',
            'Phản hồi'       => '/modules/facilities/reports.php',
            'Doanh thu'      => '/modules/billing/index.php',
        ],
        'admin' => [
            'Tổng quan'      => '/modules/system/index.php',
            'Quản lý Gym'    => '/modules/system/gyms.php',
            'Manager'        => '/modules/system/managers.php',
            'Người dùng'     => '/modules/system/users.php',
        ],
    ];

    $brandHref = $u ? home_by_role($u) : '/index.php';
    $h = '<div class="topbar"><div class="in">' . logo_full();
    foreach ($menus[$role] as $t => $p) {
        $h .= $L($t, $p);
    }

        if ($u) {
        $n = unread_count((int)$u['id']);
        $av = preg_match('#^https?://#i', (string)($u['avatar_url'] ?? ''))
            ? '<img src="' . e($u['avatar_url']) . '" alt="" referrerpolicy="no-referrer" style="width:26px;height:26px;border-radius:50%;object-fit:cover;border:1px solid #fff">'
            : '';
        $h .= '<span class="sp"></span><a href="' . e(base_url('/modules/auth/notifications.php')) . '">Thông báo'
            . ($n ? '<span class="badge">' . $n . '</span>' : '') . '</a>'
            . '<a href="' . e(base_url('/modules/auth/profile.php')) . '" style="display:inline-flex;align-items:center;gap:8px">'
            . $av . e($u['full_name']) . '</a>'
            . $L('Đăng xuất', '/modules/auth/logout.php');
    } else {
        $h .= '<span class="sp"></span>' . $L('Đăng nhập', '/modules/auth/login.php')
            . $L('Đăng ký', '/modules/auth/register.php');
    }
    
    return $h . '</div></div>';
}

function page_start(string $title, bool $wide = false): void
{
    $f = flash_pull();
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
              . '<link rel="preconnect" href="https://fonts.googleapis.com">'
       . '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">'
       . '<link rel="icon" href="data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48"><rect width="48" height="48" fill="#0a0a0a"/><rect x="2" y="2" width="44" height="44" fill="none" stroke="#c9a96a" stroke-width="3"/><path d="M10 35V13l8 11 8-11v22" stroke="#c9a96a" stroke-width="4" fill="none"/></svg>') . '">'
       . '<title>' . e($title) . ' – Multigym</title><style>' . theme_css() . '</style></head><body>'
       . nav_bar() . '<main class="' . ($wide ? 'wide' : 'narrow') . '">';
    if ($f) {
        echo '<div class="msg ' . e($f['type']) . '" role="alert">' . e($f['msg']) . '</div>';
    }
}

function page_end(): void
{
    echo '</main><footer><div style="display:flex;justify-content:center;margin-bottom:14px">' . logo_full()
   . '</div>© ' . date('Y') . ' Multigym Management</footer></body></html>';
}

/* ---------- Gửi Email OTP bằng PHPMailer ---------- */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!function_exists('send_otp_email')) {
    function send_otp_email(string $toEmail, string $otpCode): bool
    {
        $srcDir  = dirname(__DIR__);             // D:\Multi-Gym Manegement\src
        $rootDir = dirname($srcDir);            // D:\Multi-Gym Manegement

        // Danh sách các đường dẫn thực tế (Bao gồm tên thư mục giải nén từ GitHub)
        $paths = [
            $srcDir . '/vendor/PHPMailer-PHPMailer-b6812bf/src',
            $srcDir . '/vendor/phpmailer/src',
            $srcDir . '/vendor/PHPMailer/src',
            $rootDir . '/vendor/PHPMailer-PHPMailer-b6812bf/src',
            $rootDir . '/vendor/phpmailer/src',
        ];

        $foundPath = null;
        foreach ($paths as $p) {
            if (file_exists($p . '/PHPMailer.php')) {
                $foundPath = $p;
                break;
            }
        }

        if (!$foundPath) {
            flash('error', 'Lỗi thư mục: Chưa tìm thấy PHPMailer.php trong các đường dẫn vendor!');
            return false;
        }

        require_once $foundPath . '/Exception.php';
        require_once $foundPath . '/PHPMailer.php';
        require_once $foundPath . '/SMTP.php';

        $mail = new PHPMailer(true);

        try {
            // Cấu hình SMTP Gmail
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            
            // ⚠️ THAY EMAIL VÀ APP PASSWORD (16 KÝ TỰ GOOGLE) CỦA BẠN VÀO ĐÂY:
            $mail->Username   = 'nctr0507@gmail.com';     // Gmail của bạn
            $mail->Password   = 'bvvl vawc qfvs uhwy';     // Mật khẩu ứng dụng (App Password)

            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            $mail->CharSet    = 'UTF-8';

            // Bỏ qua SSL check trên XAMPP localhost
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer'       => false,
                    'verify_peer_name'  => false,
                    'allow_self_signed' => true
                ]
            ];

            $mail->setFrom($mail->Username, 'Multi-Gym Management');
            $mail->addAddress($toEmail);

            $mail->isHTML(true);
            $mail->Subject = "Mã OTP xác minh tài khoản - Multi-Gym";
            $mail->Body    = "
                <div style='font-family: Arial, sans-serif; padding: 20px; background-color: #f4f4f4;'>
                    <div style='max-width: 480px; margin: 0 auto; background: #fff; padding: 24px; border-radius: 8px;'>
                        <h2 style='color: #16191c; margin-top: 0;'>Xác minh tài khoản</h2>
                        <p style='color: #555;'>Mã OTP để hoàn tất đăng ký của bạn là:</p>
                        <div style='font-size: 32px; font-weight: bold; color: #2b4cff; letter-spacing: 4px; margin: 16px 0;'>{$otpCode}</div>
                        <p style='color: #777; font-size: 13px;'>Mã có hiệu lực trong 5 phút. Vui lòng không tiết lộ cho bất kỳ ai.</p>
                    </div>
                </div>
            ";

            $mail->send();
            return true;
        } catch (Exception $e) {
            flash('error', 'Lỗi gửi Gmail: ' . $mail->ErrorInfo);
            return false;
        }
    
        }
}
/** Chỉnh cho đúng URL thật của bạn trên XAMPP */
function base_url(string $path = ''): string
{
    return $path;   // gốc web = thư mục src, nên chỉ cần /modules/...
}

function home_by_role(array $user): string
{
    if (has_role($user, 'admin'))   return base_url('/modules/system/index.php');
    if (has_role($user, 'manager')) return base_url('/modules/gyms/manage.php');
    if (has_role($user, 'trainer')) return base_url('/modules/pt/dashboard.php');
    return base_url('/modules/gyms/index.php');
}

/** Hiển thị ảnh từ DB. Link hỏng/rỗng thì hiện khung xám thay thế. Chỉ nhận http(s). */
function img_tag(?string $url, string $alt = '', string $class = 'img'): string
{
    $url = trim((string)$url);
    if (!preg_match('#^https?://#i', $url)) {
        return '<div class="' . e($class) . ' ph" role="img" aria-label="' . e($alt) . '">' . e(mb_substr($alt ?: '·', 0, 1)) . '</div>';
    }
    return '<img class="' . e($class) . '" src="' . e($url) . '" alt="' . e($alt) . '" loading="lazy" referrerpolicy="no-referrer"'
         . ' onerror="this.outerHTML=\'<div class=&quot;' . e($class) . ' ph&quot;></div>\'">';
}
/** Logo Multigym dạng SVG. $size = chiều cao ô vuông (px). */
function logo_mark(int $size = 44): string
{
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
         . '<rect x="1.5" y="1.5" width="45" height="45" stroke="#c9a96a" stroke-width="2.5"/>'
         . '<path d="M9 35V13l8 11 8-11v22" stroke="#c9a96a" stroke-width="3.2" stroke-linejoin="miter" fill="none"/>'
         . '<path d="M40 17.5c-1.8-2.3-4.4-3.5-7.2-3.5-5.2 0-8.8 3.9-8.8 9.5s3.6 9.5 8.8 9.5c2.9 0 5.4-1.2 7.2-3.4V24h-7" stroke="#c9a96a" stroke-width="3.2" stroke-linejoin="miter" fill="none"/>'
         . '</svg>';
}

function logo_full(): string
{
    return '<a class="logo" href="' . e(base_url('/index.php')) . '">' . logo_mark(42)
         . '<span class="logo-t"><b>MULTIGYM</b><i></i></span></a>';
}