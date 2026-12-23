<?php
require_once 'db_config.php';
require_once 'auto_release.php';

// ✅ แก้ session_start() ให้ไม่ซ้ำ
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_logged_in = isset($_SESSION['user_id']);
$user_id = $is_logged_in ? $_SESSION['user_id'] : 0;

// ตรวจสอบพารามิเตอร์ concert_id
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("location: concerts.php");
    exit;
}

$concert_id = (int)$_GET['id'];
$concert_data = [];
$seat_groups = [];

// 🎵 ดึงข้อมูลคอนเสิร์ต
$sql_concert = "
    SELECT concert_id, name, description, venue, date_time, poster_url 
    FROM concerts 
    WHERE concert_id = ?
";
$stmt_concert = mysqli_prepare($link, $sql_concert);
mysqli_stmt_bind_param($stmt_concert, "i", $concert_id);
mysqli_stmt_execute($stmt_concert);
$result_concert = mysqli_stmt_get_result($stmt_concert);

if (mysqli_num_rows($result_concert) == 0) {
    header("location: concerts.php");
    exit;
}
$concert_data = mysqli_fetch_assoc($result_concert);
mysqli_stmt_close($stmt_concert);

// 🎫 ดึงข้อมูลที่นั่ง
$sql_seats = "
    SELECT seat_id, zone, seat_number, price, status
    FROM seats
    WHERE concert_id = ?
    ORDER BY zone, seat_number
";
$stmt_seats = mysqli_prepare($link, $sql_seats);
mysqli_stmt_bind_param($stmt_seats, "i", $concert_id);
mysqli_stmt_execute($stmt_seats);
$result_seats = mysqli_stmt_get_result($stmt_seats);

while ($seat = mysqli_fetch_assoc($result_seats)) {
    $seat_groups[$seat['zone']][] = $seat;
}
mysqli_stmt_close($stmt_seats);

require_once 'includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="d-flex align-items-center mb-4">
            <img src="<?php echo htmlspecialchars($concert_data['poster_url'] ?? 'images/default.jpg'); ?>"
                class="img-fluid mr-4"
                style="width: 120px; height: 120px; object-fit: cover;"
                alt="Poster">
            <div>
                <h1><?php echo htmlspecialchars($concert_data['name']); ?></h1>
                <p class="lead">
                    <strong>วัน-เวลา:</strong>
                    <?php echo date('d M Y H:i', strtotime($concert_data['date_time'])); ?> |
                    <strong>สถานที่:</strong>
                    <?php echo htmlspecialchars($concert_data['venue']); ?>
                </p>
            </div>
        </div>
        <p><?php echo nl2br(htmlspecialchars($concert_data['description'])); ?></p>
        <hr>
    </div>
</div>

<h2>แผนผังที่นั่งและโซนบัตร</h2>

<?php if (!$is_logged_in): ?>
    <div class="alert alert-warning text-center">
        กรุณา <a href="login.php">เข้าสู่ระบบ</a> ก่อนจึงจะสามารถจองบัตรได้!
    </div>
<?php endif; ?>

<div class="mb-4">
    <span class="badge badge-success">ว่าง (Available)</span>
    <span class="badge badge-warning">จองชั่วคราว (Hold)</span>
    <span class="badge badge-danger">ขายแล้ว (Sold)</span>
    <span class="badge badge-secondary">คุณกำลังเลือก</span>
</div>

<div id="seat-map-container" class="card p-4">
    <?php if (empty($seat_groups)): ?>
        <div class="alert alert-info text-center">ขออภัย ยังไม่มีข้อมูลที่นั่งสำหรับคอนเสิร์ตนี้</div>
    <?php else: ?>
        <?php foreach ($seat_groups as $zone => $seats): ?>
            <h4>โซน: <?php echo htmlspecialchars($zone); ?>
                <span class="badge badge-info ml-2"><?php echo number_format($seats[0]['price'], 2); ?> บาท</span>
            </h4>
            <div class="d-flex flex-wrap mb-4 border p-3 rounded seat-zone">
                <?php foreach ($seats as $seat): ?>
                    <?php
                    $status_class = match (strtolower($seat['status'])) {
                        'available' => 'bg-success',
                        'hold' => 'bg-warning',
                        'sold' => 'bg-danger',
                        default => 'bg-secondary'
                    };
                    ?>
                    <button
                        class="btn btn-sm btn-seat m-1 <?php echo $status_class; ?>"
                        data-seat-id="<?php echo $seat['seat_id']; ?>"
                        data-status="<?php echo $seat['status']; ?>"
                        data-price="<?php echo $seat['price']; ?>"
                        data-zone="<?php echo htmlspecialchars($zone); ?>"
                        data-seat-num="<?php echo htmlspecialchars($seat['seat_number']); ?>"
                        title="ที่นั่ง: <?php echo htmlspecialchars($seat['seat_number']); ?> (<?php echo $seat['status']; ?>)"
                        <?php echo (strtolower($seat['status']) !== 'available' || !$is_logged_in) ? 'disabled' : ''; ?>>
                        <?php echo htmlspecialchars($seat['seat_number']); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<hr>

