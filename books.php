
<?php
session_start();

// เชื่อมต่อฐานข้อมูล
$conn = new mysqli("localhost", "root", "0661032048", "librarysystem");
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Database connection failed");
}

$message = "";
$error = "";

// เพิ่มหนังสือ / แก้ไขหนังสือ
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST['action'] ?? '';

    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $cover_image = trim($_POST['cover_image'] ?? '');
    $total = (int)($_POST['total_copies'] ?? 1);
    $available = (int)($_POST['available_copies'] ?? 1);

    if ($action === 'save') {

        if ($title === '' || $total < 0 ||
            $available < 0 || $available > $total) {
            $error = "กรุณาตรวจสอบข้อมูลและจำนวนหนังสือ";
        } else {

            $id = (int)($_POST['id'] ?? 0);

            if ($id > 0) {
                $stmt = $conn->prepare(
                    "UPDATE books SET
                    title=?, author=?, category=?,
                    description=?, cover_image=?,
                    total_copies=?, available_copies=?
                    WHERE id=?"
                );

                $stmt->bind_param(
                    "sssssiii",
                    $title, $author, $category,
                    $description, $cover_image,
                    $total, $available, $id
                );

                $message = "แก้ไขข้อมูลหนังสือเรียบร้อยแล้ว";

            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO books
                    (title, author, category, description,
                    cover_image, total_copies, available_copies)
                    VALUES (?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "sssssii",
                    $title, $author, $category,
                    $description, $cover_image,
                    $total, $available
                );

                $message = "เพิ่มหนังสือเรียบร้อยแล้ว";
            }

            if (!$stmt->execute()) {
                $error = "เกิดข้อผิดพลาด: " . $stmt->error;
                $message = "";
            }

            $stmt->close();
        }
    }

    // ลบหนังสือ
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);

        $stmt = $conn->prepare("DELETE FROM books WHERE id=?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $message = "ลบหนังสือเรียบร้อยแล้ว";
        } else {
            $error = "ไม่สามารถลบหนังสือได้ อาจมีประวัติการยืมอยู่";
        }

        $stmt->close();
    }
}

// ดึงข้อมูลหนังสือสำหรับแก้ไข
$editBook = null;

if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];

    $stmt = $conn->prepare("SELECT * FROM books WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $editBook = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// ค้นหาหนังสือ
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $keyword = "%$search%";

    $stmt = $conn->prepare(
        "SELECT * FROM books
         WHERE title LIKE ?
         OR author LIKE ?
         OR category LIKE ?
         ORDER BY id DESC"
    );

    $stmt->bind_param("sss", $keyword, $keyword, $keyword);
    $stmt->execute();
    $books = $stmt->get_result();

} else {
    $books = $conn->query("SELECT * FROM books ORDER BY id DESC");
}

// จำนวนหนังสือ
$stats = $conn->query(
    "SELECT
    COUNT(*) AS total_books,
    COALESCE(SUM(total_copies),0) AS total_copies,
    COALESCE(SUM(available_copies),0) AS available
    FROM books"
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

<title>จัดการหนังสือ | Library System</title>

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
    margin-bottom:15px;
}

.form-group label {
    display:block;
    margin-bottom:7px;
    font-size:13px;
    font-weight:500;
}

.form-group input,
.form-group textarea {
    width:100%;
    padding:11px 13px;
    border:1px solid #e2e8f0;
    border-radius:9px;
    outline:none;
    font-size:13px;
}

.form-group input:focus,
.form-group textarea:focus {
    border-color:#2563eb;
}

.form-group textarea {
    resize:vertical;
    min-height:75px;
}

.form-row {
    display:flex;
    gap:10px;
}

.form-row .form-group {
    width:50%;
}

.btn {
    border:none;
    padding:11px 17px;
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
    font-weight:500;
    text-align:left;
}

th, td {
    padding:13px 10px;
    border-bottom:1px solid #f1f5f9;
}

td {
    font-size:13px;
}

.cover {
    width:48px;
    height:60px;
    object-fit:cover;
    border-radius:6px;
    background:#e2e8f0;
}

.status {
    padding:5px 10px;
    border-radius:20px;
    font-size:11px;
}

.available {
    background:#dcfce7;
    color:#15803d;
}

