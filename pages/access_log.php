<?php
require '../config/database.php';
require '../includes/auth.php';
require_menu('access_log');

$pageTitle = 'บันทึกการเข้า–ออก';
[$msg, $msgType] = $_SESSION['flash'] ?? ['', 'success'];
unset($_SESSION['flash']);

$pdo->exec('ALTER TABLE access_logs ADD COLUMN IF NOT EXISTS recorded_by VARCHAR(60) DEFAULT NULL');
$me = current_user();
$myName = $me['display_name'] ?: $me['username'];
// บัญชีที่เห็นเมนูนี้เมนูเดียว ถือเป็นจอกลางสำหรับลงเวลา
$kiosk = !is_admin() && array_keys($me['perm']) === ['access_log'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_edit('access_log');
    $self = !$kiosk && ($_POST['who'] ?? 'self') === 'self';
    $name = sg_cut($self ? $myName : trim($_POST['person_name'] ?? ''), 150);
    $action = $_POST['action'] ?? '';
    $purpose = sg_cut(trim($_POST['purpose'] ?? ''), 255);

    if ($name !== '' && in_array($action, ['เข้า', 'ออก'], true)) {
        if ($action === 'เข้า') {
            $check = $pdo->prepare("SELECT id FROM access_logs WHERE person_name = ? AND action = 'เข้า' AND exit_at IS NULL LIMIT 1");
            $check->execute([$name]);

            if ($check->fetch()) {
                $msg = 'ผู้ใช้งาน "' . $name . '" มีบันทึกเข้าห้องที่ยังไม่ได้บันทึกออกอยู่แล้ว';
                $msgType = 'warning';
            } else {
                $s = $pdo->prepare("INSERT INTO access_logs (person_name, action, purpose, logged_at, recorded_by) VALUES (?, 'เข้า', ?, NOW(), ?)");
                $s->execute([$name, $purpose, $me['username']]);
                $pdo->prepare("UPDATE sensor_state SET door = 1 WHERE id = 1")->execute();
                $msg = 'บันทึกเวลาเข้าห้องเรียบร้อยแล้ว';
            }
        } else {
            $find = $pdo->prepare("SELECT id, purpose FROM access_logs WHERE person_name = ? AND action = 'เข้า' AND exit_at IS NULL ORDER BY id DESC LIMIT 1");
            $find->execute([$name]);
            $openLog = $find->fetch();

            if ($openLog) {
                $newPurpose = $openLog['purpose'];
                if ($purpose !== '') {
                    $newPurpose = $newPurpose !== '' ? $newPurpose . ' / ' . $purpose : $purpose;
                }

                $upd = $pdo->prepare("UPDATE access_logs SET exit_at = NOW(), purpose = ? WHERE id = ?");
                $upd->execute([sg_cut($newPurpose, 255), $openLog['id']]);

                $stillInside = (int)$pdo->query("SELECT COUNT(*) FROM access_logs WHERE action = 'เข้า' AND exit_at IS NULL")->fetchColumn();
                if ($stillInside === 0) {
                    $pdo->prepare("UPDATE sensor_state SET door = 0 WHERE id = 1")->execute();
                }

                $msg = 'บันทึกเวลาออกเรียบร้อยแล้ว';
            } else {
                $s = $pdo->prepare("INSERT INTO access_logs (person_name, action, purpose, logged_at, exit_at, recorded_by) VALUES (?, 'ออก', ?, NOW(), NOW(), ?)");
                $s->execute([$name, $purpose, $me['username']]);
                $pdo->exec("UPDATE sensor_state SET door = (SELECT COUNT(*) > 0 FROM access_logs WHERE action = 'เข้า' AND exit_at IS NULL) WHERE id = 1");
                $msg = 'ไม่พบรายการเข้าที่ค้างอยู่ ระบบบันทึกเวลาออกให้เรียบร้อยแล้ว';
                $msgType = 'warning';
            }
        }
    } else {
        $msg = 'กรุณากรอกชื่อและเลือกประเภทให้ถูกต้อง';
        $msgType = 'warning';
    }
    // กันการบันทึกซ้ำเมื่อกดรีเฟรชหน้า
    $_SESSION['flash'] = [$msg, $msgType];
    header('Location: access_log.php');
    exit;
}

