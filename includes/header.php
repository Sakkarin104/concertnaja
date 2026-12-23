<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ob_start();

$is_logged_in = isset($_SESSION['user_id']);
$username = $is_logged_in ? $_SESSION['username'] : 'Guest';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎵 ConcertNaja (คอนเสิร์ตนะจ๊ะ) | ระบบจองบัตรคอนเสิร์ต</title>

    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;700&display=swap" rel="stylesheet">

    <style>
        body { 
            padding-top: 70px; 
            font-family: 'Prompt', sans-serif;
            background: linear-gradient(to bottom right, #f8f6ff, #fff4fa);
            animation: fadeInBody 0.6s ease-in;
        }

        /* ===== NAVBAR STYLES ===== */
        #main-navbar {
            background: linear-gradient(to right, #b9c6ff, #f8b3e1);
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            animation: fadeInNavbar 0.8s ease-out;
            transition: all 0.4s ease;
        }

        #main-navbar:hover {
            box-shadow: 0 3px 12px rgba(0,0,0,0.15);
        }

        /* 🌈 โลโก้ชื่อเว็บ (เข้มชัดตั้งแต่เริ่ม) */
        .navbar-brand {
            font-weight: 800;
            font-size: 1.4rem;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            background: linear-gradient(90deg, #ff007a, #6737ff, #00bfff, #ff66c4);
            background-size: 250% auto;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            color: #ff007a; /* fallback ถ้า gradient ยังไม่โหลด */
            text-shadow: 0 0 5px rgba(255, 80, 150, 0.7),
                         0 0 12px rgba(120, 120, 255, 0.5);
            filter: drop-shadow(0 0 3px rgba(255, 255, 255, 0.7));
            animation: shineText 6s linear infinite;
            transition: all 0.4s ease;
        }

        /* ✨ Hover เรืองแสง */
        .navbar-brand:hover {
            background-position: 100% center;
            filter: brightness(1.5) drop-shadow(0 0 8px rgba(255, 100, 200, 0.9));
            text-shadow: 0 0 10px rgba(255, 80, 170, 1),
                         0 0 25px rgba(100, 100, 255, 0.8);
            transform: scale(1.04);
        }

        /* 💫 เอฟเฟกต์เคลื่อนไหว gradient */
        @keyframes shineText {
            0% { background-position: 0% center; }
            100% { background-position: 200% center; }
        }

        /* ====== เมนูหลัก ====== */
        #main-navbar .nav-link {
            color: #000 !important;
            font-weight: 600;
            position: relative;
            transition: color 0.25s ease-in-out;
        }

        #main-navbar .nav-link:hover {
            color: #ff4fa5 !important;
        }

        #main-navbar .nav-link::after {
            content: "";
            position: absolute;
            width: 0%;
            height: 2px;
            left: 50%;
            bottom: 0;
            background: #ff4fa5;
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }

        #main-navbar .nav-link:hover::after {
            width: 80%;
        }

        /* ====== Dropdown ====== */
        #main-navbar .dropdown-menu {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            animation: fadeInDropdown 0.3s ease-in;
        }

        #main-navbar .dropdown-item {
            color: #333;
            font-weight: 500;
        }

        #main-navbar .dropdown-item:hover {
            background: linear-gradient(to right, #ffe1f5, #e7d5ff);
            color: #ff3fa3 !important;
        }

        /* toggle menu */
        .navbar-toggler {
            border: none;
        }

        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='%23000' viewBox='0 0 30 30'%3E%3Cpath stroke='rgba(0,0,0,0.7)' stroke-width='2' stroke-linecap='round' stroke-miterlimit='10' d='M4 7h22M4 15h22M4 23h22'/%3E%3C/svg%3E");
        }

        /* animations */
        @keyframes fadeInBody {
            from {opacity: 0; transform: translateY(10px);}
            to {opacity: 1; transform: translateY(0);}
        }

        @keyframes fadeInNavbar {
            from {opacity: 0; transform: translateY(-15px);}
            to {opacity: 1; transform: translateY(0);}
        }

        @keyframes fadeInDropdown {
            from {opacity: 0; transform: translateY(-5px);}
            to {opacity: 1; transform: translateY(0);}
        }

        main.container {
            margin-top: 70px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg fixed-top" id="main-navbar">
        <a class="navbar-brand" href="index.php">CONCERTNAJA (คอนเสิร์ตนะจ๊ะ)</a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarCollapse">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarCollapse">
            <ul class="navbar-nav mr-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">หน้าแรก</a></li>
                <li class="nav-item"><a class="nav-link" href="concerts.php">คอนเสิร์ตทั้งหมด</a></li>
                <li class="nav-item"><a class="nav-link" href="products.php">สินค้า</a></li>
                <li class="nav-item"><a class="nav-link" href="artists.php">ศิลปิน</a></li>
            </ul>
            <ul class="navbar-nav ml-auto">
                <?php if ($is_logged_in): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-toggle="dropdown">
                            👋 สวัสดี, <?php echo htmlspecialchars($username); ?>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right">
                            <a class="dropdown-item" href="profile.php">โปรไฟล์และตั๋วของฉัน</a>
                            <a class="dropdown-item" href="edit_profile.php">แก้ไขโปรไฟล์</a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="logout.php">ออกจากระบบ</a>
                        </div>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php">เข้าสู่ระบบ / ลงทะเบียน</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <main class="container mt-5">
