
<?php
require_once "../auth.php";
requireRole("member");
require_once "../config/database.php";

$fullname = $_SESSION["fullname"] ?? "สมาชิก";

// ดึงข้อมูลหนังสือ
$sql = "SELECT * FROM books ORDER BY id DESC";
$result = $conn->query($sql);

$totalBooks = $result ? $result->num_rows : 0;
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>รายการหนังสือ | Library System</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
body {
    background: #f4f6fb;
    font-family: 'Segoe UI', Arial, sans-serif;
}

.header {
    background: linear-gradient(135deg, #243b55, #141e30);
    color: white;
    padding: 30px;
    border-radius: 18px;
    margin-bottom: 30px;
}

.book-card {
    border: none;
    border-radius: 16px;
    overflow: hidden;
    transition: .3s;
    height: 100%;
    box-shadow: 0 3px 15px rgba(0,0,0,.05);
}

.book-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 10px 25px rgba(0,0,0,.12);
}

.book-cover {
    height: 250px;
    width: 100%;
    object-fit: contain;
    padding: 12px;
    background: #f8fafc;
}

.book-placeholder {
    height: 250px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #e9ecef;
    color: #94a3b8;
    font-size: 50px;
}

.card-body {
    padding: 20px;
}

.card-title {
    font-weight: bold;
    color: #1e293b;
    min-height: 48px;
}

.search-box {
    border: none;
    border-radius: 12px;
    padding: 13px;
    box-shadow: 0 2px 10px rgba(0,0,0,.04);
}

.category {
    font-size: 13px;
    color: #64748b;
}

@media(max-width:576px) {
    .header {
        padding: 20px;
    }
}
</style>
</head>

<body>

<div class="container py-4">

    <!-- Header -->
    <div class="header">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

            <div>
                <h2 class="fw-bold">
                    <i class="bi bi-book-half"></i>
                    รายการหนังสือทั้งหมด
                </h2>

                <p class="mb-0">
                    ยินดีต้อนรับ <?= htmlspecialchars($fullname) ?>
                </p>
            </div>

            <div>
                <a href="dashboard.php" class="btn btn-light">
                    <i class="bi bi-house"></i>
                    กลับหน้าหลัก
                </a>
            </div>

        </div>

    </div>

    <!-- Title -->
    <div class="d-flex justify-content-between align-items-center mb-3">

        <div>
            <h4 class="fw-bold mb-1">หนังสือในระบบ</h4>
            <p class="text-muted mb-0">
                หนังสือทั้งหมด <?= $totalBooks ?> รายการ
            </p>
        </div>

    </div>

    <!-- Search -->
    <div class="mb-4">

        <input type="text"
               id="searchBook"
               class="form-control search-box"
               placeholder="ค้นหาชื่อหนังสือ ผู้แต่ง หรือหมวดหมู่...">

    </div>

    <!-- Book List -->
    <div class="row g-4" id="bookList">

        <?php if ($result && $totalBooks > 0): ?>

            <?php while ($book = $result->fetch_assoc()): ?>

                <?php
                $cover = trim($book["cover_image"] ?? "");

                $isExternal = preg_match('/^https?:\/\//i', $cover);

                $coverPath = $isExternal
                    ? $cover
                    : "../" . ltrim($cover, "/");

                $available = (int)($book["available_copies"] ?? 0);
                ?>

                <div class="col-12 col-sm-6 col-lg-4 col-xl-3 book-item">

                    <div class="card book-card">

                        <!-- Book Image -->
                        <?php if (!empty($cover)): ?>

                            <img
                                src="<?= htmlspecialchars($coverPath) ?>"
                                class="book-cover"
                                alt="ปกหนังสือ"
                                onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">

                            <div class="book-placeholder" style="display:none;">
                                <i class="bi bi-book"></i>
                            </div>

                        <?php else: ?>

                            <div class="book-placeholder">
                                <i class="bi bi-book"></i>
                            </div>

                        <?php endif; ?>

                        <!-- Book Information -->
                        <div class="card-body">

                            <h5 class="card-title">
                                <?= htmlspecialchars($book["title"]) ?>
                            </h5>

                            <p class="text-muted mb-2">
                                <i class="bi bi-person"></i>
                                <?= htmlspecialchars($book["author"]) ?>
                            </p>

                            <p class="category mb-2">
                                <i class="bi bi-bookmark"></i>
                                <?= htmlspecialchars($book["category"] ?? "ไม่ระบุหมวดหมู่") ?>
                            </p>

                            <p class="mb-3">
                                จำนวนคงเหลือ:
                                <strong class="text-primary">
                                    <?= $available ?>
                                </strong> เล่ม
                            </p>

                            <?php if ($available > 0): ?>

                                <span class="badge bg-success mb-3">
                                    <i class="bi bi-check-circle"></i>
                                    พร้อมให้ยืม
                                </span>

                                <a href="borrow.php?book_id=<?= (int)$book["id"] ?>"
                                   class="btn btn-primary w-100">

                                    <i class="bi bi-journal-plus"></i>
                                    ยืมหนังสือ

                                </a>

                            <?php else: ?>

                                <span class="badge bg-danger mb-3">
                                    หนังสือหมด
                                </span>

                                <button class="btn btn-secondary w-100" disabled>
                                    ไม่สามารถยืมได้
                                </button>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="col-12">
                <div class="alert alert-warning text-center">
                    <i class="bi bi-book fs-2"></i>
                    <p class="mb-0 mt-2">
                        ยังไม่มีข้อมูลหนังสือในระบบ
                    </p>
                </div>
            </div>

        <?php endif; ?>

    </div>

    <!-- Navigation -->
    <div class="mt-5 d-flex flex-wrap gap-2">

        <a href="borrow.php" class="btn btn-info text-white">
            <i class="bi bi-journal-plus"></i>
            ยืมหนังสือ
        </a>

        <a href="return.php" class="btn btn-success">
            <i class="bi bi-arrow-return-left"></i>
            คืนหนังสือ
        </a>

        <a href="history.php" class="btn btn-dark">
            <i class="bi bi-clock-history"></i>
            ประวัติการยืม
        </a>

        <a href="../logout.php" class="btn btn-danger">
            <i class="bi bi-box-arrow-right"></i>
            ออกจากระบบ
        </a>

    </div>

</div>

<script>

// ค้นหาหนังสือ
document.getElementById("searchBook").addEventListener("input", function() {

    let keyword = this.value.toLowerCase();

    document.querySelectorAll(".book-item").forEach(function(item) {

        let text = item.innerText.toLowerCase();

        item.style.display = text.includes(keyword) ? "" : "none";

    });

});

</script>

</body>
</html>
