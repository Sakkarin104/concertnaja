<?php
require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/includes/header.php';

// 🎫 ดึงคอนเสิร์ตแนะนำ
$sql_concerts = "
SELECT concert_id, name, venue, poster_url,
DATE_FORMAT(date_time, '%d %M %Y %H:%i') AS formatted_datetime
FROM concerts
WHERE name LIKE '%LANDOKMAI CONCERT%' 
   OR name LIKE '%DIVERSE CONCERT%' 
   OR name LIKE '%หมึกนึ่งผักแฟร์%'
ORDER BY FIELD(
    name,
    'LANDOKMAI CONCERT : คู่ฝัน Café in the Sky Concert',
    'DIVERSE CONCERT',
    'หมึกนึ่งผักแฟร์ 2 Lock n''Roll'
)";
$stmt_con = mysqli_prepare($link, $sql_concerts);
mysqli_stmt_execute($stmt_con);
$result_con = mysqli_stmt_get_result($stmt_con);

// 🎤 ดึงศิลปินยอดนิยม 4 คน
$sql_artists = "
SELECT artist_id, name, image_url
FROM artists
WHERE name IN ('NONT TANONT', 'Tattoo Colour', 'Landokmai', 'Dept')
";
$stmt_art = mysqli_prepare($link, $sql_artists);
mysqli_stmt_execute($stmt_art);
$result_art = mysqli_stmt_get_result($stmt_art);
?>

<!-- 🌈 HERO SECTION -->
<section class="hero-section text-center text-white d-flex align-items-center justify-content-center">
    <div class="overlay"></div>
    <div class="content fade-in">
        <h1 class="display-4 fw-bold mb-3 animate-title">
            🎶 ยินดีต้อนรับสู่ <span class="text-gradient">CONCERTNAJA</span>
        </h1>
        <p class="lead mb-4 fade-subtitle">เว็บไซต์จองบัตรคอนเสิร์ตออนไลน์ที่รวมทุกงานไว้ในที่เดียว 💫</p>
        <a href="concerts.php" class="btn hero-btn px-5 py-2">ดูคอนเสิร์ตทั้งหมด</a>
    </div>
</section>

<!-- 🎤 คอนเสิร์ตแนะนำ -->
<div class="container my-5">
    <h2 class="mb-5 text-center fw-bold section-title">คอนเสิร์ตแนะนำ (กำลังจะเปิดขาย)</h2>
    <div class="row justify-content-center">
        <?php if (mysqli_num_rows($result_con) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($result_con)): ?>
                <div class="col-md-4 mb-4">
                    <div class="card concert-card border-0 shadow-lg h-100 rounded-4 overflow-hidden">
                        <div class="card-img-wrapper position-relative">
                            <img src="<?= htmlspecialchars($row['poster_url']); ?>"
                                class="card-img-top" style="height:250px; object-fit:cover;" alt="Poster">
                            <div class="img-overlay">
                                <a href="detail.php?id=<?= $row['concert_id']; ?>" class="btn btn-light fw-bold">ดูรายละเอียด</a>
                            </div>
                        </div>
                        <div class="card-body text-center">
                            <h5 class="fw-bold mb-2"><?= htmlspecialchars($row['name']); ?></h5>
                            <p class="text-muted mb-3">
                                📅 <?= htmlspecialchars($row['formatted_datetime']); ?><br>
                                📍 <?= htmlspecialchars($row['venue']); ?>
                            </p>
                            <a href="detail.php?id=<?= $row['concert_id']; ?>" class="btn btn-outline-primary px-4">จองบัตร</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12 text-center">
                <p class="alert alert-info">ไม่มีคอนเสิร์ตแนะนำในขณะนี้ 💡</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- 🌟 ศิลปินยอดนิยม -->
