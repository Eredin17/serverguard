SET NAMES utf8mb4;
-- สำหรับฐานข้อมูลเดิม (XAMPP / MariaDB) ไม่ลบข้อมูล
USE serverguard;
ALTER TABLE access_logs ADD COLUMN IF NOT EXISTS exit_at DATETIME NULL;
-- รายการ 'ออก' เดิม: เวลาออก = เวลาที่บันทึก
UPDATE access_logs SET exit_at = logged_at WHERE action = 'ออก' AND exit_at IS NULL;
-- จับคู่รายการ 'เข้า' เดิมกับการ 'ออก' ครั้งถัดไปของคนเดียวกัน
UPDATE access_logs i
JOIN (
  SELECT a.id, MIN(b.logged_at) AS out_at
  FROM access_logs a
  JOIN access_logs b ON b.person_name = a.person_name AND b.action = 'ออก' AND b.id > a.id
  WHERE a.action = 'เข้า' AND a.exit_at IS NULL
  GROUP BY a.id
) m ON m.id = i.id
SET i.exit_at = m.out_at;
