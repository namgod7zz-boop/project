<?php
require_once "config/database.php";

$username = "admin";
$password = "Admin@1234";
$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "UPDATE users
     SET password = ?
     WHERE username = ? AND role = 'admin'"
);

$stmt->bind_param("ss", $hash, $username);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo "รีเซ็ตรหัสผ่านสำเร็จ";
    } else {
        echo "ไม่พบ Admin หรือไม่มีข้อมูลเปลี่ยนแปลง";
    }
} else {
    echo "เกิดข้อผิดพลาด: " . htmlspecialchars($stmt->error);
}
?>