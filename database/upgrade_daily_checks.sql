SET NAMES utf8mb4;
USE serverguard;
CREATE TABLE IF NOT EXISTS daily_checks (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, check_date DATE NOT NULL,
 item_key VARCHAR(60) NOT NULL, item_label VARCHAR(150) NOT NULL,
 result ENUM('ผ่าน','ไม่ผ่าน','ไม่เกี่ยวข้อง') NOT NULL,
 note VARCHAR(500) DEFAULT '', checked_by VARCHAR(150) NOT NULL DEFAULT 'Administrator',
 checked_at DATETIME NOT NULL, UNIQUE KEY uq_daily_item (check_date,item_key),
 INDEX idx_daily_date (check_date)
) ENGINE=InnoDB;
