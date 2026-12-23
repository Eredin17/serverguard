<?php
// คำขอเปลี่ยนรหัสผ่านของผู้ใช้ทั่วไป: ผู้ใช้ส่งคำขอ -> ผู้ดูแลระบบอนุมัติหรือปฏิเสธ
// รหัสใหม่เก็บเป็นแฮชเท่านั้น (ไม่เก็บรหัสจริง) และจะมีผลเมื่อผู้ดูแลระบบอนุมัติแล้ว

// สร้างตารางให้เองถ้ายังไม่มี (ไม่ต้อง Import SQL เพิ่ม) ทำครั้งเดียวต่อเซสชัน
function pwreq_ensure(PDO $pdo): void {
    if (!empty($_SESSION['pwreq_ready'])) return;
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS password_requests (
            id INT NOT NULL AUTO_INCREMENT,
            user_id INT NOT NULL,
            new_hash VARCHAR(255) NOT NULL,
            status ENUM('รออนุมัติ','อนุมัติแล้ว','ปฏิเสธ','ยกเลิก') NOT NULL DEFAULT 'รออนุมัติ',
            requested_at DATETIME NOT NULL,
            decided_at DATETIME DEFAULT NULL,
            decided_by INT DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_pwreq_status (status),
            KEY idx_pwreq_user (user_id),
            CONSTRAINT fk_pwreq_user FOREIGN KEY (user_id) REFERENCES admins (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $_SESSION['pwreq_ready'] = true;
    } catch (Throwable $e) {
        // สร้างไม่ได้ (เช่น ไม่มีสิทธิ์) ให้ Import database/upgrade_password_requests.sql แทน
    }
}

// คอลัมน์ is_hidden ใช้ซ่อนประวัติที่ผู้ดูแลกดปิดแล้ว (ไม่ลบข้อมูลจริง)
function pwreq_ensure_hidden(PDO $pdo): void {
    try {
        $pdo->exec('ALTER TABLE password_requests ADD COLUMN IF NOT EXISTS is_hidden TINYINT(1) NOT NULL DEFAULT 0');
    } catch (Throwable $e) {
        // ไม่มีสิทธิ์ ALTER ให้รันคำสั่งนี้ใน phpMyAdmin แทน
    }
}

function pwreq_clear_history(PDO $pdo): void {
    $pdo->exec("UPDATE password_requests SET is_hidden = 1 WHERE status <> 'รออนุมัติ'");
}

function pwreq_pending_count(PDO $pdo): int {
    try {
        return (int)$pdo->query("SELECT COUNT(*) FROM password_requests WHERE status = 'รออนุมัติ'")->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

function pwreq_pending_list(PDO $pdo): array {
    try {
        return $pdo->query("SELECT r.id, r.requested_at, a.username, a.display_name
            FROM password_requests r JOIN admins a ON a.id = r.user_id
            WHERE r.status = 'รออนุมัติ' ORDER BY r.id")->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function pwreq_history(PDO $pdo, int $limit = 5): array {
    try {
        $limit = max(1, $limit);
        return $pdo->query("SELECT r.status, r.requested_at, r.decided_at, a.username, a.display_name
            FROM password_requests r JOIN admins a ON a.id = r.user_id
            WHERE r.status <> 'รออนุมัติ' AND r.is_hidden = 0 ORDER BY r.id DESC LIMIT $limit")->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

// คำขอล่าสุดของผู้ใช้คนหนึ่ง (null ถ้ายังไม่เคยขอ)
function pwreq_latest(PDO $pdo, int $userId): ?array {
    try {
        $q = $pdo->prepare('SELECT status, requested_at, decided_at FROM password_requests WHERE user_id = ? ORDER BY id DESC LIMIT 1');
        $q->execute([$userId]);
        $row = $q->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

// วันที่-เวลาแบบไทย: 22/12/2569 10:45 น.
function pwreq_thai_dt(?string $dt): string {
    $t = $dt ? strtotime($dt) : false;
    if (!$t) return '-';
    return date('d/m/', $t) . ((int)date('Y', $t) + 543) . date(' H:i', $t) . ' น.';
}
