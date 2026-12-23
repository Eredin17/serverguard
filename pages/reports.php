<?php
require '../config/database.php'; require '../includes/auth.php'; require_menu('reports');
$pageTitle = 'รายงาน';

// รับช่วงวันที่ (ไม่เลือก = แสดงทุกวัน, เลือกช่องเดียว = เฉพาะวันนั้น)
$valid = function ($v) {
    $d = is_string($v) ? DateTime::createFromFormat('!Y-m-d', $v) : false;
    return $d && $d->format('Y-m-d') === $v ? $v : '';
};
$from = $valid($_GET['from'] ?? '');
$to = $valid($_GET['to'] ?? '');
if ($from === '') $from = $to;
if ($to === '') $to = $from;
if ($from > $to) [$from, $to] = [$to, $from];

$thaiDate = function ($date) {
    $m = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    $t = strtotime($date);
    return (int)date('j', $t) . ' ' . $m[(int)date('n', $t)] . ' ' . ((int)date('Y', $t) + 543);
};
$time = fn($v) => $v ? date('H:i:s', strtotime($v)) : '-';

// หัวข้อรายงาน: ตาราง, คอลัมน์วันที่, หัวตาราง, ค่าที่แสดง
$sections = [
    'access' => ['บันทึกการเข้า–ออก', 'access_logs', 'logged_at',
        ['ชื่อ', 'เวลาเข้า', 'เวลาออก', 'วัตถุประสงค์'],
        function ($r) use ($time) {
            $out = $r['exit_at'] ?? null;
            $outText = $time($out);
            if ($out && substr($out, 0, 10) !== substr($r['logged_at'], 0, 10)) $outText = date('d/m/Y H:i:s', strtotime($out));
            if (!$out && $r['action'] === 'เข้า') $outText = 'ยังอยู่ในห้อง';
            return [$r['person_name'], $r['action'] === 'เข้า' ? $time($r['logged_at']) : '-', $outText, $r['purpose']];
        }],
    'ext' => ['ตรวจถังดับเพลิง', 'extinguishers', 'checked_at',
        ['เวลา', 'รหัสถัง', 'ตำแหน่ง', 'สถานะ', 'วันหมดอายุ', 'หมายเหตุ'],
        fn($r) => [$time($r['checked_at']), $r['code'], $r['location'], $r['condition_status'], $r['expiry_date'] ? date('d/m/Y', strtotime($r['expiry_date'])) : '-', $r['note']]],
    'daily' => ['ตรวจสอบประจำวัน', 'daily_checks', 'check_date',
        ['เวลา', 'รายการตรวจ', 'ผล', 'หมายเหตุ', 'ผู้ตรวจ'],
        fn($r) => [$time($r['checked_at']), $r['item_label'], $r['result'], $r['note'], $r['checked_by']]],
    'sensor' => ['ตรวจสอบเซนเซอร์', 'sensor_readings', 'created_at',
        ['เวลา', 'อุณหภูมิ', 'ความชื้น', 'ควัน', 'ประตู'],
        fn($r) => [$time($r['created_at']), number_format((float)$r['temperature'], 1) . ' °C', number_format((float)$r['humidity'], 1) . ' %RH', $r['smoke'] ? 'พบ' : 'ไม่พบ', $r['door'] ? 'เปิด' : 'ปิด']],
    'alert' => ['การแจ้งเตือน', 'alerts', 'created_at',
        ['เวลา', 'ประเภท', 'รายละเอียด', 'สถานะ'],
        fn($r) => [$time($r['created_at']), $r['type'], $r['message'], $r['status']]],
];

