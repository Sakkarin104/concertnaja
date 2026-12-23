<?php
require_once 'db_config.php';

if (isset($_SESSION['user_id'])) {
    header("location: profile.php");
    exit;
}

$username = $email = $password = $confirm_password = "";
$username_err = $email_err = $password_err = $confirm_password_err = "";
$register_success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // ตรวจสอบ Username
    if (empty(trim($_POST["username"]))) {
        $username_err = "กรุณาใส่ชื่อผู้ใช้";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', trim($_POST["username"]))) {
        $username_err = "ชื่อผู้ใช้ต้องมีเพียงตัวอักษรภาษาอังกฤษ, ตัวเลข, และขีดล่างเท่านั้น";
    } else {
        $sql = "SELECT user_id FROM users WHERE username = ?";
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $param_username);
            $param_username = trim($_POST["username"]);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_store_result($stmt);
                if (mysqli_stmt_num_rows($stmt) == 1) {
                    $username_err = "ชื่อผู้ใช้นี้ถูกใช้งานไปแล้ว";
                } else {
                    $username = trim($_POST["username"]);
                }
            }
            mysqli_stmt_close($stmt);
        }
    }

    // ตรวจสอบ Email
    if (empty(trim($_POST["email"]))) {
        $email_err = "กรุณาใส่อีเมล";
    } elseif (!filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL)) {
        $email_err = "รูปแบบอีเมลไม่ถูกต้อง";
    } else {
        $sql = "SELECT user_id FROM users WHERE email = ?";
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $param_email);
            $param_email = trim($_POST["email"]);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_store_result($stmt);
                if (mysqli_stmt_num_rows($stmt) == 1) {
                    $email_err = "อีเมลนี้ถูกใช้งานไปแล้ว";
                } else {
                    $email = trim($_POST["email"]);
                }
            }
            mysqli_stmt_close($stmt);
        }
    }

    // ตรวจสอบ Password
    if (empty(trim($_POST["password"]))) {
        $password_err = "กรุณาใส่รหัสผ่าน";
    } elseif (strlen(trim($_POST["password"])) < 6) {
        $password_err = "รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร";
    } else {
        $password = trim($_POST["password"]);
    }

    // ตรวจสอบ Confirm Password
    if (empty(trim($_POST["confirm_password"]))) {
        $confirm_password_err = "กรุณายืนยันรหัสผ่าน";
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if (empty($password_err) && ($password != $confirm_password)) {
            $confirm_password_err = "รหัสผ่านที่ยืนยันไม่ตรงกัน";
        }
    }

    // บันทึกข้อมูล
    if (empty($username_err) && empty($email_err) && empty($password_err) && empty($confirm_password_err)) {
        $sql = "INSERT INTO users (username, password_hash, email) VALUES (?, ?, ?)";
        if ($stmt = mysqli_prepare($link, $sql)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            mysqli_stmt_bind_param($stmt, "sss", $param_username, $param_password_hash, $param_email);
            $param_username = $username;
            $param_password_hash = $hashed_password;
            $param_email = $email;
            if (mysqli_stmt_execute($stmt)) {
                $register_success = "ลงทะเบียนสำเร็จแล้ว! คุณสามารถเข้าสู่ระบบได้ทันที";
                $username = $email = "";
            } else {
                echo "มีบางอย่างผิดพลาด กรุณาลองใหม่ภายหลัง";
            }
            mysqli_stmt_close($stmt);
        }
    }
}
require_once 'includes/header.php';
?>

<style>
    /* พื้นหลังและฟอนต์ */
    body {
        background: linear-gradient(135deg, #e8e9ff, #fff0f7);
        font-family: 'Prompt', sans-serif;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    /* กล่องฟอร์ม */
    .container-register {
        flex: 1;
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 40px 20px;
    }

    .card {
        border: none;
        border-radius: 16px;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
        background: #fff;
        padding: 40px 45px;
        transition: all 0.3s ease;
        width: 100%;
        max-width: 480px;
    }

    .card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    }

    /* หัวข้อ */
    .card h2 {
        font-weight: 700;
        color: #3b2fc9;
        text-align: center;
        margin-bottom: 25px;
    }

    /* label */
    label {
        font-weight: 600;
        color: #333;
        margin-bottom: 5px;
    }

    /* input */
    .form-control {
        border-radius: 10px;
        border: 1.5px solid #ccc;
        padding: 10px 12px;
        transition: all 0.25s ease;
    }

    .form-control:focus {
        border-color: #3b2fc9;
        box-shadow: 0 0 0 0.15rem rgba(59, 47, 201, 0.25);
    }

    /* ปุ่ม */
    .btn-success {
        background: linear-gradient(90deg, #5a4ff3, #9d6dfc);
        border: none;
        border-radius: 10px;
        padding: 10px;
        font-weight: 600;
        transition: 0.3s;
    }

    .btn-success:hover {
        background: linear-gradient(90deg, #4b41e2, #8a5ff5);
        transform: translateY(-2px);
    }

    /* แจ้งเตือน */
    .alert-success {
        border-radius: 10px;
        background: #e6f9ee;
        border: 1px solid #9fe3b1;
        color: #256b38;
        font-weight: 500;
    }

    /* ลิงก์ */
    p a {
        color: #5a4ff3;
        font-weight: 600;
        text-decoration: none;
    }

    p a:hover {
        text-decoration: underline;
    }

    /* invalid message */
    .invalid-feedback {
        font-size: 0.9rem;
        color: #e63946;
    }

    /* Footer */
    footer {
        background: linear-gradient(90deg, #f8c8dc, #c8d8ff);
        text-align: center;
        padding: 12px;
        font-size: 14px;
        font-weight: 500;
        color: #333;
        border-top: 1px solid rgba(0, 0, 0, 0.1);
        margin-top: auto;
    }

    footer a {
        color: #5a4ff3;
        font-weight: 600;
        text-decoration: none;
    }

    footer a:hover {
        text-decoration: underline;
    }

    @media (max-width: 768px) {
        .card {
            padding: 30px 25px;
        }
    }
</style>

<div class="container-register">
    <div class="card">
        <h2>ลงทะเบียนบัญชี ConcertNaja</h2>

        <?php if (!empty($register_success)): ?>
            <div class="alert alert-success"><?php echo $register_success; ?></div>
        <?php endif; ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label>ชื่อผู้ใช้</label>
                <input type="text" name="username" class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($username); ?>">
                <span class="invalid-feedback"><?php echo $username_err; ?></span>
            </div>
            <div class="form-group">
                <label>อีเมล</label>
                <input type="text" name="email" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($email); ?>">
                <span class="invalid-feedback"><?php echo $email_err; ?></span>
            </div>
            <div class="form-group">
                <label>รหัสผ่าน</label>
                <input type="password" name="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>">
                <span class="invalid-feedback"><?php echo $password_err; ?></span>
            </div>
            <div class="form-group">
                <label>ยืนยันรหัสผ่าน</label>
                <input type="password" name="confirm_password" class="form-control <?php echo (!empty($confirm_password_err)) ? 'is-invalid' : ''; ?>">
                <span class="invalid-feedback"><?php echo $confirm_password_err; ?></span>
            </div>
            <div class="form-group mt-3">
                <input type="submit" class="btn btn-success btn-block w-100" value="ลงทะเบียน">
            </div>
            <p class="text-center mt-3">มีบัญชีอยู่แล้ว? <a href="login.php">เข้าสู่ระบบ</a></p>
        </form>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>