$rows = $pdo->query("SELECT * FROM access_logs ORDER BY id DESC LIMIT 100")->fetchAll();
require '../includes/header.php';
?>

<?php if (can_edit('access_log')): ?>
<div class="panel">
    <div class="panel-title">
        <div>
            <h3>เพิ่มรายการเข้า–ออก</h3>
            <p>บันทึกข้อมูลผู้ที่เข้าใช้งานห้อง Server</p>
        </div>
    </div>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <?php if (!$kiosk): ?>
        <div class="span-2">
            <label>บันทึกให้</label>
            <select name="who" id="who">
                <option value="self">ตัวเอง (<?= h($myName) ?>)</option>
                <option value="other">บุคคลภายนอก / คนอื่น</option>
            </select>
        </div>
        <?php endif; ?>
        <div id="name-box">
            <label>ชื่อ–นามสกุล</label>
            <input name="person_name" id="person_name" maxlength="150" required placeholder="กรอกชื่อผู้เข้าใช้งาน">
        </div>
        <div>
            <label>ประเภท</label>
            <select name="action">
                <option value="เข้า">เข้า Server Room</option>
                <option value="ออก">ออกจาก Server Room</option>
            </select>
        </div>
        <div class="span-2">
            <label>วัตถุประสงค์</label>
            <input name="purpose" maxlength="255" placeholder="เช่น ตรวจสอบอุปกรณ์ / บำรุงรักษา">
        </div>
        <div class="span-2">
            <button class="btn primary">บันทึกข้อมูล</button>
        </div>
    </form>
    <?php if ($msg): ?>
        <div class="alert <?= h($msgType) ?>"><?= h($msg) ?></div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-title">
        <div>
            <h3>ประวัติการเข้า–ออก</h3>
            <p>แสดง 100 รายการล่าสุด</p>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ชื่อผู้เข้าห้อง</th>
                    <th>เวลาเข้า</th>
                    <th>เวลาออก</th>
                    <th>สถานะ</th>
                    <th>วัตถุประสงค์</th><th>บันทึกโดย</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                    <?php
                    $isInside = ($r['action'] === 'เข้า' && empty($r['exit_at']));
                    $timeIn = ($r['action'] === 'เข้า') ? date('d/m/Y H.i.s', strtotime($r['logged_at'])) : '';
                    $timeOut = !empty($r['exit_at']) ? date('d/m/Y H.i.s', strtotime($r['exit_at'])) : '';
                    $badgeBg = $isInside ? 'var(--green)' : 'var(--red)';
                    ?>
                    <tr>
                        <td><?= h($r['person_name']) ?></td>
                        <td><span style="color: var(--green);"><?= $timeIn ?></span></td>
                        <td><span class="red"><?= $timeOut ?></span></td>
                        <td>
                            <span class="status" style="background: <?= $badgeBg ?>; color: #fff; font-family: 'Kanit', sans-serif; font-size: 11px; padding: 4px 12px;">
                                <?= $isInside ? 'อยู่ในห้อง' : 'ออกแล้ว' ?>
                            </span>
                        </td>
                        <td><?= h($r['purpose']) ?></td><td><?= h($r['recorded_by'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="6" class="empty">ยังไม่มีข้อมูล</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(() => {
    const who = document.getElementById('who');
    if (!who) return;
    const sync = () => {
        const self = who.value === 'self';
        document.getElementById('name-box').hidden = self;
        document.getElementById('person_name').required = !self;
    };
    who.addEventListener('change', sync);
    sync();
})();
</script>
<?php require '../includes/footer.php'; ?>