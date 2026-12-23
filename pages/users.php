<?php
require '../config/database.php';
require '../includes/auth.php';
require_admin();
require '../includes/pwreq.php';
pwreq_ensure($pdo);
pwreq_ensure_hidden($pdo);

$pageTitle = 'จัดการผู้ใช้';
$me = current_user();
[$msg, $msgType] = $_SESSION['flash'] ?? ['', 'success'];
unset($_SESSION['flash']);
$short = ['sensors' => 'เซนเซอร์'];
$label = fn($k) => $short[$k] ?? SG_MENUS[$k][0];

function users_done(string $m, string $t = 'success'): void {
    $_SESSION['flash'] = [$m, $t];
    header('Location: users.php');
    exit;
}

$form = null; // ค่าที่แสดงในฟอร์ม (กรณีบันทึกไม่ผ่าน จะคงค่าที่กรอกไว้)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    // อนุมัติ / ปฏิเสธ คำขอเปลี่ยนรหัสผ่านของผู้ใช้
    if ($action === 'pw_approve' || $action === 'pw_reject') {
        $rid = (int)($_POST['id'] ?? 0);
        $req = false;
        try {
            $st = $pdo->prepare("SELECT r.id, r.user_id, r.new_hash, a.username FROM password_requests r JOIN admins a ON a.id = r.user_id WHERE r.id = ? AND r.status = 'รออนุมัติ'");
            $st->execute([$rid]);
            $req = $st->fetch();
        } catch (Throwable $e) {
            users_done('อ่านคำขอไม่สำเร็จ กรุณาลองใหม่', 'danger');
        }
        if (!$req) users_done('ไม่พบคำขอนี้ หรือมีการดำเนินการไปแล้ว', 'warning');
        $approve = $action === 'pw_approve';
        try {
            $pdo->beginTransaction();
            if ($approve) {
                $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([$req['new_hash'], $req['user_id']]);
            }
            $pdo->prepare("UPDATE password_requests SET status = ?, decided_at = NOW(), decided_by = ? WHERE id = ? AND status = 'รออนุมัติ'")
                ->execute([$approve ? 'อนุมัติแล้ว' : 'ปฏิเสธ', $me['id'], $rid]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            users_done('ดำเนินการไม่สำเร็จ กรุณาลองใหม่', 'danger');
        }
        users_done(($approve ? 'อนุมัติการเปลี่ยนรหัสผ่านของ "' : 'ปฏิเสธคำขอเปลี่ยนรหัสผ่านของ "') . $req['username'] . '" แล้ว');
    }

    // ปุ่ม × / ล้างทั้งหมด: ซ่อนประวัติคำขอที่ดำเนินการแล้ว
    if ($action === 'pw_clear') {
        try {
            pwreq_clear_history($pdo);
        } catch (Throwable $e) {
            users_done('ล้างประวัติไม่สำเร็จ กรุณาลองใหม่', 'danger');
        }
        header('Location: users.php');
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$me['id']) users_done('ลบบัญชีของตัวเองไม่ได้', 'warning');
        $pdo->prepare('DELETE FROM admins WHERE id = ?')->execute([$id]);
        users_done('ลบผู้ใช้เรียบร้อยแล้ว');
    }

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $username = trim($_POST['username'] ?? '');
        $display = trim($_POST['display_name'] ?? '');
        $role = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
        $active = isset($_POST['is_active']) ? 1 : 0;
        $password = (string)($_POST['password'] ?? '');
        if ($id === (int)$me['id']) { $role = 'admin'; $active = 1; } // กันล็อกตัวเองออกจากระบบ

        $perm = [];
        foreach (SG_MENUS as $k => $m) {
            $edit = $m[3] && !empty($_POST['perm'][$k]['edit']);
            $view = !empty($_POST['perm'][$k]['view']) || $edit;
            if ($view || $edit) $perm[$k] = ['view' => $view, 'edit' => $edit];
        }
        $form = ['id' => $id, 'username' => $username, 'display_name' => $display, 'role' => $role, 'is_active' => $active, 'perm' => $perm];

        $error = '';
        if ($id === 0) {
            if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $username)) $error = 'ชื่อผู้ใช้ต้องเป็นตัวอักษรอังกฤษ ตัวเลข _ . - ความยาว 3–40 ตัว';
            elseif (strlen($password) < 8) $error = 'รหัสผ่านต้องยาวอย่างน้อย 8 ตัวอักษร';
            else {
                $dup = $pdo->prepare('SELECT 1 FROM admins WHERE username = ?');
                $dup->execute([$username]);
                if ($dup->fetch()) $error = 'ชื่อผู้ใช้นี้มีอยู่แล้ว';
            }
        } else {
            $ex = $pdo->prepare('SELECT username FROM admins WHERE id = ?');
            $ex->execute([$id]);
            $found = $ex->fetch();
            if (!$found) $error = 'ไม่พบผู้ใช้ที่ต้องการแก้ไข';
            else $form['username'] = $found['username'];
            if (!$error && $password !== '' && strlen($password) < 8) $error = 'รหัสผ่านใหม่ต้องยาวอย่างน้อย 8 ตัวอักษร';
        }

        if ($error === '') {
            $name = $display !== '' ? $display : $form['username'];
            try {
                $pdo->beginTransaction();
                if ($id === 0) {
                    $pdo->prepare('INSERT INTO admins (username, password_hash, display_name, role, is_active) VALUES (?,?,?,?,?)')
                        ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $name, $role, $active]);
                    $id = (int)$pdo->lastInsertId();
                } else {
                    $pdo->prepare('UPDATE admins SET display_name = ?, role = ?, is_active = ? WHERE id = ?')->execute([$name, $role, $active, $id]);
                    if ($password !== '') {
                        $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([$h = password_hash($password, PASSWORD_DEFAULT), $id]);
                        if ($id === (int)$me['id']) $_SESSION['pwv'] = sg_pwv($h);
                        // ผู้ดูแลตั้งรหัสให้เองแล้ว คำขอเปลี่ยนรหัสที่ค้างอยู่ของผู้ใช้นี้จึงถูกยกเลิก
                        $pdo->prepare("UPDATE password_requests SET status = 'ยกเลิก', decided_at = NOW(), decided_by = ? WHERE user_id = ? AND status = 'รออนุมัติ'")->execute([$me['id'], $id]);
                    }
                }
                $pdo->prepare('DELETE FROM user_permissions WHERE user_id = ?')->execute([$id]);
                if ($role === 'user') {
                    $ins = $pdo->prepare('INSERT INTO user_permissions (user_id, menu, can_view, can_edit) VALUES (?,?,?,?)');
                    foreach ($perm as $k => $p) $ins->execute([$id, $k, (int)$p['view'], (int)$p['edit']]);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'บันทึกไม่สำเร็จ กรุณาลองใหม่';
            }
            if ($error === '') users_done('บันทึกข้อมูลผู้ใช้ "' . $form['username'] . '" เรียบร้อยแล้ว');
        }
        $msg = $error;
        $msgType = 'danger';
    }
}

