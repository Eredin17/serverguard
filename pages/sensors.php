
<?php
require '../config/database.php';
require '../includes/auth.php';
require_menu('sensors');

$pageTitle = 'ตรวจสอบเซนเซอร์';

// ข้อมูลล่าสุด
$latest = $pdo->query(
    'SELECT * FROM sensor_readings ORDER BY id DESC LIMIT 1'
)->fetch();

if (!$latest) {
    $latest = [
        'temperature' => 22.5,
        'humidity' => 45,
        'smoke' => 0,
        'door' => 0,
        'created_at' => date('Y-m-d H:i:s')
    ];
}

// รับค่าตัวกรอง
$filterDay = $_GET['day'] ?? '';
$filterMonth = $_GET['month'] ?? '';
$filterYear = $_GET['year'] ?? '';

if ($filterDay !== '' &&
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterDay)) {
    $filterDay = '';
}

if ($filterMonth !== '' &&
    !preg_match('/^\d{4}-\d{2}$/', $filterMonth)) {
    $filterMonth = '';
}

if ($filterYear !== '' &&
    !preg_match('/^\d{4}$/', $filterYear)) {
    $filterYear = '';
}

// สร้างเงื่อนไขค้นหา
$where = [];
$params = [];

if ($filterDay !== '') {
    $where[] = 'DATE(created_at) = :day';
    $params['day'] = $filterDay;
}

if ($filterMonth !== '') {
    $where[] = "DATE_FORMAT(created_at, '%Y-%m') = :month";
    $params['month'] = $filterMonth;
}

if ($filterYear !== '') {
    $where[] = 'YEAR(created_at) = :year';
    $params['year'] = (int)$filterYear;
}

$sql = 'SELECT * FROM sensor_readings';

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY created_at DESC LIMIT 500';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$history = $stmt->fetchAll();

// ปีที่มีข้อมูล
$years = $pdo->query(
    'SELECT DISTINCT YEAR(created_at)
     FROM sensor_readings
     ORDER BY YEAR(created_at) DESC'
)->fetchAll(PDO::FETCH_COLUMN);

require '../includes/header.php';
?>

<div class="welcome">
    <div>
        <span class="pill red-pill">บันทึกโดยเจ้าหน้าที่</span>
        <h2>แผงควบคุมเซนเซอร์</h2>
        <p>บันทึกค่าที่อ่านจากห้อง Server และดูประวัติ</p>
    </div>
</div>

<!-- การ์ดแสดงค่าเซนเซอร์ -->
<div class="stats-grid sensor-stats">

    <div class="stat-card">
        <div class="stat-head">อุณหภูมิ</div>
        <div class="stat-value" id="temperature">
            <?= number_format((float)$latest['temperature'], 1) ?>
            <small>°C</small>
        </div>
        <div class="stat-foot">เกณฑ์เป้าหมาย 21–24°C</div>
    </div>

    <div class="stat-card">
        <div class="stat-head">ความชื้น</div>
        <div class="stat-value" id="humidity">
            <?= number_format((float)$latest['humidity'], 1) ?>
            <small>%RH</small>
        </div>
        <div class="stat-foot">เกณฑ์ไม่เกิน 60% RH</div>
    </div>

    <div class="stat-card">
        <div class="stat-head">ควัน</div>
        <div class="stat-value text-stat" id="smoke">
            <?= $latest['smoke'] ? 'ตรวจพบ' : 'ไม่พบ' ?>
        </div>
        <div class="stat-foot">ค่าที่บันทึกล่าสุด</div>
    </div>

</div>

