
<?php
require_once "config/database.php";

echo "<h3>ตรวจสอบการเชื่อมต่อฐานข้อมูล</h3>";

$result = $conn->query("SELECT DATABASE() AS db");
$row = $result->fetch_assoc();

echo "ฐานข้อมูลที่เชื่อมต่อ: " . htmlspecialchars($row["db"]);

echo "<br><br>ตรวจสอบตาราง users:<br>";

$result = $conn->query("SELECT id, fullname, username, email, role FROM users");

if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>ID</th><th>ชื่อ</th><th>Username</th><th>Email</th><th>Role</th></tr>";

    while ($user = $result->fetch_assoc()) {
        echo "<tr>";
        foreach ($user as $value) {
            echo "<td>" . htmlspecialchars($value ?? "") . "</td>";
        }
        echo "</tr>";
    }

    echo "</table>";
} else {
    echo "ยังไม่มีบัญชีในตาราง users";
}
?>