.unavailable {
    background:#fee2e2;
    color:#dc2626;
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

        <a href="books.php" class="active">
            <i class="fa-solid fa-book"></i>
            <span>จัดการหนังสือ</span>
        </a>

        <a href="members.php">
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
        <h2><i class="fa-solid fa-book" style="color:#2563eb"></i>
        จัดการหนังสือ</h2>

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
            <p>รายการหนังสือ</p>
            <h2><?= number_format($stats['total_books']) ?></h2>
        </div>

        <div class="stat-card">
            <i class="fa-solid fa-layer-group"></i>
            <p>จำนวนหนังสือทั้งหมด</p>
            <h2><?= number_format($stats['total_copies']) ?></h2>
        </div>

        <div class="stat-card">
            <i class="fa-solid fa-book-open"></i>
            <p>หนังสือที่พร้อมให้ยืม</p>
            <h2><?= number_format($stats['available']) ?></h2>
        </div>

    </div>

    <div class="content">

        <!-- Form -->
        <div class="panel">

            <h3>
                <i class="fa-solid fa-<?= $editBook ? 'pen' : 'plus-circle' ?>"
                   style="color:#2563eb"></i>

                <?= $editBook ? 'แก้ไขหนังสือ' : 'เพิ่มหนังสือใหม่' ?>
            </h3>

            <form method="POST">

                <input type="hidden" name="action" value="save">

                <input type="hidden" name="id"
                value="<?= e($editBook['id'] ?? '') ?>">

                <div class="form-group">
                    <label>ชื่อหนังสือ *</label>
                    <input type="text" name="title"
                    placeholder="กรอกชื่อหนังสือ"
                    value="<?= e($editBook['title'] ?? '') ?>"
                    required>
                </div>

                <div class="form-group">
                    <label>ชื่อผู้แต่ง</label>
                    <input type="text" name="author"
                    placeholder="กรอกชื่อผู้แต่ง"
                    value="<?= e($editBook['author'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>หมวดหมู่</label>
                    <input type="text" name="category"
                    placeholder="เช่น เทคโนโลยี, วิทยาศาสตร์"
                    value="<?= e($editBook['category'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>รายละเอียดหนังสือ</label>
                    <textarea name="description"
                    placeholder="รายละเอียดหนังสือ"><?= e($editBook['description'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label>ลิงก์รูปปกหนังสือ</label>
                    <input type="text" name="cover_image"
                    placeholder="https://example.com/book.jpg"
                    value="<?= e($editBook['cover_image'] ?? '') ?>">
                </div>

                <div class="form-row">

                    <div class="form-group">
                        <label>จำนวนทั้งหมด</label>
                        <input type="number" name="total_copies"
                        min="0"
                        value="<?= e($editBook['total_copies'] ?? 1) ?>"
                        required>
                    </div>

                    <div class="form-group">
                        <label>จำนวนคงเหลือ</label>
                        <input type="number" name="available_copies"
                        min="0"
                        value="<?= e($editBook['available_copies'] ?? 1) ?>"
                        required>
                    </div>

                </div>

                <div class="form-actions">

                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <?= $editBook ? 'บันทึกการแก้ไข' : 'เพิ่มหนังสือ' ?>
                    </button>

                    <?php if($editBook): ?>
                        <a href="books.php" class="btn btn-secondary">
                            ยกเลิก
                        </a>
                    <?php endif; ?>

                </div>

            </form>

        </div>

        <!-- Book List -->
        <div class="panel">

            <h3>
                <i class="fa-solid fa-list" style="color:#2563eb"></i>
                รายการหนังสือทั้งหมด
            </h3>

            <form method="GET" class="search-box">

                <input type="text" name="search"
                placeholder="ค้นหาชื่อหนังสือ ผู้แต่ง หรือหมวดหมู่..."
                value="<?= e($search) ?>">

                <button class="btn btn-primary">
                    <i class="fa-solid fa-search"></i>
                    ค้นหา
                </button>

                <a href="books.php" class="btn btn-secondary">
                    ล้าง
                </a>

            </form>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>ปก</th>
                            <th>ชื่อหนังสือ</th>
                            <th>หมวดหมู่</th>
                            <th>จำนวน</th>
                            <th>สถานะ</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if($books && $books->num_rows > 0): ?>

                        <?php while($book = $books->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?php if(!empty($book['cover_image'])): ?>
                                    <img class="cover"
                                    src="<?= e($book['cover_image']) ?>"
                                    alt="ปกหนังสือ">
                                <?php else: ?>
                                    <div class="cover"
                                    style="display:flex;align-items:center;justify-content:center;">
                                        <i class="fa-solid fa-book"></i>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <strong><?= e($book['title']) ?></strong>
                                <br>
                                <small style="color:#94a3b8">
                                    <?= e($book['author']) ?>
                                </small>
                            </td>

                            <td><?= e($book['category']) ?></td>

                            <td>
                                <?= (int)$book['available_copies'] ?>
                                /
                                <?= (int)$book['total_copies'] ?>
                            </td>

                            <td>
                                <?php if($book['available_copies'] > 0): ?>
                                    <span class="status available">
                                        พร้อมให้ยืม
                                    </span>
                                <?php else: ?>
                                    <span class="status unavailable">
                                        หนังสือหมด
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="actions">

                                    <a href="books.php?edit=<?= (int)$book['id'] ?>"
                                    class="btn btn-edit">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>

                                    <form method="POST"
                                    onsubmit="return confirm('ยืนยันการลบหนังสือเล่มนี้หรือไม่?')">

                                        <input type="hidden"
                                        name="action" value="delete">

                                        <input type="hidden"
                                        name="id"
                                        value="<?= (int)$book['id'] ?>">

                                        <button class="btn btn-danger"
                                        type="submit">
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
                                <i class="fa-solid fa-book-open"
                                style="font-size:30px"></i>
                                <p>ไม่พบข้อมูลหนังสือ</p>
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
