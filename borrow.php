
<?php
session_start();

$conn = new mysqli("localhost", "root", "0661032048", "librarysystem");
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("เชื่อมต่อฐานข้อมูลไม่สำเร็จ");
}

$message = "";
$error = "";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// บันทึกการยืมหนังสือ
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $user_id = (int)($_POST['user_id'] ?? 0);
    $book_id = (int)($_POST['book_id'] ?? 0);
    $borrow_date = $_POST['borrow_date'] ?? '';
    $due_date = $_POST['due_date'] ?? '';

    if (!$user_id || !$book_id || !$borrow_date || !$due_date) {
        $error = "กรุณากรอกข้อมูลให้ครบถ้วน";

    } elseif (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $borrow_date) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due_date) ||
        !checkdate(
            (int)substr($borrow_date, 5, 2),
            (int)substr($borrow_date, 8, 2),
            (int)substr($borrow_date, 0, 4)
        ) ||
        !checkdate(
            (int)substr($due_date, 5, 2),
            (int)substr($due_date, 8, 2),
            (int)substr($due_date, 0, 4)
        ) ||
        $due_date < $borrow_date
    ) {
        $error = "กรุณาตรวจสอบวันที่ยืมและวันที่คืน";

    } else {

        // ใช้ Transaction ป้องกันจำนวนหนังสือผิดพลาด
        $conn->begin_transaction();

        try {

            // ตรวจสอบสมาชิก
            $stmt = $conn->prepare(
                "SELECT id FROM users WHERE id=?"
            );
            $stmt->bind_param("i", $user_id);
            $stmt->execute();

            if (!$stmt->get_result()->fetch_assoc()) {
                throw new Exception("ไม่พบสมาชิกในระบบ");
            }
            $stmt->close();

            // ตรวจสอบและล็อกข้อมูลหนังสือ
            $stmt = $conn->prepare(
                "SELECT available_copies FROM books
                 WHERE id=? FOR UPDATE"
            );
            $stmt->bind_param("i", $book_id);
            $stmt->execute();

            $book = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$book) {
                throw new Exception("ไม่พบหนังสือ");
            }

            if ((int)$book['available_copies'] < 1) {
                throw new Exception("หนังสือเล่มนี้หมดแล้ว");
            }

            // เพิ่มประวัติการยืม
            $stmt = $conn->prepare(
                "INSERT INTO borrowings
                (user_id, book_id, borrow_date, due_date, status)
                VALUES (?, ?, ?, ?, 'borrowed')"
            );

            $stmt->bind_param(
                "iiss",
                $user_id,
                $book_id,
                $borrow_date,
                $due_date
            );

            if (!$stmt->execute()) {
                throw new Exception("บันทึกการยืมไม่สำเร็จ");
            }

            $stmt->close();

            // ลดจำนวนหนังสือคงเหลือ
            $stmt = $conn->prepare(
                "UPDATE books
                 SET available_copies = available_copies - 1
                 WHERE id=? AND available_copies > 0"
            );

            $stmt->bind_param("i", $book_id);
            $stmt->execute();

            if ($stmt->affected_rows !== 1) {
                throw new Exception("ไม่สามารถตัดจำนวนหนังสือได้");
            }

            $stmt->close();

            $conn->commit();

            header("Location: borrow.php?success=1");
            exit;

        } catch (Throwable $e) {

            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

if (isset($_GET['success'])) {
    $message = "บันทึกการยืมหนังสือเรียบร้อยแล้ว";
}

// รายชื่อสมาชิก
$users = $conn->query(
    "SELECT id, fullname, username
     FROM users
     ORDER BY fullname ASC"
);

// รายชื่อหนังสือ
$bookList = $conn->query(
    "SELECT id, title, available_copies
     FROM books
     WHERE available_copies > 0
     ORDER BY title ASC"
);

// ค้นหาประวัติการยืม
$search = trim($_GET['search'] ?? '');

$sql = "SELECT
            br.id,
            br.borrow_date,
            br.due_date,
            br.status,
            u.fullname,
            b.title
        FROM borrowings br
        INNER JOIN users u ON br.user_id = u.id
        INNER JOIN books b ON br.book_id = b.id";

if ($search !== '') {
    $sql .= " WHERE u.fullname LIKE ?
              OR b.title LIKE ?
              OR br.status LIKE ?";

    $sql .= " ORDER BY br.id DESC";

    $stmt = $conn->prepare($sql);
    $keyword = "%$search%";
    $stmt->bind_param("sss", $keyword, $keyword, $keyword);
    $stmt->execute();
    $history = $stmt->get_result();

} else {
    $sql .= " ORDER BY br.id DESC";
    $history = $conn->query($sql);
}

// สถิติ
$stats = $conn->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status='borrowed') AS borrowed,
        SUM(status='returned') AS returned
     FROM borrowings"
)->fetch_assoc();

?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>ยืมหนังสือ | Library System</title>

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

.stat-card i {
    color:#2563eb;
    font-size:23px;
}

