SET NAMES utf8mb4;
-- สำหรับฐานข้อมูลเดิม (XAMPP / MariaDB) ไม่ลบข้อมูลเดิม และรันซ้ำได้ปลอดภัย
USE serverguard;
ALTER TABLE admins ADD COLUMN IF NOT EXISTS display_name VARCHAR(100) NOT NULL DEFAULT '';
ALTER TABLE admins ADD COLUMN IF NOT EXISTS role ENUM('admin','user') NOT NULL DEFAULT 'user';
ALTER TABLE admins ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1;
-- บัญชี admin เดิมเป็นผู้ดูแลระบบ
UPDATE admins SET role = 'admin' WHERE username = 'admin';
UPDATE admins SET display_name = 'Admin' WHERE username = 'admin' AND display_name = '';
CREATE TABLE IF NOT EXISTS user_permissions (
  user_id INT NOT NULL,
  menu VARCHAR(30) NOT NULL,
  can_view TINYINT(1) NOT NULL DEFAULT 0,
  can_edit TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id, menu),
  FOREIGN KEY (user_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB;
