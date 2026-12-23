
<?php
session_start();

/* เชื่อมต่อฐานข้อมูล */
$conn = new mysqli("localhost", "root", "0661032048", "librarysystem");
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("เชื่อมต่อฐานข้อมูลไม่สำเร็จ");
}

/* ตรวจสอบจำนวนข้อมูลอย่างปลอดภัย */
function countData($conn, $table) {
    $allowed = ['books', 'members', 'borrowings'];

    if (!in_array($table, $allowed)) {
        return 0;
    }

    $check = $conn->query("SHOW TABLES LIKE '$table'");

    if (!$check || $check->num_rows == 0) {
        return 0;
    }

    $result = $conn->query("SELECT COUNT(*) AS total FROM `$table`");

    if (!$result) {
        return 0;
    }

    return $result->fetch_assoc()['total'];
}

$books = countData($conn, 'books');
$members = countData($conn, 'members');
$borrowings = countData($conn, 'borrowings');

$username = $_SESSION['username'] ?? 'ผู้ดูแลระบบ';
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Library Management System</title>

<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Prompt', sans-serif;
}

body {
    background: #f4f6fb;
    color: #263247;
}

/* Sidebar */
.sidebar {
    width: 260px;
    height: 100vh;
    background: #172554;
    position: fixed;
    left: 0;
    top: 0;
    padding: 25px 18px;
    color: white;
}

.logo {
    font-size: 23px;
    font-weight: 700;
    margin-bottom: 40px;
    text-align: center;
}

.logo i {
    color: #60a5fa;
    margin-right: 8px;
}

.menu-title {
    color: #94a3b8;
    font-size: 12px;
    margin: 20px 12px 12px;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 14px;
    color: #cbd5e1;
    text-decoration: none;
    padding: 13px 15px;
    border-radius: 10px;
    margin-bottom: 8px;
    transition: .3s;
}

.menu a:hover,
.menu a.active {
    background: #2563eb;
    color: white;
}

.menu a i {
    width: 20px;
}

/* Main */
.main {
    margin-left: 260px;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 35px;
}

.topbar h2 {
    font-size: 25px;
    font-weight: 600;
}

.profile {
    display: flex;
    align-items: center;
    gap: 12px;
    background: white;
    padding: 10px 18px;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,.04);
}

.avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #dbeafe;
    color: #2563eb;
    display: flex;
    justify-content: center;
    align-items: center;
}

/* Welcome */
.welcome {
    background: linear-gradient(120deg, #2563eb, #1e40af);
    color: white;
    padding: 30px;
    border-radius: 18px;
    margin-bottom: 30px;
}

.welcome h2 {
    font-size: 25px;
    margin-bottom: 8px;
}

.welcome p {
    color: #dbeafe;
}

/* Statistics */
.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 16px;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
}

.card-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.card-icon {
    width: 50px;
    height: 50px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
}

.blue {
    background: #dbeafe;
    color: #2563eb;
}

.green {
    background: #dcfce7;
    color: #16a34a;
}

.orange {
    background: #ffedd5;
    color: #ea580c;
}

.card h3 {
    font-size: 30px;
    margin-top: 20px;
}

.card p {
    color: #64748b;
    font-size: 14px;
}

/* Quick Menu */
.section-title {
    font-size: 20px;
    margin-bottom: 18px;
}

.quick-menu {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.quick-item {
    background: white;
    padding: 25px;
    border-radius: 15px;
    text-decoration: none;
    color: #263247;
    transition: .3s;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
}

.quick-item:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,.08);
}

.quick-item i {
    font-size: 27px;
    color: #2563eb;
    margin-bottom: 15px;
}

.quick-item h3 {
    font-size: 17px;
    margin-bottom: 5px;
}

.quick-item p {
    color: #64748b;
    font-size: 13px;
}

