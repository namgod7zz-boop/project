
<?php
$conn = new mysqli("localhost", "root", "0661032048", "librarysystem");
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("เชื่อมต่อฐานข้อมูลไม่สำเร็จ");
}

$message = "";
$messageType = "";

// ระบบคืนหนังสือ
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["return_id"])) {

    $returnId = (int)$_POST["return_id"];

    if ($returnId <= 0) {
        $message = "ไม่พบรายการคืนหนังสือ";
        $messageType = "danger";
    } else {

        $conn->begin_transaction();

        try {

            // ตรวจสอบรายการยืมและล็อกข้อมูล
            $stmt = $conn->prepare(
                "SELECT book_id, status
                 FROM borrowings
                 WHERE id = ?
                 FOR UPDATE"
            );

            $stmt->bind_param("i", $returnId);
            $stmt->execute();

            $borrowing = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$borrowing || $borrowing["status"] !== "borrowed") {
                throw new Exception("ไม่พบรายการยืม หรือหนังสือถูกคืนแล้ว");
            }

            $bookId = (int)$borrowing["book_id"];

            // บันทึกการคืน
            $stmt = $conn->prepare(
                "UPDATE borrowings
                 SET status = 'returned',
                     return_date = CURDATE()
                 WHERE id = ?
                   AND status = 'borrowed'"
            );

            $stmt->bind_param("i", $returnId);
            $stmt->execute();

            if ($stmt->affected_rows !== 1) {
                throw new Exception("ไม่สามารถบันทึกการคืนหนังสือได้");
            }

            $stmt->close();

            // เพิ่มจำนวนหนังสือคงเหลือ
            $stmt = $conn->prepare(
                "UPDATE books
                 SET available_copies = available_copies + 1
                 WHERE id = ?
                   AND available_copies < total_copies"
            );

            $stmt->bind_param("i", $bookId);
            $stmt->execute();

            if ($stmt->affected_rows !== 1) {
                throw new Exception("ไม่สามารถปรับจำนวนหนังสือคงเหลือได้");
            }

            $stmt->close();

            $conn->commit();

            $message = "คืนหนังสือเรียบร้อยแล้ว";
            $messageType = "success";

        } catch (Exception $e) {

            $conn->rollback();

            $message = $e->getMessage();
            $messageType = "danger";
        }
    }
}

// ค้นหารายการยืม
$search = trim($_GET["search"] ?? "");
$keyword = "%" . $search . "%";

$stmt = $conn->prepare(
    "SELECT
        b.id,
        b.borrow_date,
        b.due_date,
        u.fullname,
        bk.title,
        bk.author
     FROM borrowings b
     JOIN users u ON b.user_id = u.id
     JOIN books bk ON b.book_id = bk.id
     WHERE b.status = 'borrowed'
       AND (u.fullname LIKE ? OR bk.title LIKE ?)
     ORDER BY b.due_date ASC"
);

$stmt->bind_param("ss", $keyword, $keyword);
$stmt->execute();
$result = $stmt->get_result();

// สถิติ
$totalBorrowed = $conn->query(
    "SELECT COUNT(*) AS total
     FROM borrowings
     WHERE status = 'borrowed'"
)->fetch_assoc()["total"];

$totalReturned = $conn->query(
    "SELECT COUNT(*) AS total
     FROM borrowings
     WHERE status = 'returned'"
)->fetch_assoc()["total"];

$totalBooks = $conn->query(
    "SELECT COALESCE(SUM(available_copies), 0) AS total
     FROM books"
)->fetch_assoc()["total"];
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>คืนหนังสือ | Library System</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
    font-family: 'Prompt', sans-serif;
}

body {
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

/* Main */
.main-content {
    padding: 30px;
}

/* Welcome */
.welcome {
    background: linear-gradient(120deg, #1d4ed8, #3b82f6);
    color: white;
    padding: 28px;
    border-radius: 18px;
    margin-bottom: 25px;
}

/* Statistics */
.stat-card {
    border: none;
    border-radius: 16px;
    padding: 22px;
    background: white;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
    height: 100%;
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
}

.stat-card p {
    color: #64748b;
    font-size: 14px;
    margin-top: 15px;
    margin-bottom: 5px;
}

.stat-card h2 {
    font-size: 28px;
    font-weight: 600;
    margin: 0;
}

/* Panel */
.panel {
    background: white;
    padding: 25px;
    border-radius: 16px;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
}

/* Search */
.search-box {
    display: flex;
    gap: 8px;
}

.search-box input {
    border: 1px solid #dbe2ea;
    border-radius: 9px;
    padding: 10px 14px;
    outline: none;
    min-width: 240px;
}

.search-box input:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37,99,235,.1);
}

/* Table */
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
    border-bottom: 1px solid #e2e8f0;
}

.table tbody td {
    padding: 15px;
    border-bottom: 1px solid #edf0f5;
}

.table tbody tr:hover {
    background: #f8fafc;
}

/* Buttons */
.return-btn {
    background: #16a34a;
    color: white;
    border: none;
    border-radius: 8px;
    padding: 8px 14px;
    transition: .2s;
    white-space: nowrap;
}

.return-btn:hover {
    background: #15803d;
    color: white;
}

.badge-borrowed {
    background: #fff7ed;
    color: #c2410c;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
}

.badge-overdue {
    background: #fee2e2;
    color: #b91c1c;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
}

