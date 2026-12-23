<?php
require '../config/database.php';
require '../includes/auth.php';
require_once '../includes/alert.php';
require_menu('extinguisher');

$pageTitle = 'ตรวจสอบถังดับเพลิง';
[$msg, $msgType] = $_SESSION['flash'] ?? ['', 'success'];
unset($_SESSION['flash']);
$statuses = ['พร้อมใช้งาน', 'ต้องตรวจสอบ', 'ไม่พร้อมใช้งาน'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_edit('extinguisher');
    $r = [
        'code' => sg_cut(trim($_POST['code'] ?? ''), 50),
        'location' => sg_cut(trim($_POST['location'] ?? ''), 150),
        'condition_status' => $_POST['condition_status'] ?? '',
        'expiry_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['expiry_date'] ?? '') ? $_POST['expiry_date'] : null,
        'note' => sg_cut(trim($_POST['note'] ?? ''), 500),
    ];
    if ($r['code'] !== '' && $r['location'] !== '' && in_array($r['condition_status'], $statuses, true)) {
        $s = $pdo->prepare('INSERT INTO extinguishers(code,location,condition_status,expiry_date,note,checked_at) VALUES(?,?,?,?,?,NOW())');
        $s->execute(array_values($r));
        $problem = extinguisher_problem($r);
        if ($problem !== '') {
            add_alert($pdo, 'ถังดับเพลิง', $problem);
            $_SESSION['flash_alert'] = 'บันทึกแล้ว: พบถังดับเพลิงผิดปกติ กรุณาตรวจสอบ';
            header('Location: alerts.php');
            exit;
        }
        $_SESSION['flash'] = ['บันทึกผลการตรวจสอบแล้ว', 'success'];
    } else {
        $_SESSION['flash'] = ['กรุณากรอกข้อมูลให้ครบถ้วน', 'warning'];
    }
    header('Location: extinguisher.php');
    exit;
}

$rows = $pdo->query('SELECT * FROM extinguishers ORDER BY id DESC')->fetchAll();
require '../includes/header.php';
?>
<?php if (can_edit('extinguisher')): ?>
<div class="panel">
    <div class="panel-title"><div><h3>บันทึกผลตรวจถังดับเพลิง</h3><p>กรอกผลการตรวจสอบด้วยตนเอง</p></div></div>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <div><label>รหัสถังดับเพลิง</label><input name="code" maxlength="50" required placeholder="เช่น FE-001"></div>
        <div><label>ตำแหน่งติดตั้ง</label><input name="location" maxlength="150" required placeholder="เช่น หน้าห้อง Server"></div>
        <div><label>สถานะ</label><select name="condition_status"><?php foreach ($statuses as $o): ?><option><?= h($o) ?></option><?php endforeach; ?></select></div>
        <div><label>วันหมดอายุ</label><input type="date" name="expiry_date"></div>
        <div class="span-2"><label>หมายเหตุ</label><input name="note" maxlength="500" placeholder="เช่น สภาพภายนอก / เกจแรงดัน / ซีล"></div>
        <div class="span-2"><button class="btn primary">บันทึกผลตรวจสอบ</button></div>
    </form>
    <?php if ($msg): ?><div class="alert <?= h($msgType) ?>"><?= h($msg) ?></div><?php endif; ?>
</div>
<?php endif; ?>
<div class="panel">
    <div class="panel-title"><div><h3>ประวัติการตรวจสอบ</h3><p>รายการถังดับเพลิงทั้งหมด</p></div></div>
    <div class="table-wrap"><table>
        <thead><tr><th>รหัสถัง</th><th>ตำแหน่ง</th><th>สถานะ</th><th>วันหมดอายุ</th><th>ตรวจล่าสุด</th><th>หมายเหตุ</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= h($r['code']) ?></td>
                <td><?= h($r['location']) ?></td>
                <td><span class="status <?= $r['condition_status'] === 'พร้อมใช้งาน' ? 'good' : 'bad' ?>"><?= h($r['condition_status']) ?></span></td>
                <td><?= $r['expiry_date'] ? date('d/m/Y', strtotime($r['expiry_date'])) : '-' ?></td>
                <td><?= date('d/m/Y H:i', strtotime($r['checked_at'])) ?></td>
                <td><?= h($r['note']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6" class="empty">ยังไม่มีข้อมูล</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>
<?php require '../includes/footer.php'; ?>
