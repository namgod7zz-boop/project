
<?php
session_start();

// เชื่อมต่อฐานข้อมูล
$conn = new mysqli("localhost", "root", "0661032048", "librarysystem");
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("เชื่อมต่อฐานข้อมูลไม่สำเร็จ");
}

$message = "";
$error = "";

// เพิ่ม / แก้ไขสมาชิก
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {

        $id = (int)($_POST['id'] ?? 0);
        $fullname = trim($_POST['fullname'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'member';

        if ($fullname === '' || $username === '') {
            $error = "กรุณากรอกชื่อและ Username";
        } elseif (!in_array($role, ['admin', 'member'], true)) {
            $error = "ระดับสิทธิ์ไม่ถูกต้อง";
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "รูปแบบอีเมลไม่ถูกต้อง";
        } elseif ($id === 0 && strlen($password) < 8) {
            $error = "รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร";
        } else {

            // ตรวจสอบ Username และ Email ซ้ำ
            $stmt = $conn->prepare(
                "SELECT id FROM users
                 WHERE (username=? OR (? <> '' AND email=?))
                 AND id<>?"
            );

            $stmt->bind_param("sssi", $username, $email, $email, $id);
            $stmt->execute();

            $duplicate = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if ($duplicate) {
                $error = "Username หรือ Email นี้ถูกใช้งานแล้ว";

            } else {

                if ($id > 0) {

                    if ($password !== '') {

                        if (strlen($password) < 8) {
                            $error = "รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร";
                        } else {

                            $hashedPassword = password_hash(
                                $password,
                                PASSWORD_DEFAULT
                            );

                            $stmt = $conn->prepare(
                                "UPDATE users SET
                                fullname=?, username=?, email=?,
                                password=?, role=?
                                WHERE id=?"
                            );

                            $stmt->bind_param(
                                "sssssi",
                                $fullname,
                                $username,
                                $email,
                                $hashedPassword,
                                $role,
                                $id
                            );

                            $message = "แก้ไขข้อมูลสมาชิกเรียบร้อยแล้ว";
                        }

                    } else {

                        $stmt = $conn->prepare(
                            "UPDATE users SET
                            fullname=?, username=?, email=?,
                            role=?
                            WHERE id=?"
                        );

                        $stmt->bind_param(
                            "ssssi",
                            $fullname,
                            $username,
                            $email,
                            $role,
                            $id
                        );

                        $message = "แก้ไขข้อมูลสมาชิกเรียบร้อยแล้ว";
                    }

                } else {

                    $hashedPassword = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $stmt = $conn->prepare(
                        "INSERT INTO users
                        (fullname, username, email, password, role)
                        VALUES (?, ?, ?, ?, ?)"
                    );

                    $stmt->bind_param(
                        "sssss",
                        $fullname,
                        $username,
                        $email,
                        $hashedPassword,
                        $role
                    );

                    $message = "เพิ่มสมาชิกเรียบร้อยแล้ว";
                }

                if (isset($stmt) && $stmt) {

                    if ($stmt->execute()) {
                        // ป้องกันการส่งฟอร์มซ้ำ
                        $stmt->close();
                        header("Location: members.php?success=" . urlencode($message));
                        exit;
                    } else {
                        $error = "เกิดข้อผิดพลาด: " . $stmt->error;
                        $message = "";
                        $stmt->close();
                    }
                }
            }
        }
    }

    // ลบสมาชิก
    if ($action === 'delete') {

        $id = (int)($_POST['id'] ?? 0);

        // ป้องกันการลบบัญชีตัวเอง
        $currentUserId = (int)($_SESSION['user_id'] ?? 0);

        if ($id === $currentUserId) {
            $error = "ไม่สามารถลบบัญชีที่กำลังใช้งานได้";
        } else {

            // ตรวจสอบประวัติการยืม
            $stmt = $conn->prepare(
                "SELECT COUNT(*) AS total
                 FROM borrowings WHERE user_id=?"
            );

            $stmt->bind_param("i", $id);
            $stmt->execute();

            $hasHistory = (int)$stmt->get_result()->fetch_assoc()['total'] > 0;
            $stmt->close();

            if ($hasHistory) {
                $error = "ไม่สามารถลบสมาชิกได้ เนื่องจากมีประวัติการยืมหนังสือ";
            } else {

                $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
                $stmt->bind_param("i", $id);

                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $message = "ลบสมาชิกเรียบร้อยแล้ว";
                } else {
                    $error = "ไม่สามารถลบสมาชิกได้";
                }

                $stmt->close();
            }
        }
    }
}

