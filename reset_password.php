<?php
// รันได้จาก command line เท่านั้น เพื่อไม่ให้ใครรีเซ็ตรหัสผ่านผ่านเว็บ
// วิธีใช้:  php reset_password.php ชื่อผู้ใช้ รหัสผ่านใหม่
//   Docker: docker compose exec web php reset_password.php admin 'รหัสผ่านใหม่'
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Forbidden'); }
require_once __DIR__ . '/config/database.php';

$username = $argv[1] ?? '';
$newPassword = $argv[2] ?? '';
if ($username === '' || strlen($newPassword) < 8) {
    exit("วิธีใช้: php reset_password.php ชื่อผู้ใช้ รหัสผ่านใหม่(อย่างน้อย 8 ตัว)\n");
}
$stmt = $pdo->prepare('UPDATE admins SET password_hash = ?, is_active = 1 WHERE username = ?');
$stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $username]);
echo $stmt->rowCount() > 0 ? "รีเซ็ตรหัสผ่านของ $username สำเร็จ\n" : "ไม่พบผู้ใช้ $username หรือรหัสผ่านเหมือนเดิม\n";
