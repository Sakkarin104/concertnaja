<?php
// db_config.php — เชื่อมต่อฐานข้อมูล + เริ่ม session

// เปิดรายงานข้อผิดพลาดขณะพัฒนา (ลบออกตอนขึ้นจริง)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// กำหนดค่าการเชื่อมต่อ
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'concertnaja');

// เชื่อมต่อฐานข้อมูล
$link = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// ตั้งค่าภาษา
mysqli_set_charset($link, 'utf8mb4');

// ตรวจสอบการเชื่อมต่อ
if ($link === false) {
    error_log("DB connect failed: " . mysqli_connect_error());
    die("ขออภัย ระบบเชื่อมต่อฐานข้อมูลไม่ได้ กรุณาลองใหม่ภายหลัง");
}

// เริ่ม session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
