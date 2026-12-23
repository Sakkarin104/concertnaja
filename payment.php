<?php
require_once 'db_config.php';

// 🔒 ตรวจสอบการเข้าสู่ระบบ
if (!isset($_SESSION['user_id'])) {
    header("location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$booking_id_input = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
$error_message = "";
$booking_details = [];
$total_price = 0;
$payment_method = "";

// ✅ ดึงข้อมูล booking ที่ยังไม่ชำระ
$sql_check_booking = "
    SELECT 
        b.booking_id, b.status AS booking_status, b.created_at AS booking_date,
        s.seat_id, s.price, s.zone, s.seat_number,
        c.name AS concert_name, c.date_time, c.venue
    FROM booking b
    JOIN seats s ON b.seat_id = s.seat_id
    JOIN concerts c ON s.concert_id = c.concert_id
    WHERE 
        b.booking_id = ? AND b.user_id = ? 
        AND b.status = 'pending'
";
$stmt_check = mysqli_prepare($link, $sql_check_booking);
mysqli_stmt_bind_param($stmt_check, "ii", $booking_id_input, $user_id);
mysqli_stmt_execute($stmt_check);
$result_booking = mysqli_stmt_get_result($stmt_check);

if (mysqli_num_rows($result_booking) == 0) {
    $error_message = "❌ ไม่พบรายการจองที่รอชำระเงิน หรือรายการนี้หมดอายุแล้ว";
} else {
    while ($row = mysqli_fetch_assoc($result_booking)) {
        $booking_details[] = $row;
        $total_price += $row['price'];
    }
}
mysqli_stmt_close($stmt_check);

// ✅ เมื่อกดยืนยันชำระเงิน
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirm_payment'])) {
    $payment_method = trim($_POST['payment_method'] ?? '');

    if (empty($payment_method)) {
        $error_message = "กรุณาเลือกช่องทางการชำระเงินก่อนดำเนินการต่อ";
    }

    if (empty($error_message) && !empty($booking_details)) {
        mysqli_autocommit($link, false);

        try {
            // 🔒 ตรวจสอบสถานะล่าสุดของ booking
            $sql_check2 = "
                SELECT b.status AS booking_status
                FROM booking b
                WHERE b.booking_id=? AND b.user_id=? 
                FOR UPDATE
            ";
            $stmt_check2 = mysqli_prepare($link, $sql_check2);
            mysqli_stmt_bind_param($stmt_check2, "ii", $booking_id_input, $user_id);
            mysqli_stmt_execute($stmt_check2);
            $res_check = mysqli_stmt_get_result($stmt_check2);
            $row_check = mysqli_fetch_assoc($res_check);
            mysqli_stmt_close($stmt_check2);

            if (!$row_check || $row_check['booking_status'] !== 'pending') {
                throw new Exception("รายการนี้หมดเวลา หรือถูกชำระไปแล้ว");
            }

            // ✅ A. Update booking → paid
            $sql_update_booking = "
                UPDATE booking 
                SET status='paid', updated_at=NOW() 
                WHERE booking_id=? AND user_id=?
            ";
            $stmt_update_booking = mysqli_prepare($link, $sql_update_booking);
            mysqli_stmt_bind_param($stmt_update_booking, "ii", $booking_id_input, $user_id);
            if (!mysqli_stmt_execute($stmt_update_booking)) {
                throw new Exception("ไม่สามารถอัปเดตสถานะ booking ได้");
            }
            mysqli_stmt_close($stmt_update_booking);

            // ✅ B. Update seat → sold (ทุก seat ใน booking นี้)
            foreach ($booking_details as $seat) {
                $seat_id = $seat['seat_id'];
                $sql_update_seat = "UPDATE seats SET status='sold' WHERE seat_id=?";
                $stmt_update_seat = mysqli_prepare($link, $sql_update_seat);
                mysqli_stmt_bind_param($stmt_update_seat, "i", $seat_id);
                mysqli_stmt_execute($stmt_update_seat);
                mysqli_stmt_close($stmt_update_seat);
            }

            // ✅ Commit transaction
            mysqli_commit($link);
            mysqli_autocommit($link, true);

            // ไปหน้า success
            header("Location: success.php?id=" . $booking_id_input);
            exit;
        } catch (Exception $e) {
            mysqli_rollback($link);
            mysqli_autocommit($link, true);
            $error_message = "เกิดข้อผิดพลาดในการทำรายการ: " . $e->getMessage();
        }
    }
}

require_once 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <h1 class="mb-4">💳 ดำเนินการชำระเงิน</h1>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger text-center">
                <?php echo htmlspecialchars($error_message); ?>
                <p class="mt-3"><a href="profile.php" class="btn btn-danger">กลับไปหน้าโปรไฟล์</a></p>
            </div>
        <?php elseif (!empty($booking_details)): ?>

            <div class="card p-4 shadow mb-4 border-warning">
                <h4>สรุปรายการจอง #<?php echo $booking_details[0]['booking_id']; ?> (รอการชำระเงิน)</h4>
                <hr>
                <p><strong>คอนเสิร์ต:</strong> <?php echo htmlspecialchars($booking_details[0]['concert_name']); ?></p>
                <p><strong>วันที่แสดง:</strong> <?php echo date('d M Y H:i', strtotime($booking_details[0]['date_time'])); ?> ที่ <?php echo htmlspecialchars($booking_details[0]['venue']); ?></p>
                <p><strong>ที่นั่งที่จอง:</strong><br>
                    <?php foreach ($booking_details as $seat): ?>
                        🎟️ โซน <?php echo htmlspecialchars($seat['zone']); ?> หมายเลข <?php echo htmlspecialchars($seat['seat_number']); ?><br>
                    <?php endforeach; ?>
                </p>
                <div class="alert alert-info mt-3">
                    <strong>ราคารวมทั้งหมด:</strong>
                    <span class="float-end fs-3 text-primary"><?php echo number_format($total_price, 2); ?> บาท</span>
                </div>
            </div>

            <div class="card p-4 shadow border-success">
                <h4>ขั้นตอนที่ 2: เลือกช่องทางการชำระเงิน</h4>
                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . "?booking_id=" . $booking_id_input; ?>">
                    <div class="form-group mb-3">
                        <label>ช่องทางชำระเงิน</label>
                        <select name="payment_method" class="form-control" required>
                            <option value="">-- เลือกช่องทาง --</option>
                            <option value="bank">🏦 โอนเงินผ่านธนาคาร</option>
                            <option value="credit">💳 บัตรเครดิต/เดบิต</option>
                            <option value="promptpay">📱 PromptPay</option>
                        </select>
                    </div>

                    <div class="alert alert-warning mt-3">
                        ⚠️ **หมายเหตุ:** ระบบนี้เป็นการจำลองการชำระเงิน — เมื่อกดยืนยัน สถานะจะเปลี่ยนเป็น “จ่ายแล้ว (paid)”
                    </div>

                    <button type="submit" name="confirm_payment" class="btn btn-success btn-lg w-100 mt-3">
                        ✅ ยืนยันการชำระเงิน <?php echo number_format($total_price, 2); ?> บาท
                    </button>
                </form>
            </div>

        <?php endif; ?>
    </div>
</div>
<style>
    /* 🎨 ฟอนต์หลัก */
    body {
        font-family: "Prompt", sans-serif;
        background: linear-gradient(135deg, #ffe6f0, #f3e8ff, #e2f0ff);
        background-size: 400% 400%;
        animation: bgMove 20s ease infinite;
        color: #333;
    }

    @keyframes bgMove {
        0% {
            background-position: 0% 50%;
        }

        50% {
            background-position: 100% 50%;
        }

        100% {
            background-position: 0% 50%;
        }
    }

    /* 🌈 Navbar */
    #main-navbar {
        background: linear-gradient(90deg, #ffc2d1, #d6b8ff, #a8dcff);
        background-size: 300% 300%;
        animation: navbarGradient 10s ease infinite;
        box-shadow: 0 3px 12px rgba(255, 182, 193, 0.4);
    }

    @keyframes navbarGradient {
        0% {
            background-position: 0% 50%;
        }

        50% {
            background-position: 100% 50%;
        }

        100% {
            background-position: 0% 50%;
        }
    }

    #main-navbar a.nav-link {
        color: #000 !important;
        font-weight: 600;
        transition: color 0.3s ease;
    }

    #main-navbar a.nav-link:hover {
        color: #ff7ea5 !important;
    }

    /* 🎟️ หัวข้อคอนเสิร์ต */
    h1 {
        font-weight: 700;
        color: #5c4ca8;
    }

    h2 {
        font-weight: 600;
        color: #6a5acd;
        margin-top: 40px;
    }

    /* 🪑 ปุ่มที่นั่ง */
    .btn-seat {
        width: 45px;
        height: 45px;
        border-radius: 6px;
        color: #fff;
        font-weight: 600;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        border: none;
    }

    .btn-seat:hover:not(:disabled) {
        transform: scale(1.1);
        box-shadow: 0 0 10px rgba(255, 182, 193, 0.5);
    }

    .bg-success {
        background-color: #77dd77 !important;
    }

    .bg-warning {
        background-color: #ffcc5c !important;
    }

    .bg-danger {
        background-color: #ff6f69 !important;
    }

    .bg-secondary {
        background-color: #bca7ff !important;
    }

    /* 🎫 กล่องโซนที่นั่ง */
    .seat-zone {
        background: rgba(255, 255, 255, 0.7);
        backdrop-filter: blur(6px);
        border: 2px solid #eee;
    }

    /* 💳 กล่องสรุป */
    #cart-summary {
        background: #fef9ff;
        border-radius: 15px;
        border: 1px solid #e8d9ff;
        box-shadow: 0 5px 20px rgba(255, 182, 193, 0.25);
    }

    #checkout-btn {
        background: linear-gradient(90deg, #f78fb3, #70a1ff);
        border: none;
        font-weight: 600;
        border-radius: 25px;
        transition: all 0.3s ease;
    }

    #checkout-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
    }

    /* 🩷 ป้ายสถานะ */
    .badge-success {
        background-color: #77dd77 !important;
    }

    .badge-warning {
        background-color: #ffcc5c !important;
        color: #333;
    }

    .badge-danger {
        background-color: #ff6f69 !important;
    }

    .badge-secondary {
        background-color: #bca7ff !important;
        color: #fff;
    }

    /* 🌸 เพิ่มความสมูทให้ fade-in */
    .fade-in {
        animation: fadeIn 1.2s ease;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>
<?php require_once 'includes/footer.php'; ?>