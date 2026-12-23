
<?php

require '../config/database.php';
require '../includes/auth.php';
require '../includes/alert.php';

require_login();

header('Content-Type: application/json; charset=utf-8');

if (!can_edit('sensors')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'คุณไม่มีสิทธิ์บันทึกข้อมูลเซนเซอร์']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'ok' => false,
        'message' => 'Method not allowed'
    ]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];

// รับเฉพาะ JSON (ฟอร์มจากเว็บอื่นส่งชนิดนี้ไม่ได้)
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
    http_response_code(415);
    echo json_encode(['ok' => false, 'message' => 'Unsupported content type']);
    exit;
}

if (
        !isset($input['temperature'], $input['humidity'], $input['smoke']) ||
        !is_numeric($input['temperature']) ||
        !is_numeric($input['humidity']) ||
        !in_array((string)$input['smoke'], ['0', '1'], true)
    ) {
        http_response_code(422);
        echo json_encode([
            'ok' => false,
            'message' => 'กรุณากรอกข้อมูลเซนเซอร์ให้ครบถ้วน'
        ]);
        exit;
    }

    $temperature = round((float)$input['temperature'], 1);
    $humidity = round((float)$input['humidity'], 1);
    $smoke = (int)$input['smoke'];

    if (
        $temperature < -20 ||
        $temperature > 100 ||
        $humidity < 0 ||
        $humidity > 100
    ) {
        http_response_code(422);
        echo json_encode([
            'ok' => false,
            'message' => 'ค่าอุณหภูมิหรือความชื้นอยู่นอกช่วงที่กำหนด'
        ]);
        exit;
    }

// สถานะประตูอิงจากคนที่เข้าห้องแล้วยังไม่ลงชื่อออก
$door = ((int)$pdo->query(
    "SELECT COUNT(*) FROM access_logs WHERE action='เข้า' AND exit_at IS NULL"
)->fetchColumn() > 0) ? 1 : 0;

try {

    $pdo->beginTransaction();

    $s = $pdo->prepare(
        'INSERT INTO sensor_readings
        (temperature, humidity, smoke, water_leak, door, created_at)
        VALUES (?, ?, ?, 0, ?, NOW())'
    );

    $s->execute([
        $temperature,
        $humidity,
        $smoke,
        $door
    ]);

    $pdo->prepare(
        'UPDATE sensor_state SET door=? WHERE id=1'
    )->execute([$door]);

    $alerts = [];

    if ($temperature < 21 || $temperature > 24) {
        $alerts[] = [
            'อุณหภูมิ',
            'อุณหภูมิอยู่นอกช่วงเป้าหมาย 21–24°C (' .
            $temperature . '°C)'
        ];
    }

    if ($humidity > 60) {
        $alerts[] = [
            'ความชื้น',
            'ความชื้นสูงเกินเกณฑ์ 60% RH (' .
            $humidity . '% RH)'
        ];
    }

    if ($smoke) {
        $alerts[] = [
            'ควัน',
            'ตรวจพบควัน'
        ];
    }

    foreach ($alerts as [$type, $message]) {
    add_alert($pdo, $type, $message);
}

    $pdo->commit();
    if ($alerts) {
    $_SESSION['flash_alert'] = 'บันทึกแล้ว: พบค่าเซนเซอร์ผิดปกติ ' . count($alerts) . ' รายการ';
}

    $time = date('Y-m-d H:i:s');

    echo json_encode([
        'ok' => true,
        'temperature' => $temperature,
        'humidity' => $humidity,
        'smoke' => $smoke,
        'door' => $door,
        'time' => $time,
        'alerts' => count($alerts)
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(500);

    echo json_encode([
        'ok' => false,
        'message' => 'บันทึกข้อมูลไม่สำเร็จ'
    ]);
}