/* Responsive */
@media(max-width: 900px) {
    .sidebar {
        width: 75px;
        padding: 20px 10px;
    }

    .logo {
        font-size: 0;
    }

    .logo i {
        font-size: 24px;
    }

    .menu a {
        justify-content: center;
    }

    .menu a span,
    .menu-title {
        display: none;
    }

    .main {
        margin-left: 75px;
    }

    .stats,
    .quick-menu {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 550px) {
    .main {
        padding: 15px;
    }

    .stats,
    .quick-menu {
        grid-template-columns: 1fr;
    }

    .topbar h2 {
        font-size: 19px;
    }
}
</style>
</head>

<body>

<!-- Sidebar -->
<div class="sidebar">

    <div class="logo">
        <i class="fa-solid fa-book-open"></i>
        LIBRARY
    </div>

    <div class="menu-title">MAIN MENU</div>

    <div class="menu">
        <a href="index.php" class="active">
            <i class="fa-solid fa-house"></i>
            <span>หน้าหลัก</span>
        </a>

        <a href="books.php">
            <i class="fa-solid fa-book"></i>
            <span>จัดการหนังสือ</span>
        </a>

        <a href="members.php">
            <i class="fa-solid fa-users"></i>
            <span>จัดการสมาชิก</span>
        </a>

        <a href="borrow.php">
            <i class="fa-solid fa-hand-holding-book"></i>
            <span>ยืมหนังสือ</span>
        </a>

        <a href="return.php">
            <i class="fa-solid fa-rotate-left"></i>
            <span>คืนหนังสือ</span>
        </a>
    </div>

    <div class="menu-title">SYSTEM</div>

    <div class="menu">
        <a href="logout.php">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>ออกจากระบบ</span>
        </a>
    </div>

</div>

<!-- Main Content -->
<div class="main">

    <div class="topbar">
        <h2>Dashboard</h2>

        <div class="profile">
            <div class="avatar">
                <i class="fa-solid fa-user"></i>
            </div>

            <div>
                <strong><?= htmlspecialchars($username) ?></strong>
                <p style="font-size:12px;color:#64748b;">
                    Administrator
                </p>
            </div>
        </div>
    </div>

    <!-- Welcome -->
    <div class="welcome">
        <h2>ยินดีต้อนรับสู่ระบบห้องสมุด</h2>
        <p>Library Management System</p>
        <p>ระบบจัดการข้อมูลหนังสือและสมาชิกภายในห้องสมุด</p>
    </div>

    <!-- Statistics -->
    <h2 class="section-title">ภาพรวมระบบ</h2>

    <div class="stats">

        <div class="card">
            <div class="card-top">
                <p>หนังสือทั้งหมด</p>
                <div class="card-icon blue">
                    <i class="fa-solid fa-book"></i>
                </div>
            </div>
            <h3><?= number_format($books) ?></h3>
            <p>รายการหนังสือในระบบ</p>
        </div>

        <div class="card">
            <div class="card-top">
                <p>สมาชิกทั้งหมด</p>
                <div class="card-icon green">
                    <i class="fa-solid fa-users"></i>
                </div>
            </div>
            <h3><?= number_format($members) ?></h3>
            <p>จำนวนสมาชิกห้องสมุด</p>
        </div>

        <div class="card">
            <div class="card-top">
                <p>รายการยืมทั้งหมด</p>
                <div class="card-icon orange">
                    <i class="fa-solid fa-book-open-reader"></i>
                </div>
            </div>
            <h3><?= number_format($borrowings) ?></h3>
            <p>รายการยืมในระบบ</p>
        </div>

    </div>

    <!-- Quick Menu -->
    <h2 class="section-title">เมนูจัดการระบบ</h2>

    <div class="quick-menu">

        <a href="books.php" class="quick-item">
            <i class="fa-solid fa-book"></i>
            <h3>จัดการหนังสือ</h3>
            <p>เพิ่ม ลบ แก้ไข และค้นหาหนังสือ</p>
        </a>

        <a href="members.php" class="quick-item">
            <i class="fa-solid fa-users"></i>
            <h3>จัดการสมาชิก</h3>
            <p>จัดการข้อมูลสมาชิกห้องสมุด</p>
        </a>

        <a href="borrow.php" class="quick-item">
            <i class="fa-solid fa-hand-holding-book"></i>
            <h3>ยืมหนังสือ</h3>
            <p>บันทึกข้อมูลการยืมหนังสือ</p>
        </a>

        <a href="return.php" class="quick-item">
            <i class="fa-solid fa-rotate-left"></i>
            <h3>คืนหนังสือ</h3>
            <p>จัดการรายการคืนหนังสือ</p>
        </a>

        <a href="reports.php" class="quick-item">
            <i class="fa-solid fa-chart-column"></i>
            <h3>รายงาน</h3>
            <p>ดูข้อมูลและสถิติการใช้งาน</p>
        </a>

        <a href="logout.php" class="quick-item">
            <i class="fa-solid fa-right-from-bracket"></i>
            <h3>ออกจากระบบ</h3>
            <p>ออกจากบัญชีผู้ใช้งาน</p>
        </a>

    </div>

</div>

</body>
</html>
