<?php
require_once 'db_config.php';
require_once 'includes/header.php';

// ตรวจสอบ artist_id
if (!isset($_GET['artist_id']) || !is_numeric($_GET['artist_id'])) {
    echo "<div class='container mt-5 text-center'>
            <div class='alert alert-danger shadow-sm w-75 mx-auto'>
                ไม่พบข้อมูลศิลปินที่คุณต้องการ
            </div>
          </div>";
    require_once 'includes/footer.php';
    exit;
}

$artist_id = intval($_GET['artist_id']);

// ดึงข้อมูลศิลปิน
$sql_artist = "SELECT * FROM artists WHERE artist_id = ?";
$stmt_artist = mysqli_prepare($link, $sql_artist);
mysqli_stmt_bind_param($stmt_artist, "i", $artist_id);
mysqli_stmt_execute($stmt_artist);
$result_artist = mysqli_stmt_get_result($stmt_artist);
$artist = mysqli_fetch_assoc($result_artist);

if (!$artist) {
    echo "<div class='container mt-5 text-center'>
            <div class='alert alert-danger shadow-sm w-75 mx-auto'>
                ไม่พบข้อมูลศิลปินที่คุณต้องการ
            </div>
          </div>";
    require_once 'includes/footer.php';
    exit;
}

// ดึงคอนเสิร์ตของศิลปินนี้
$sql_concerts = "SELECT * FROM concerts WHERE artist_id = ? ORDER BY date_time ASC";
$stmt_concert = mysqli_prepare($link, $sql_concerts);
mysqli_stmt_bind_param($stmt_concert, "i", $artist_id);
mysqli_stmt_execute($stmt_concert);
$result_concerts = mysqli_stmt_get_result($stmt_concert);
?>

<div class="container py-5">
    <!-- 🩷 ส่วนข้อมูลศิลปิน -->
    <div class="row align-items-center mb-5">
        <div class="col-md-5 text-center">
            <img src="<?= htmlspecialchars($artist['image_url']); ?>"
                 alt="<?= htmlspecialchars($artist['name']); ?>"
                 class="img-fluid rounded-4 shadow-lg"
                 style="max-height: 350px; object-fit: cover;">
        </div>
        <div class="col-md-7">
            <h2 class="fw-bold artist-name mb-3"><?= htmlspecialchars($artist['name']); ?></h2>
            <p class="text-secondary"><?= nl2br(htmlspecialchars($artist['bio'])); ?></p>
        </div>
    </div>

    <hr class="my-5">

    <!-- 🎤 ส่วนคอนเสิร์ต -->
    <h4 class="fw-bold mb-4 concert-heading">🎤 คอนเสิร์ตของ <?= htmlspecialchars($artist['name']); ?></h4>

    <div class="row justify-content-center">
        <?php if (mysqli_num_rows($result_concerts) > 0): ?>
            <?php while ($concert = mysqli_fetch_assoc($result_concerts)): ?>
                <div class="col-md-6 mb-4">
                    <div class="card concert-card shadow-lg border-0 rounded-4 overflow-hidden">
                        <div class="row g-0">
                            <div class="col-md-5">
                                <img src="<?= htmlspecialchars($concert['poster_url']); ?>"
                                     class="img-fluid h-100 w-100"
                                     alt="<?= htmlspecialchars($concert['name']); ?>"
                                     style="object-fit: cover;">
                            </div>
                            <div class="col-md-7">
                                <div class="card-body d-flex flex-column justify-content-between">
                                    <div>
                                        <h6 class="fw-bold"><?= htmlspecialchars($concert['name']); ?></h6>
                                        <p class="text-muted small mb-2">
                                            <?= htmlspecialchars(mb_substr($concert['description'], 0, 100, 'UTF-8')); ?>...
                                        </p>
                                        <p class="text-secondary small mb-1">📅 <?= date('d M Y', strtotime($concert['date_time'])); ?></p>
                                        <p class="text-secondary small">📍 <?= htmlspecialchars($concert['venue']); ?></p>
                                    </div>
                                    <div class="mt-3">
                                        <a href="detail.php?id=<?= $concert['concert_id']; ?>"
                                           class="btn btn-gradient fw-bold w-100 mb-2">
                                           🎟️ ดูรายละเอียดและจองบัตร
                                        </a>
                                        <!-- ปุ่มย้อนกลับ -->
                                        <a href="artists.php"
                                           class="btn btn-back-beauty fw-bold w-100">
                                           ⬅️ ย้อนกลับไปหน้าศิลปินทั้งหมด
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12 text-center">
                <div class="alert alert-warning shadow-sm w-75 mx-auto">
                    ไม่มีคอนเสิร์ตของศิลปินคนนี้ในขณะนี้ 💡
                </div>
                <a href="artists.php" class="btn btn-back-beauty fw-bold mt-3">
                    ⬅️ ย้อนกลับไปหน้าศิลปินทั้งหมด
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- 🎨 CSS -->
<style>
body {
    font-family: "Prompt", sans-serif;
    background: linear-gradient(135deg, #ffe6f0, #f3e8ff, #e2f0ff);
    background-size: 400% 400%;
    animation: bgMove 20s ease infinite;
    color: #333;
}

@keyframes bgMove {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

/* 🩷 ชื่อศิลปิน */
.artist-name {
    color: #f78fb3;
    font-weight: 800;
    letter-spacing: 0.5px;
}

/* 💗 หัวข้อคอนเสิร์ต */
.concert-heading {
    color: #e55fa1;
    font-weight: 800;
    letter-spacing: 0.4px;
    text-shadow: 0 1px 6px rgba(255, 170, 220, 0.4);
}

/* 🎶 เอฟเฟกต์สีไล่ */
.text-gradient {
    background: linear-gradient(90deg, #f78fb3, #70a1ff);
    background-clip: text;
    -webkit-background-clip: text;
    color: transparent;
}

/* 🎟️ card */
.concert-card {
    height: 100%;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    background: #fff;
}

.concert-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 10px 25px rgba(255, 182, 193, 0.4);
}

/* 💫 ปุ่มชมพูม่วง */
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

/* 🌸 ปุ่มย้อนกลับ */
.btn-back-beauty {
    background: #fff;
    border: 2px solid #f7b6d9;
    color: #ff77a9;
    border-radius: 30px;
    transition: all 0.3s ease;
    box-shadow: 0 3px 10px rgba(255, 200, 220, 0.3);
}

.btn-back-beauty:hover {
    background: linear-gradient(90deg, #ffb6c1, #f3c5ff);
    color: white;
    border: none;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(255, 182, 193, 0.4);
}
</style>

<?php require_once 'includes/footer.php'; ?>
