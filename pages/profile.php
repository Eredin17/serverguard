<?php
require '../config/database.php';
require '../includes/auth.php';
require '../includes/pwreq.php';
require_login();
pwreq_ensure($pdo);

$pageTitle = 'ข้อมูลส่วนตัว';
$me = current_user();
[$msg, $msgType] = $_SESSION['flash'] ?? ['', 'success'];
unset($_SESSION['flash']);

function profile_done(string $m): void {
    $_SESSION['flash'] = [$m, 'success'];
    header('Location: profile.php');
    exit;
}

$display = $me['display_name'];
$username = $me['username'];
$section = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $section = 'profile';
        $display = trim($_POST['display_name'] ?? '');
        $newUsername = is_admin() ? trim($_POST['username'] ?? '') : $me['username']; // เปลี่ยนชื่อผู้ใช้ได้เฉพาะผู้ดูแลระบบ
        if (!preg_match('/^.{0,100}$/us', $display)) {
            $msg = 'ชื่อที่แสดงยาวเกินไป (ไม่เกิน 100 ตัวอักษร)';
        } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $newUsername)) {
            $msg = 'ชื่อผู้ใช้ต้องเป็นตัวอักษรอังกฤษ ตัวเลข _ . - ความยาว 3–40 ตัว';
        } else {
            $dup = $pdo->prepare('SELECT 1 FROM admins WHERE username = ? AND id <> ?');
            $dup->execute([$newUsername, $me['id']]);
            if ($dup->fetch()) {
                $msg = 'ชื่อผู้ใช้นี้มีผู้ใช้งานอยู่แล้ว';
            } else {
                $pdo->prepare('UPDATE admins SET display_name = ?, username = ? WHERE id = ?')
                    ->execute([$display !== '' ? $display : $newUsername, $newUsername, $me['id']]);
                $_SESSION['username'] = $newUsername;
                profile_done('บันทึกข้อมูลส่วนตัวเรียบร้อยแล้ว');
            }
        }
        $msgType = 'danger';
        $username = $newUsername;
    }

    if ($action === 'password') {
        $section = 'password';
        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        $row = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $row->execute([$me['id']]);
        $hash = (string)$row->fetchColumn();
        if (!password_verify($current, $hash)) {
            $msg = 'รหัสผ่านปัจจุบันไม่ถูกต้อง';
        } elseif (strlen($new) < 8) {
            $msg = 'รหัสผ่านใหม่ต้องยาวอย่างน้อย 8 ตัวอักษร';
        } elseif ($new !== $confirm) {
            $msg = 'รหัสผ่านใหม่กับช่องยืนยันไม่ตรงกัน';
        } elseif ($new === $current) {
            $msg = 'รหัสผ่านใหม่ต้องไม่ซ้ำกับรหัสผ่านเดิม';
        } elseif (is_admin()) {
            // ผู้ดูแลระบบเป็นผู้อนุมัติเอง จึงเปลี่ยนรหัสของตัวเองได้ทันที
            $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([$h = password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            $_SESSION['pwv'] = sg_pwv($h);
            session_regenerate_id(true);
            profile_done('เปลี่ยนรหัสผ่านเรียบร้อยแล้ว');
        } else {
            // ผู้ใช้ทั่วไป: ส่งคำขอให้ผู้ดูแลระบบอนุมัติ (คำขอเดิมที่ค้างอยู่จะถูกแทนที่)
            $saved = false;
            try {
                $pdo->beginTransaction();
                $pdo->prepare("UPDATE password_requests SET status = 'ยกเลิก', decided_at = NOW() WHERE user_id = ? AND status = 'รออนุมัติ'")
                    ->execute([$me['id']]);
                $pdo->prepare("INSERT INTO password_requests (user_id, new_hash, status, requested_at) VALUES (?, ?, 'รออนุมัติ', NOW())")
                    ->execute([$me['id'], password_hash($new, PASSWORD_DEFAULT)]);
                $pdo->commit();
                $saved = true;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
            }
            if ($saved) profile_done('ส่งคำขอเปลี่ยนรหัสผ่านแล้ว รอผู้ดูแลระบบอนุมัติ — ระหว่างนี้ยังล็อกอินด้วยรหัสผ่านเดิมได้');
            $msg = 'ส่งคำขอไม่สำเร็จ กรุณาลองใหม่ หรือแจ้งผู้ดูแลระบบ';
        }
        $msgType = 'danger';
    }

    if ($action === 'cancel_request') {
        $pdo->prepare("UPDATE password_requests SET status = 'ยกเลิก', decided_at = NOW() WHERE user_id = ? AND status = 'รออนุมัติ'")
            ->execute([$me['id']]);
        profile_done('ยกเลิกคำขอเปลี่ยนรหัสผ่านแล้ว');
    }
}

// สถานะคำขอล่าสุด (เฉพาะผู้ใช้ทั่วไป)
$last = is_admin() ? null : pwreq_latest($pdo, (int)$me['id']);
$recent = $last && !empty($last['decided_at']) && strtotime($last['decided_at']) > time() - 3 * 86400;

require '../includes/header.php';
?>
<?php if ($msg): ?><div class="alert <?= h($msgType) ?>"><?= h($msg) ?></div><?php endif; ?>

<div class="panel">
    <div class="panel-title">
        <div>
            <h3>ข้อมูลส่วนตัว</h3>
            <p>บทบาท: <?= $me['role'] === 'admin' ? 'ผู้ดูแลระบบ' : 'ผู้ใช้งาน' ?></p>
        </div>
    </div>
    <form method="post" class="form-grid" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="profile">
        <div>
            <label>ชื่อที่แสดง</label>
            <input name="display_name" value="<?= h($display) ?>" maxlength="100" placeholder="ชื่อที่ต้องการให้แสดงในระบบ">
        </div>
        <div>
            <label>ชื่อผู้ใช้ (ใช้ล็อกอิน)</label>
            <input name="username" value="<?= h($username) ?>" <?= is_admin() ? 'required' : 'readonly' ?> autocomplete="off">
            <?php if (!is_admin()): ?><small class="muted">ชื่อผู้ใช้เปลี่ยนได้โดยผู้ดูแลระบบเท่านั้น</small><?php endif; ?>
        </div>
        <div class="span-2"><button class="btn primary">บันทึกข้อมูลส่วนตัว</button></div>
    </form>
</div>

<div class="panel">
    <div class="panel-title">
        <div>
            <?php if (is_admin()): ?>
            <h3>เปลี่ยนรหัสผ่าน</h3>
            <p>ต้องกรอกรหัสผ่านปัจจุบันเพื่อยืนยันตัวตน รหัสผ่านใหม่ยาวอย่างน้อย 8 ตัวอักษร</p>
            <?php else: ?>
            <h3>ขอเปลี่ยนรหัสผ่าน</h3>
            <p>การเปลี่ยนรหัสผ่านต้องได้รับอนุมัติจากผู้ดูแลระบบก่อน ระหว่างรออนุมัติยังใช้รหัสผ่านเดิมได้ รหัสใหม่ยาวอย่างน้อย 8 ตัวอักษร</p>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($last && $last['status'] === 'รออนุมัติ'): ?>
        <div class="alert warning">
            คำขอเปลี่ยนรหัสผ่านของคุณส่งเมื่อ <?= h(pwreq_thai_dt($last['requested_at'])) ?> — รอผู้ดูแลระบบอนุมัติ
            <form method="post" style="display:inline;margin-left:10px" onsubmit="return confirm('ยกเลิกคำขอเปลี่ยนรหัสผ่านนี้?')">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="cancel_request">
                <button class="btn outline small">ยกเลิกคำขอ</button>
            </form>
        </div>
    <?php elseif ($recent && $last['status'] === 'อนุมัติแล้ว'): ?>
        <div class="alert success">ผู้ดูแลระบบอนุมัติการเปลี่ยนรหัสผ่านของคุณแล้วเมื่อ <?= h(pwreq_thai_dt($last['decided_at'])) ?> ใช้รหัสผ่านใหม่ล็อกอินครั้งถัดไปได้เลย</div>
    <?php elseif ($recent && $last['status'] === 'ปฏิเสธ'): ?>
        <div class="alert danger">ผู้ดูแลระบบไม่อนุมัติคำขอเปลี่ยนรหัสผ่านของคุณเมื่อ <?= h(pwreq_thai_dt($last['decided_at'])) ?> ยังใช้รหัสผ่านเดิมอยู่ หากต้องการเปลี่ยน ให้ส่งคำขอใหม่หรือติดต่อผู้ดูแลระบบ</div>
    <?php endif; ?>

    <form method="post" class="form-grid" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="password">
        <div class="span-2">
            <label>รหัสผ่านปัจจุบัน</label>
            <input type="password" name="current_password" required autocomplete="current-password">
        </div>
        <div>
            <label>รหัสผ่านใหม่</label>
            <input type="password" name="new_password" required minlength="8" autocomplete="new-password">
        </div>
        <div>
            <label>ยืนยันรหัสผ่านใหม่</label>
            <input type="password" name="confirm_password" required minlength="8" autocomplete="new-password">
        </div>
        <div class="span-2"><button class="btn primary"><?= is_admin() ? 'เปลี่ยนรหัสผ่าน' : 'ส่งคำขอให้ผู้ดูแลระบบอนุมัติ' ?></button></div>
    </form>
</div>
<?php require '../includes/footer.php'; ?>
