
<?php
require_once "../auth.php";
requireRole("member");
require_once "../config/database.php";

$user_id = (int)$_SESSION["user_id"];
$fullname = $_SESSION["fullname"] ?? "สมาชิก";

// จำนวนหนังสือทั้งหมด
$totalBooks = $conn->query(
    "SELECT COUNT(*) AS total FROM books"
)->fetch_assoc()["total"];

// จำนวนหนังสือที่กำลังยืม
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM borrowings
     WHERE user_id = ? AND status = 'borrowed'"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$borrowedBooks = $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// ค้นหาหนังสือ
$search = trim($_GET["search"] ?? "");
$keyword = "%" . $search . "%";

$stmt = $conn->prepare(
    "SELECT id, title, author, category,
            cover_image, available_copies
     FROM books
     WHERE title LIKE ?
        OR author LIKE ?
        OR category LIKE ?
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

<title>หน้าหลักสมาชิก | Library System</title>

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

.sidebar h4 {
    font-weight: 600;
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
    padding: 30px;
    border-radius: 18px;
    margin-bottom: 25px;
}

.stat-card {
    border: none;
    border-radius: 16px;
    padding: 22px;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
}

.stat-card h2 {
    font-weight: 700;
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

.search-box {
    border: none;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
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

    <a href="dashboard.php" class="active">
        <i class="bi bi-house"></i> หน้าหลัก
    </a>

    <a href="books.php">
        <i class="bi bi-book"></i> รายการหนังสือทั้งหมด
    </a>

    <p class="menu-title">บริการหนังสือ</p>

    <a href="borrow.php">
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

    <!-- Welcome -->
    <div class="welcome">
        <h2>
            สวัสดีคุณ <?= htmlspecialchars($fullname) ?> 👋
        </h2>

        <p class="mb-0">
            ยินดีต้อนรับเข้าสู่ระบบห้องสมุดออนไลน์
            ค้นหาและเลือกดูหนังสือที่คุณสนใจได้เลย
        </p>
    </div>

    <!-- Statistics -->
    <div class="row g-3 mb-4">

        <div class="col-md-6">
            <div class="card stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">หนังสือทั้งหมด</p>
                        <h2><?= (int)$totalBooks ?></h2>
                    </div>
                    <i class="bi bi-book fs-1 text-primary"></i>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">หนังสือที่กำลังยืม</p>
                        <h2><?= (int)$borrowedBooks ?></h2>
                    </div>
                    <i class="bi bi-journal-check fs-1 text-success"></i>
                </div>
            </div>
        </div>

    </div>

    <!-- Search -->
    <div class="card search-box p-4 mb-4">

        <h5 class="mb-3">
            <i class="bi bi-search text-primary"></i>
            ค้นหาหนังสือ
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

        <h5 class="mb-0">
            <i class="bi bi-book-half text-primary"></i>
            รายการหนังสือ
        </h5>

        <a href="books.php" class="btn btn-outline-primary btn-sm">
            ดูทั้งหมด <i class="bi bi-arrow-right"></i>
        </a>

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

                        <div class="text-secondary" style="display:none;">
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

                    <p class="text-muted small mb-2">
                        ผู้แต่ง:
                        <?= htmlspecialchars($book["author"] ?? "-") ?>
                    </p>

                    <p class="text-muted small mb-3">
                        หมวดหมู่:
                        <?= htmlspecialchars($book["category"] ?? "-") ?>
                    </p>

                    <?php if ((int)$book["available_copies"] > 0): ?>

                        <span class="badge bg-success mb-2">
                            พร้อมให้ยืม <?= (int)$book["available_copies"] ?> เล่ม
                        </span>

                        <a href="borrow.php?book_id=<?= (int)$book["id"] ?>"
                           class="btn btn-primary btn-sm w-100 mt-2">
                            <i class="bi bi-journal-plus"></i> ยืมหนังสือ
                        </a>

                    <?php else: ?>

                        <span class="badge bg-danger mb-2">
                            หนังสือหมด
                        </span>

                        <button class="btn btn-secondary btn-sm w-100 mt-2" disabled>
                            ไม่สามารถยืมได้
                        </button>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="col-12">
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-circle"></i>
                ไม่พบหนังสือที่ค้นหา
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