// โหมดแก้ไข (?edit=ID) หรือเพิ่มใหม่
if ($form === null) {
    $form = ['id' => 0, 'username' => '', 'display_name' => '', 'role' => 'user', 'is_active' => 1, 'perm' => []];
    $editId = (int)($_GET['edit'] ?? 0);
    if ($editId) {
        $s = $pdo->prepare('SELECT id, username, display_name, role, is_active FROM admins WHERE id = ?');
        $s->execute([$editId]);
        if ($row = $s->fetch()) {
            $form = $row;
            $form['perm'] = [];
            $p = $pdo->prepare('SELECT menu, can_view, can_edit FROM user_permissions WHERE user_id = ?');
            $p->execute([$editId]);
            foreach ($p->fetchAll() as $r) $form['perm'][$r['menu']] = ['view' => (bool)$r['can_view'], 'edit' => (bool)$r['can_edit']];
        }
    }
}
$editingSelf = $form['id'] === (int)$me['id'];

$users = $pdo->query('SELECT id, username, display_name, role, is_active, created_at FROM admins ORDER BY role = \'admin\' DESC, id')->fetchAll();
$perms = [];
foreach ($pdo->query('SELECT user_id, menu, can_view, can_edit FROM user_permissions')->fetchAll() as $r) $perms[$r['user_id']][$r['menu']] = $r;

