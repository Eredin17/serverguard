<?php
// เซสชันอยู่ได้ 12 ชั่วโมง เพื่อให้เครื่องที่เปิดหน้าจอทิ้งไว้ (Monitor / ลงเวลาเข้า–ออก) ไม่หลุดบ่อย
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', '43200');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['lifetime' => 0, 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// เมนูทั้งหมด: key => [ชื่อ, ไฟล์, ไอคอน, มีสิทธิ์กรอก/บันทึกหรือไม่]
const SG_MENUS = [
    'dashboard'    => ['ภาพรวมระบบ', 'dashboard.php', '▦', false],
    'access_log'   => ['บันทึกเข้า–ออก', 'pages/access_log.php', '⇄', true],
    'extinguisher' => ['ตรวจถังดับเพลิง', 'pages/extinguisher.php', '♨', true],
    'daily_check'  => ['ตรวจสอบประจำวัน', 'pages/daily_check.php', '✓', true],
    'sensors'      => ['ตรวจสอบเซนเซอร์ (อุณหภูมิ/ความชื้น)', 'pages/sensors.php', '⌁', true],
    'alerts'       => ['การแจ้งเตือน', 'pages/alerts.php', '⚑', true],
    'reports'      => ['รายงาน', 'pages/reports.php', '▤', false],
];

function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

function sg_prefix(): string {
    $s = $_SERVER['SCRIPT_NAME'] ?? '';
    return (strpos($s, '/pages/') !== false || strpos($s, '/api/') !== false) ? '../' : '';
}

function sg_pwv(string $hash): string { return hash('sha256', $hash); }
// ตัดข้อความไม่ให้ยาวเกินคอลัมน์ในฐานข้อมูล
function sg_cut(string $s, int $n): string { preg_match('/^.{0,' . $n . '}/us', $s, $m); return $m[0] ?? ''; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }

// ผู้ใช้ปัจจุบัน (โหลดจากฐานข้อมูลทุกคำขอ เพื่อให้การเปลี่ยนสิทธิ์/ปิดบัญชีมีผลทันที)
function current_user(): ?array {
    static $user = false;
    global $pdo;
    if ($user !== false) return $user;
    $user = null;
    if (empty($_SESSION['admin_id']) || !isset($pdo)) return null;
    try {
        $s = $pdo->prepare('SELECT id, username, display_name, role, is_active, password_hash FROM admins WHERE id = ?');
        $s->execute([(int)$_SESSION['admin_id']]);
        $row = $s->fetch();
        // เปลี่ยนรหัสผ่านแล้ว เครื่องที่ล็อกอินค้างไว้จะหลุดทันที
        if ($row && (int)$row['is_active'] === 1 && hash_equals(sg_pwv($row['password_hash']), (string)($_SESSION['pwv'] ?? ''))) {
            unset($row['password_hash']);
            $row['perm'] = [];
            if ($row['role'] === 'admin') {
                foreach (SG_MENUS as $k => $m) $row['perm'][$k] = ['view' => true, 'edit' => $m[3]];
            } else {
                $p = $pdo->prepare('SELECT menu, can_view, can_edit FROM user_permissions WHERE user_id = ?');
                $p->execute([$row['id']]);
                foreach ($p->fetchAll() as $r) {
                    if (!isset(SG_MENUS[$r['menu']])) continue;
                    $edit = (bool)$r['can_edit'] && SG_MENUS[$r['menu']][3];
                    $row['perm'][$r['menu']] = ['view' => (bool)$r['can_view'] || $edit, 'edit' => $edit];
                }
            }
            $user = $row;
        }
    } catch (Throwable $e) {
        http_response_code(500);
        exit('ฐานข้อมูลยังไม่ได้อัปเดตระบบผู้ใช้ กรุณา Import database/upgrade_users.sql');
    }
    return $user;
}

function require_login(): void {
    if (!current_user()) {
        $_SESSION = [];
        header('Location: ' . sg_prefix() . 'login.php');
        exit;
    }
}

function is_admin(): bool { $u = current_user(); return $u && $u['role'] === 'admin'; }
function can_view(string $menu): bool { $u = current_user(); return (bool)($u['perm'][$menu]['view'] ?? false); }
function can_edit(string $menu): bool { $u = current_user(); return (bool)($u['perm'][$menu]['edit'] ?? false); }

function first_allowed_menu(): ?string {
    foreach (SG_MENUS as $k => $m) if (can_view($k)) return $k;
    return null;
}
function first_allowed_url(): string {
    $k = first_allowed_menu();
    return sg_prefix() . ($k ? SG_MENUS[$k][1] : 'dashboard.php');
}

// ใช้ต้นไฟล์ของแต่ละหน้า: ต้องล็อกอินและมีสิทธิ์ดูเมนูนั้น ไม่มีสิทธิ์จะพาไปหน้าแรกที่เข้าได้
function require_menu(string $menu): void {
    require_login();
    if (can_view($menu)) return;
    $k = first_allowed_menu();
    if ($k) { header('Location: ' . sg_prefix() . SG_MENUS[$k][1]); exit; }
    http_response_code(403);
    echo '<!doctype html><meta charset="utf-8"><body style="font-family:sans-serif;background:#0b0709;color:#fff;text-align:center;padding-top:15vh">'
       . '<h2>บัญชีนี้ยังไม่ได้รับสิทธิ์เข้าใช้เมนูใด</h2><p>กรุณาติดต่อผู้ดูแลระบบ</p><p><a style="color:#ff6b76" href="' . sg_prefix() . 'logout.php">ออกจากระบบ</a></p>';
    exit;
}

// ใช้ก่อนบันทึกข้อมูล (POST): ต้องมีสิทธิ์กรอกในเมนูนั้น
function require_edit(string $menu): void {
    require_login();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') csrf_check();
    if (!can_edit($menu)) { http_response_code(403); exit('คุณไม่มีสิทธิ์บันทึกข้อมูลในเมนูนี้'); }
}

function require_admin(): void {
    require_login();
    if (!is_admin()) { header('Location: ' . first_allowed_url()); exit; }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_check(): void {
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('หมดเวลาหรือคำขอไม่ถูกต้อง กรุณากลับไปโหลดหน้าใหม่แล้วลองอีกครั้ง');
    }
}