// ดึงข้อมูลแล้วจัดกลุ่มตามวัน
$days = []; $totals = array_fill_keys(array_keys($sections), 0);
foreach ($sections as $key => [, $table, $col, , $format]) {
    $sql = "SELECT * FROM $table";
    $params = [];
    if ($from !== '') { $sql .= " WHERE DATE($col) BETWEEN ? AND ?"; $params = [$from, $to]; }
    $order = $key === 'daily' ? 'check_date, id' : "$col, id";
    $st = $pdo->prepare("$sql ORDER BY $order");
    $st->execute($params);
    foreach ($st as $r) {
        $days[substr($r[$col], 0, 10)][$key][] = $format($r);
        $totals[$key]++;
    }
}
krsort($days);
require '../includes/header.php'; ?>
<style>
.day-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px}
.day-head h3,.day-section h4{margin:0}
.day-section{margin-top:18px}
.day-section h4{font-size:14px;margin-bottom:6px}
.print-title{display:none}
@media print{
  .report-tools{display:none!important}
  .print-title{display:block;margin-bottom:12px}
  .day-panel{break-inside:auto!important;border:0;padding:0}
  .day-section h4{break-after:avoid}
  tr{break-inside:avoid}
  .table-wrap{overflow:visible}
  td,th{padding:5px 7px}
  body.print-one .day-panel:not(.printing){display:none!important}
}
</style>

<div class="panel report-tools">
    <div class="panel-title"><div><h3>ตัวกรองรายงาน</h3><p>เลือกช่วงวันที่ (ต้องการวันเดียวให้เลือกวันเดียวกันทั้งสองช่อง)</p></div></div>
    <form method="get" class="filter-form">
        <div><label>ตั้งแต่วันที่</label><input type="date" name="from" value="<?= h($from) ?>"></div>
        <div><label>ถึงวันที่</label><input type="date" name="to" value="<?= h($to) ?>"></div>
        <button class="btn primary">ค้นหารายงาน</button>
        <a class="btn outline" href="reports.php">แสดงทั้งหมด</a>
        <button type="button" class="btn outline" onclick="window.print()">พิมพ์ทั้งหมดที่แสดง</button>
    </form>
</div>

<div class="stats-grid report-tools">
    <?php foreach (['access' => 'รายการเข้า–ออก', 'daily' => 'รายการตรวจประจำวัน', 'sensor' => 'ข้อมูลเซนเซอร์', 'alert' => 'การแจ้งเตือน'] as $k => $label): ?>
        <div class="stat-card"><div class="stat-head"><?= $label ?></div><div class="stat-value"><?= $totals[$k] ?></div></div>
    <?php endforeach; ?>
</div>

<?php foreach ($days as $date => $data): ?>
<div class="panel day-panel">
    <h2 class="print-title">ServerGuard — รายงานประจำวัน</h2>
    <div class="day-head">
        <h3>วันที่ <?= h($thaiDate($date)) ?></h3>
        <button type="button" class="btn primary report-tools" onclick="printDay(this)">พิมพ์รายงานวันนี้</button>
    </div>
    <?php foreach ($sections as $key => [$title, , , $heads]): $rows = $data[$key] ?? []; ?>
    <div class="day-section">
        <h4><?= h($title) ?> (<?= count($rows) ?> รายการ)</h4>
        <?php if ($rows): ?>
        <div class="table-wrap"><table>
            <thead><tr><?php foreach ($heads as $th): ?><th><?= h($th) ?></th><?php endforeach; ?></tr></thead>
            <tbody><?php foreach ($rows as $row): ?><tr><?php foreach ($row as $td): ?><td><?= h($td) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
        </table></div>
        <?php else: ?><p class="muted">ไม่มีการบันทึก</p><?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>
<?php if (!$days): ?><div class="panel empty">ไม่พบข้อมูลในช่วงวันที่ที่เลือก</div><?php endif; ?>

<script>
function printDay(button) {
    const panel = button.closest('.day-panel');
    panel.classList.add('printing');
    document.body.classList.add('print-one');
    window.addEventListener('afterprint', () => {
        panel.classList.remove('printing');
        document.body.classList.remove('print-one');
    }, { once: true });
    window.print();
}
</script>
<?php require '../includes/footer.php'; ?>