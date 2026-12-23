<?php
require_once 'db_config.php';
require_once 'includes/header.php';

// ตรวจสอบการเข้าสู่ระบบ
if (!isset($_SESSION['user_id'])) {
    header("location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// ดึงข้อมูลผู้ใช้
$sql_user = "SELECT email FROM users WHERE user_id = ?";
$stmt_user = mysqli_prepare($link, $sql_user);
mysqli_stmt_bind_param($stmt_user, "i", $user_id);
mysqli_stmt_execute($stmt_user);
mysqli_stmt_bind_result($stmt_user, $email);
mysqli_stmt_fetch($stmt_user);
mysqli_stmt_close($stmt_user);
?>

<style>
/* ======= พื้นฐาน Layout ======= */
body {
    background: #f5f7ff;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
    font-family: 'Prompt', sans-serif;
}
.container {
    flex: 1;
    max-width: 1100px;
    margin: 50px auto;
    padding: 0 20px;
}
h1 {
    font-weight: 700;
    color: #222;
}

/* ======= การ์ดโปรไฟล์ ======= */
.profile-card {
    background: white;
    border-radius: 14px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    padding: 20px 25px;
    margin-bottom: 30px;
}

/* ======= แท็บ ======= */
.tabs {
    display: flex;
    border-bottom: 2px solid #ddd;
    margin-bottom: 20px;
}
.tab {
    padding: 12px 25px;
    cursor: pointer;
    font-weight: 600;
    color: #555;
    transition: 0.3s;
}
.tab.active {
    color: #3b2fc9;
    border-bottom: 3px solid #3b2fc9;
}
.tab:hover {
    color: #3b2fc9;
}
.tab-content {
    display: none;
}
.tab-content.active {
    display: block;
}

/* ======= กล่องรายการ ======= */
.list-card {
    background: #fff;
    border: 1.5px solid #dcdcdc;
    border-radius: 14px;
    padding: 18px 25px;
    margin-bottom: 20px;
    transition: 0.25s;
}
.list-card:hover {
    border-color: #a288f0;
    box-shadow: 0 3px 10px rgba(0,0,0,0.08);
}
.badge {
    padding: 6px 10px;
    border-radius: 8px;
    font-size: 0.85rem;
}
.bg-success { background: #28a745; color: white; }
.bg-warning { background: #ffc107; color: #222; }
.bg-danger  { background: #dc3545; color: white; }
.bg-secondary { background: #6c757d; color: white; }

/* ======= ปุ่ม ======= */
.btn {
    border-radius: 8px;
    padding: 6px 14px;
    font-size: 0.9rem;
}
footer {
    margin-top: auto;
    background: linear-gradient(to right, #f7b5d1, #b6c9ff);
    text-align: center;
    padding: 15px 0;
    font-size: 0.9rem;
}
</style>

<div class="container">
    <h1 class="mb-4">โปรไฟล์ของฉัน</h1>

    <!-- 🧍 ข้อมูลผู้ใช้ -->
    <div class="profile-card">
        <h4>ข้อมูลบัญชี</h4>
        <p><strong>ชื่อผู้ใช้:</strong> <?php echo htmlspecialchars($username); ?></p>
        <p><strong>อีเมล:</strong> <?php echo htmlspecialchars($email); ?></p>
        <a href="edit_profile.php" class="btn btn-outline-primary btn-sm">แก้ไขโปรไฟล์</a>
    </div>

    <!-- 🧭 แท็บสลับเนื้อหา -->
    <div class="tabs">
        <div class="tab active" data-tab="concerts">🎟 ประวัติการจองคอนเสิร์ต</div>
        <div class="tab" data-tab="products">🛍 ประวัติการสั่งซื้อสินค้า</div>
    </div>

    <!-- 🎟 ประวัติการจองคอนเสิร์ต -->
    <div id="concerts" class="tab-content active">
        <?php
        $sql_bookings = "
            SELECT 
                b.booking_id, b.created_at AS booking_date, b.status AS booking_status,
                c.name AS concert_name, c.venue, c.date_time,
                s.zone AS zone_name, s.seat_number, s.price
            FROM booking b
            JOIN seats s ON b.seat_id = s.seat_id
            JOIN concerts c ON s.concert_id = c.concert_id
            WHERE b.user_id = ?
            ORDER BY c.date_time DESC
        ";
        $stmt = mysqli_prepare($link, $sql_bookings);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0):
            while ($row = mysqli_fetch_assoc($result)):
                $status = strtolower($row['booking_status']);
                switch ($status) {
                    case 'paid':
                        $badge = 'bg-success';
                        $btn = '<a href="success.php?id='.$row['booking_id'].'" class="btn btn-success btn-sm">🎫 ดู E-Ticket</a>';
                        break;
                    case 'pending':
                        $badge = 'bg-warning';
                        $btn = '<a href="payment.php?booking_id='.$row['booking_id'].'" class="btn btn-warning btn-sm">💳 ชำระเงิน</a>';
                        break;
                    case 'expired':
                        $badge = 'bg-danger';
                        $btn = '<span class="text-muted">⏰ หมดเวลาชำระเงิน</span>';
                        break;
                    default:
                        $badge = 'bg-secondary';
                        $btn = '<span class="text-muted">ไม่มีข้อมูล</span>';
                }
        ?>
        <div class="list-card d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h5><?php echo htmlspecialchars($row['concert_name']); ?></h5>
                <p class="mb-1"><strong>โซน:</strong> <?php echo htmlspecialchars($row['zone_name']); ?> | <strong>ที่นั่ง:</strong> <?php echo htmlspecialchars($row['seat_number']); ?></p>
                <p class="mb-1"><strong>ราคา:</strong> <?php echo number_format($row['price'], 2); ?> บาท</p>
                <small>วันที่แสดง: <?php echo date('d M Y H:i', strtotime($row['date_time'])); ?></small><br>
                <span class="badge <?php echo $badge; ?>">สถานะ: <?php echo htmlspecialchars($row['booking_status']); ?></span>
            </div>
            <div><?php echo $btn; ?></div>
        </div>
        <?php endwhile; else: ?>
            <div class="alert alert-info">ยังไม่มีประวัติการจองคอนเสิร์ต</div>
        <?php endif; mysqli_stmt_close($stmt); ?>
    </div>

    <!-- 🛍 ประวัติการสั่งซื้อสินค้า -->
    <div id="products" class="tab-content">
        <?php
        $sql_orders = "
            SELECT 
                o.order_id, o.total_price, o.status, o.order_date,
                p.name AS product_name, p.image_url
            FROM products_order o
            JOIN products p ON o.product_id = p.product_id
            WHERE o.user_id = ?
            ORDER BY o.order_date DESC
        ";
        $stmt2 = mysqli_prepare($link, $sql_orders);
        mysqli_stmt_bind_param($stmt2, "i", $user_id);
        mysqli_stmt_execute($stmt2);
        $orders = mysqli_stmt_get_result($stmt2);

        if (mysqli_num_rows($orders) > 0):
            while ($order = mysqli_fetch_assoc($orders)):
                $status = strtolower($order['status']);
                $badge = match($status) {
                    'paid' => 'bg-success',
                    'pending' => 'bg-warning text-dark',
                    'cancelled' => 'bg-danger',
                    default => 'bg-secondary'
                };
        ?>
        <div class="list-card d-flex align-items-center">
            <img src="<?php echo htmlspecialchars($order['image_url']); ?>" alt="สินค้า" width="70" class="rounded me-3">
            <div class="flex-grow-1">
                <h5><?php echo htmlspecialchars($order['product_name']); ?></h5>
                <p class="mb-1"><strong>ราคา:</strong> <?php echo number_format($order['total_price'], 2); ?> บาท</p>
                <small>วันที่สั่งซื้อ: <?php echo date('d M Y H:i', strtotime($order['order_date'])); ?></small>
            </div>
            <span class="badge <?php echo $badge; ?>">สถานะ: <?php echo htmlspecialchars($order['status']); ?></span>
        </div>
        <?php endwhile; else: ?>
            <div class="alert alert-info">ยังไม่มีประวัติการสั่งซื้อสินค้า</div>
        <?php endif; mysqli_stmt_close($stmt2); ?>
    </div>
</div>

<script>
// ======= สลับแท็บ =======
document.querySelectorAll('.tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
        tab.classList.add('active');
        document.getElementById(tab.dataset.tab).classList.add('active');
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