$pending = pwreq_pending_list($pdo);
$history = pwreq_history($pdo, 5);

require '../includes/header.php';
?>
<style>
.perm-table td,.perm-table th{text-align:center}
.perm-table td:first-child,.perm-table th:first-child{text-align:left}
.perm-table input[type=checkbox],.chk input[type=checkbox]{width:18px;height:18px;padding:0;margin:0;accent-color:#ff2d40;cursor:pointer}
.chk{display:flex;align-items:center;gap:8px;cursor:pointer}
.preset-row{display:flex;flex-wrap:wrap;gap:8px;margin:6px 0 12px}
.tag{display:inline-block;padding:2px 9px;border-radius:10px;font-size:12px;background:#ff1f3526;color:#ff8a93;box-shadow:inset 0 0 0 1px #ff3d4f55;margin:2px 3px 2px 0}
.tag.edit{background:#0f3a26;color:#6ef0aa;box-shadow:inset 0 0 0 1px #35e08a55}
.row-actions{display:flex;gap:6px}
.perm-foot{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-top:8px}
.perm-foot .chk{margin:0 0 0 auto;white-space:nowrap}
#users-panel .panel-title{flex-wrap:wrap}
.user-search{width:260px;max-width:100%;margin:0}
.pw-actions{display:flex;gap:6px;flex-wrap:wrap}
.pw-actions form{margin:0}
.pw-clear{margin:0 0 0 auto;align-self:flex-start;flex-shrink:0}
.pw-history{margin-top:14px;font-size:12px}
.pw-history div{display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding:5px 0;border-top:1px solid #8884}
</style>

<?php if ($msg): ?><div class="alert <?= h($msgType) ?>"><?= h($msg) ?></div><?php endif; ?>

<?php if ($pending || $history): ?>
<div class="panel" id="pw-requests">
    <div class="panel-title">
        <div>
            <h3>คำขอเปลี่ยนรหัสผ่าน<?= $pending ? ' (รออนุมัติ ' . count($pending) . ' รายการ)' : '' ?></h3>
            <p>ผู้ใช้ทั่วไปเปลี่ยนรหัสผ่านเองไม่ได้ ต้องส่งคำขอและให้ผู้ดูแลระบบอนุมัติก่อน รหัสใหม่จึงจะใช้งานได้</p>
        </div>
        <?php if ($history): $many = count($history) > 1; ?>
        <form method="post" class="pw-clear">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="pw_clear">
            <button class="btn outline small" title="<?= $many ? 'ล้างประวัติทั้งหมด' : 'ปิด' ?>" aria-label="<?= $many ? 'ล้างประวัติทั้งหมด' : 'ปิด' ?>"><?= $many ? 'ล้างทั้งหมด' : '✕' ?></button>
        </form>
        <?php endif; ?>
    </div>
    <?php if ($pending): ?>
    <div class="table-wrap"><table>
        <thead><tr><th>ผู้ใช้</th><th>ส่งคำขอเมื่อ</th><th>จัดการ</th></tr></thead>
        <tbody>
        <?php foreach ($pending as $r): ?>
            <tr>
                <td><?= h($r['display_name'] !== '' ? $r['display_name'] : $r['username']) ?> <small class="muted">(<?= h($r['username']) ?>)</small></td>
                <td><?= h(pwreq_thai_dt($r['requested_at'])) ?></td>
                <td>
                    <div class="pw-actions">
                        <form method="post" onsubmit="return confirm('อนุมัติให้ <?= h($r['username']) ?> เปลี่ยนรหัสผ่าน ?')">
                            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                            <input type="hidden" name="action" value="pw_approve">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn primary small">อนุมัติ</button>
                        </form>
                        <form method="post" onsubmit="return confirm('ปฏิเสธคำขอของ <?= h($r['username']) ?> ?')">
                            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                            <input type="hidden" name="action" value="pw_reject">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn outline small">ปฏิเสธ</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php else: ?>
    <p class="muted">ไม่มีคำขอที่รออนุมัติ</p>
    <?php endif; ?>
    <?php if ($history): ?>
    <div class="pw-history">
        <strong>ประวัติล่าสุด</strong>
        <?php foreach ($history as $r): ?>
        <div>
            <span><?= h($r['display_name'] !== '' ? $r['display_name'] : $r['username']) ?> <small class="muted">(<?= h($r['username']) ?>)</small></span>
            <span class="status <?= $r['status'] === 'อนุมัติแล้ว' ? 'good' : ($r['status'] === 'ปฏิเสธ' ? 'bad' : 'warn') ?>"><?= h($r['status']) ?></span>
            <small class="muted"><?= h(pwreq_thai_dt($r['decided_at'])) ?></small>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-title">
        <div>
            <h3><?= $form['id'] ? 'แก้ไขผู้ใช้: ' . h($form['username']) : 'เพิ่มผู้ใช้ใหม่' ?></h3>
            <p>ไม่มีหน้าสมัครสมาชิก ผู้ดูแลระบบเป็นผู้เพิ่มบัญชีและกำหนดสิทธิ์ว่าใครเห็นหรือกรอกข้อมูลเมนูไหนได้</p>
        </div>
        <?php if ($form['id']): ?><a class="btn outline small" href="users.php">+ เพิ่มผู้ใช้ใหม่</a><?php endif; ?>
    </div>
    <form method="post" class="form-grid" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
        <div>
            <label>ชื่อผู้ใช้ (ใช้ล็อกอิน)</label>
            <input name="username" value="<?= h($form['username']) ?>" <?= $form['id'] ? 'readonly' : 'required' ?> placeholder="เช่น monitor01" autocomplete="off">
        </div>
        <div>
            <label>ชื่อที่แสดง</label>
            <input name="display_name" value="<?= h($form['display_name']) ?>" placeholder="เช่น หน้าจอ Monitor / ช่างข้างนอก">
        </div>
        <div>
            <label><?= $form['id'] ? 'รหัสผ่านใหม่ (เว้นว่างถ้าไม่เปลี่ยน)' : 'รหัสผ่าน (อย่างน้อย 8 ตัว)' ?></label>
            <input type="password" name="password" <?= $form['id'] ? '' : 'required' ?> autocomplete="new-password">
        </div>
        <div>
            <label>บทบาท</label>
            <select name="role" id="role" <?= $editingSelf ? 'disabled' : '' ?>>
                <option value="user" <?= $form['role'] === 'user' ? 'selected' : '' ?>>ผู้ใช้งาน (กำหนดสิทธิ์รายเมนู)</option>
                <option value="admin" <?= $form['role'] === 'admin' ? 'selected' : '' ?>>ผู้ดูแลระบบ (ทุกเมนู + จัดการผู้ใช้)</option>
            </select>
        </div>
        <?php if (!$editingSelf): ?>
        <div class="span-2">
            <label class="chk"><input type="checkbox" name="is_active" value="1" <?= $form['is_active'] ? 'checked' : '' ?>> เปิดใช้งานบัญชีนี้ (ถ้าปิด บัญชีนี้จะล็อกอินไม่ได้)</label>
        </div>
        <?php endif; ?>

        <div class="span-2" id="perm-box">
            <label>สิทธิ์การใช้งานรายเมนู</label>
            <div class="preset-row">
                <button type="button" class="btn outline small" data-preset="monitor">Monitor (ดูอย่างเดียว)</button>
                <button type="button" class="btn outline small" data-preset="keyin">คีย์ถังดับเพลิง + อุณหภูมิ</button>
                <button type="button" class="btn outline small" data-preset="kiosk">หน้าลงเวลาเข้า–ออก (คนทั่วไป)</button>
                <button type="button" class="btn outline small" data-preset="clear">ล้างทั้งหมด</button>
            </div>
            <div class="table-wrap"><table class="perm-table">
                <thead><tr><th>เมนู</th><th>เห็น / เข้าดูได้</th><th>กรอก / บันทึกข้อมูลได้</th></tr></thead>
                <tbody>
                <?php foreach (SG_MENUS as $k => $m): $p = $form['perm'][$k] ?? ['view' => false, 'edit' => false]; ?>
                    <tr>
                        <td><?= $m[2] ?> <?= h($m[0]) ?></td>
                        <td><input type="checkbox" name="perm[<?= $k ?>][view]" value="1" data-menu="<?= $k ?>" data-kind="view" <?= $p['view'] ? 'checked' : '' ?>></td>
                        <td><?php if ($m[3]): ?><input type="checkbox" name="perm[<?= $k ?>][edit]" value="1" data-menu="<?= $k ?>" data-kind="edit" <?= $p['edit'] ? 'checked' : '' ?>><?php else: ?><span class="muted">—</span><?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <div class="perm-foot">
                <small class="muted">เมนูที่ติ๊ก "กรอก/บันทึก" จะเปิดดูได้ด้วยเมื่อกดบันทึก · เมนูที่ไม่ได้ติ๊กจะไม่โชว์ในแถบเมนูและเข้าตรงลิงก์ไม่ได้</small>
                <label class="chk"><input type="checkbox" id="check-all"> เลือกทั้งหมด</label>
            </div>
        </div>
        <div class="span-2" id="admin-note" hidden><div class="alert success">ผู้ดูแลระบบเข้าถึงได้ทุกเมนูและจัดการผู้ใช้ได้ ไม่ต้องกำหนดสิทธิ์รายเมนู</div></div>
        <div class="span-2"><button class="btn primary"><?= $form['id'] ? 'บันทึกการแก้ไข' : 'เพิ่มผู้ใช้' ?></button></div>
    </form>
</div>

<div class="panel" id="users-panel">
    <div class="panel-title">
        <div>
            <h3>ผู้ใช้งานทั้งหมด</h3>
            <p>รายชื่อบัญชีที่เข้าใช้ระบบได้ · แสดง <span id="user-count"><?= count($users) ?></span> จาก <?= count($users) ?> บัญชี</p>
        </div>
        <input type="search" id="user-search" class="user-search" placeholder="🔍 ค้นหาชื่อผู้ใช้ / ชื่อที่แสดง" autocomplete="off" aria-label="ค้นหาผู้ใช้">
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th>ชื่อผู้ใช้</th><th>ชื่อที่แสดง</th><th>บทบาท</th><th>สิทธิ์เมนู</th><th>สถานะ</th><th>จัดการ</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr data-search="<?= h($u['username'] . ' ' . $u['display_name']) ?>">
                <td><?= h($u['username']) ?><?= (int)$u['id'] === (int)$me['id'] ? ' <small class="muted">(คุณ)</small>' : '' ?></td>
                <td><?= h($u['display_name']) ?></td>
                <td><?= $u['role'] === 'admin' ? 'ผู้ดูแลระบบ' : 'ผู้ใช้งาน' ?></td>
                <td>
                    <?php if ($u['role'] === 'admin'): ?><span class="tag edit">ทุกเมนู</span>
                    <?php else:
                        $any = false;
                        foreach (SG_MENUS as $k => $m) {
                            $r = $perms[$u['id']][$k] ?? null;
                            if (!$r || (!$r['can_view'] && !$r['can_edit'])) continue;
                            $any = true;
                            echo '<span class="tag' . ($r['can_edit'] ? ' edit' : '') . '">' . h($label($k)) . ($r['can_edit'] ? ' · กรอกได้' : ' · ดูอย่างเดียว') . '</span>';
                        }
                        if (!$any) echo '<span class="muted">ยังไม่ได้กำหนดสิทธิ์</span>';
                    endif; ?>
                </td>
                <td><span class="status <?= $u['is_active'] ? 'good' : 'bad' ?>"><?= $u['is_active'] ? 'ใช้งาน' : 'ปิดใช้งาน' ?></span></td>
                <td>
                    <div class="row-actions">
                        <a class="btn outline small" href="users.php?edit=<?= (int)$u['id'] ?>">แก้ไข</a>
                        <?php if ((int)$u['id'] !== (int)$me['id']): ?>
                        <form method="post" onsubmit="return confirm('ลบผู้ใช้ <?= h($u['username']) ?> ?')">
                            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                            <button class="btn outline small">ลบ</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
            <tr id="user-empty" hidden><td colspan="6" class="muted">ไม่พบผู้ใช้ที่ตรงกับคำค้นหา</td></tr>
        </tbody>
    </table></div>
</div>

<script>
(() => {
    const boxes = [...document.querySelectorAll('#perm-box input[data-menu]')];
    const all = document.getElementById('check-all');
    const syncAll = () => {
        const n = boxes.filter((b) => b.checked).length;
        all.checked = n === boxes.length;
        all.indeterminate = n > 0 && n < boxes.length;
    };
    all.addEventListener('change', () => { boxes.forEach((b) => { b.checked = all.checked; }); });
    const get = (menu, kind) => boxes.find((b) => b.dataset.menu === menu && b.dataset.kind === kind);
    const presets = {
        monitor: { dashboard: 'view', alerts: 'view' },
        keyin: { extinguisher: 'edit', sensors: 'edit' },
        kiosk: { access_log: 'edit' },
        clear: {}
    };
    boxes.forEach((b) => b.addEventListener('change', () => {
        syncAll();
    }));
    document.querySelectorAll('[data-preset]').forEach((btn) => btn.addEventListener('click', () => {
        boxes.forEach((b) => { b.checked = false; });
        Object.entries(presets[btn.dataset.preset]).forEach(([menu, level]) => {
            get(menu, 'view').checked = true;
            if (level === 'edit') get(menu, 'edit').checked = true;
        });
        syncAll();
    }));
    const role = document.getElementById('role');
    const sync = () => {
        const admin = role.value === 'admin';
        document.getElementById('perm-box').hidden = admin;
        document.getElementById('admin-note').hidden = !admin;
    };
    role.addEventListener('change', sync);
    sync();
    syncAll();

    // ค้นหาผู้ใช้ (กรองรายชื่อทันทีที่พิมพ์)
    const search = document.getElementById('user-search');
    const rows = [...document.querySelectorAll('tr[data-search]')];
    const count = document.getElementById('user-count');
    const empty = document.getElementById('user-empty');
    const filter = () => {
        const q = search.value.trim().toLowerCase();
        let shown = 0;
        rows.forEach((r) => {
            const hit = q === '' || r.dataset.search.toLowerCase().includes(q);
            r.hidden = !hit;
            if (hit) shown++;
        });
        count.textContent = shown;
        empty.hidden = shown !== 0;
    };
    search.addEventListener('input', filter);
})();
</script>
<?php require '../includes/footer.php'; ?>