.stat-card p {
    color:#64748b;
    font-size:14px;
    margin-top:8px;
}

.stat-card h2 {
    margin-top:5px;
    font-size:27px;
}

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

.form-group {
    margin-bottom:16px;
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
    padding:12px;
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

.btn {
    border:none;
    padding:11px 16px;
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

.btn:hover {
    opacity:.85;
}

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
    text-align:left;
    font-weight:500;
}

th, td {
    padding:14px 10px;
    border-bottom:1px solid #f1f5f9;
}

td {
    font-size:13px;
}

.status {
    padding:5px 10px;
    border-radius:20px;
    font-size:11px;
}

.borrowed {
    background:#fef3c7;
    color:#b45309;
}

.returned {
    background:#dcfce7;
    color:#15803d;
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

        <a href="members.php">
            <i class="fa-solid fa-users"></i>
            <span>จัดการสมาชิก</span>
        </a>

        <a href="borrow.php" class="active">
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
            <i class="fa-solid fa-book-open-reader"
            style="color:#2563eb"></i>
            ระบบยืมหนังสือ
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
            <i class="fa-solid fa-book"></i>
            <p>รายการยืมทั้งหมด</p>
            <h2><?= number_format($stats['total'] ?? 0) ?></h2>
        </div>

        <div class="stat-card">
            <i class="fa-solid fa-book-open"></i>
            <p>กำลังยืม</p>
            <h2><?= number_format($stats['borrowed'] ?? 0) ?></h2>
        </div>

        <div class="stat-card">
            <i class="fa-solid fa-circle-check"></i>
            <p>คืนแล้ว</p>
            <h2><?= number_format($stats['returned'] ?? 0) ?></h2>
        </div>

    </div>

    <div class="content">

        <!-- Borrow Form -->
        <div class="panel">

            <h3>
                <i class="fa-solid fa-plus-circle"
                style="color:#2563eb"></i>
                บันทึกการยืมหนังสือ
            </h3>

            <form method="POST">

                <div class="form-group">
                    <label>เลือกสมาชิก *</label>

                    <select name="user_id" required>

                        <option value="">-- เลือกสมาชิก --</option>

                        <?php while($user = $users->fetch_assoc()): ?>

                            <option value="<?= (int)$user['id'] ?>">
                                <?= e($user['fullname']) ?>
                                (<?= e($user['username']) ?>)
                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>เลือกหนังสือ *</label>

                    <select name="book_id" required>

                        <option value="">-- เลือกหนังสือ --</option>

                        <?php while($book = $bookList->fetch_assoc()): ?>

                            <option value="<?= (int)$book['id'] ?>">
                                <?= e($book['title']) ?>
                                (เหลือ <?= (int)$book['available_copies'] ?> เล่ม)
                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>วันที่ยืม *</label>

                    <input type="date"
                    name="borrow_date"
                    value="<?= date('Y-m-d') ?>"
                    required>
                </div>

                <div class="form-group">
                    <label>วันที่กำหนดคืน *</label>

                    <input type="date"
                    name="due_date"
                    value="<?= date('Y-m-d', strtotime('+7 days')) ?>"
                    min="<?= date('Y-m-d') ?>"
                    required>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i>
                    บันทึกการยืม
                </button>

            </form>

        </div>

        <!-- History -->
        <div class="panel">

            <h3>
                <i class="fa-solid fa-clock-rotate-left"
                style="color:#2563eb"></i>
                ประวัติการยืมหนังสือ
            </h3>

            <form method="GET" class="search-box">

                <input type="text"
                name="search"
                placeholder="ค้นหาชื่อสมาชิกหรือหนังสือ..."
                value="<?= e($search) ?>">

                <button class="btn btn-primary">
                    <i class="fa-solid fa-search"></i>
                    ค้นหา
                </button>

                <a href="borrow.php" class="btn btn-secondary">
                    ล้าง
                </a>

            </form>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>สมาชิก</th>
                            <th>หนังสือ</th>
                            <th>วันที่ยืม</th>
                            <th>กำหนดคืน</th>
                            <th>สถานะ</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if($history && $history->num_rows > 0): ?>

                        <?php while($row = $history->fetch_assoc()): ?>

                        <tr>

                            <td><?= e($row['fullname']) ?></td>

                            <td><?= e($row['title']) ?></td>

                            <td>
                                <?= date('d/m/Y', strtotime($row['borrow_date'])) ?>
                            </td>

                            <td>
                                <?= date('d/m/Y', strtotime($row['due_date'])) ?>
                            </td>

                            <td>

                                <?php if($row['status'] === 'borrowed'): ?>

                                    <span class="status borrowed">
                                        กำลังยืม
                                    </span>

                                <?php else: ?>

                                    <span class="status returned">
                                        คืนแล้ว
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty">
                                <i class="fa-solid fa-book-open"
                                style="font-size:30px"></i>
                                <p>ยังไม่มีประวัติการยืมหนังสือ</p>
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
