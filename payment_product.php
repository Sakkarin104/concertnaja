<?php
require_once 'db_config.php';
require_once 'includes/header.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ตรวจสอบการล็อกอิน
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$product_id = $_GET['product_id'] ?? null;

if (!$product_id) {
    echo "<div class='alert alert-danger text-center mt-5'>ไม่พบรหัสสินค้า</div>";
    require_once 'includes/footer.php';
    exit;
}

$product_id = intval($product_id);

// ดึงข้อมูลสินค้า
$sql_product = "SELECT * FROM products WHERE product_id = ?";
$stmt_product = mysqli_prepare($link, $sql_product);
mysqli_stmt_bind_param($stmt_product, "i", $product_id);
mysqli_stmt_execute($stmt_product);
$result_product = mysqli_stmt_get_result($stmt_product);
$product = mysqli_fetch_assoc($result_product);
mysqli_stmt_close($stmt_product);

if (!$product) {
    echo "<div class='alert alert-danger text-center mt-5'>ไม่พบข้อมูลสินค้า</div>";
    require_once 'includes/footer.php';
    exit;
}

// ตรวจสอบ order ที่ยังไม่ชำระ
$sql_check_order = "SELECT * FROM products_order WHERE user_id = ? AND product_id = ? AND status = 'Pending'";
$stmt_check = mysqli_prepare($link, $sql_check_order);
mysqli_stmt_bind_param($stmt_check, "ii", $user_id, $product_id);
mysqli_stmt_execute($stmt_check);
$result_order = mysqli_stmt_get_result($stmt_check);
$order = mysqli_fetch_assoc($result_order);
mysqli_stmt_close($stmt_check);

// ถ้าไม่มี order เดิม ให้สร้างใหม่
if (!$order) {
    $quantity = 1;
    $total_price = $product['price'] * $quantity;
    $status = 'Pending';
    $order_date = date("Y-m-d H:i:s");

    $sql_insert = "INSERT INTO products_order (user_id, product_id, quantity, total_price, status, order_date)
                   VALUES (?, ?, ?, ?, ?, ?)";
    $stmt_insert = mysqli_prepare($link, $sql_insert);
    mysqli_stmt_bind_param($stmt_insert, "iiidss", $user_id, $product_id, $quantity, $total_price, $status, $order_date);
    mysqli_stmt_execute($stmt_insert);
    mysqli_stmt_close($stmt_insert);

    $order_id = mysqli_insert_id($link);
    $order = [
        'order_id' => $order_id,
        'quantity' => $quantity,
        'total_price' => $total_price,
        'status' => $status
    ];
}

// ✅ เมื่อผู้ใช้กดยืนยันชำระเงิน
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['confirm_payment'])) {
    $order_id = intval($_POST['order_id']);
    $payment_method = $_POST['payment_method'] ?? '';

    if (empty($payment_method)) {
        echo "<script>alert('กรุณาเลือกวิธีชำระเงิน'); history.back();</script>";
        exit;
    }

    // ตรวจสอบว่า order นี้เป็นของผู้ใช้จริง
    $sql_verify = "SELECT * FROM products_order WHERE order_id = ? AND user_id = ?";
    $stmt_verify = mysqli_prepare($link, $sql_verify);
    mysqli_stmt_bind_param($stmt_verify, "ii", $order_id, $user_id);
    mysqli_stmt_execute($stmt_verify);
    $verify_result = mysqli_stmt_get_result($stmt_verify);
    $verify_order = mysqli_fetch_assoc($verify_result);
    mysqli_stmt_close($stmt_verify);

    if (!$verify_order) {
        echo "<div class='alert alert-danger text-center mt-5'>เกิดข้อผิดพลาด: ไม่พบคำสั่งซื้อของคุณ</div>";
        require_once 'includes/footer.php';
        exit;
    }

    // ✅ บันทึกวิธีชำระเงิน และอัปเดตสถานะเป็น Paid
    $sql_update = "UPDATE products_order 
                   SET status = 'Paid', order_date = NOW()
                   WHERE order_id = ?";
    $stmt_update = mysqli_prepare($link, $sql_update);
    mysqli_stmt_bind_param($stmt_update, "i", $order_id);
    mysqli_stmt_execute($stmt_update);
    mysqli_stmt_close($stmt_update);

    // ✅ ลด stock สินค้า
    $sql_stock = "UPDATE products SET stock = stock - ? WHERE product_id = ?";
    $stmt_stock = mysqli_prepare($link, $sql_stock);
    mysqli_stmt_bind_param($stmt_stock, "ii", $verify_order['quantity'], $verify_order['product_id']);
    mysqli_stmt_execute($stmt_stock);
    mysqli_stmt_close($stmt_stock);

    // ✅ ไปหน้าขอบคุณลูกค้า
    header("Location: success_product.php?order_id=" . $verify_order['order_id']);
    exit;
}
?>

