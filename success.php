<?php
session_start();
require_once 'db_config.php';

if (!isset($_SESSION['user_id'])) {
    header("location: login.php");
    exit;
}

$booking_id_input = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];
$error_message = "";

// 🔹 ดึงข้อมูลการจองที่ชำระเงินสำเร็จ
$sql_booking = "
    SELECT b.booking_id, b.status AS booking_status, b.created_at AS booking_date,
           c.name AS concert_name, c.date_time, c.venue
    FROM booking b
    JOIN seats s ON b.seat_id = s.seat_id
    JOIN concerts c ON s.concert_id = c.concert_id
    WHERE b.booking_id = ? AND b.user_id = ? AND b.status IN ('paid', 'Sold')
    GROUP BY b.booking_id
";
$stmt_booking = mysqli_prepare($link, $sql_booking);
mysqli_stmt_bind_param($stmt_booking, "ii", $booking_id_input, $user_id);
mysqli_stmt_execute($stmt_booking);
$result_booking = mysqli_stmt_get_result($stmt_booking);

if (mysqli_num_rows($result_booking) == 0) {
    $error_message = "ไม่พบรายการจองที่ชำระเงินสำเร็จ หรือการจองนี้ไม่ใช่ของคุณ";
} else {
    $booking_main = mysqli_fetch_assoc($result_booking);

    // 🔹 ดึงข้อมูลที่นั่งทั้งหมดใน booking นี้
    $sql_seats = "
        SELECT s.zone, s.seat_number, s.price
        FROM seats s
        JOIN booking b ON s.seat_id = b.seat_id
        WHERE b.booking_id = ?
    ";
    $stmt_seats = mysqli_prepare($link, $sql_seats);
    mysqli_stmt_bind_param($stmt_seats, "i", $booking_id_input);
    mysqli_stmt_execute($stmt_seats);
    $result_seats = mysqli_stmt_get_result($stmt_seats);
    $booking_seats = [];
    $total_price = 0;

    while ($row = mysqli_fetch_assoc($result_seats)) {
        $booking_seats[] = $row;
        $total_price += $row['price'];
    }

    mysqli_stmt_close($stmt_seats);
}
mysqli_stmt_close($stmt_booking);

