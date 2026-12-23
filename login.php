<?php
require __DIR__.'/config/database.php';
require __DIR__.'/includes/auth.php';
// จำกัดการเดารหัส: ผิด 5 ครั้ง พัก 15 นาที (แยกตามชื่อผู้ใช้ + IP)
$pdo->exec('CREATE TABLE IF NOT EXISTS login_attempts (k CHAR(64) PRIMARY KEY, fails INT NOT NULL, last_at DATETIME NOT NULL)');
$pdo->exec('DELETE FROM login_attempts WHERE last_at < NOW() - INTERVAL 15 MINUTE');
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $stmt=$pdo->prepare('SELECT id, username, password_hash, is_active FROM admins WHERE username=?');
    $name=trim($_POST['username']??'');
    $stmt->execute([$name]);
    $admin=$stmt->fetch();
    $k=hash('sha256',strtolower($name).'|'.($_SERVER['REMOTE_ADDR']??''));
    $q=$pdo->prepare('SELECT fails FROM login_attempts WHERE k=?'); $q->execute([$k]);
    if ((int)$q->fetchColumn() >= 5) $error='ใส่รหัสผิดหลายครั้ง กรุณารอ 15 นาทีแล้วลองใหม่';
    elseif ($admin && password_verify($_POST['password']??'', $admin['password_hash'])) {
        if (!(int)$admin['is_active']) {
            $error='บัญชีนี้ถูกปิดการใช้งาน กรุณาติดต่อผู้ดูแลระบบ';
        } else {
            $pdo->prepare('DELETE FROM login_attempts WHERE k=?')->execute([$k]);
            session_regenerate_id(true);
            $_SESSION['pwv']=sg_pwv($admin['password_hash']);
            $_SESSION['admin_id']=$admin['id'];
            $_SESSION['username']=$admin['username'];
            header('Location: '.first_allowed_url()); exit; // ไปหน้าแรกที่บัญชีนี้มีสิทธิ์เข้า
        }
    } else {
        $pdo->prepare('INSERT INTO login_attempts VALUES (?,1,NOW()) ON DUPLICATE KEY UPDATE fails=fails+1, last_at=NOW()')->execute([$k]);
        $error='ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
    }
}
?><!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>เข้าสู่ระบบ | ServerGuard</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
body.login-body{min-height:100vh;display:grid;place-items:center;overflow:hidden;position:relative;color:#fff;
  background:radial-gradient(700px 500px at 15% 10%,#a3101f88,transparent 70%),radial-gradient(800px 600px at 90% 100%,#5c071199,transparent 70%),linear-gradient(135deg,#050203,#14060a 50%,#050203)}
/* กริดเลเซอร์ที่พื้น */
.grid{position:fixed;inset:0;pointer-events:none;background-image:linear-gradient(#ff1f3530 1px,transparent 1px),linear-gradient(90deg,#ff1f3530 1px,transparent 1px);background-size:64px 64px;-webkit-mask-image:radial-gradient(ellipse at 50% 100%,#000 5%,transparent 70%);mask-image:radial-gradient(ellipse at 50% 100%,#000 5%,transparent 70%);animation:grid 6s linear infinite}
/* ลำแสงเลเซอร์หมุน */
.beam{position:fixed;width:260vmax;height:260vmax;pointer-events:none;mix-blend-mode:screen;opacity:.85}
.beam.r{top:-130vmax;right:-130vmax;background:conic-gradient(from 180deg,transparent 0 6%,#ff1f3540 6.4%,#ffd0d4 6.55%,#ff1f3540 6.7%,transparent 7.4% 22%,#ff1f3533 22.3%,#fff 22.4%,#ff1f3533 22.5%,transparent 23.1% 40%,#ff1f3530 40.3%,#ffb3ba 40.4%,#ff1f3530 40.5%,transparent 41.1%);animation:spin 24s linear infinite}
.beam.l{bottom:-130vmax;left:-130vmax;background:conic-gradient(from 0deg,transparent 0 10%,#ff1f3540 10.4%,#ffc4c9 10.55%,#ff1f3540 10.7%,transparent 11.4% 30%,#ff1f3533 30.3%,#fff 30.4%,#ff1f3533 30.5%,transparent 31.1%);animation:spin 32s linear infinite reverse}
/* เส้นสแกน */
.scan{position:fixed;left:0;right:0;top:0;height:3px;pointer-events:none;background:linear-gradient(90deg,transparent,#ff1f35 15%,#fff 50%,#ff1f35 85%,transparent);box-shadow:0 0 14px 3px #ff1f35cc,0 0 50px 12px #ff1f3566;animation:scan 6s ease-in-out infinite}
/* ประกาย */
.stars{position:fixed;inset:0;pointer-events:none;background-image:radial-gradient(#ff8a93 1px,transparent 1.6px),radial-gradient(#fff 1px,transparent 1.6px);background-size:150px 150px,230px 230px;background-position:0 0,80px 110px;animation:twinkle 5s ease-in-out infinite alternate}

/* การ์ดกระจกดำ ขอบนีออนวิ่งรอบ */
.shine{position:relative;z-index:2;padding:2px;border-radius:22px;overflow:hidden;width:min(430px,calc(100% - 28px));box-shadow:0 0 60px #ff1f3566,0 20px 60px #000c;animation:rise .8s ease both}
.shine::before{content:"";position:absolute;top:50%;left:50%;width:900px;height:900px;margin:-450px;background:conic-gradient(transparent 0 62%,#ff1f35,#fff,#ff1f35,transparent 88%);animation:spin 3.5s linear infinite}
.shine .login-card{position:relative;width:100%;margin:0;padding:38px;border-radius:20px;background:linear-gradient(160deg,#ffffff1f,#ffffff05 28%,transparent 29%),linear-gradient(145deg,#2a0b11,#0d0407 65%,#1c060b);box-shadow:inset 0 1px 0 #ffffff44}
.shine .login-card label{color:#d9b6bb}
.shine .login-card h1{color:#fff;text-shadow:0 0 20px #ff1f35aa}
.shine .login-card .red{color:#ff5866}
.shine .eyebrow,.shine .muted,.shine .hint{color:#b9969b}
.shine .login-logo{position:relative;overflow:hidden;background:linear-gradient(135deg,#ff6b76,#c0101f 50%,#4a0309);box-shadow:0 0 24px #ff1f35cc,inset 0 1px 0 #ffffff88;animation:pulse 2.4s ease-in-out infinite}
.shine .login-card input{background:#0b0406;border:1px solid #ff3d4f66;color:#fff}
.shine .login-card input::placeholder{color:#8d6a70}
.shine .login-card input:focus{border-color:#ff5a68;box-shadow:0 0 0 3px #ff1f3533,0 0 18px #ff1f3577}
.shine .btn{position:relative;overflow:hidden;border:1px solid #ff8a93;color:#fff;background:linear-gradient(180deg,#ff5a67 0,#e3172a 48%,#a8081a 52%,#d01224);box-shadow:0 0 20px #ff1f3577,inset 0 1px 0 #ffffff88;transition:filter .2s,transform .2s}
.shine .btn:hover{filter:brightness(1.15);transform:translateY(-2px)}
.shine .btn::after,.shine .login-logo::after{content:"";position:absolute;top:0;bottom:0;left:-80%;width:45%;background:linear-gradient(90deg,transparent,#ffffffaa,transparent);transform:skewX(-20deg);animation:sweep 2.8s ease-in-out infinite}
.shine .alert.danger{background:#5a0a14;color:#ffb0b7}
@keyframes grid{to{background-position:0 64px,64px 0}}
@keyframes spin{to{transform:rotate(360deg)}}
@keyframes scan{0%{top:-2%;opacity:0}8%{opacity:1}92%{opacity:1}100%{top:100%;opacity:0}}
@keyframes twinkle{from{opacity:.05}to{opacity:.4}}
@keyframes sweep{0%{left:-80%}60%,100%{left:140%}}
@keyframes pulse{50%{box-shadow:0 0 34px #ff3b4a;transform:scale(1.06)}}
@keyframes rise{from{opacity:0;transform:translateY(30px)}}
</style>
</head>
<body class="login-body">
<div class="grid"></div><div class="stars"></div><div class="beam r"></div><div class="beam l"></div><div class="scan"></div>
<div class="shine">
  <div class="login-card">
    <div class="login-logo">SG</div>
    <div class="eyebrow center">SERVER ROOM SECURITY SYSTEM</div>
    <h1 class="center">SERVER<span class="red">GUARD</span></h1>
    <p class="muted center">เข้าสู่ระบบผู้ดูแลห้อง Server</p>
    <?php if($error):?><div class="alert danger"><?=htmlspecialchars($error)?></div><?php endif;?>
    <form method="post">
      <label>ชื่อผู้ใช้</label>
      <input name="username" required autocomplete="username" placeholder="Username">
      <label>รหัสผ่าน</label>
      <input type="password" name="password" required autocomplete="current-password" placeholder="Password">
      <button class="btn primary full">เข้าสู่ระบบ</button>
    </form>
  </div>
</div>
</body>
</html>