<!-- กล่องแก้ไขเซนเซอร์ -->
<?php if (can_edit('sensors')): ?>
<div class="panel">

    <div class="panel-title">
        <div>
            <h3>แก้ไขค่าข้อมูลเซนเซอร์</h3>
            <p>แก้ไขค่าให้เรียบร้อย แล้วกดปุ่มบันทึกเพื่อเก็บประวัติ</p>
        </div>
    </div>

    <div class="form-grid sensor-edit-grid">

        <div>
            <label for="edit-temperature">อุณหภูมิ (°C)</label>
            <input
                type="number"
                id="edit-temperature"
                min="-20"
                max="100"
                step="0.1"
                value="<?= htmlspecialchars((string)$latest['temperature'], ENT_QUOTES) ?>"
            >
        </div>

        <div>
            <label for="edit-humidity">ความชื้น (%RH)</label>
            <input
                type="number"
                id="edit-humidity"
                min="0"
                max="100"
                step="0.1"
                value="<?= htmlspecialchars((string)$latest['humidity'], ENT_QUOTES) ?>"
            >
        </div>

        <div>
            <label for="edit-smoke">สถานะควัน</label>
            <select id="edit-smoke">
                <option value="0" <?= $latest['smoke'] ? '' : 'selected' ?>>
                    ไม่พบควัน
                </option>
                <option value="1" <?= $latest['smoke'] ? 'selected' : '' ?>>
                    ตรวจพบควัน
                </option>
            </select>
        </div>

    </div>

    <!-- ปุ่มบันทึกมุมขวาล่าง -->
    <div style="
        display: flex;
        justify-content: flex-end;
        margin-top: 20px;
    ">
        <button
            type="button"
            class="btn primary"
            id="save-sensor-btn"
        >
            💾 บันทึกข้อมูล
        </button>
    </div>

    <div
        id="save-status"
        class="alert success"
        role="status"
        aria-live="polite"
        style="margin-top: 12px;"
    >
        กรุณาแก้ไขข้อมูลแล้วกดปุ่มบันทึก
    </div>

</div>

<?php endif; ?>

<!-- ผลการบันทึกล่าสุด -->
<div class="panel">

    <div class="panel-title">
        <div>
            <h3>ผลการบันทึกล่าสุด</h3>
            <p id="sim-time">
                <?= h($latest['created_at']) ?>
            </p>
        </div>
        <span class="status good">READY</span>
    </div>

    <div id="sim-result" class="sim-result">
        ข้อมูลเซนเซอร์ล่าสุด
    </div>

</div>

<!-- ประวัติเซนเซอร์ -->
<div class="panel">

    <div class="panel-title">
        <div>
            <h3>ประวัติข้อมูลเซนเซอร์</h3>
            <p>เลือกดูประวัติย้อนหลังตามวัน เดือน และปี</p>
        </div>
    </div>

    <!-- ตัวกรอง -->
    <form method="GET"
          style="
            display:flex;
            flex-wrap:wrap;
            gap:12px;
            align-items:end;
            margin-bottom:20px;
          ">

        <div style="flex:1; min-width:150px;">
            <label for="filter-day">เลือกวันที่</label>
            <input
                type="date"
                id="filter-day"
                name="day"
                value="<?= htmlspecialchars($filterDay, ENT_QUOTES) ?>"
                style="width:100%;"
            >
        </div>

        <button type="submit" class="btn primary">
            🔍 ค้นหา
        </button>

        <a href="sensors.php" class="btn">
            ล้างตัวกรอง
        </a>

    </form>

    <!-- ตารางประวัติ -->
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>วันที่และเวลา</th>
                    <th>อุณหภูมิ</th>
                    <th>ความชื้น</th>
                    <th>ควัน</th>
                </tr>
            </thead>

            <tbody id="sensor-history-body">

                <?php if ($history): ?>

                    <?php foreach ($history as $r): ?>
                        <tr>
                            <td><?= h($r['created_at']) ?></td>
                            <td>
                                <?= number_format((float)$r['temperature'], 1) ?> °C
                            </td>
                            <td>
                                <?= number_format((float)$r['humidity'], 1) ?> %RH
                            </td>
                            <td>
                                <?= $r['smoke'] ? 'พบ' : 'ไม่พบ' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="empty">
                            ไม่พบประวัติข้อมูลในช่วงเวลาที่เลือก
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>
    </div>

    <p style="margin-top:12px; color:#888; font-size:13px;">
        แสดงสูงสุด 500 รายการต่อการค้นหา
    </p>

</div>

<script>
    window.SERVERGUARD_API = '../api/sensor_update.php';
</script>

<?php require '../includes/footer.php'; ?>