require_once 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger text-center mt-5">
                <h2 class="alert-heading">เกิดข้อผิดพลาด!</h2>
                <p><?php echo htmlspecialchars($error_message); ?></p>
                <p class="mt-3"><a href="profile.php" class="btn btn-danger">กลับไปหน้าโปรไฟล์</a></p>
            </div>
        <?php else: ?>
            <div class="card p-5 shadow text-center border-success mt-5">
                <h1 class="text-success mb-4">🎉 การชำระเงินสำเร็จแล้ว! 🎉</h1>
                <p class="lead">ขอบคุณสำหรับการจองบัตรคอนเสิร์ตกับ <strong>ConcertNaja</strong></p>
                <hr>
                <div class="alert alert-success text-left">
                    <h5 class="alert-heading">รายละเอียดตั๋วของคุณ:</h5>
                    <p><strong>รหัสการจอง:</strong> #<?php echo $booking_main['booking_id']; ?></p>
                    <p><strong>คอนเสิร์ต:</strong> <?php echo htmlspecialchars($booking_main['concert_name']); ?></p>
                    <p><strong>วันที่แสดง:</strong> <?php echo date('d M Y H:i', strtotime($booking_main['date_time'])); ?></p>
                    <p><strong>สถานที่:</strong> <?php echo htmlspecialchars($booking_main['venue']); ?></p>
                    <p><strong>ที่นั่ง:</strong>
                        <?php
                        $seat_list = [];
                        foreach ($booking_seats as $seat) {
                            $seat_list[] = "โซน {$seat['zone']} หมายเลข {$seat['seat_number']}";
                        }
                        echo implode(", ", $seat_list);
                        ?>
                    </p>
                    <p><strong>รวมราคา:</strong> <?php echo number_format($total_price, 2); ?> บาท</p>
                    <p><strong>สถานะ:</strong>
                        <span class="badge badge-success">
                            ชำระเงินเรียบร้อย (<?php echo htmlspecialchars($booking_main['booking_status']); ?>)
                        </span>
                    </p>
                </div>
                <p class="mt-4">
                    บัตร E-Ticket ของคุณจะถูกส่งไปยังอีเมลที่ลงทะเบียนไว้<br>
                    หรือสามารถดูตั๋วทั้งหมดได้ที่หน้าโปรไฟล์ของคุณ
                </p>
                <a href="profile.php" class="btn btn-primary btn-lg mt-3">
                    ไปที่หน้าโปรไฟล์ (ดูตั๋วทั้งหมด)
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>
<style>
    /* 🌸 พื้นหลังพาสเทลเคลื่อนไหว */
    body {
        font-family: 'Prompt', sans-serif;
        background: linear-gradient(135deg, #ffe6f0, #f3e8ff, #e2f0ff);
        background-size: 400% 400%;
        animation: bgMove 16s ease infinite;
        color: #333;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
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

    /* 💳 กล่องหลัก */
    .card {
        background: rgba(255, 255, 255, 0.92);
        border-radius: 20px;
        border: none;
        backdrop-filter: blur(6px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        animation: fadeIn 1s ease;
    }

    .card:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 28px rgba(255, 182, 193, 0.25);
    }

    /* 🎉 ข้อความสำเร็จ */
    h1.text-success {
        color: #6c63ff !important;
        font-weight: 700;
    }

    .lead {
        color: #444;
        font-size: 1.2rem;
    }

    /* 🟢 กล่องรายละเอียด */
    .alert-success {
        background: linear-gradient(135deg, #e2f7e1, #ffffff);
        border-left: 6px solid #28a745;
        border-radius: 12px;
    }

    /* 🎟 ป้ายสถานะ */
    .badge-success {
        background: linear-gradient(90deg, #34d399, #4ade80);
        color: #fff;
        font-size: 15px;
        padding: 8px 14px;
        border-radius: 12px;
    }

    /* 💖 ปุ่ม */
    .btn-primary {
        background: linear-gradient(90deg, #f78fb3, #70a1ff);
        border: none;
        border-radius: 25px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .btn-primary:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
    }

    /* 🎊 กระดาษโปรย Confetti */
    .confetti {
        position: fixed;
        top: -10px;
        width: 10px;
        height: 10px;
        background-color: var(--confetti-color);
        opacity: 0.8;
        animation: fall 3s linear infinite;
        z-index: 9999;
        border-radius: 2px;
    }

    @keyframes fall {
        0% {
            transform: translateY(0) rotate(0deg);
            opacity: 1;
        }

        100% {
            transform: translateY(100vh) rotate(720deg);
            opacity: 0;
        }
    }

    /* ✨ เอฟเฟกต์ Fade In */
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(15px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* 🦶 Footer */
    footer {
        flex-shrink: 0;
        text-align: center;
        background: linear-gradient(90deg, #ffc2d1, #d6b8ff, #a8dcff);
        color: #000;
        padding: 12px 0;
        font-weight: 500;
        font-size: 15px;
        box-shadow: 0 -2px 8px rgba(255, 182, 193, 0.3);
    }
</style>

<script>
    // 🎊 สร้างเอฟเฟกต์กระดาษโปรย (Confetti)
    document.addEventListener("DOMContentLoaded", () => {
        const colors = ["#ff6bcb", "#6c63ff", "#70a1ff", "#34d399", "#feca57", "#ff9ff3"];
        const confettiCount = 60;

        for (let i = 0; i < confettiCount; i++) {
            const confetti = document.createElement("div");
            confetti.classList.add("confetti");
            confetti.style.left = Math.random() * 100 + "vw";
            confetti.style.animationDuration = (2 + Math.random() * 3) + "s";
            confetti.style.opacity = Math.random();
            confetti.style.setProperty("--confetti-color", colors[Math.floor(Math.random() * colors.length)]);
            document.body.appendChild(confetti);

            setTimeout(() => confetti.remove(), 5000);
        }
    });
</script>
<?php require_once 'includes/footer.php'; ?>