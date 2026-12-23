<?php
require_once "config/database.php";

$fullname = "Administrator";
$username = "admin";
$email = "admin@gmail.com";
$password = "Admin@1234";

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "INSERT INTO users
    (fullname, username, email, password, role)
    VALUES (?, ?, ?, ?, 'admin')"
);

$stmt->bind_param(
    "ssss",
    $fullname,
    $username,
    $email,
    $hash
);

if ($stmt->execute()) {
    echo "สร้างบัญชี Admin สำเร็จ!";
} else {
    echo "เกิดข้อผิดพลาด: " . htmlspecialchars($stmt->error);
}
?>