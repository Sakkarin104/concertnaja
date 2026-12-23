<?php
ob_start(); // ✅ ป้องกัน header already sent
session_start();
require_once 'db_config.php';

// ✅ ตรวจสอบเมื่อผู้ใช้กดปุ่มล็อกอิน
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username_or_email = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    $sql = "SELECT user_id, username, password_hash FROM users WHERE username = ? OR email = ?";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $username_or_email, $username_or_email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        if (password_verify($password, $row["password_hash"])) {
            $_SESSION["user_id"] = $row["user_id"];
            $_SESSION["username"] = $row["username"];
            header("Location: index.php");
            exit;
        } else {
            $error = "❌ รหัสผ่านไม่ถูกต้อง";
        }
    } else {
        $error = "⚠️ ไม่พบบัญชีผู้ใช้นี้ในระบบ";
    }
    mysqli_stmt_close($stmt);
}
// ไม่ปิดการเชื่อมต่อที่นี่ เพราะ includes/footer.php เป็นตัวปิดให้ตอนท้ายหน้า

// ✅ include header หลังจากตรวจสอบ login เสร็จแล้ว
require_once 'includes/header.php';
?>

<style>
    body {
        font-family: 'Prompt', sans-serif;
        background: linear-gradient(135deg, #f9e0ff, #fde2f8, #fceeff);
        min-height: 100vh;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        animation: fadeIn 0.8s ease-in-out;
    }

    @keyframes fadeIn { from {opacity: 0;} to {opacity: 1;} }

    .login-card {
        background: #fff;
        width: 520px;
        margin: 7% auto;
        border-radius: 22px;
        padding: 60px 55px;
        box-shadow: 0 10px 45px rgba(0, 0, 0, 0.08);
        animation: popIn 0.6s ease-out;
    }

    @keyframes popIn { from {transform: scale(0.95); opacity: 0;} to {transform: scale(1); opacity: 1;} }

    .login-card h3 {
        font-weight: 700;
        text-align: center;
        margin-bottom: 10px;
        font-size: 1.7rem;
    }

    .login-card small {
        display: block;
        text-align: center;
        color: #555;
        margin-bottom: 35px;
        font-size: 0.95rem;
    }

    .form-group label { font-weight: 500; margin-bottom: 5px; }

    .form-control {
        border-radius: 10px;
        padding: 12px;
        border: 1px solid #ddd;
        transition: all 0.2s ease;
    }

    .form-control:focus {
        border-color: #a259ff;
        box-shadow: 0 0 0 3px rgba(162, 89, 255, 0.2);
    }

    .btn-login {
        background: linear-gradient(90deg, #a259ff, #ff5ec9);
        border: none;
        color: white;
        width: 100%;
        padding: 13px;
        border-radius: 12px;
        font-weight: 600;
        font-size: 1.05rem;
        transition: all 0.3s ease;
    }

    .btn-login:hover {
        filter: brightness(1.1);
        transform: translateY(-2px);
    }

    .register-link {
        text-align: center;
        margin-top: 25px;
    }

    .register-link a {
        color: #a259ff;
        font-weight: 600;
        text-decoration: none;
    }

    .register-link a:hover {
        color: #ff5ec9;
        text-decoration: underline;
    }
</style>

<div class="login-card">
    <h3>เข้าสู่ระบบ 🎟️</h3>
    <small>ยินดีต้อนรับกลับสู่ <strong>ConcertNaja</strong></small>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger text-center"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form action="login.php" method="POST">
        <div class="form-group">
            <label for="username">ชื่อผู้ใช้ หรือ อีเมล</label>
            <input type="text" class="form-control" name="username" id="username" placeholder="กรอกชื่อผู้ใช้หรืออีเมล" required>
        </div>
        <div class="form-group mt-3">
            <label for="password">รหัสผ่าน</label>
            <input type="password" class="form-control" name="password" id="password" placeholder="รหัสผ่าน" required>
        </div>
        <button type="submit" class="btn-login mt-4">เข้าสู่ระบบ</button>
    </form>

    <div class="register-link">
        <p>ยังไม่มีบัญชี? <a href="register.php">ลงทะเบียนที่นี่</a></p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
<?php ob_end_flush(); ?>