if (isset($_GET['success'])) {
    $message = $_GET['success'];
}

// ดึงข้อมูลสำหรับแก้ไข
$editMember = null;

if (isset($_GET['edit'])) {

    $id = (int)$_GET['edit'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $editMember = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// ค้นหาสมาชิก
$search = trim($_GET['search'] ?? '');

if ($search !== '') {

    $keyword = "%$search%";

    $stmt = $conn->prepare(
        "SELECT id, fullname, username, email, role, created_at
         FROM users
         WHERE fullname LIKE ?
         OR username LIKE ?
         OR email LIKE ?
         ORDER BY id DESC"
    );

    $stmt->bind_param("sss", $keyword, $keyword, $keyword);
    $stmt->execute();

    $members = $stmt->get_result();

} else {

    $members = $conn->query(
        "SELECT id, fullname, username, email, role, created_at
         FROM users ORDER BY id DESC"
    );
}

// สถิติสมาชิก
$stats = $conn->query(
    "SELECT
    COUNT(*) AS total,
    SUM(role='admin') AS admins,
    SUM(role='member') AS normal_members
    FROM users"
)->fetch_assoc();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>จัดการสมาชิก | Library System</title>

<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
* {
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Prompt',sans-serif;
}

body {
    background:#f4f6fb;
    color:#263247;
}

/* Sidebar */
.sidebar {
    width:250px;
    height:100vh;
    background:#172554;
    position:fixed;
    padding:25px 18px;
    color:white;
}

.logo {
    text-align:center;
    font-size:23px;
    font-weight:700;
    margin-bottom:40px;
}

.logo i {
    color:#60a5fa;
}

.menu-title {
    color:#94a3b8;
    font-size:12px;
    margin:20px 12px;
}

.menu a {
    display:flex;
    gap:14px;
    align-items:center;
    padding:13px 15px;
    color:#cbd5e1;
    text-decoration:none;
    border-radius:10px;
    margin-bottom:8px;
}

.menu a:hover,
.menu a.active {
    background:#2563eb;
    color:white;
}

.menu i {
    width:20px;
}

/* Main */
.main {
    margin-left:250px;
    padding:30px;
}

.topbar {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:30px;
}

.topbar h2 {
    font-size:25px;
}

.profile {
    background:white;
    padding:12px 18px;
    border-radius:12px;
    font-size:14px;
}

/* Statistics */
.stats {
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:20px;
    margin-bottom:25px;
}

.stat-card {
    background:white;
    padding:22px;
    border-radius:15px;
    box-shadow:0 3px 15px #00000008;
}

.stat-card p {
    color:#64748b;
    font-size:14px;
}

.stat-card h2 {
    margin-top:8px;
    font-size:27px;
}

.stat-card i {
    color:#2563eb;
    font-size:23px;
}

/* Content */
.content {
    display:grid;
    grid-template-columns:350px 1fr;
    gap:20px;
    align-items:start;
}

.panel {
    background:white;
    border-radius:15px;
    padding:24px;
    box-shadow:0 3px 15px #00000008;
}

.panel h3 {
    margin-bottom:20px;
    font-size:19px;
}

/* Form */
.form-group {
    margin-bottom:15px;
}

.form-group label {
    display:block;
    margin-bottom:7px;
    font-size:13px;
    font-weight:500;
}

.form-group input,
.form-group select {
    width:100%;
    padding:11px 13px;
    border:1px solid #e2e8f0;
    border-radius:9px;
    outline:none;
    font-size:13px;
    background:white;
}

.form-group input:focus,
.form-group select:focus {
    border-color:#2563eb;
}

/* Buttons */
.btn {
    border:none;
    padding:10px 14px;
    border-radius:9px;
    cursor:pointer;
    font-size:13px;
    text-decoration:none;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:7px;
}

.btn-primary {
    background:#2563eb;
    color:white;
}

.btn-secondary {
    background:#e2e8f0;
    color:#334155;
}

.btn-danger {
    background:#fee2e2;
    color:#dc2626;
}

.btn-edit {
    background:#dbeafe;
    color:#2563eb;
}

.btn:hover {
    opacity:.85;
}

.form-actions {
    display:flex;
    gap:8px;
}

/* Search */
.search-box {
    display:flex;
    gap:8px;
    margin-bottom:20px;
}

.search-box input {
    flex:1;
    min-width:0;
    padding:11px;
    border:1px solid #e2e8f0;
    border-radius:9px;
    outline:none;
}

/* Table */
.table-wrap {
    overflow-x:auto;
}

table {
    width:100%;
    border-collapse:collapse;
    min-width:650px;
}

th {
    background:#f8fafc;
    color:#64748b;
    font-size:12px;
    font-weight:500;
    text-align:left;
}

th, td {
    padding:14px 10px;
    border-bottom:1px solid #f1f5f9;
}

td {
    font-size:13px;
}

.avatar {
    width:38px;
    height:38px;
    background:#dbeafe;
    color:#2563eb;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
}

.member-info {
    display:flex;
    align-items:center;
    gap:10px;
}

.role {
    padding:5px 11px;
    border-radius:20px;
    font-size:11px;
}

.admin {
    background:#fef3c7;
    color:#b45309;
}

.member {
    background:#dcfce7;
    color:#15803d;
}

.actions {
    display:flex;
    gap:6px;
}

.alert {
    padding:13px 16px;
    border-radius:9px;
    margin-bottom:20px;
    font-size:13px;
}

.success {
    background:#dcfce7;
    color:#166534;
}

.error {
    background:#fee2e2;
    color:#991b1b;
}

.empty {
    text-align:center;
    padding:35px;
    color:#94a3b8;
}

@media(max-width:1100px) {
    .content {
        grid-template-columns:1fr;
    }
}

@media(max-width:750px) {
    .sidebar {
        width:70px;
        padding:20px 8px;
    }

    .logo {
        font-size:0;
    }

    .logo i {
        font-size:24px;
    }

    .menu-title,
    .menu span {
        display:none;
    }

    .menu a {
        justify-content:center;
    }

    .main {
        margin-left:70px;
        padding:15px;
    }

    .stats {
        grid-template-columns:1fr;
    }

    .topbar h2 {
        font-size:19px;
    }

    .profile {
        display:none;
    }
}
</style>
</head>

<body>

<!-- Sidebar -->
<div class="sidebar">

    <div class="logo">
        <i class="fa-solid fa-book-open"></i> LIBRARY
    </div>

    <div class="menu-title">MAIN MENU</div>

    <div class="menu">

        <a href="index.php">
            <i class="fa-solid fa-house"></i>
            <span>หน้าหลัก</span>
        </a>

        <a href="books.php">
            <i class="fa-solid fa-book"></i>
            <span>จัดการหนังสือ</span>
        </a>

        <a href="members.php" class="active">
            <i class="fa-solid fa-users"></i>
            <span>จัดการสมาชิก</span>
        </a>

        <a href="borrow.php">
            <i class="fa-solid fa-book-open-reader"></i>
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

<!-- Main -->
<div class="main">

    <div class="topbar">

        <h2>
            <i class="fa-solid fa-users"
            style="color:#2563eb"></i>
            จัดการสมาชิก
        </h2>

        <div class="profile">
            <i class="fa-solid fa-user"></i>
            ระบบจัดการห้องสมุด
        </div>

    </div>

    <?php if($message): ?>
        <div class="alert success">
            <i class="fa-solid fa-circle-check"></i>
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <?php if($error): ?>
        <div class="alert error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="stats">

        <div class="stat-card">
            <i class="fa-solid fa-users"></i>
            <p>สมาชิกทั้งหมด</p>
            <h2><?= number_format($stats['total'] ?? 0) ?></h2>
        </div>

        <div class="stat-card">
            <i class="fa-solid fa-user-shield"></i>
            <p>ผู้ดูแลระบบ</p>
            <h2><?= number_format($stats['admins'] ?? 0) ?></h2>
        </div>

        <div class="stat-card">
            <i class="fa-solid fa-user"></i>
            <p>สมาชิกทั่วไป</p>
            <h2><?= number_format($stats['normal_members'] ?? 0) ?></h2>
        </div>

    </div>

    <div class="content">

        <!-- Form -->
        <div class="panel">

            <h3>
                <i class="fa-solid fa-<?= $editMember ? 'pen' : 'user-plus' ?>"
                style="color:#2563eb"></i>

                <?= $editMember ? 'แก้ไขสมาชิก' : 'เพิ่มสมาชิกใหม่' ?>
            </h3>

            <form method="POST">

                <input type="hidden" name="action" value="save">

                <input type="hidden" name="id"
                value="<?= e($editMember['id'] ?? '') ?>">

                <div class="form-group">
                    <label>ชื่อ-นามสกุล *</label>

                    <input type="text"
                    name="fullname"
                    placeholder="กรอกชื่อ-นามสกุล"
                    value="<?= e($editMember['fullname'] ?? '') ?>"
                    required>
                </div>

                <div class="form-group">
                    <label>Username *</label>

                    <input type="text"
                    name="username"
                    placeholder="กรอก Username"
                    value="<?= e($editMember['username'] ?? '') ?>"
                    required>
                </div>

                <div class="form-group">
                    <label>อีเมล</label>

                    <input type="email"
                    name="email"
                    placeholder="example@email.com"
                    value="<?= e($editMember['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>
                        รหัสผ่าน
                        <?= $editMember ? '(เว้นว่างหากไม่เปลี่ยน)' : '*' ?>
                    </label>

                    <input type="password"
                    name="password"
                    placeholder="<?= $editMember ? 'รหัสผ่านใหม่' : 'อย่างน้อย 8 ตัวอักษร' ?>"
                    <?= $editMember ? '' : 'required minlength="8"' ?>
                    minlength="8">
                </div>

                <div class="form-group">
                    <label>ระดับสิทธิ์</label>

                    <select name="role">

                        <option value="member"
                        <?= ($editMember['role'] ?? 'member') === 'member' ? 'selected' : '' ?>>
                            Member - สมาชิกทั่วไป
                        </option>

                        <option value="admin"
                        <?= ($editMember['role'] ?? '') === 'admin' ? 'selected' : '' ?>>
                            Admin - ผู้ดูแลระบบ
                        </option>

                    </select>
                </div>

                <div class="form-actions">

                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i>

                        <?= $editMember ? 'บันทึกการแก้ไข' : 'เพิ่มสมาชิก' ?>
                    </button>

                    <?php if($editMember): ?>

                        <a href="members.php"
                        class="btn btn-secondary">
                            ยกเลิก
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>

        <!-- Member List -->
        <div class="panel">

            <h3>
                <i class="fa-solid fa-list"
                style="color:#2563eb"></i>
                รายชื่อสมาชิก
            </h3>

            <form method="GET" class="search-box">

                <input type="text"
                name="search"
                placeholder="ค้นหาชื่อ Username หรืออีเมล..."
                value="<?= e($search) ?>">

                <button class="btn btn-primary">
                    <i class="fa-solid fa-search"></i>
                    ค้นหา
                </button>

                <a href="members.php"
                class="btn btn-secondary">
                    ล้าง
                </a>

            </form>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>สมาชิก</th>
                            <th>Username</th>
                            <th>อีเมล</th>
                            <th>สิทธิ์</th>
                            <th>วันที่สมัคร</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if($members && $members->num_rows > 0): ?>

                        <?php while($member = $members->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <div class="member-info">

                                    <div class="avatar">
                                        <i class="fa-solid fa-user"></i>
                                    </div>

                                    <strong>
                                        <?= e($member['fullname']) ?>
                                    </strong>

                                </div>
                            </td>

                            <td><?= e($member['username']) ?></td>

                            <td><?= e($member['email']) ?></td>

                            <td>

                                <?php if($member['role'] === 'admin'): ?>

                                    <span class="role admin">
                                        Admin
                                    </span>

                                <?php else: ?>

                                    <span class="role member">
                                        Member
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= e(date('d/m/Y', strtotime($member['created_at']))) ?>
                            </td>

                            <td>

                                <div class="actions">

                                    <a href="members.php?edit=<?= (int)$member['id'] ?>"
                                    class="btn btn-edit">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>

                                    <form method="POST"
                                    onsubmit="return confirm('ยืนยันการลบสมาชิกนี้หรือไม่?')">

                                        <input type="hidden"
                                        name="action"
                                        value="delete">

                                        <input type="hidden"
                                        name="id"
                                        value="<?= (int)$member['id'] ?>">

                                        <button type="submit"
                                        class="btn btn-danger">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty">
                                <i class="fa-solid fa-users"
                                style="font-size:30px"></i>
                                <p>ไม่พบข้อมูลสมาชิก</p>
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

</body>
</html>

<?php
$conn->close();
?>
