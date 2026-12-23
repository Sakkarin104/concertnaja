<?php
require_once 'db_config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['product_id'])) {
    $user_id = $_SESSION['user_id'];
    $product_id = intval($_POST['product_id']);

    // ตรวจสอบสินค้าว่ายังมีสต็อกไหม
    $sql = "SELECT stock, price FROM products WHERE product_id = ?";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $product = mysqli_fetch_assoc($result);

    if (!$product || $product['stock'] <= 0) {
        echo "<script>alert('สินค้าหมดหรือไม่พบสินค้า'); window.location='products.php';</script>";
        exit;
    }

    // บันทึกการสั่งซื้อสินค้า
    $insert = "INSERT INTO product_orders (user_id, product_id, total_price, status, created_at)
               VALUES (?, ?, ?, 'pending', NOW())";
    $stmt2 = mysqli_prepare($link, $insert);
    mysqli_stmt_bind_param($stmt2, "iid", $user_id, $product_id, $product['price']);
    mysqli_stmt_execute($stmt2);

    // อัปเดตจำนวนสต็อก
    $update = "UPDATE products SET stock = stock - 1 WHERE product_id = ?";
    $stmt3 = mysqli_prepare($link, $update);
    mysqli_stmt_bind_param($stmt3, "i", $product_id);
    mysqli_stmt_execute($stmt3);

    echo "<script>alert('สั่งซื้อสินค้าสำเร็จแล้ว!'); window.location='profile.php';</script>";
    exit;
} else {
    header('Location: products.php');
    exit;
}
?>
