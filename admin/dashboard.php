
<?php
require_once "../auth.php";
requireRole("admin");
require_once "../config/database.php";

// ชื่อผู้ดูแลระบบ
$fullname = $_SESSION["fullname"] ?? "Administrator";

// จำนวนหนังสือทั้งหมด
$totalBooks = $conn->query(
    "SELECT COUNT(*) AS total FROM books"
)->fetch_assoc()["total"];

// จำนวนสมาชิก
$totalMembers = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'member'"
)->fetch_assoc()["total"];

// จำนวนรายการที่กำลังยืม
$totalBorrowed = $conn->query(
    "SELECT COUNT(*) AS total FROM borrowings WHERE status = 'borrowed'"
)->fetch_assoc()["total"];

// จำนวนรายการคืนแล้ว
$totalReturned = $conn->query(
    "SELECT COUNT(*) AS total FROM borrowings WHERE status = 'returned'"
)->fetch_assoc()["total"];

// หนังสือที่เพิ่มล่าสุด
$books = $conn->query(
    "SELECT * FROM books ORDER BY id DESC LIMIT 6"
);
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Admin Dashboard | Library</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
    font-family: 'Prompt', sans-serif;
}

body {
    margin: 0;
    background: #f4f7fb;
    color: #1e293b;
}

/* Sidebar */
.sidebar {
    min-height: 100vh;
    background: #172554;
    color: white;
    padding: 25px 15px;
}

.sidebar h4 {
    font-weight: 600;
    text-align: center;
    margin-bottom: 30px;
}

