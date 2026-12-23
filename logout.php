<?php
require_once 'db_config.php';

// 2. ล้างตัวแปร Session ทั้งหมด
$_SESSION = array();
 
// 3. ทำลาย Session บน Server
session_destroy();
 
// 4. ส่งผู้ใช้กลับไปหน้าแรก
header("location: index.php");
exit;
?>