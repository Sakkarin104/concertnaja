# ConcertNaja

เว็บจองบัตรคอนเสิร์ตแบบเลือกที่นั่ง และร้านขายสินค้าของศิลปิน

*A concert ticketing site with zone-based seat selection, a 10-minute payment hold with automatic release, and an artist merch store. PHP + MySQL + Bootstrap 4.*

![หน้าแรก](docs/screenshots/home.jpg)

## ความสามารถหลัก

- สมัครสมาชิก / เข้าสู่ระบบ / แก้ไขโปรไฟล์และเปลี่ยนรหัสผ่าน
- ดูคอนเสิร์ต ศิลปิน และสินค้า
- เลือกที่นั่งตามโซนได้หลายที่ สีบอกสถานะว่าง / ถูกจองไว้ / ขายแล้ว
- ที่นั่งถูกจองไว้ 10 นาทีเพื่อรอชำระเงิน ถ้าไม่ชำระ ระบบคืนที่นั่งอัตโนมัติ (`auto_release.php`)
- ซื้อสินค้าศิลปิน คำนวณยอดและตัดสต็อก
- หน้าโปรไฟล์แสดงประวัติการจองพร้อมสถานะ และประวัติการสั่งซื้อ

| ผังที่นั่ง | โปรไฟล์และประวัติการจอง |
|---|---|
| ![](docs/screenshots/seat.jpg) | ![](docs/screenshots/profile.jpg) |

| ชำระเงิน | สินค้า |
|---|---|
| ![](docs/screenshots/pay.jpg) | ![](docs/screenshots/products.jpg) |

## รายละเอียดทางเทคนิค

- ตอนจองใช้ Transaction ร่วมกับ `SELECT ... FOR UPDATE` กันไม่ให้สองคนจองที่นั่งเดียวกันพร้อมกัน
- Stored Procedure `generate_seats()` สร้างผังที่นั่งของทุกคอนเสิร์ต
- ใช้ Prepared Statement (mysqli) กับคำสั่งที่รับค่าจากผู้ใช้ และเก็บรหัสผ่านด้วย `password_hash()`

## เทคโนโลยี

PHP 8 (mysqli) · MySQL / MariaDB (7 ตาราง) · Bootstrap 4 · JavaScript (Fetch API)

## วิธีติดตั้ง (XAMPP)

1. คัดลอกโฟลเดอร์ไปไว้ที่ `C:\xampp\htdocs\Concertnaja`
2. phpMyAdmin → สร้างฐานข้อมูลชื่อ `concertnaja` → Import `concertnaja.sql`
3. เปิด `http://localhost/Concertnaja/`
4. เข้าสู่ระบบด้วยบัญชีทดลอง `demo` / `demo1234` หรือสมัครสมาชิกใหม่

ค่าการเชื่อมต่อฐานข้อมูลอยู่ที่ `db_config.php`

---
ผู้พัฒนา: ศักรินทร์ น้อยอุดม
