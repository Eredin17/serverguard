# นำ ServerGuard ขึ้น Docker

ระบบประกอบด้วย 2 คอนเทนเนอร์: **web** (PHP 8.2 + Apache พร้อม pdo_mysql / mysqli) และ **db** (MariaDB 10.11 ซึ่งเข้ากันได้กับ MySQL ที่ใช้กับ XAMPP)

## 1) เตรียมเครื่องเซิร์ฟเวอร์
ติดตั้ง Docker Engine และ Docker Compose plugin (Windows/Mac ใช้ Docker Desktop)

## 2) เริ่มระบบ
```bash
cp .env.example .env        # แล้วแก้ DB_PASS และ DB_ROOT_PASS ให้เป็นรหัสผ่านของจริง
docker compose up -d --build
```
เปิดเว็บที่ `http://<ที่อยู่เซิร์ฟเวอร์>:8080` (เปลี่ยนพอร์ตได้ด้วย `WEB_PORT` ใน `.env`)

- ครั้งแรกระบบจะสร้างตารางและบัญชีเริ่มต้นให้เอง: **admin / password**
- **ให้เข้าสู่ระบบแล้วเปลี่ยนรหัสผ่านทันที** ที่เมนู "จัดการผู้ใช้" → แก้ไข admin
- จากนั้นสร้างบัญชีและกำหนดสิทธิ์ให้ผู้ใช้แต่ละคนที่เมนูเดียวกัน (ไม่มีหน้าสมัครสมาชิก)

## 3) คำสั่งที่ใช้บ่อย
```bash
docker compose ps                  # ดูสถานะ
docker compose logs -f web         # ดู log เว็บ
docker compose up -d --build       # อัปเดตโค้ดแล้วสร้างใหม่ (ข้อมูลไม่หาย)
docker compose down                # หยุดระบบ (ข้อมูลยังอยู่ใน volume)
docker compose exec web php reset_password.php admin 'รหัสผ่านใหม่'   # ลืมรหัสผ่าน
```

## 4) สำรองและกู้คืนข้อมูล
```bash
# สำรอง
docker compose exec db sh -c 'mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" --databases serverguard' > backup.sql
# กู้คืน
docker compose exec -T db sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD"' < backup.sql
```
ข้อมูลฐานข้อมูลเก็บใน Docker volume ชื่อ `db_data` การรัน `docker compose down -v` จะ **ลบข้อมูลทั้งหมด** อย่าใช้ถ้าไม่ต้องการ

## 5) ย้ายไปเซิร์ฟเวอร์จริง
1. คัดลอกโฟลเดอร์โปรเจกต์ทั้งหมด (หรือ git clone) ไปบนเซิร์ฟเวอร์ แล้วสร้างไฟล์ `.env` ใหม่บนเครื่องนั้น
2. ถ้าต้องการย้ายข้อมูลจากเครื่องเดิม ให้สำรองด้วยข้อ 4 แล้วกู้คืนบนเครื่องใหม่
3. เซิร์ฟเวอร์ที่ใช้ Docker อยู่แล้วแต่ไม่ต้องการเปิดพอร์ต 8080 ให้ตั้ง `WEB_PORT=80` หรือวางหลัง reverse proxy

## 6) ข้อควรทำก่อนใช้งานจริง
- เปิดผ่าน **HTTPS** (วางหลัง Nginx / Caddy / Traefik หรือ load balancer ขององค์กร) เพราะหน้าล็อกอินส่งรหัสผ่าน
- เปลี่ยนรหัสผ่าน admin และรหัสผ่านฐานข้อมูลใน `.env`; ไฟล์ `.env` ห้ามนำขึ้น git
- ไม่ต้องเปิดพอร์ตฐานข้อมูลออกภายนอก (ใน compose ไม่ได้เปิดไว้)
- ตั้งสำรองฐานข้อมูลเป็นรอบ (cron + คำสั่งข้อ 4)
