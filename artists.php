<?php
require_once 'db_config.php';
require_once 'includes/header.php';

// ดึงข้อมูลศิลปินทั้งหมด
$sql = "SELECT * FROM artists ORDER BY name ASC";
$result = mysqli_query($link, $sql);
?>

<div class="container py-5">
    <h2 class="text-center fw-bold mb-5 text-gradient">🎵 ศิลปินทั้งหมด 🎵</h2>

    <div class="row justify-content-center">
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card artist-card shadow-lg border-0 rounded-4 overflow-hidden h-100">
                        <img src="<?= htmlspecialchars($row['image_url']); ?>"
                            class="card-img-top artist-img"
                            alt="<?= htmlspecialchars($row['name']); ?>">
                        <div class="card-body d-flex flex-column">
                            <h5 class="fw-bold text-dark mb-2 text-center"><?= htmlspecialchars($row['name']); ?></h5>
                            <p class="text-muted small mb-4 text-center">
                                <?= htmlspecialchars(mb_substr($row['bio'], 0, 120, 'UTF-8')); ?>...
                            </p>
                            <div class="mt-auto">
                                <a href="artist_detail.php?artist_id=<?= $row['artist_id']; ?>"
                                    class="btn btn-gradient w-100 fw-bold mb-2">
                                    ดูเพิ่มเติม 🔍
                                </a>
                                <a href="concerts.php?artist_id=<?= $row['artist_id']; ?>"
                                    class="btn btn-secondary-gradient w-100 fw-bold">
                                    🎟️ ดูคอนเสิร์ตของ <?= htmlspecialchars($row['name']); ?>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12 text-center">
                <p class="alert alert-info shadow-sm">ยังไม่มีข้อมูลศิลปินในระบบ 💡</p>
            </div>
        <?php endif; ?>
    </div>
</div>
<style>
.artist-img {
    width: 100%;
    height: 300px; /* ✅ ปรับให้สูงขึ้นนิดให้พอดีภาพ */
    object-fit: cover; /* ✅ ครอบภาพให้เต็มกรอบโดยไม่ยืด */
    object-position: center; /* ✅ จัดให้อยู่กึ่งกลางเสมอ */
    border-bottom: 3px solid #f3f3f3; /* เพิ่มเส้นบาง ๆ เพื่อแยกส่วนหัวภาพ */
    transition: transform 0.4s ease;
}

/* เมื่อ hover จะซูมเล็กน้อย */
.artist-card:hover .artist-img {
    transform: scale(1.05);
}

/* กรอบการ์ด */
.artist-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    background: #fff;
    border-radius: 20px;
    overflow: hidden;
}

.artist-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 10px 25px rgba(255, 182, 193, 0.4);
}

/* ปุ่มคงเดิม */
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
}

.btn-secondary-gradient {
    background: linear-gradient(90deg, #a3b6ff, #ffb6c1);
    border: none;
    color: white;
    border-radius: 25px;
    transition: 0.3s ease;
}

.btn-secondary-gradient:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(173, 216, 230, 0.5);
}
</style>

<?php require_once 'includes/footer.php'; ?>