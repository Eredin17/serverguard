<?php
// บันทึกการแจ้งเตือน (ไม่สร้างซ้ำ ถ้ารายการเดิมยังเปิดอยู่)
function add_alert(PDO $pdo, string $type, string $message): void {
    preg_match('/^.{0,255}/us', str_replace(["\r", "\n"], ' ', $message), $m);
    $message = $m[0] ?? '';
    $check = $pdo->prepare("SELECT id FROM alerts WHERE type=? AND message=? AND status='เปิด' LIMIT 1");
    $check->execute([$type, $message]);
    if (!$check->fetch()) {
        $pdo->prepare("INSERT INTO alerts(type,message,status,created_at) VALUES(?,?,'เปิด',NOW())")->execute([$type, $message]);
    }
}

// ข้อความแจ้งเตือนถังดับเพลิง (คืนค่าว่างถ้าปกติ)
function extinguisher_problem(array $r): string {
    $expired = !empty($r['expiry_date']) && $r['expiry_date'] < date('Y-m-d');
    if ($r['condition_status'] === 'พร้อมใช้งาน' && !$expired) return '';
    $note = trim((string)($r['note'] ?? ''));
    return "ถัง {$r['code']} ({$r['location']}): {$r['condition_status']}"
        . ($expired ? ' / หมดอายุแล้ว' : '') . ($note !== '' ? " - $note" : '');
}

// ตรวจผลล่าสุดของแต่ละถัง ถ้าผิดปกติและยังไม่มีการแจ้งเตือน ให้สร้าง
function sync_extinguisher_alerts(PDO $pdo): void {
    $rows = $pdo->query('SELECT * FROM extinguishers WHERE id IN (SELECT MAX(id) FROM extinguishers GROUP BY code)')->fetchAll();
    $find = $pdo->prepare("SELECT id FROM alerts WHERE type='ถังดับเพลิง' AND message=? AND (status='เปิด' OR resolved_at>=?) LIMIT 1");
    foreach ($rows as $r) {
        $message = extinguisher_problem($r);
        if ($message === '') continue;
        preg_match('/^.{0,255}/us', str_replace(["\r", "\n"], ' ', $message), $m);
        $find->execute([$m[0] ?? '', $r['checked_at']]);
        if (!$find->fetch()) add_alert($pdo, 'ถังดับเพลิง', $message);
    }
}
