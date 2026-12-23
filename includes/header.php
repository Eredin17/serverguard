<?php
require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/alert.php';
sync_extinguisher_alerts($pdo);
$openAlerts = (int)$pdo->query("SELECT COUNT(*) FROM alerts WHERE status='เปิด'")->fetchColumn();
$pwPending = 0; // คำขอเปลี่ยนรหัสผ่านที่รอผู้ดูแลระบบอนุมัติ
if (is_admin()) {
    require_once __DIR__ . '/pwreq.php';
    pwreq_ensure($pdo);
    $pwPending = pwreq_pending_count($pdo);
}
$pageTitle = $pageTitle ?? 'Dashboard';
$current = basename($_SERVER['PHP_SELF']);
$prefix = sg_prefix();
?>
<!doctype html><html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($pageTitle) ?> | ServerGuard</title><link rel="stylesheet" href="<?= $prefix ?>assets/css/style.css?v=<?= filemtime(__DIR__ . "/../assets/css/style.css") ?>"></head><body>
<div class="app"><aside class="sidebar"><a class="brand" href="<?= $prefix ?>dashboard.php"><span class="brand-icon">SG</span><span>SERVER<span class="red">GUARD</span><small>ROOM SECURITY SYSTEM</small></span></a>
<div class="side-label">เมนูหลัก</div>
<?php foreach (SG_MENUS as $key => $m): if (!can_view($key)) continue; ?>
<a class="nav <?= $current === basename($m[1]) ? 'active' : '' ?>" href="<?= $prefix . $m[1] ?>"><?= $m[2] ?> <span><?= h($key === 'sensors' ? 'ตรวจสอบเซนเซอร์' : $m[0]) ?></span><?php if ($key === 'alerts' && $openAlerts): ?><b style="margin-left:auto;background:#d92632;color:#fff;border-radius:10px;padding:0 7px;font-size:11px"><?= $openAlerts ?></b><?php endif; ?></a>
<?php endforeach; ?>
<?php if (is_admin()): ?><div class="side-label">ผู้ดูแล</div>
<a class="nav <?= $current === 'users.php' ? 'active' : '' ?>" href="<?= $prefix ?>pages/users.php">⚙ <span>จัดการผู้ใช้</span><?php if ($pwPending): ?><b title="มีคำขอเปลี่ยนรหัสผ่านรออนุมัติ" style="margin-left:auto;background:#d92632;color:#fff;border-radius:10px;padding:0 7px;font-size:11px"><?= $pwPending ?></b><?php endif; ?></a><?php endif; ?>
<?php $me = current_user(); $meName = $me['display_name'] !== '' ? $me['display_name'] : $me['username']; preg_match('/^./us', $meName, $mi); ?>
<div class="side-bottom"><a class="admin-chip" href="<?= $prefix ?>pages/profile.php" title="ข้อมูลส่วนตัว / เปลี่ยนรหัสผ่าน" style="text-decoration:none;color:inherit"><span class="avatar"><?= h(strtoupper($mi[0] ?? 'U')) ?></span><span><?= h($meName) ?><small><?= $me['role'] === 'admin' ? 'ผู้ดูแลระบบ' : 'ผู้ใช้งาน' ?></small></span></a><a class="nav" href="<?= $prefix ?>logout.php">↪ <span>ออกจากระบบ</span></a></div></aside>
<main class="main"><header class="topbar"><div><div class="eyebrow">SERVER ROOM / SECURITY CENTER</div><h1><?= h($pageTitle) ?></h1></div><div class="top-right"><span class="live-dot"></span> บันทึกโดยเจ้าหน้าที่ <span class="top-date" id="clock"></span></div></header><section class="content">
<?php if ($pwPending && $current !== 'users.php'): ?><div class="alert warning">🔑 มีคำขอเปลี่ยนรหัสผ่านรออนุมัติ <?= $pwPending ?> รายการ <a href="<?= $prefix ?>pages/users.php#pw-requests" style="text-decoration:underline;font-weight:600">ไปที่จัดการผู้ใช้เพื่ออนุมัติ</a></div><?php endif; ?>
