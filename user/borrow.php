
<?php
require_once "../auth.php";
requireRole("member");
require_once "../config/database.php";

$user_id = (int)$_SESSION["user_id"];
$fullname = $_SESSION["fullname"] ?? "สมาชิก";

$message = "";
$messageType = "";

// ดำเนินการยืมหนังสือ
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $book_id = (int)($_POST["book_id"] ?? 0);

    if ($book_id <= 0) {
        $message = "กรุณาเลือกหนังสือ";
        $messageType = "danger";
    } else {

        $conn->begin_transaction();

        try {

            // ตรวจสอบหนังสือและล็อกข้อมูล
            $stmt = $conn->prepare(
                "SELECT id, title, available_copies
                 FROM books
                 WHERE id = ?
                 FOR UPDATE"
            );

            $stmt->bind_param("i", $book_id);
            $stmt->execute();

            $book = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$book) {
                throw new Exception("ไม่พบหนังสือที่เลือก");
            }

            if ((int)$book["available_copies"] <= 0) {
                throw new Exception("หนังสือเล่มนี้ถูกยืมหมดแล้ว");
            }

            // ตรวจสอบว่าผู้ใช้ยังไม่ได้คืนหนังสือเล่มเดิม
            $stmt = $conn->prepare(
                "SELECT id FROM borrowings
                 WHERE user_id = ?
                 AND book_id = ?
                 AND status = 'borrowed'
                 LIMIT 1"
            );

            $stmt->bind_param("ii", $user_id, $book_id);
            $stmt->execute();

            $alreadyBorrowed = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if ($alreadyBorrowed) {
                throw new Exception("คุณกำลังยืมหนังสือเล่มนี้อยู่แล้ว");
            }

            // บันทึกข้อมูลการยืม กำหนดคืนภายใน 7 วัน
            $stmt = $conn->prepare(
                "INSERT INTO borrowings
                 (user_id, book_id, borrow_date, due_date, status)
                 VALUES (?, ?, CURDATE(),
                         DATE_ADD(CURDATE(), INTERVAL 7 DAY),
                         'borrowed')"
            );

            $stmt->bind_param("ii", $user_id, $book_id);
            $stmt->execute();
            $stmt->close();

            // ลดจำนวนหนังสือคงเหลือ
            $stmt = $conn->prepare(
                "UPDATE books
                 SET available_copies = available_copies - 1
                 WHERE id = ? AND available_copies > 0"
            );

            $stmt->bind_param("i", $book_id);
            $stmt->execute();

            if ($stmt->affected_rows !== 1) {
                throw new Exception("ไม่สามารถตัดจำนวนหนังสือได้");
            }

            $stmt->close();

            $conn->commit();

            $message = "ยืมหนังสือ " . $book["title"] . " สำเร็จ";
            $messageType = "success";

        } catch (Exception $e) {

            $conn->rollback();

            $message = $e->getMessage();
            $messageType = "danger";
        }
    }
}

// ค้นหาหนังสือ
$search = trim($_GET["search"] ?? "");
$keyword = "%" . $search . "%";

$stmt = $conn->prepare(
    "SELECT id, title, author, category,
            cover_image, available_copies
     FROM books
     WHERE (title LIKE ? OR author LIKE ? OR category LIKE ?)
     AND available_copies > 0
     ORDER BY id DESC"
);

$stmt->bind_param("sss", $keyword, $keyword, $keyword);
$stmt->execute();
$books = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>ยืมหนังสือ | Library System</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
    font-family: Prompt, sans-serif;
}

body {
    background: #f4f7fb;
    color: #1e293b;
}

.sidebar {
    min-height: 100vh;
    background: #172554;
    color: white;
    padding: 25px 15px;
}

.sidebar a {
    display: block;
    color: #dbeafe;
    text-decoration: none;
    padding: 13px;
    border-radius: 10px;
    margin-bottom: 8px;
    transition: .2s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #2563eb;
    color: white;
}

.sidebar .menu-title {
    color: #93c5fd;
    font-size: 12px;
    margin: 22px 10px 10px;
}

.main-content {
    padding: 30px;
}

