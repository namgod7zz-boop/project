
<?php
$host = "localhost";
$user = "root";
$pass = "0661032048"; // ใส่รหัสผ่าน MySQL ของ AppServ
$dbname = "librarysystem";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("เชื่อมต่อฐานข้อมูลไม่สำเร็จ: " .
        $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>
