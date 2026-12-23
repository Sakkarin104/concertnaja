<?php
require_once 'db_config.php';
require_once 'includes/header.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = $_GET['order_id'] ?? null;

if (!$order_id) {
    echo "<div class='alert alert-danger text-center mt-5'>ไม่พบรหัสคำสั่งซื้อ</div>";
    require_once 'includes/footer.php';
    exit;
}

// ✅ เปลี่ยนชื่อ table เป็น products_order
$sql = "
    SELECT po.*, p.name AS product_name, p.description, p.price AS product_price, p.image_url
    FROM products_order po
    JOIN products p ON po.product_id = p.product_id
    WHERE po.order_id = ? AND po.user_id = ?
";
$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$order) {
    echo "<div class='alert alert-danger text-center mt-5'>ไม่พบคำสั่งซื้อของคุณ</div>";
    require_once 'includes/footer.php';
    exit;
}
?>

<div class="container mt-5">
    <div class="card shadow-sm mx-auto" style="max-width: 600px;">
        <div class="card-body text-center">
            <h2 class="text-success fw-bold mb-3">✅ การชำระเงินสำเร็จ!</h2>
            <p>ขอบคุณที่สั่งซื้อสินค้ากับ <strong>ConcertNaja</strong></p>
            <hr>
            <img src="<?php echo htmlspecialchars($order['image_url']); ?>" alt="Product Image" class="img-fluid rounded mb-3" style="max-height: 250px;">
            <h4 class="fw-bold"><?php echo htmlspecialchars($order['product_name']); ?></h4>
            <p><?php echo htmlspecialchars($order['description']); ?></p>
            <p><strong>ราคา:</strong> <?php echo number_format($order['product_price'], 2); ?> บาท</p>
            <p><strong>จำนวน:</strong> <?php echo $order['quantity']; ?></p>
            <p><strong>รวมทั้งหมด:</strong> <span class="text-danger fw-bold"><?php echo number_format($order['total_price'], 2); ?> บาท</span></p>
            <p><strong>สถานะ:</strong> <span class="text-success"><?php echo ucfirst($order['status']); ?></span></p>
            <a href="products.php" class="btn btn-primary mt-3">กลับไปหน้าสินค้า</a>
        </div>
    </div>
</div>
<!-- 🌸 CSS สไตล์ success_product -->
<style>
    body {
        font-family: 'Prompt', sans-serif;
        background: linear-gradient(135deg, #fff1f3, #f3e8ff, #e1f5fe);
        background-size: 400% 400%;
        animation: bgFlow 18s ease infinite;
        color: #333;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    /* 🎨 พื้นหลังเคลื่อนไหว */
    @keyframes bgFlow {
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

    /* 🧾 กล่องรายละเอียดสินค้า */
    .card {
        background: rgba(255, 255, 255, 0.92);
        border-radius: 20px;
        border: none;
        backdrop-filter: blur(6px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        animation: fadeIn 0.8s ease;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 30px rgba(255, 182, 193, 0.25);
    }

    /* ✅ หัวข้อสำเร็จ */
    .text-success {
        color: #6c63ff !important;
        font-weight: 700;
        font-size: 2rem;
    }

    /* 💖 ปุ่มกลับ */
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

    /* 💎 ข้อมูลสินค้า */
    .card-body p {
        font-size: 1.05rem;
        color: #444;
    }

    .text-danger {
        color: #e63946 !important;
        font-weight: 600;
    }

    /* 🖼️ รูปสินค้า */
    .card-body img {
        border-radius: 12px;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1);
        transition: transform 0.3s ease;
    }

    .card-body img:hover {
        transform: scale(1.04);
    }

    /* 🎊 เอฟเฟกต์กระดาษโปรย */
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

    /* ✨ Fade in */
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>

<!-- 🎊 JS สร้างเอฟเฟกต์กระดาษโปรย -->
<script>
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
<!-- 🌸 CSS สไตล์ success_product -->
<style>
    body {
        font-family: 'Prompt', sans-serif;
        background: linear-gradient(135deg, #fff1f3, #f3e8ff, #e1f5fe);
        background-size: 400% 400%;
        animation: bgFlow 18s ease infinite;
        color: #333;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    /* 🎨 พื้นหลังเคลื่อนไหว */
    @keyframes bgFlow {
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

    /* 🧾 กล่องรายละเอียดสินค้า */
    .card {
        background: rgba(255, 255, 255, 0.92);
        border-radius: 20px;
        border: none;
        backdrop-filter: blur(6px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        animation: fadeIn 0.8s ease;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 30px rgba(255, 182, 193, 0.25);
    }

    /* ✅ หัวข้อสำเร็จ */
    .text-success {
        color: #28a745 !important;
        font-weight: 700;
        font-size: 2rem;
    }

    /* 💖 ปุ่มกลับ */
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

    /* 💎 ข้อมูลสินค้า */
    .card-body p {
        font-size: 1.05rem;
        color: #444;
    }

    .text-danger {
        color: #e63946 !important;
        font-weight: 600;
    }

    /* 🖼️ รูปสินค้า */
    .card-body img {
        border-radius: 12px;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1);
        transition: transform 0.3s ease;
    }

    .card-body img:hover {
        transform: scale(1.04);
    }

    /* 🎊 เอฟเฟกต์กระดาษโปรย */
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

    /* ✨ Fade in */
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>

<!-- 🎊 JS สร้างเอฟเฟกต์กระดาษโปรย -->
<script>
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