<div class="container mt-5">
    <h2 class="mb-4 text-center fw-bold">ดำเนินการชำระเงินสินค้า</h2>

    <div class="card shadow-sm mx-auto" style="max-width: 600px;">
        <div class="card-body">
            <h4 class="card-title fw-bold"><?php echo htmlspecialchars($product['name']); ?></h4>
            <p class="text-muted"><?php echo htmlspecialchars($product['description']); ?></p>

            <p><strong>ราคา:</strong> <?php echo number_format($product['price'], 2); ?> บาท</p>
            <p><strong>จำนวน:</strong> <?php echo $order['quantity']; ?></p>
            <h5 class="text-danger">ราคารวม: <?php echo number_format($order['total_price'], 2); ?> บาท</h5>

            <form method="POST">
                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">

                <div class="form-group mt-3">
                    <label for="payment_method">เลือกวิธีชำระเงิน:</label>
                    <select name="payment_method" id="payment_method" class="form-control" required>
                        <option value="">-- กรุณาเลือก --</option>
                        <option value="promptpay">พร้อมเพย์ (QR Code)</option>
                        <option value="credit_card">บัตรเครดิต / เดบิต</option>
                        <option value="bank_transfer">โอนผ่านธนาคาร</option>
                    </select>
                </div>

                <button type="submit" name="confirm_payment" class="btn btn-success w-100 mt-3">
                    ยืนยันการชำระเงิน
                </button>
            </form>
        </div>
    </div>
</div>
<style>
/* 🌸 พื้นหลังโทนพาสเทล */
body {
    font-family: "Prompt", sans-serif;
    background: linear-gradient(135deg, #ffe6f0, #f3e8ff, #e2f0ff);
    background-size: 400% 400%;
    animation: bgMove 18s ease infinite;
    color: #333;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}
@keyframes bgMove {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

/* 🌈 Navbar */
#main-navbar {
    background: linear-gradient(90deg, #ffc2d1, #d6b8ff, #a8dcff);
    background-size: 300% 300%;
    animation: navbarGradient 10s ease infinite;
    box-shadow: 0 3px 12px rgba(255, 182, 193, 0.4);
}
@keyframes navbarGradient {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}
#main-navbar a.nav-link {
    color: #000 !important;
    font-weight: 600;
    transition: color 0.3s ease;
}
#main-navbar a.nav-link:hover {
    color: #ff7ea5 !important;
}

/* 💳 กล่องสินค้า */
.card {
    border-radius: 18px;
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(6px);
    border: none;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    animation: fadeIn 1s ease;
}
.card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(255, 182, 193, 0.25);
}

/* ✨ หัวข้อ */
h2 {
    font-weight: 700;
    color: #5c4ca8;
}
h4 {
    color: #6a5acd;
    font-weight: 600;
}

/* 🩷 ปุ่ม */
.btn-success {
    background: linear-gradient(90deg, #f78fb3, #70a1ff);
    border: none;
    border-radius: 25px;
    font-weight: 600;
    transition: all 0.3s ease;
}
.btn-success:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
}

/* 🪄 select box */
select.form-control {
    border-radius: 12px;
    border: 2px solid #e3d5ff;
    transition: border-color 0.3s ease;
}
select.form-control:focus {
    border-color: #f78fb3;
    box-shadow: 0 0 6px rgba(247,143,179,0.3);
}

/* 📱 เนื้อหาให้ footer ไม่ลอย */
main, .container {
    flex: 1 0 auto;
}

/* 💖 Footer อยู่ล่างตลอด */
footer {
    flex-shrink: 0;
    text-align: center;
    background: linear-gradient(90deg, #ffc2d1, #d6b8ff, #a8dcff);
    color: #000;
    padding: 12px 0;
    font-weight: 500;
    font-size: 15px;
    box-shadow: 0 -2px 8px rgba(255,182,193,0.3);
}

/* 🪶 เอฟเฟกต์นุ่มๆ */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(15px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
<?php require_once 'includes/footer.php'; ?>
