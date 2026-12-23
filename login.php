
<?php
session_start();
require_once "config/database.php";

$message = "";
if (isset($_GET["registered"]) && $_GET["registered"] == "success") {
    $message = "สมัครสมาชิกสำเร็จ กรุณาเข้าสู่ระบบ";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username == "" || $password == "") {

        $message = "กรุณากรอกข้อมูลให้ครบ";

    } else {

        $stmt = $conn->prepare(
            "SELECT id, fullname, username, password, role
             FROM users
             WHERE username = ? OR email = ?"
        );

        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows == 1) {

            $user = $result->fetch_assoc();

            if (password_verify($password, $user["password"])) {

                // ป้องกัน Session Fixation
                session_regenerate_id(true);

                // บันทึกข้อมูล Session
                $_SESSION["user_id"] = $user["id"];
                $_SESSION["fullname"] = $user["fullname"];
                $_SESSION["username"] = $user["username"];
                $_SESSION["role"] = $user["role"];

                // แยกสิทธิ์ Admin และ User
                if ($user["role"] == "admin") {

                    header("Location: admin/dashboard.php");
                    exit();

                } elseif ($user["role"] == "member") {

                    header("Location: user/dashboard.php");
                    exit();

                } else {

                    session_unset();
                    session_destroy();
                    $message = "บัญชีนี้ไม่มีสิทธิ์เข้าใช้งาน";

                }

            } else {

                $message = "รหัสผ่านไม่ถูกต้อง";

            }

        } else {

            $message = "ไม่พบชื่อผู้ใช้หรืออีเมล";

        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>เข้าสู่ระบบ | Library</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

<style>
body {
    background: linear-gradient(135deg, #e3f2fd, #bbdefb);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: Arial, sans-serif;
}

.login-box {
    background: white;
    width: 100%;
    max-width: 420px;
    padding: 40px;
    border-radius: 18px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.logo {
    font-size: 50px;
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

.btn-login {
    background: #1565c0;
    color: white;
    width: 100%;
    padding: 12px;
    border-radius: 8px;
    border: none;
    font-weight: bold;
    transition: 0.3s;
}

.btn-login:hover {
    background: #0d47a1;
    color: white;
}

.login-box a {
    text-decoration: none;
}

</style>
</head>

<body>

<div class="login-box">

    <div class="logo">📚</div>

    <h2>เข้าสู่ระบบ</h2>

    <p class="text-center text-muted">
        ระบบยืม-คืนหนังสือออนไลน์
    </p>

    <?php if ($message != ""): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="mb-3">

            <label class="form-label">
                ชื่อผู้ใช้หรืออีเมล
            </label>

            <input type="text"
                   name="username"
                   class="form-control"
                   placeholder="กรอกชื่อผู้ใช้หรืออีเมล"
                   autocomplete="username"
                   required>

        </div>

        <div class="mb-4">

            <label class="form-label">
                รหัสผ่าน
            </label>

            <input type="password"
                   name="password"
                   class="form-control"
                   placeholder="กรอกรหัสผ่าน"
                   autocomplete="current-password"
                   required>

        </div>

        <button type="submit" class="btn-login">
            เข้าสู่ระบบ
        </button>

    </form>

    <div class="text-center mt-4">

        <span>ยังไม่มีบัญชี?</span>

        <a href="register.php"
           class="text-primary">
            สมัครสมาชิก
        </a>

    </div>
</div>

</body>
</html>
