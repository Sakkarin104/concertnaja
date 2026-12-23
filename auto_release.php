<?php
require_once 'db_config.php';

// เริ่ม transaction เพื่อความปลอดภัย
mysqli_autocommit($link, false);

try {
    // เลือกการจองที่ยังรอชำระ (pending) และเกิน 10 นาที
    // ตารางชื่อ booking (ไม่มี s) และใช้คอลัมน์ created_at ตามฐานข้อมูลจริง
    $sql_pending = "
          SELECT b.booking_id, b.seat_id
          FROM booking b
          WHERE b.status = 'pending'
          AND TIMESTAMPDIFF(MINUTE, b.created_at, NOW()) > 10
    ";

    $result_pending = mysqli_query($link, $sql_pending);
    if ($result_pending && mysqli_num_rows($result_pending) > 0) {
        while ($row = mysqli_fetch_assoc($result_pending)) {
            $booking_id = (int)$row['booking_id'];
            $seat_id = (int)$row['seat_id'];

            // เปลี่ยน status ของ booking เป็น 'expired'
            $sql_update_booking = "UPDATE booking SET status='expired' WHERE booking_id=?";
            $stmt_booking = mysqli_prepare($link, $sql_update_booking);
            mysqli_stmt_bind_param($stmt_booking, "i", $booking_id);
            mysqli_stmt_execute($stmt_booking);
            mysqli_stmt_close($stmt_booking);

            // เปลี่ยนสถานะที่นั่งกลับเป็น Available
            $sql_update_seat = "UPDATE seats SET status='available' WHERE seat_id=? AND status='hold'";
            $stmt_seat = mysqli_prepare($link, $sql_update_seat);
            mysqli_stmt_bind_param($stmt_seat, "i", $seat_id);
            mysqli_stmt_execute($stmt_seat);
            mysqli_stmt_close($stmt_seat);
        }
    }

    mysqli_commit($link);
} catch (Exception $e) {
    mysqli_rollback($link);
    error_log("Auto Release Error: " . $e->getMessage());
}

// **ไม่ปิด connection ที่นี่** ให้ db_config.php หรือ footer.php จัดการเอง
mysqli_autocommit($link, true);
?>
