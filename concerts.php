<?php
require_once 'db_config.php';
require_once 'auto_release.php';
require_once 'includes/header.php';

// ✅ ตรวจสอบว่ามี artist_id มาจากหน้าศิลปินหรือไม่
if (isset($_GET['artist_id']) && is_numeric($_GET['artist_id'])) {
    $artist_id = intval($_GET['artist_id']);

    // ✅ ดึงคอนเสิร์ตเฉพาะศิลปินนั้น
    $sql = "SELECT c.concert_id, c.name, c.venue, c.description, c.poster_url, 
                   DATE_FORMAT(c.date_time, '%d %M %Y') AS concert_date,
                   DATE_FORMAT(c.date_time, '%H:%i น.') AS concert_time,
                   a.name AS artist_name
            FROM concerts c
            LEFT JOIN artists a ON c.artist_id = a.artist_id
            WHERE c.artist_id = ?
            ORDER BY c.date_time ASC";

    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "i", $artist_id);
} else {
    // ✅ ถ้าไม่ระบุ artist_id → แสดงคอนเสิร์ตทั้งหมด
    $sql = "SELECT c.concert_id, c.name, c.venue, c.description, c.poster_url, 
                   DATE_FORMAT(c.date_time, '%d %M %Y') AS concert_date,
                   DATE_FORMAT(c.date_time, '%H:%i น.') AS concert_time,
                   a.name AS artist_name
            FROM concerts c
            LEFT JOIN artists a ON c.artist_id = a.artist_id
            ORDER BY c.date_time ASC";

    $stmt = mysqli_prepare($link, $sql);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<div class="container py-5">
    <h2 class="text-center fw-bold mb-5 text-gradient">
        🎤 
        <?php 
        if (isset($_GET['artist_id'])) {
            // ✅ ดึงชื่อศิลปินเพื่อแสดงในหัวข้อ
            $artist_query = mysqli_query($link, "SELECT name FROM artists WHERE artist_id = $artist_id");
            $artist_name = mysqli_fetch_assoc($artist_query)['name'] ?? "";
            echo "คอนเสิร์ตของ " . htmlspecialchars($artist_name);
        } else {
            echo "คอนเสิร์ตทั้งหมด";
        }
        ?>
    </h2>

    <div class="row justify-content-center">
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <div class="col-lg-6 col-md-10 mb-4">
                    <div class="card concert-card shadow-lg border-0 rounded-4 overflow-hidden">
                        <div class="row g-0 h-100">
                            <div class="col-md-5 d-flex align-items-stretch">
                                <img src="<?= htmlspecialchars($row['poster_url'] ?? 'images/default.jpg'); ?>"
                                    class="card-img concert-img"
                                    alt="Poster">
                            </div>
                            <div class="col-md-7 d-flex flex-column justify-content-between">
                                <div class="card-body">
                                    <h5 class="fw-bold text-dark"><?= htmlspecialchars($row['name']); ?></h5>
                                    <h6 class="text-secondary mb-2">
                                        🎤 <?= htmlspecialchars($row['artist_name'] ?? 'ไม่ระบุศิลปิน'); ?>
                                    </h6>
                                    <p class="text-muted small mb-3">
                                        <?= htmlspecialchars(mb_substr($row['description'], 0, 90, 'UTF-8')); ?>...
                                    </p>
                                    <ul class="list-unstyled small text-secondary">
                                        <li>🗓️ <strong>วันที่:</strong> <?= htmlspecialchars($row['concert_date']); ?></li>
                                        <li>🕒 <strong>เวลา:</strong> <?= htmlspecialchars($row['concert_time']); ?></li>
                                        <li>📍 <strong>สถานที่:</strong> <?= htmlspecialchars($row['venue']); ?></li>
                                    </ul>
                                </div>
                                <div class="p-3">
                                    <a href="detail.php?id=<?= $row['concert_id']; ?>"
                                        class="btn btn-gradient w-100 fw-bold">
                                        ดูรายละเอียดและจองบัตร 🎟️
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12 text-center">
                <p class="alert alert-info shadow-sm">ไม่มีคอนเสิร์ตในระบบตอนนี้ 💡</p>
            </div>
        <?php endif; ?>
    </div>
</div>
<<style>
    body {
        font-family: "Prompt", sans-serif;
        background: linear-gradient(135deg, #ffe6f0, #f3e8ff, #e2f0ff);
        background-size: 400% 400%;
        animation: bgMove 20s ease infinite;
        margin: 0;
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

    /* 🌸 หัวข้อหลัก */
    .text-gradient {
        background: linear-gradient(90deg, #f78fb3, #70a1ff);
        background-clip: text;
        -webkit-background-clip: text;
        color: transparent;
    }

    /* 🌟 การ์ดคอนเสิร์ต */
    .concert-card {
        height: 100%;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        background: #fff;
        display: flex;
        flex-direction: column;
    }

    .concert-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 10px 25px rgba(255, 182, 193, 0.4);
    }

    /* 🖼️ ปรับขนาดรูปให้เต็มกรอบแบบไม่เหลือช่องว่าง */
    .concert-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
        display: block;
        aspect-ratio: 3 / 4; /* รักษาสัดส่วนให้ภาพเท่ากันทุกใบ */
        border: none;
        margin: 0;
        padding: 0;
    }

    .concert-card:hover .concert-img {
        transform: scale(1.05);
        transition: transform 0.5s ease;
    }

    /* 💫 ปุ่ม gradient */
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
<?php require_once 'includes/footer.php'; ?>