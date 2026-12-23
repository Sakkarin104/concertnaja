<?php
session_start();
require_once 'db_config.php';
require_once 'auto_release.php'; // ปล่อยที่นั่งหมดเวลาอัตโนมัติ

// แสดง error ตอน debug
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

// 🔒 ตรวจสอบการเข้าสู่ระบบ
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "กรุณาเข้าสู่ระบบก่อนดำเนินการจอง"]);
    exit;
}

// ตรวจสอบ method
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Method ไม่ถูกต้อง"]);
    exit;
}

// รับข้อมูลจาก frontend
$data = json_decode(file_get_contents("php://input"), true);
$seat_id_array = $data['seat_ids'] ?? [];

if (empty($seat_id_array)) {
    echo json_encode(["success" => false, "message" => "ไม่พบที่นั่งที่ถูกเลือก"]);
    exit;
}

$user_id = $_SESSION['user_id'];
$response = ["success" => false, "message" => "", "booking_ids" => []];
$transaction_successful = true;
$seats_failed = [];

mysqli_autocommit($link, false);

try {
    foreach ($seat_id_array as $seat_id) {
        $seat_id = (int)$seat_id;

        // 🔒 ตรวจสอบสถานะที่นั่ง
        $sql_check = "SELECT concert_id, price, status FROM seats WHERE seat_id = ? FOR UPDATE";
        $stmt_check = mysqli_prepare($link, $sql_check);
        mysqli_stmt_bind_param($stmt_check, "i", $seat_id);
        mysqli_stmt_execute($stmt_check);
        $result_check = mysqli_stmt_get_result($stmt_check);
        $seat_row = mysqli_fetch_assoc($result_check);
        mysqli_stmt_close($stmt_check);

        if (!$seat_row || strtolower($seat_row['status']) !== 'available') {
            $transaction_successful = false;
            $seats_failed[] = $seat_id;
            break;
        }

        $concert_id = $seat_row['concert_id'];
        $total_price = $seat_row['price'];

        // 🟡 อัปเดตสถานะที่นั่งเป็น hold
        $sql_hold = "UPDATE seats SET status = 'hold' WHERE seat_id = ?";
        $stmt_hold = mysqli_prepare($link, $sql_hold);
        mysqli_stmt_bind_param($stmt_hold, "i", $seat_id);
        mysqli_stmt_execute($stmt_hold);
        mysqli_stmt_close($stmt_hold);

        // 🎫 สร้าง booking code
        $booking_code = strtoupper(uniqid("BKG"));

        // 🧾 เพิ่มข้อมูลการจอง (pending = รอชำระเงิน)
        $sql_insert = "
            INSERT INTO booking (user_id, concert_id, seat_id, booking_code, total_price, status, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, 'pending', NOW(), NOW())
        ";
        $stmt_insert = mysqli_prepare($link, $sql_insert);
        mysqli_stmt_bind_param($stmt_insert, "iiisd", $user_id, $concert_id, $seat_id, $booking_code, $total_price);

        if (!mysqli_stmt_execute($stmt_insert)) {
            throw new Exception("Error inserting booking: " . mysqli_error($link));
        }

        $new_booking_id = mysqli_insert_id($link);
        $response['booking_ids'][] = $new_booking_id;

        mysqli_stmt_close($stmt_insert);
    }

    if ($transaction_successful) {
        mysqli_commit($link);
        $response['success'] = true;
        $response['message'] = "จองที่นั่งสำเร็จแล้ว (รอชำระเงินภายใน 10 นาที)";
    } else {
        mysqli_rollback($link);
        $response['message'] = "❌ ไม่สามารถจองได้: บางที่นั่งถูกจองไปก่อนแล้ว";
    }

} catch (Exception $e) {
    mysqli_rollback($link);
    $response['message'] = "เกิดข้อผิดพลาด: " . $e->getMessage();
}

mysqli_autocommit($link, true);
mysqli_close($link);

echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;
?>