<div class="card p-4 mt-4 bg-light" id="cart-summary">
    <h4>สรุปรายการจอง</h4>
    <div id="selected-seats">ยังไม่มีที่นั่งที่ถูกเลือก</div>
    <p class="mt-2"><strong>รวมราคาทั้งหมด:</strong> <span id="total-price">0.00</span> บาท</p>
    <button id="checkout-btn" class="btn btn-lg btn-primary" disabled>ดำเนินการจองและชำระเงิน</button>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const seatButtons = document.querySelectorAll('.btn-seat');
        const selectedSeatsDiv = document.getElementById('selected-seats');
        const totalPriceSpan = document.getElementById('total-price');
        const checkoutBtn = document.getElementById('checkout-btn');
        let selectedSeats = {};

        // ✅ เลือก / ยกเลิกเลือกที่นั่ง
        seatButtons.forEach(button => {
            button.addEventListener('click', function() {
                const seatId = this.dataset.seatId;
                const status = this.dataset.status;
                const price = parseFloat(this.dataset.price);
                if (status.toLowerCase() !== 'available') return;

                if (selectedSeats[seatId]) {
                    delete selectedSeats[seatId];
                    this.classList.remove('bg-secondary');
                    this.classList.add('bg-success');
                } else {
                    selectedSeats[seatId] = {
                        price: price
                    };
                    this.classList.remove('bg-success');
                    this.classList.add('bg-secondary');
                }
                updateCartSummary();
            });
        });

        // ✅ อัปเดตรวมราคา
        function updateCartSummary() {
            let total = 0;
            let html = '';
            const seatIds = Object.keys(selectedSeats);

            if (seatIds.length === 0) {
                html = 'ยังไม่มีที่นั่งที่ถูกเลือก';
                checkoutBtn.disabled = true;
            } else {
                checkoutBtn.disabled = false;
                html = seatIds.map(id => {
                    const button = document.querySelector(`.btn-seat[data-seat-id="${id}"]`);
                    const seat = selectedSeats[id];
                    const zone = button.dataset.zone;
                    const seatNum = button.dataset.seatNum;
                    total += seat.price;
                    return `<div class="d-flex justify-content-between">
                            <span>${zone} - ${seatNum}</span>
                            <span>${seat.price.toFixed(2)} บาท</span>
                        </div>`;
                }).join('');
            }

            selectedSeatsDiv.innerHTML = html;
            totalPriceSpan.textContent = total.toFixed(2);
        }

        // ✅ ชำระเงิน
        checkoutBtn.addEventListener('click', function() {
            const seatIds = Object.keys(selectedSeats);
            if (seatIds.length === 0) return;

            checkoutBtn.disabled = true;
            checkoutBtn.textContent = 'กำลังดำเนินการจอง...';

            fetch('process_booking.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        seat_ids: seatIds
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        seatIds.forEach(id => {
                            const btn = document.querySelector(`.btn-seat[data-seat-id="${id}"]`);
                            if (btn) {
                                btn.classList.remove('bg-secondary', 'bg-success');
                                btn.classList.add('bg-warning');
                                btn.dataset.status = 'Hold';
                                btn.disabled = true;
                            }
                        });
                        window.location.href = 'payment.php?booking_id=' + data.booking_ids[0];
                    } else {
                        alert(data.message);
                    }
                })
                .catch(() => alert('เกิดข้อผิดพลาดในการเชื่อมต่อเครือข่าย'))
                .finally(() => {
                    checkoutBtn.disabled = false;
                    checkoutBtn.textContent = 'ดำเนินการจองและชำระเงิน';
                });
        });
    });
</script>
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