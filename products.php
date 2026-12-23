<?php
require_once 'db_config.php';
require_once 'includes/header.php';

// ดึงข้อมูลสินค้าทั้งหมดจากฐานข้อมูล
$sql = "SELECT * FROM products ORDER BY product_id DESC";
$result = mysqli_query($link, $sql);
?>

<div class="container py-5">
    <h2 class="text-center fw-bold mb-5 text-gradient">🛍️ รายการสินค้า</h2>

    <div class="row justify-content-center">
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card product-card h-100 shadow-lg border-0 rounded-4 overflow-hidden">
                        <div class="product-img-wrapper">
                            <img src="<?= htmlspecialchars($row['image_url']); ?>" 
                                 class="card-img-top product-img" 
                                 alt="<?= htmlspecialchars($row['name']); ?>">
                        </div>

                        <div class="card-body d-flex flex-column justify-content-between">
                            <div>
                                <h5 class="fw-bold text-dark"><?= htmlspecialchars($row['name']); ?></h5>
                                <p class="text-muted small mb-3">
                                    <?= htmlspecialchars(mb_strimwidth($row['description'], 0, 80, '...', 'UTF-8')); ?>
                                </p>
                            </div>

                            <div>
                                <p class="fw-bold text-danger mb-3">
                                    💸 ราคา: <?= number_format($row['price'], 2); ?> บาท
                                </p>

                                <?php $is_available = isset($row['stock']) ? $row['stock'] > 0 : true; ?>

                                <?php if ($is_available): ?>
                                    <a href="payment_product.php?product_id=<?= $row['product_id']; ?>" 
                                       class="btn btn-gradient w-100 fw-bold">
                                       🛒 สั่งซื้อ
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-secondary w-100" disabled>
                                        ❌ สินค้าหมด
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12 text-center">
                <div class="alert alert-info shadow-sm">ยังไม่มีสินค้าในขณะนี้ 💤</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<!-- 🎨 CSS ฝังในหน้านี้ -->
<style>
body {
    font-family: "Prompt", sans-serif;
    background: linear-gradient(135deg, #fff2f8, #f3e8ff, #e2f0ff);
    background-size: 400% 400%;
    animation: bgMove 20s ease infinite;
    margin: 0;
    color: #333;
}

@keyframes bgMove {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

/* 🌈 หัวข้อหลัก */
.text-gradient {
    background: linear-gradient(90deg, #f78fb3, #70a1ff);
    background-clip: text;
    -webkit-background-clip: text;
    color: transparent;
}

/* 🛒 การ์ดสินค้า */
.product-card {
    transition: all 0.3s ease;
    background: #fff;
    display: flex;
    flex-direction: column;
}

.product-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 10px 25px rgba(255, 182, 193, 0.4);
}

/* 🖼️ รูปสินค้า — ปรับขนาดให้เท่ากันทุกช่อง */
.product-img-wrapper {
    width: 100%;
    height: 320px; /* ✅ ปรับให้สูงขึ้นจาก 260px */
    overflow: hidden;
    background: #f9f9f9;
    display: flex;
    align-items: center;
    justify-content: center;
}

.product-img {
    width: 100%;
    height: 100%;
    object-fit: cover; /* ✅ ครอบเต็มโดยไม่ยืด */
    transition: transform 0.5s ease;
}

.product-card:hover .product-img {
    transform: scale(1.06);
}


/* 💫 ปุ่ม Gradient */
.btn-gradient {
    background: linear-gradient(90deg, #ff9eb8, #a3b6ff);
    border: none;
    color: white;
    border-radius: 25px;
    transition: 0.3s ease;
}

.btn-gradient:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(255, 182, 193, 0.5);
    color: white;
}
</style>
