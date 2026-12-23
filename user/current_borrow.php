
<?php
require_once "../auth.php";
requireRole("member");
require_once "../config/database.php";

$user_id = (int)$_SESSION["user_id"];
$fullname = $_SESSION["fullname"] ?? "สมาชิก";

$stmt = $conn->prepare(
    "SELECT br.id, br.borrow_date, br.due_date,
            b.title, b.author, b.cover_image
     FROM borrowings br
     JOIN books b ON br.book_id = b.id
     WHERE br.user_id = ? AND br.status = 'borrowed'
     ORDER BY br.borrow_date DESC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$books = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>กำลังยืมหนังสือ | Library System</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
* { box-sizing: border-box; font-family: Prompt, sans-serif; }

body {
    background: #f4f7fb;
    color: #1e293b;
}

.sidebar {
    min-height: 100vh;
    background: #172554;
    padding: 25px 15px;
}

.sidebar a {
    display: block;
    color: #dbeafe;
    text-decoration: none;
    padding: 13px;
    border-radius: 10px;
    margin-bottom: 8px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #2563eb;
    color: white;
}

.menu-title {
    color: #93c5fd;
    font-size: 12px;
    margin: 22px 10px 10px;
}

.main-content { padding: 30px; }

.book-card {
    border: none;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0,0,0,.05);
    height: 100%;
}

.book-cover {
    height: 190px;
    background: #e5e7eb;
    display: flex;
    align-items: center;
    justify-content: center;
}

.book-cover img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

@media(max-width:767px) {
    .sidebar { min-height: auto; }
    .main-content { padding: 18px; }
}
</style>
</head>

<body>
<div class="container-fluid">
<div class="row">

<!-- Sidebar -->
<div class="col-md-2 sidebar">
    <h4 class="text-white text-center mb-4">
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

    <a href="borrow.php">
        <i class="bi bi-journal-plus"></i> ยืมหนังสือ
    </a>

    <a href="current_borrow.php" class="active">
        <i class="bi bi-book-half"></i> กำลังยืมหนังสือ
    </a>

    <a href="return.php">
        <i class="bi bi-journal-check"></i> คืนหนังสือ
    </a>

    <a href="history.php">
        <i class="bi bi-clock-history"></i> ประวัติการยืมคืน
    </a>

    <hr class="text-white">

    <a href="../logout.php"
       onclick="return confirm('ต้องการออกจากระบบหรือไม่?')">
        <i class="bi bi-box-arrow-right"></i> ออกจากระบบ
    </a>
</div>

<!-- Main Content -->
<div class="col-md-10 main-content">

    <div class="mb-4">
        <h3 class="fw-bold">
            <i class="bi bi-book-half text-primary"></i>
            หนังสือที่กำลังยืม
        </h3>
        <p class="text-muted">
            สวัสดีคุณ <?= htmlspecialchars($fullname) ?>
            รายการหนังสือที่คุณยังไม่ได้คืน
        </p>
    </div>

    <div class="row g-4">

    <?php if ($books->num_rows > 0): ?>

        <?php while ($book = $books->fetch_assoc()): ?>

            <?php
            $today = date("Y-m-d");
            $overdue = $book["due_date"] < $today;

            $cover = trim($book["cover_image"] ?? "");

            if ($cover !== "" &&
                !preg_match('/^https?:\/\//i', $cover)) {
                $cover = "../" . ltrim($cover, "/");
            }
            ?>

            <div class="col-6 col-lg-3">
                <div class="card book-card">

                    <div class="book-cover">
                        <?php if ($cover !== ""): ?>
                            <img
                                src="<?= htmlspecialchars($cover) ?>"
                                alt="ปกหนังสือ"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                            >
                            <i class="bi bi-book fs-1 text-secondary"
                               style="display:none;"></i>
                        <?php else: ?>
                            <i class="bi bi-book fs-1 text-secondary"></i>
                        <?php endif; ?>
                    </div>

                    <div class="card-body">

                        <h6 class="fw-bold">
                            <?= htmlspecialchars($book["title"]) ?>
                        </h6>

                        <p class="text-muted small mb-2">
                            ผู้แต่ง: <?= htmlspecialchars($book["author"] ?? "-") ?>
                        </p>

                        <p class="small mb-1">
                            <i class="bi bi-calendar-check"></i>
                            วันที่ยืม:
                            <?= htmlspecialchars($book["borrow_date"]) ?>
                        </p>

                        <p class="small mb-3">
                            <i class="bi bi-calendar-event"></i>
                            กำหนดคืน:
                            <?= htmlspecialchars($book["due_date"]) ?>
                        </p>

                        <?php if ($overdue): ?>
                            <span class="badge bg-danger">
                                เกินกำหนดคืน
                            </span>
                        <?php else: ?>
                            <span class="badge bg-success">
                                กำลังยืม
                            </span>
                        <?php endif; ?>

                    </div>
                </div>
            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="col-12">
            <div class="card border-0 shadow-sm p-5 text-center">
                <i class="bi bi-journal-x fs-1 text-secondary"></i>
                <h5 class="mt-3">ไม่มีหนังสือที่กำลังยืม</h5>
                <p class="text-muted">
                    คุณยังไม่มีรายการยืมหนังสือในขณะนี้
                </p>
                <a href="books.php" class="btn btn-primary">
                    <i class="bi bi-book"></i> เลือกดูหนังสือ
                </a>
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

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
