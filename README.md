# IDMS Dormitory

ระบบจัดการหอพัก เขียนด้วย PHP + MySQL (ไม่ใช้ framework) หน้าเว็บใช้ Bootstrap 5 กับ Chart.js

เริ่มจากโปรเจควิชาเรียน แล้วเอามาเขียนใหม่เกือบทั้งหมด ทั้งโครงสร้างฐานข้อมูล ระบบบิล และหน้าตา

## ทำอะไรได้บ้าง

ฝั่งผู้เช่า
- สมัครเข้าพัก เลือกห้องที่ว่าง รอแอดมินอนุมัติ
- ดูยอดที่ต้องจ่าย โอนเงินแล้วแนบสลิป
- ดูบิลย้อนหลัง พิมพ์ใบแจ้งหนี้/ใบเสร็จ
- แจ้งซ่อมพร้อมรูป ดูว่าช่างรับเรื่องหรือยัง
- ดูสัญญาเช่า แก้ข้อมูลส่วนตัว เปลี่ยนรหัสผ่าน

ฝั่งแอดมิน
- อนุมัติ/ปฏิเสธผู้สมัคร
- จดมิเตอร์ไฟแล้วออกบิลรายเดือน
- ตรวจสลิป อนุมัติหรือตีกลับพร้อมเหตุผล
- จัดการงานซ่อม ห้องพัก ของในห้อง
- ต่อสัญญา / บันทึกย้ายออก
- ตั้งค่าค่าไฟ ค่าน้ำ ค่าปรับ เลขบัญชี

ค่าปรับจ่ายช้าคิดเองตามจำนวนวัน (ตั้งเพดานได้) และหยุดนับตอนผู้เช่าส่งสลิปแล้ว

## ติดตั้ง

ใช้ XAMPP (PHP 8.0 ขึ้นไป)

1. clone มาไว้ที่ `htdocs/dormitory`
2. import `database/idms_dormitory.sql` ผ่าน phpMyAdmin
   หรือรัน `php database/seed.php` เพื่อสร้างฐานข้อมูลพร้อมข้อมูลตัวอย่างใหม่
3. ถ้า user/password ของ MySQL ไม่ใช่ค่า default ให้แก้ที่ `includes/config.php`
4. เปิด http://localhost/dormitory

บัญชีทดลอง
- แอดมิน `admin` / `admin123`
- ผู้เช่า `tenant` / `tenant123` (มีบิลค้างไว้ให้ลองจ่าย)
- ผู้เช่าคนอื่นใช้รหัส `password123` เช่น `somying`, `manop`

## โครงสร้าง

```
includes/bootstrap.php   ต่อ DB, session, csrf, ฟังก์ชันที่ใช้ร่วมกัน
includes/header.php      sidebar + topbar
database/                schema, seed, ไฟล์ .sql
admin_*.php              หน้าของแอดมิน
```

ตารางหลัก: `tenant` `contract` `room` `room_asset` `utility_record` `bill` `payment` `maintenance_request` `parent` `setting`

## เรื่องความปลอดภัยที่ทำไว้

- ทุก query ใช้ prepared statement
- รหัสผ่านเก็บด้วย `password_hash`
- ฟอร์ม POST ทุกอันมี CSRF token
- ไฟล์อัปโหลดเช็ค MIME จริง จำกัด 5 MB และโฟลเดอร์ `uploads` รัน PHP ไม่ได้
