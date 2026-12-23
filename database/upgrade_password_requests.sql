SET NAMES utf8mb4;
-- ตารางคำขอเปลี่ยนรหัสผ่าน (ผู้ใช้ส่งคำขอ -> ผู้ดูแลระบบอนุมัติ)
-- ไม่ลบข้อมูลเดิม รันซ้ำได้ปลอดภัย
-- หมายเหตุ: เว็บสร้างตารางนี้ให้เองอัตโนมัติเมื่อมีการเปิดหน้าที่เกี่ยวข้อง ไฟล์นี้ใช้เมื่อสร้างไม่ได้หรืออยากสร้างเอง
USE serverguard;
CREATE TABLE IF NOT EXISTS password_requests (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
