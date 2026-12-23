<?php
require __DIR__.'/config/database.php'; require __DIR__.'/includes/auth.php'; require_menu('dashboard');
require_once __DIR__.'/includes/alert.php';
$pageTitle='ภาพรวมระบบ';
$latest=$pdo->query('SELECT * FROM sensor_readings ORDER BY id DESC LIMIT 1')->fetch();
if(!$latest){$latest=['temperature'=>22.5,'humidity'=>45,'smoke'=>0,'door'=>0,'created_at'=>date('Y-m-d H:i:s')];}
$inside=(int)$pdo->query("SELECT COUNT(*) FROM access_logs WHERE action='เข้า' AND exit_at IS NULL")->fetchColumn();
$doorOpen=$inside>0; // ประตูเปิดเมื่อมีคนเข้าห้องและยังไม่ลงชื่อออก
$pending=(int)$pdo->query("SELECT COUNT(*) FROM alerts WHERE status='เปิด'")->fetchColumn();
$ext=$pdo->query('SELECT * FROM extinguishers ORDER BY id DESC LIMIT 1')->fetch();
$extAll=$pdo->query('SELECT * FROM extinguishers WHERE id IN (SELECT MAX(id) FROM extinguishers GROUP BY code)')->fetchAll();
$extBad=count(array_filter($extAll,fn($r)=>extinguisher_problem($r)!==''));
$humHigh=$latest['humidity']>60;
$recent=$pdo->query('SELECT * FROM alerts ORDER BY id DESC LIMIT 5')->fetchAll();
require __DIR__.'/includes/header.php';
?>
<div class="welcome"><div><span class="pill red-pill">● บันทึกโดยเจ้าหน้าที่</span><h2>ยินดีต้อนรับสู่ศูนย์ควบคุม Server Room</h2><p>ติดตามสถานะความปลอดภัยและสภาพแวดล้อมของห้องเซิร์ฟเวอร์</p></div></div>
<div class="stats-grid">
<div class="stat-card"><div class="stat-head">อุณหภูมิห้อง <span class="stat-icon">♨</span></div><div class="stat-value" id="temperature"><?=number_format((float)$latest['temperature'],1)?> <small>°C</small></div><div class="stat-foot">เกณฑ์เป้าหมาย 21–24°C <span id="temp-status" class="status <?= ($latest['temperature']<21 || $latest['temperature']>24)?'bad':'good'?>"><?=($latest['temperature']<21 || $latest['temperature']>24)?'นอกเกณฑ์':'ปกติ'?></span></div></div>
<div class="stat-card"><div class="stat-head">ความชื้นสัมพัทธ์ <span class="stat-icon blue">◌</span></div><div class="stat-value" id="humidity"><?=number_format((float)$latest['humidity'],1)?> <small>%RH</small></div><div class="stat-foot">เกณฑ์ไม่เกิน 60% RH <span class="status <?=$humHigh?'bad':'good'?>"><?=$humHigh?'นอกเกณฑ์':'ปกติ'?></span></div></div>
<div class="stat-card"><div class="stat-head">ถังดับเพลิง <span class="stat-icon">♨</span></div><div class="stat-value text-stat"><?= !$extAll?'ยังไม่มีข้อมูล':($extBad?"ต้องตรวจสอบ $extBad ถัง":'พร้อมใช้งาน') ?></div><div class="stat-foot"><?= $ext?'ตรวจล่าสุด '.date('d/m/Y',strtotime($ext['checked_at'])):'ยังไม่มีข้อมูล'?></div></div>
<div class="stat-card"><div class="stat-head">การแจ้งเตือนที่เปิดอยู่ <span class="stat-icon">⚑</span></div><div class="stat-value"><?=$pending?> <small>รายการ</small></div><div class="stat-foot">รายการที่ยังไม่ได้ปิด <span class="status <?=$pending?'bad':'good'?>"><?=$pending?'ต้องตรวจสอบ':'ไม่มีเหตุผิดปกติ'?></span></div></div>
</div>
<div class="two-col">
<div class="panel"><div class="panel-title"><div><h3>สถานะเซนเซอร์</h3><p>ค่าที่บันทึกล่าสุด</p></div><span class="live-label"><i></i> <?=date('d/m H:i',strtotime($latest['created_at']))?></span></div>
<div class="sensor-list">
<div class="sensor-row"><span class="sensor-symbol">♨</span><div><b>Temperature Sensor</b><small>อุณหภูมิ</small></div><strong id="sensor-temp"><?=number_format((float)$latest['temperature'],1)?> °C</strong><span class="status <?= ($latest['temperature']<21 || $latest['temperature']>24)?'bad':'good'?>"><?= ($latest['temperature']<21 || $latest['temperature']>24)?'WARNING':'ปกติ'?></span></div>
<div class="sensor-row"><span class="sensor-symbol blue-bg">◌</span><div><b>Humidity Sensor</b><small>ความชื้นสัมพัทธ์</small></div><strong id="sensor-hum"><?=number_format((float)$latest['humidity'],1)?> %RH</strong><span class="status <?=$humHigh?'bad':'good'?>"><?=$humHigh?'WARNING':'ปกติ'?></span></div>
<div class="sensor-row"><span class="sensor-symbol">♨</span><div><b>Smoke Detector</b><small>ตรวจจับควัน</small></div><strong><?=$latest['smoke']?'ตรวจพบ':'ไม่พบ'?></strong><span class="status <?=$latest['smoke']?'bad':'good'?>"><?=$latest['smoke']?'ALERT':'ปกติ'?></span></div>
<div class="sensor-row"><span class="sensor-symbol">▣</span><div><b>Door Sensor</b><small>สถานะประตูห้อง</small></div><strong><?=$doorOpen?'เปิด':'ปิด'?></strong><span class="status <?=$doorOpen?'warn':'good'?>"><?=$doorOpen?'OPEN':'SECURE'?></span></div>
</div></div>
<div class="panel"><div class="panel-title"><div><h3>สถานะห้อง Server</h3><p>การควบคุมการเข้าถึง</p></div><span class="status good">● MONITORING</span></div><div class="room-visual"><div class="server-racks"><div>▥</div><div>▥</div><div>▥</div></div><div><span class="room-state">SERVER ROOM</span><h2><?=$doorOpen?'DOOR OPEN':'SECURE'?></h2><p><?=$doorOpen?'ประตูเปิด มีผู้อยู่ในห้อง '.$inside.' คน':'ประตูปิด ไม่มีผู้อยู่ในห้อง'?></p></div></div><div class="mini-metrics"><div><small>ผู้เข้าใช้งานล่าสุด</small><b><?=$inside?'มีผู้อยู่ในห้อง '.$inside.' คน':'ไม่มีผู้อยู่ในห้อง'?></b></div><div><small>เวลาที่บันทึกเซนเซอร์</small><b><?=date('H:i:s',strtotime($latest['created_at']))?></b></div></div><?php if(can_view('access_log')):?><a class="btn outline full" href="pages/access_log.php">จัดการบันทึกเข้า–ออก</a><?php endif;?></div>
</div>
<div class="panel"><div class="panel-title"><div><h3>เหตุการณ์ล่าสุด</h3><p>รายการแจ้งเตือนจากระบบ</p></div><?php if(can_view('alerts')):?><a href="pages/alerts.php" class="text-link">ดูทั้งหมด →</a><?php endif;?></div><div class="table-wrap"><table><thead><tr><th>เวลา</th><th>ประเภท</th><th>รายละเอียด</th><th>สถานะ</th></tr></thead><tbody><?php foreach($recent as $a):?><tr><td><?=date('d/m/Y H:i',strtotime($a['created_at']))?></td><td><?=h($a['type'])?></td><td><?=h($a['message'])?></td><td><span class="status <?=$a['status']==='เปิด'?'bad':'good'?>"><?=h($a['status'])?></span></td></tr><?php endforeach;?><?php if(!$recent):?><tr><td colspan="4" class="empty">ยังไม่มีเหตุการณ์</td></tr><?php endif;?></tbody></table></div></div>
<?php require __DIR__.'/includes/footer.php'; ?>
