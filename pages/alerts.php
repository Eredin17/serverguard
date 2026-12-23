<?php
require '../config/database.php';
require '../includes/auth.php';
require_menu('alerts');

$pageTitle = 'การแจ้งเตือน';
$flash = $_SESSION['flash_alert'] ?? '';
unset($_SESSION['flash_alert']);

if (isset($_POST['resolve'])) {
    require_edit('alerts');
    $s = $pdo->prepare("UPDATE alerts SET status='ปิดแล้ว', resolved_at=NOW() WHERE id=?");
    $s->execute([(int)$_POST['resolve']]);
    header('Location: alerts.php');
    exit;
}

require '../includes/header.php'; // ต้องมาก่อนดึงรายการแจ้งเตือน
$rows = $pdo->query("SELECT * FROM alerts ORDER BY status='เปิด' DESC, id DESC LIMIT 200")->fetchAll();
?>
<?php if ($flash): ?><div class="alert danger"><?= h($flash) ?></div><?php endif; ?>
<div class="panel">
    <div class="panel-title">
        <div><h3>ศูนย์แจ้งเตือน</h3><p>รายการผิดปกติจากการตรวจสอบ</p></div>
        <span class="pill red-pill"><?= $openAlerts ?> เปิดอยู่</span>
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th>วันและเวลา</th><th>ประเภท</th><th>รายละเอียด</th><th>สถานะ</th><th>จัดการ</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= date('d/m/Y H:i:s', strtotime($r['created_at'])) ?></td>
                <td><?= h($r['type']) ?></td>
                <td><?= h($r['message']) ?></td>
                <td><span class="status <?= $r['status'] === 'เปิด' ? 'bad' : 'good' ?>"><?= h($r['status']) ?></span></td>
                <td><?php if ($r['status'] === 'เปิด' && can_edit('alerts')): ?><form method="post"><?= csrf_field() ?><button class="btn small" name="resolve" value="<?= (int)$r['id'] ?>">ปิดเหตุการณ์</button></form><?php else: ?>-<?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="5" class="empty">ยังไม่มีการแจ้งเตือน</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>
<?php require '../includes/footer.php'; ?>