.welcome {
    background: linear-gradient(120deg, #1d4ed8, #3b82f6);
    color: white;
    padding: 28px;
    border-radius: 18px;
    margin-bottom: 25px;
}

.book-card {
    border: none;
    border-radius: 15px;
    overflow: hidden;
    height: 100%;
    box-shadow: 0 4px 15px rgba(0,0,0,.05);
    transition: .2s;
}

.book-card:hover {
    transform: translateY(-4px);
}

.book-cover {
    height: 190px;
    background: #e5e7eb;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.book-cover img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

@media(max-width:767px) {
    .sidebar {
        min-height: auto;
    }

    .main-content {
        padding: 18px;
    }
}
</style>
</head>

<body>

<div class="container-fluid">
<div class="row">

<!-- Sidebar -->
<div class="col-md-2 sidebar">

    <h4 class="mb-4 text-center">
        <i class="bi bi-book-half"></i> Library
    </h4>

    <p class="menu-title">เมนูหลัก</p>

    <a href="dashboard.php">
        <i class="bi bi-house"></i> หน้าหลัก
    </a>

    <a href="books.php">
        <i class="bi bi-book"></i> รายการหนังสือทั้งหมด
    </a>

    <p class="menu-title">บริการหนังสือ</p>

    <a href="borrow.php" class="active">
        <i class="bi bi-journal-plus"></i> ยืมหนังสือ
    </a>

    <!-- เมนูกำลังยืมหนังสือ -->
    <a href="current_borrow.php">
        <i class="bi bi-book-half"></i> กำลังยืมหนังสือ
    </a>

    <a href="return.php">
        <i class="bi bi-journal-check"></i> คืนหนังสือ
    </a>

    <a href="history.php">
        <i class="bi bi-clock-history"></i> ประวัติการยืมคืน
    </a>

    <hr>

    <a href="../logout.php"
       onclick="return confirm('ต้องการออกจากระบบหรือไม่?')">
        <i class="bi bi-box-arrow-right"></i> ออกจากระบบ
    </a>

</div>

<!-- Main Content -->
<div class="col-md-10 main-content">

    <div class="welcome">
        <h2>
            <i class="bi bi-journal-plus"></i>
            ยืมหนังสือ
        </h2>

        <p class="mb-0">
            สวัสดีคุณ <?= htmlspecialchars($fullname) ?>
            เลือกหนังสือที่ต้องการยืมได้ที่นี่
        </p>
    </div>

    <!-- แจ้งเตือน -->
    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?> alert-dismissible fade show">
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Search -->
    <div class="card border-0 shadow-sm p-4 mb-4">

        <h5 class="mb-3">
            <i class="bi bi-search text-primary"></i>
            ค้นหาหนังสือที่ต้องการยืม
        </h5>

        <form method="GET" class="d-flex gap-2">

            <input
                type="text"
                name="search"
                class="form-control"
                placeholder="ค้นหาชื่อหนังสือ ผู้แต่ง หรือหมวดหมู่..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <button class="btn btn-primary px-4" type="submit">
                ค้นหา
            </button>

        </form>

    </div>

    <!-- Book List -->
    <div class="d-flex justify-content-between align-items-center mb-3">

        <h5>
            <i class="bi bi-book text-primary"></i>
            หนังสือที่พร้อมให้ยืม
        </h5>

        <span class="text-muted small">
            <?= $books->num_rows ?> รายการ
        </span>

    </div>

    <div class="row g-4">

        <?php if ($books->num_rows > 0): ?>

            <?php while ($book = $books->fetch_assoc()): ?>

            <div class="col-6 col-lg-3">

                <div class="card book-card">

                    <div class="book-cover">

                        <?php
                        $cover = trim($book["cover_image"] ?? "");

                        if ($cover !== ""):

                            if (!preg_match('/^https?:\/\//i', $cover)) {
                                $cover = "../" . ltrim($cover, "/");
                            }
                        ?>

                            <img
                                src="<?= htmlspecialchars($cover) ?>"
                                alt="ปกหนังสือ"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                            >

                            <div style="display:none;" class="text-secondary">
                                <i class="bi bi-book fs-1"></i>
                            </div>

                        <?php else: ?>

                            <i class="bi bi-book fs-1 text-secondary"></i>

                        <?php endif; ?>

                    </div>

                    <div class="card-body">

                        <h6 class="fw-semibold">
                            <?= htmlspecialchars($book["title"]) ?>
                        </h6>

                        <p class="text-muted small mb-1">
                            ผู้แต่ง:
                            <?= htmlspecialchars($book["author"] ?? "-") ?>
                        </p>

                        <p class="text-muted small mb-2">
                            หมวดหมู่:
                            <?= htmlspecialchars($book["category"] ?? "-") ?>
                        </p>

                        <span class="badge bg-success mb-3">
                            คงเหลือ <?= (int)$book["available_copies"] ?> เล่ม
                        </span>

                        <form method="POST"
                              onsubmit="return confirm('ยืนยันการยืมหนังสือเล่มนี้หรือไม่?')">

                            <input
                                type="hidden"
                                name="book_id"
                                value="<?= (int)$book["id"] ?>"
                            >

                            <button type="submit"
                                    class="btn btn-primary w-100">
                                <i class="bi bi-journal-plus"></i>
                                ยืนยันการยืม
                            </button>

                        </form>

                    </div>

                </div>

            </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="col-12">
                <div class="alert alert-warning text-center">
                    <i class="bi bi-exclamation-circle fs-3"></i>
                    <p class="mb-0 mt-2">
                        ไม่มีหนังสือที่พร้อมให้ยืมในขณะนี้
                    </p>
                </div>
            </div>

        <?php endif; ?>

    </div>

    <footer class="text-center text-muted mt-5">
        <small>Library System © 2026</small>
    </footer>

</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
