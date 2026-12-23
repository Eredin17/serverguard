<?php
require __DIR__.'/includes/auth.php';
if (!empty($_SESSION['admin_id'])) { header('Location: dashboard.php'); exit; }
$features = [
    ['♨', 'อุณหภูมิและความชื้น', 'บันทึกและติดตามตามเกณฑ์ 21–24°C ความชื้นไม่เกิน 60% RH'],
    ['✓', 'ตรวจสอบประจำวัน', 'ประตูนิรภัย กล้องวงจรปิด และถังดับเพลิง'],
    ['⇄', 'บันทึกเข้า–ออกห้อง', 'ลงเวลาเข้าและออกของเจ้าหน้าที่และช่างภายนอก'],
    ['⚑', 'แจ้งเตือนและรายงาน', 'รวมรายการผิดปกติ และดูข้อมูลย้อนหลังรายวัน'],
];
?><!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>ServerGuard | ระบบบันทึกห้อง Server</title>
<link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;600&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{min-height:100vh;display:flex;flex-direction:column;font-family:Kanit,Tahoma,sans-serif;color:#fff;
  background:radial-gradient(700px 500px at 15% 0,#a3101f77,transparent 70%),radial-gradient(800px 600px at 90% 100%,#5c071199,transparent 70%),#0a0406}
header,main,footer{width:min(1080px,calc(100% - 40px));margin:0 auto}
header{display:flex;justify-content:space-between;align-items:center;padding:22px 0}
.brand{font-weight:600;font-size:20px}
.red{color:#ff5866}
.btn{display:inline-block;text-decoration:none;color:#fff;border:1px solid #ff8a93;border-radius:10px;padding:9px 22px;
  background:linear-gradient(180deg,#e3172a,#a8081a);box-shadow:0 0 20px #ff1f3566}
.btn:hover{filter:brightness(1.15)}
.btn:focus-visible{outline:3px solid #fff;outline-offset:2px}
.btn.big{font-size:18px;padding:13px 40px}
main{flex:1;display:flex;flex-direction:column;justify-content:center;padding:40px 0}
h1{font-size:clamp(34px,6vw,64px);font-weight:600;line-height:1.25}
.lead{color:#d9b6bb;font-weight:300;font-size:18px;margin:14px 0 28px;max-width:720px}
.features{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px;margin-top:52px}
.features div{background:#1c090dcc;border:1px solid #ff3d4f44;border-radius:14px;padding:20px}
.features b{display:block;font-weight:600;margin:8px 0 4px}
.features p{color:#b9969b;font-weight:300;font-size:14px}
.features span{font-size:24px;color:#ff5866}
footer{color:#8d6a70;font-size:13px;padding:18px 0}
header{justify-content:center}
main,footer{text-align:center}
.lead{margin-left:auto;margin-right:auto}
.logo{width:104px;height:104px;margin:0 auto 24px;border-radius:26px;display:grid;place-items:center;font-size:42px;font-weight:600;border:1px solid #ff8a93;background:linear-gradient(135deg,#ff6b76,#c0101f 50%,#4a0309);box-shadow:0 0 40px #ff1f35aa,inset 0 1px 0 #ffffff88}
</style>
</head>
<body>
<header>
  <div class="brand">SERVER<span class="red">GUARD</span></div>
</header>
<main>
  <div class="logo" aria-hidden="true">SG</div>
  <h1>ระบบบันทึกและตรวจสอบ<br>ห้อง Server</h1>
  <p class="lead">ระบบรักษาความปลอดภัยห้อง Server ตรวจเช็คและป้องกันความเสี่ยง<br>เพื่อความมั่นคงและเสถียรภาพของระบบอย่างสูงสุด</p>
  <div><a class="btn big" href="login.php">เริ่มต้นใช้งาน</a></div>
  <section class="features">
<?php foreach ($features as [$icon, $title, $text]): ?>
    <div><span><?= $icon ?></span><b><?= $title ?></b><p><?= $text ?></p></div>
<?php endforeach; ?>
  </section>
</main>
<footer>© 2026 ServerGuard. All rights reserved.</footer>
</body>
</html>