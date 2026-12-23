
<?php
require_once "config/database.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $fullname = trim($_POST["fullname"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (
        $fullname == "" ||
        $username == "" ||
        $email == "" ||
        $password == ""
    ) {

        $message = "กรุณากรอกข้อมูลให้ครบ";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "รูปแบบอีเมลไม่ถูกต้อง";
        $messageType = "error";

    } elseif (strlen($password) < 8) {

        $message = "รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร";
        $messageType = "error";

    } elseif (strlen($username) < 4) {

        $message = "ชื่อผู้ใช้ต้องมีอย่างน้อย 4 ตัวอักษร";
        $messageType = "error";

    } else {

        // ตรวจสอบ Username และ Email ซ้ำ
        $check = $conn->prepare(
            "SELECT id FROM users
             WHERE username = ? OR email = ?"
        );

        $check->bind_param("ss", $username, $email);
        $check->execute();

        $duplicate = $check->get_result();

        if ($duplicate->num_rows > 0) {

            $message = "ชื่อผู้ใช้หรืออีเมลนี้ถูกใช้งานแล้ว";
            $messageType = "error";

        } else {

            // เข้ารหัสรหัสผ่าน
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // กำหนดสิทธิ์เป็นสมาชิกทั่วไปเท่านั้น
            $role = "member";

            $stmt = $conn->prepare(
                "INSERT INTO users
                (fullname, username, email, password, role)
                VALUES (?, ?, ?, ?, ?)"
            );

            if (!$stmt) {

                $message = "เกิดข้อผิดพลาดในการเตรียมข้อมูล";
                $messageType = "error";

            } else {

                $stmt->bind_param(
                    "sssss",
                    $fullname,
                    $username,
                    $email,
                    $hash,
                    $role
                );

                if ($stmt->execute()) {

                    header("Location: login.php?registered=success");
                    exit();

                } else {

                    if ($stmt->errno == 1062) {
                        $message = "ชื่อผู้ใช้หรืออีเมลนี้ถูกใช้งานแล้ว";
                    } else {
                        $message = "ไม่สามารถสมัครสมาชิกได้";
                    }

                    $messageType = "error";
                }

                $stmt->close();
            }
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>สมัครสมาชิก | Library</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

<style>
body {
    background: linear-gradient(135deg, #e3f2fd, #bbdefb);
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    font-family: Arial, sans-serif;
    padding: 20px;
}

.register-box {
    background: white;
    width: 100%;
    max-width: 430px;
    padding: 35px;
    border-radius: 18px;
    box-shadow: 0 8px 25px rgba(0,0,0,.1);
}

.logo {
    font-size: 48px;
    text-align: center;
}

h2 {
    text-align: center;
    font-weight: bold;
    color: #1565c0;
}

.form-control {
    padding: 12px;
    border-radius: 8px;
}

.btn-register {
    background: #1565c0;
    color: white;
    width: 100%;
    padding: 12px;
    border: none;
    border-radius: 8px;
    font-weight: bold;
}

.btn-register:hover {
    background: #0d47a1;
    color: white;
}

.role-info {
    background: #e3f2fd;
    padding: 12px;
    border-radius: 8px;
    color: #1565c0;
    font-size: 14px;
}
</style>
</head>

<body>

<div class="register-box">

    <div class="logo">📚</div>

    <h2>สมัครสมาชิก</h2>

    <p class="text-center text-muted">
        ระบบยืม-คืนหนังสือออนไลน์
    </p>

    <?php if ($message != ""): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="role-info mb-3">
        👤 บัญชีที่สมัครใหม่จะได้รับสิทธิ์สมาชิกทั่วไป (User)
    </div>

    <form method="POST">

        <div class="mb-3">
            <label class="form-label">ชื่อ-นามสกุล</label>
            <input type="text"
                   name="fullname"
                   class="form-control"
                   placeholder="กรอกชื่อ-นามสกุล"
                   required>
        </div>

        <div class="mb-3">
            <label class="form-label">ชื่อผู้ใช้</label>
            <input type="text"
                   name="username"
                   class="form-control"
                   placeholder="อย่างน้อย 4 ตัวอักษร"
                   minlength="4"
                   required>
        </div>

        <div class="mb-3">
            <label class="form-label">อีเมล</label>
            <input type="email"
                   name="email"
                   class="form-control"
                   placeholder="example@gmail.com"
                   required>
        </div>

        <div class="mb-4">
            <label class="form-label">รหัสผ่าน</label>
            <input type="password"
                   name="password"
                   class="form-control"
                   placeholder="อย่างน้อย 8 ตัวอักษร"
                   minlength="8"
                   required>
        </div>

        <button type="submit" class="btn-register">
            สมัครสมาชิก
        </button>

    </form>

    <div class="text-center mt-4">
        มีบัญชีอยู่แล้ว?
        <a href="login.php" class="text-primary text-decoration-none">
            เข้าสู่ระบบ
        </a>
    </div>

</div>

</body>
</html>