<section class="artist-section text-center text-white py-5">
    <div class="container rounded-4 p-5 artist-bg shadow-lg">
        <h2 class="fw-bold mb-5 animate-title">ศิลปินยอดนิยม 🎤</h2>
        <div class="row justify-content-center">
            <?php if (mysqli_num_rows($result_art) > 0): ?>
                <?php while ($artist = mysqli_fetch_assoc($result_art)): ?>
                    <div class="col-md-3 col-6 mb-4">
                        <a href="artist_detail.php?artist_id=<?= $artist['artist_id']; ?>" class="artist-link text-decoration-none text-white">
                            <div class="artist-wrapper mx-auto">
                                <img src="<?= htmlspecialchars($artist['image_url']); ?>" alt="<?= htmlspecialchars($artist['name']); ?>">
                            </div>
                            <h6 class="mt-3 fw-bold"><?= htmlspecialchars($artist['name']); ?></h6>
                        </a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="text-light">ไม่มีข้อมูลศิลปินในขณะนี้ 💡</p>
            <?php endif; ?>
        </div>
    </div>
</section>
<style>
/* 🌸 พื้นหลังและอนิเมชันพื้นฐาน */
body {
    font-family: "Prompt", sans-serif;
    background: linear-gradient(135deg, #ffe6f0, #f3e8ff, #e2f0ff);
    background-size: 400% 400%;
    animation: bgMove 20s ease infinite;
    margin: 0;
    padding: 0;
}
@keyframes bgMove {
    0% {background-position: 0% 50%;}
    50% {background-position: 100% 50%;}
    100% {background-position: 0% 50%;}
}

/* 🌈 HERO SECTION — เต็มจอแนวกว้าง และจัดกึ่งกลางเนื้อหา */
.hero-section {
    position: relative;
    width: 100vw;
    height: 65vh;
    left: 50%;
    right: 50%;
    margin-left: -50vw;  /* ✅ ดันให้เต็มจอจริง ไม่โดน container บีบ */
    margin-right: -50vw;
    background: url('images/Concertbanner.jpg') no-repeat center center;
    background-size: cover;
    display: flex;
    justify-content: center;
    align-items: center;
    overflow: hidden;
    text-align: center;
    padding: 0;
}

/* ✅ Overlay มืดบาง ๆ */
.hero-section .overlay {
    position: absolute;
    inset: 0;
    background: rgba(0, 0, 0, 0.55);
    z-index: 1;
}

/* ✅ กล่องเนื้อหา fade-in เหมือนเดิม */
.hero-section .content {
    z-index: 2;
    animation: fadeIn 1.5s ease-in-out;
    width: 100%;
    max-width: 900px; /* ✅ จำกัดไม่ให้ข้อความยืดเกิน */
    margin: 0 auto;
}

/* ✅ ข้อความหลัก fade-up */
.animate-title {
    animation: fadeUp 1.5s ease-in-out;
}

/* ✅ ข้อความรองค่อย ๆ ลอยขึ้น */
.fade-subtitle {
    animation: fadeUp 2.3s ease-in-out;
}

/* ✅ ปุ่ม gradient และ hover เดิม */
.hero-btn {
    background: linear-gradient(90deg, #f78fb3, #70a1ff);
    border: none;
    color: #fff;
    font-weight: 600;
    border-radius: 25px;
    transition: all 0.3s ease;
}
.hero-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
}

/* ✅ เอฟเฟกต์ข้อความสีไล่ */
.text-gradient {
    background: linear-gradient(90deg, #fcb6d1, #a8d0ff);
    -webkit-background-clip: text;
    color: transparent;
}

/* ✅ keyframes เดิม */
@keyframes fadeUp {
    from {opacity: 0; transform: translateY(30px);}
    to {opacity: 1; transform: translateY(0);}
}
@keyframes fadeIn {
    from {opacity: 0;}
    to {opacity: 1;}
}

/* 🎤 ศิลปินยอดนิยม */
.artist-section {
    background: none;
}
.artist-bg {
    background: linear-gradient(120deg, #ffa6c1, #c3b2ff, #a6d1ff);
}
.artist-wrapper {
    width: 160px;
    height: 160px;
    border-radius: 50%;
    overflow: hidden;
    border: 4px solid rgba(255,255,255,0.8);
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
    transition: all 0.3s ease;
}
.artist-wrapper img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.4s ease;
}
.artist-link:hover .artist-wrapper {
    transform: scale(1.1);
    box-shadow: 0 0 40px rgba(255,255,255,0.6);
}
.artist-link:hover img {
    transform: scale(1.15);
}
.artist-link h6 {
    text-shadow: 0 2px 8px rgba(0,0,0,0.4);
    transition: color 0.3s ease;
}
.artist-link:hover h6 {
    color: #ffe7f9;
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>