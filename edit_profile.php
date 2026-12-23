<?php
session_start();
require_once 'db_config.php';

// 1. ตรวจสอบสิทธิ์การเข้าถึง: ผู้ใช้ต้องล็อกอินแล้วเท่านั้น
if (!isset($_SESSION['user_id'])) {
    header("location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$email = $new_username = $new_email = "";
$username_err = $email_err = $password_err = $success_msg = "";

// 2. ดึงข้อมูลปัจจุบันของผู้ใช้
$sql_fetch = "SELECT username, email, password_hash FROM users WHERE user_id = ?";
$stmt_fetch = mysqli_prepare($link, $sql_fetch);
mysqli_stmt_bind_param($stmt_fetch, "i", $user_id);
mysqli_stmt_execute($stmt_fetch);
mysqli_stmt_bind_result($stmt_fetch, $current_username, $current_email, $current_hash);
mysqli_stmt_fetch($stmt_fetch);
mysqli_stmt_close($stmt_fetch);

$new_username = $current_username;
$new_email = $current_email;

// 3. Logic การประมวลผลฟอร์ม (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // --- A. แก้ไขชื่อผู้ใช้และอีเมล ---
    if (isset($_POST['update_info'])) {
        $input_username = trim($_POST['username']);
        $input_email = trim($_POST['email']);

        if ($input_username !== $current_username) {
            $sql_check_user = "SELECT user_id FROM users WHERE username = ? AND user_id <> ?";
            $stmt_check_user = mysqli_prepare($link, $sql_check_user);
            mysqli_stmt_bind_param($stmt_check_user, "si", $input_username, $user_id);
            mysqli_stmt_execute($stmt_check_user);
            mysqli_stmt_store_result($stmt_check_user);
            if (mysqli_stmt_num_rows($stmt_check_user) >= 1) {
                $username_err = "ชื่อผู้ใช้นี้ถูกใช้ไปแล้ว";
            }
            mysqli_stmt_close($stmt_check_user);
        }

        if ($input_email !== $current_email) {
            $sql_check_email = "SELECT user_id FROM users WHERE email = ? AND user_id <> ?";
            $stmt_check_email = mysqli_prepare($link, $sql_check_email);
            mysqli_stmt_bind_param($stmt_check_email, "si", $input_email, $user_id);
            mysqli_stmt_execute($stmt_check_email);
            mysqli_stmt_store_result($stmt_check_email);
            if (mysqli_stmt_num_rows($stmt_check_email) >= 1) {
                $email_err = "อีเมลนี้ถูกใช้ไปแล้ว";
            }
            mysqli_stmt_close($stmt_check_email);
        }

        if (empty($username_err) && empty($email_err)) {
            $sql_update = "UPDATE users SET username = ?, email = ? WHERE user_id = ?";
            $stmt_update = mysqli_prepare($link, $sql_update);
            mysqli_stmt_bind_param($stmt_update, "ssi", $input_username, $input_email, $user_id);
            
            if (mysqli_stmt_execute($stmt_update)) {
                $_SESSION['username'] = $input_username; 
                $new_username = $input_username;
                $new_email = $input_email;
                $success_msg = "✅ ข้อมูลบัญชีของคุณถูกอัปเดตเรียบร้อยแล้ว!";
            } else {
                $success_msg = "❌ เกิดข้อผิดพลาดในการบันทึกข้อมูล";
            }
            mysqli_stmt_close($stmt_update);
        } else {
            $new_username = $input_username;
            $new_email = $input_email;
        }
    }

    // --- B. เปลี่ยนรหัสผ่าน ---
    if (isset($_POST['change_password'])) {
        $current_password = trim($_POST['current_password']);
        $new_password = trim($_POST['new_password']);
        $confirm_password = trim($_POST['confirm_password']);

        if (!password_verify($current_password, $current_hash)) {
            $password_err = "❌ รหัสผ่านปัจจุบันไม่ถูกต้อง";
        } elseif (strlen($new_password) < 6) {
            $password_err = "⚠️ รหัสผ่านใหม่ต้องมีอย่างน้อย 6 ตัวอักษร";
        } elseif ($new_password !== $confirm_password) {
            $password_err = "⚠️ รหัสผ่านใหม่ไม่ตรงกัน";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $sql_pw = "UPDATE users SET password_hash = ? WHERE user_id = ?";
            $stmt_pw = mysqli_prepare($link, $sql_pw);
            mysqli_stmt_bind_param($stmt_pw, "si", $hashed_password, $user_id);
            
            if (mysqli_stmt_execute($stmt_pw)) {
                $success_msg = "🔒 รหัสผ่านของคุณถูกเปลี่ยนเรียบร้อยแล้ว!";
            } else {
                $password_err = "❌ เกิดข้อผิดพลาดในการเปลี่ยนรหัสผ่าน";
            }
            mysqli_stmt_close($stmt_pw);
        }
    }
}

require_once 'includes/header.php';
?>

<style>
body {
    font-family: 'Prompt', sans-serif;
    background: linear-gradient(135deg, #f9e0ff, #fde2f8, #fceeff);
    min-height: 100vh;
    margin: 0;
    padding: 0;
}
.profile-container {
    max-width: 850px;
    margin: 50px auto;
    background: #fff;
    border-radius: 20px;
    padding: 40px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.08);
    animation: fadeIn 0.5s ease-in-out;
}
@keyframes fadeIn {
    from {opacity: 0;}
    to {opacity: 1;}
}
h1 {
    text-align: center;
    margin-bottom: 40px;
    color: #6a1b9a;
    font-weight: 700;
}
.btn-primary, .btn-secondary {
    border-radius: 10px;
    padding: 12px 18px;
    font-weight: 600;
}
.btn-primary {
    background: linear-gradient(90deg, #a259ff, #ff5ec9);
    border: none;
}
.btn-primary:hover {
    filter: brightness(1.1);
}
.btn-secondary {
    background: linear-gradient(90deg, #ff8ac9, #a259ff);
    border: none;
}
.alert {
    border-radius: 12px;
    padding: 15px;
    font-weight: 500;
}
</style>

<div class="profile-container">
    <h1>⚙️ แก้ไขโปรไฟล์</h1>

    <?php if (!empty($success_msg)): ?>
        <div class="alert alert-success text-center"><?php echo $success_msg; ?></div>
    <?php endif; ?>

    <div class="card p-4 mb-5 shadow-sm">
        <h4 class="mb-3">ข้อมูลบัญชี</h4>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group mb-3">
                <label>ชื่อผู้ใช้</label>
                <input type="text" name="username" class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($new_username); ?>" required>
                <span class="invalid-feedback"><?php echo $username_err; ?></span>
            </div>
            <div class="form-group mb-4">
                <label>อีเมล</label>
                <input type="email" name="email" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($new_email); ?>" required>
                <span class="invalid-feedback"><?php echo $email_err; ?></span>
            </div>
            <button type="submit" name="update_info" class="btn btn-primary w-100">💾 บันทึกข้อมูล</button>
        </form>
    </div>

    <div class="card p-4 shadow-sm">
        <h4 class="mb-3">เปลี่ยนรหัสผ่าน</h4>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <?php if (!empty($password_err)): ?>
                <div class="alert alert-danger"><?php echo $password_err; ?></div>
            <?php endif; ?>
            <div class="form-group mb-3">
                <label>รหัสผ่านปัจจุบัน</label>
                <input type="password" name="current_password" class="form-control" placeholder="ใส่รหัสผ่านเดิมของคุณ" required>
            </div>
            <div class="form-group mb-3">
                <label>รหัสผ่านใหม่</label>
                <input type="password" name="new_password" class="form-control" placeholder="รหัสผ่านใหม่ (อย่างน้อย 6 ตัวอักษร)" required>
            </div>
            <div class="form-group mb-4">
                <label>ยืนยันรหัสผ่านใหม่</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="พิมพ์รหัสผ่านใหม่อีกครั้ง" required>
            </div>
            <button type="submit" name="change_password" class="btn btn-secondary w-100">🔑 เปลี่ยนรหัสผ่าน</button>
        </form>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