.sidebar .menu-title {
    color: #93c5fd;
    font-size: 12px;
    margin: 22px 10px 10px;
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

/* Main */
.main-content {
    padding: 30px;
}

/* Welcome */
.welcome {
    background: linear-gradient(120deg, #1d4ed8, #3b82f6);
    color: white;
    padding: 30px;
    border-radius: 18px;
    margin-bottom: 25px;
    box-shadow: 0 5px 20px rgba(37,99,235,.12);
}

.welcome h2 {
    font-weight: 600;
    margin-bottom: 10px;
}

/* Statistics */
.stat-card {
    border: none;
    border-radius: 16px;
    padding: 23px;
    background: white;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
    height: 100%;
    transition: .2s;
}

.stat-card:hover {
    transform: translateY(-4px);
}

.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}

.stat-card p {
    color: #64748b;
    font-size: 14px;
    margin-top: 15px;
    margin-bottom: 5px;
}

.stat-card h2 {
    font-size: 30px;
    font-weight: 600;
    margin: 0;
    color: #1e293b;
}

/* Latest Books */
.section {
    background: white;
    padding: 25px;
    border-radius: 16px;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 20px;
}

.section-header h5 {
    font-weight: 600;
    margin: 0;
}

.table {
    vertical-align: middle;
    margin-bottom: 0;
}

.table thead th {
    background: #f8fafc;
    color: #64748b;
    font-weight: 500;
    white-space: nowrap;
    padding: 15px;
}

.table tbody td {
    padding: 15px;
    border-bottom: 1px solid #edf0f5;
}

.table tbody tr:hover {
    background: #f8fafc;
}

.book-badge {
    background: #dcfce7;
    color: #15803d;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
}

.empty-icon {
    font-size: 45px;
    color: #94a3b8;
}

@media(max-width:767px) {
    .sidebar {
        min-height: auto;
    }

    .main-content {
        padding: 18px;
    }

    .welcome {
        padding: 22px;
    }

    .section {
        padding: 16px;
    }
}
</style>
</head>

<body>

<div class="container-fluid">
<div class="row">

<!-- Sidebar -->
<div class="col-md-2 sidebar">

    <h4>
        <i class="bi bi-book-half"></i> Library
    </h4>

    <p class="menu-title">เมนูหลัก</p>

    <a href="dashboard.php" class="active">
        <i class="bi bi-house"></i> หน้าหลัก
    </a>

    <a href="../books.php">
        <i class="bi bi-book"></i> จัดการหนังสือ
    </a>

    <a href="../members.php">
        <i class="bi bi-people"></i> จัดการสมาชิก
    </a>

    <p class="menu-title">บริการหนังสือ</p>

    <a href="../borrow.php">
        <i class="bi bi-journal-plus"></i> จัดการยืมหนังสือ
    </a>

    <a href="../return.php">
        <i class="bi bi-journal-check"></i> จัดการคืนหนังสือ
    </a>

    <a href="../reports.php">
        <i class="bi bi-bar-chart-line"></i> รายงาน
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
            <i class="bi bi-person-circle"></i>
            สวัสดีคุณ <?= htmlspecialchars($fullname) ?>
        </h2>

        <p class="mb-2">
            ยินดีต้อนรับเข้าสู่ระบบจัดการห้องสมุด
        </p>

        <p class="mb-0">
            คุณสามารถจัดการหนังสือ สมาชิก และรายการยืม-คืนได้จากหน้านี้
        </p>

    </div>

    <!-- Statistics -->
    <div class="row g-4 mb-4">

        <!-- Books -->
        <div class="col-12 col-sm-6 col-xl-3">

            <div class="stat-card">

                <div class="stat-icon bg-primary-subtle text-primary">
                    <i class="bi bi-book"></i>
                </div>

                <p>หนังสือทั้งหมด</p>

                <h2><?= number_format($totalBooks) ?></h2>

            </div>

        </div>

        <!-- Members -->
        <div class="col-12 col-sm-6 col-xl-3">

            <div class="stat-card">

                <div class="stat-icon bg-success-subtle text-success">
                    <i class="bi bi-people"></i>
                </div>

                <p>สมาชิกทั้งหมด</p>

                <h2><?= number_format($totalMembers) ?></h2>

            </div>

        </div>

        <!-- Borrowed -->
        <div class="col-12 col-sm-6 col-xl-3">

            <div class="stat-card">

                <div class="stat-icon bg-warning-subtle text-warning">
                    <i class="bi bi-journal-arrow-up"></i>
                </div>

                <p>กำลังยืม</p>

                <h2><?= number_format($totalBorrowed) ?></h2>

            </div>

        </div>

        <!-- Returned -->
        <div class="col-12 col-sm-6 col-xl-3">

            <div class="stat-card">

                <div class="stat-icon bg-info-subtle text-info">
                    <i class="bi bi-journal-check"></i>
                </div>

                <p>คืนหนังสือแล้ว</p>

                <h2><?= number_format($totalReturned) ?></h2>

            </div>

        </div>

    </div>

    <!-- Latest Books -->
    <div class="section">

        <div class="section-header">

            <div>
                <h5>
                    <i class="bi bi-book text-primary"></i>
                    หนังสือที่เพิ่มล่าสุด
                </h5>

                <small class="text-muted">
                    รายการหนังสือ 6 รายการล่าสุดในระบบ
                </small>
            </div>

            <a href="../books.php" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle"></i>
                จัดการหนังสือ
            </a>

        </div>

        <div class="table-responsive">

            <table class="table">

                <thead>
                    <tr>
                        <th>รหัส</th>
                        <th>ชื่อหนังสือ</th>
                        <th>ผู้แต่ง</th>
                        <th>หมวดหมู่</th>
                        <th>คงเหลือ</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($books && $books->num_rows > 0): ?>

                    <?php while ($book = $books->fetch_assoc()): ?>

                        <tr>

                            <td>
                                #<?= (int)$book["id"] ?>
                            </td>

                            <td>
                                <div class="fw-semibold">
                                    <?= htmlspecialchars($book["title"]) ?>
                                </div>
                            </td>

                            <td>
                                <?= htmlspecialchars($book["author"] ?? "-") ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($book["category"] ?? "-") ?>
                            </td>

                            <td>

                                <span class="book-badge">
                                    <i class="bi bi-check-circle"></i>
                                    <?= (int)$book["available_copies"] ?> เล่ม
                                </span>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="text-center py-5">

                            <i class="bi bi-journal-x empty-icon"></i>

                            <h6 class="mt-3">
                                ยังไม่มีข้อมูลหนังสือ
                            </h6>

                            <p class="text-muted small">
                                เพิ่มหนังสือเพื่อให้แสดงข้อมูลในหน้านี้
                            </p>

                            <a href="../books.php" class="btn btn-primary btn-sm">
                                เพิ่มหนังสือ
                            </a>

                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

<?php
$conn->close();
?>
