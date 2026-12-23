
<?php
require_once "../auth.php";
requireRole("member");
require_once "../config/database.php";

$user_id = (int)$_SESSION["user_id"];
$fullname = $_SESSION["fullname"] ?? "สมาชิก";

// ดึงประวัติการยืมหนังสือ
$sql = "SELECT
            br.*,
            b.title,
            b.author
        FROM borrowings br
        JOIN books b ON br.book_id = b.id
        WHERE br.user_id = ?
        ORDER BY br.borrow_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$total = $result->num_rows;
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>ประวัติการยืมหนังสือ | Library System</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
* {
    font-family: 'Prompt', sans-serif;
    box-sizing: border-box;
}

body {
    background: #f1f5f9;
    margin: 0;
}

/* Sidebar */
.sidebar {
    width: 250px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: #172554;
    padding: 25px 18px;
    color: white;
    overflow-y: auto;
}

.logo {
    font-size: 22px;
    font-weight: bold;
    margin-bottom: 40px;
}

.sidebar a {
    display: flex;
    align-items: center;
    gap: 12px;
    color: #cbd5e1;
    text-decoration: none;
    padding: 14px 15px;
    margin-bottom: 8px;
    border-radius: 10px;
    transition: .2s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #2563eb;
    color: white;
}

/* Main */
.main {
    margin-left: 250px;
    padding: 35px;
}

/* Header */
.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.header h2 {
    font-weight: 700;
    color: #1e293b;
}

.profile {
    background: white;
    padding: 12px 18px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,.04);
}

/* Summary */
.stat-card {
    background: white;
    padding: 22px;
    border-radius: 15px;
    box-shadow: 0 3px 15px rgba(0,0,0,.04);
    margin-bottom: 25px;
}

.stat-icon {
    width: 50px;
    height: 50px;
    background: #dbeafe;
    color: #2563eb;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    font-size: 24px;
}

/* History */
.history-card {
    background: white;
    padding: 25px;
    border-radius: 16px;
    box-shadow: 0 3px 15px rgba(0,0,0,.04);
}

.table th {
    background: #f8fafc;
    color: #475569;
    font-size: 14px;
    white-space: nowrap;
    padding: 16px;
}

.table td {
    padding: 17px 16px;
    vertical-align: middle;
}

.badge {
    padding: 8px 12px;
    border-radius: 20px;
    font-weight: 500;
}

.empty {
    padding: 50px 10px;
    color: #94a3b8;
}

.empty i {
    font-size: 55px;
}

/* Mobile */
@media(max-width:768px) {
    .sidebar {
        display: none;
    }

    .main {
        margin-left: 0;
        padding: 18px;
    }

    .header {
        align-items: flex-start;
        gap: 15px;
        flex-direction: column;
    }
}
</style>
</head>

<body>

<!-- Sidebar -->
<div class="sidebar">

    <div class="logo">
        <i class="bi bi-book-half"></i>
        Library System
    </div>

    <a href="dashboard.php">
        <i class="bi bi-house-door"></i>
        หน้าหลัก
    </a>

    <a href="books.php">
        <i class="bi bi-book"></i>
        รายการหนังสือ
    </a>

    <a href="borrow.php">
        <i class="bi bi-journal-plus"></i>
        ยืมหนังสือ
    </a>

    <!-- เมนูกำลังยืมหนังสือ -->
    <a href="current_borrow.php">
        <i class="bi bi-book-half"></i>
        กำลังยืมหนังสือ
    </a>

    <a href="return.php">
        <i class="bi bi-arrow-return-left"></i>
        คืนหนังสือ
    </a>

    <a href="history.php" class="active">
        <i class="bi bi-clock-history"></i>
        ประวัติการยืม
    </a>

    <hr style="border-color:#475569">

    <a href="../logout.php"
       onclick="return confirm('ต้องการออกจากระบบหรือไม่?')">
        <i class="bi bi-box-arrow-right"></i>
        ออกจากระบบ
    </a>

</div>

<!-- Main Content -->
<div class="main">

    <!-- Header -->
    <div class="header">

        <div>
            <h2>ประวัติการยืมหนังสือ</h2>
            <p class="text-muted mb-0">
                ตรวจสอบประวัติการยืมและคืนหนังสือของคุณ
            </p>
        </div>

        <div class="profile">
            <i class="bi bi-person-circle text-primary me-2"></i>
            <?= htmlspecialchars($fullname) ?>
        </div>

    </div>

    <!-- Summary -->
    <div class="row">

        <div class="col-md-4">

            <div class="stat-card d-flex align-items-center gap-3">

                <div class="stat-icon">
                    <i class="bi bi-journal-bookmark"></i>
                </div>

                <div>
                    <p class="text-muted mb-1">
                        ประวัติการยืมทั้งหมด
                    </p>

                    <h3 class="fw-bold mb-0">
                        <?= (int)$total ?>
                    </h3>
                </div>

            </div>

        </div>

    </div>

    <!-- History Table -->
    <div class="history-card">

        <div class="d-flex justify-content-between align-items-center mb-4">

            <div>
                <h5 class="fw-bold mb-1">
                    <i class="bi bi-clock-history text-primary me-2"></i>
                    รายการประวัติการยืม
                </h5>

                <small class="text-muted">
                    รายละเอียดการยืมหนังสือทั้งหมดของคุณ
                </small>
            </div>

            <span class="badge bg-primary">
                <?= (int)$total ?> รายการ
            </span>

        </div>

        <div class="table-responsive">

            <table class="table table-hover">

                <thead>
                    <tr>
                        <th>ลำดับ</th>
                        <th>ชื่อหนังสือ</th>
                        <th>ผู้แต่ง</th>
                        <th>วันที่ยืม</th>
                        <th>กำหนดคืน</th>
                        <th>วันที่คืนจริง</th>
                        <th>สถานะ</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($total > 0): ?>

                    <?php $i = 1; ?>

                    <?php while ($row = $result->fetch_assoc()): ?>

                    <tr>

                        <td><?= $i++ ?></td>

                        <td class="fw-semibold">
                            <?= htmlspecialchars($row["title"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row["author"] ?? "-") ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row["borrow_date"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row["due_date"]) ?>
                        </td>

                        <td>
                            <?= !empty($row["return_date"])
                                ? htmlspecialchars($row["return_date"])
                                : "-" ?>
                        </td>

                        <td>

                            <?php if ($row["status"] == "returned"): ?>

                                <span class="badge bg-success">
                                    <i class="bi bi-check-circle me-1"></i>
                                    คืนแล้ว
                                </span>

                            <?php elseif ($row["status"] == "borrowed"): ?>

                                <span class="badge bg-warning text-dark">
                                    <i class="bi bi-book me-1"></i>
                                    กำลังยืม
                                </span>

                            <?php else: ?>

                                <span class="badge bg-secondary">
                                    <?= htmlspecialchars($row["status"]) ?>
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center">

                            <div class="empty">

                                <i class="bi bi-journal-x"></i>

                                <h5 class="mt-3">
                                    ยังไม่มีประวัติการยืม
                                </h5>

                                <p>
                                    เมื่อคุณยืมหนังสือ รายการจะแสดงที่หน้านี้
                                </p>

                                <a href="books.php" class="btn btn-primary">
                                    <i class="bi bi-book"></i>
                                    เลือกดูหนังสือ
                                </a>

                            </div>

                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <div class="text-center text-muted mt-4">
        <small>© 2026 Library Management System</small>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
