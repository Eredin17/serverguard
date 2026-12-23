<?php
declare(strict_types=1);
// ค่าเริ่มต้นใช้กับ XAMPP; บน Docker/เซิร์ฟเวอร์จริงให้ตั้งผ่านตัวแปรสภาพแวดล้อม (DB_HOST, DB_NAME, DB_USER, DB_PASS)
$host = getenv('DB_HOST') ?: 'localhost';
$db   = getenv('DB_NAME') ?: 'serverguard';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') !== false ? (string)getenv('DB_PASS') : '';
$charset = 'utf8mb4';
date_default_timezone_set('Asia/Bangkok');
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];
try { $pdo = new PDO($dsn, $user, $pass, $options); $pdo->exec("SET time_zone = '+07:00'"); }
catch (PDOException $e) { http_response_code(500); exit('เชื่อมต่อฐานข้อมูลไม่ได้ กรุณานำเข้า serverguard.sql และตรวจสอบ config/database.php หรือค่า DB_* ในไฟล์ .env'); }
