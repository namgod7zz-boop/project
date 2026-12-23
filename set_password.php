<?php
require_once "config/database.php";

// ตั้งค่าบัญชี Admin
$username = "admin";
$password = "Admin@1234";

// แปลงรหัสผ่านเป็น Hash
$hash = password_hash($password, PASSWORD_DEFAULT);

// อัปเดตรหัสผ่านและสิทธิ์ Admin
$stmt = $conn->prepare(
    "UPDATE users SET password = ?, role = 'admin'
     WHERE username = ?"
);

$stmt->bind_param("ss", $hash, $username);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo "ตั้งรหัสผ่าน Admin สำเร็จ";
} else {
    echo "ไม่พบบัญชี admin หรือไม่มีข้อมูลเปลี่ยนแปลง";
}
?>
