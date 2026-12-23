
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ตรวจสอบว่าผู้ใช้เข้าสู่ระบบแล้วหรือยัง
function requireLogin() {

    if (
        !isset($_SESSION["user_id"]) ||
        !isset($_SESSION["role"])
    ) {
        header("Location: /librarysystem/login.php");
        exit();
    }
}

// ตรวจสอบสิทธิ์ Admin หรือ Member
function requireRole($role) {

    requireLogin();

    // หากมีสิทธิ์ตรงกับหน้าที่เข้า ให้ใช้งานได้
    if ($_SESSION["role"] === $role) {
        return;
    }

    // หากไม่มีสิทธิ์ ให้แสดงข้อความแทนการ Redirect วนซ้ำ
    http_response_code(403);
    exit("คุณไม่มีสิทธิ์เข้าใช้งานหน้านี้");
}

?>
