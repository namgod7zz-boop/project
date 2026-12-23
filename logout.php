<?php
session_start();

// ล้างข้อมูล Session ทั้งหมด
$_SESSION = [];

// ทำลาย Session
session_destroy();

// กลับไปหน้า Login
header("Location: login.php");
exit();
?>