/* Responsive */
@media(max-width: 767px) {
    .sidebar {
        min-height: auto;
    }

    .main-content {
        padding: 18px;
    }

    .search-box {
        width: 100%;
    }

    .search-box input {
        min-width: 0;
        width: 100%;
    }

    .panel {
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

    <h4 class="mb-4 text-center">
        <i class="bi bi-book-half"></i> Library
    </h4>

    <p class="menu-title">เมนูหลัก</p>

    <a href="index.php">
        <i class="bi bi-house"></i> หน้าหลัก
    </a>

    <a href="books.php">
        <i class="bi bi-book"></i> จัดการหนังสือ
    </a>

    <a href="members.php">
        <i class="bi bi-people"></i> จัดการสมาชิก
    </a>

    <p class="menu-title">บริการหนังสือ</p>

    <a href="borrow.php">
        <i class="bi bi-journal-plus"></i> ยืมหนังสือ
    </a>

    <a href="return.php" class="active">
        <i class="bi bi-journal-check"></i> คืนหนังสือ
    </a>

    <hr>

    <a href="logout.php"
       onclick="return confirm('ต้องการออกจากระบบหรือไม่?')">
        <i class="bi bi-box-arrow-right"></i> ออกจากระบบ
    </a>

</div>

<!-- Main Content -->
<div class="col-md-10 main-content">

    <!-- Welcome -->
    <div class="welcome">

        <h2 class="mb-2">
            <i class="bi bi-journal-check"></i>
            ระบบคืนหนังสือ
        </h2>

        <p class="mb-0">
            จัดการรายการคืนหนังสือและตรวจสอบสถานะการยืม
        </p>

    </div>

    <!-- Alert -->
    <?php if ($message): ?>
        <div class="alert alert-<?= htmlspecialchars($messageType) ?> alert-dismissible fade show">
            <i class="bi bi-info-circle"></i>
            <?= htmlspecialchars($message) ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="row g-4 mb-4">

        <div class="col-12 col-md-4">
            <div class="stat-card">

                <div class="stat-icon bg-primary-subtle text-primary">
                    <i class="bi bi-journal-arrow-up"></i>
                </div>

                <p>กำลังถูกยืม</p>

                <h2><?= number_format($totalBorrowed) ?></h2>

            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="stat-card">

                <div class="stat-icon bg-success-subtle text-success">
                    <i class="bi bi-journal-check"></i>
                </div>

                <p>คืนแล้วทั้งหมด</p>

                <h2><?= number_format($totalReturned) ?></h2>

            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="stat-card">

                <div class="stat-icon bg-warning-subtle text-warning">
                    <i class="bi bi-book"></i>
                </div>

                <p>หนังสือคงเหลือ</p>

                <h2><?= number_format($totalBooks) ?></h2>

            </div>
        </div>

    </div>

    <!-- Borrowed List -->
    <section class="panel">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

            <div>
                <h5 class="fw-semibold mb-1">
                    <i class="bi bi-list-ul text-primary"></i>
                    รายการหนังสือที่กำลังถูกยืม
                </h5>

                <small class="text-muted">
                    ตรวจสอบและดำเนินการคืนหนังสือ
                </small>
            </div>

            <form method="GET" class="search-box">

                <input
                    type="text"
                    name="search"
                    placeholder="ค้นหาสมาชิกหรือหนังสือ..."
                    value="<?= htmlspecialchars($search) ?>"
                >

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> ค้นหา
                </button>

                <?php if ($search !== ""): ?>
                    <a href="return.php" class="btn btn-light">
                        ล้าง
                    </a>
                <?php endif; ?>

            </form>

        </div>

        <div class="table-responsive">

            <table class="table">

                <thead>
                    <tr>
                        <th>ลำดับ</th>
                        <th>ชื่อสมาชิก</th>
                        <th>ชื่อหนังสือ</th>
                        <th>วันที่ยืม</th>
                        <th>กำหนดคืน</th>
                        <th>สถานะ</th>
                        <th class="text-center">ดำเนินการ</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($result->num_rows > 0): ?>

                    <?php $i = 1; ?>

                    <?php while ($row = $result->fetch_assoc()): ?>

                        <tr>

                            <td><?= $i++ ?></td>

                            <td>
                                <i class="bi bi-person-circle text-primary me-1"></i>
                                <?= htmlspecialchars($row["fullname"]) ?>
                            </td>

                            <td>
                                <div class="fw-medium">
                                    <?= htmlspecialchars($row["title"]) ?>
                                </div>

                                <small class="text-muted">
                                    <?= htmlspecialchars($row["author"] ?? "-") ?>
                                </small>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["borrow_date"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["due_date"]) ?>
                            </td>

                            <td>

                                <?php if ($row["due_date"] < date("Y-m-d")): ?>

                                    <span class="badge-overdue">
                                        <i class="bi bi-exclamation-circle"></i>
                                        เลยกำหนดคืน
                                    </span>

                                <?php else: ?>

                                    <span class="badge-borrowed">
                                        กำลังยืม
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td class="text-center">

                                <form method="POST"
                                      onsubmit="return confirm('ยืนยันการคืนหนังสือเล่มนี้หรือไม่?')">

                                    <input
                                        type="hidden"
                                        name="return_id"
                                        value="<?= (int)$row["id"] ?>"
                                    >

                                    <button type="submit" class="return-btn">

                                        <i class="bi bi-arrow-return-left"></i>
                                        คืนหนังสือ

                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center py-5">

                            <i class="bi bi-journal-x text-secondary"
                               style="font-size: 45px;"></i>

                            <h6 class="mt-3">
                                ไม่พบรายการหนังสือที่กำลังถูกยืม
                            </h6>

                            <p class="text-muted small mb-0">
                                ยังไม่มีรายการยืม หรือไม่พบข้อมูลที่ค้นหา
                            </p>

                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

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
