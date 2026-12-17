<?php
require_once __DIR__ . '/../config/db.php';

$flash = null;
$status = $_GET['status'] ?? '';
if ($status === 'created') {
    $flash = ['type' => 'success', 'msg' => 'Đã thêm quán cà phê mới thành công.'];
} elseif ($status === 'updated') {
    $flash = ['type' => 'success', 'msg' => 'Đã cập nhật thông tin quán thành công.'];
} elseif ($status === 'deleted') {
    $flash = ['type' => 'success', 'msg' => 'Đã xóa quán khỏi cơ sở dữ liệu.'];
} elseif ($status === 'del_error') {
    $flash = ['type' => 'danger', 'msg' => 'Không thể xóa quán. Vui lòng thử lại.'];
}

$cafes = [];
try {
    $sql = "
        SELECT
            c.id,
            c.name,
            c.area,
            c.address,
            c.hours,
            c.image,
            GROUP_CONCAT(DISTINCT a.name ORDER BY a.id SEPARATOR ', ') AS amenities_text
        FROM cafes c
        LEFT JOIN cafe_amenities ca ON ca.cafe_id = c.id
        LEFT JOIN amenities a ON a.id = ca.amenity_id
        GROUP BY c.id
        ORDER BY c.id DESC
    ";
    $cafes = $pdo->query($sql)->fetchAll();
} catch (PDOException $e) {
    $flash = ['type' => 'danger', 'msg' => 'Lỗi tải danh sách quán: ' . $e->getMessage()];
}

function h(?string $val): string
{
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Quản trị quán cà phê — Coffee Study Trà Vinh</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    :root {
      --coffee-dark: #3E2723;
      --coffee-accent: #C67D3B;
      --coffee-bg: #FAF7F2;
    }
    body {
      background-color: var(--coffee-bg);
      color: #2C211E;
    }
    .navbar-coffee {
      background-color: var(--coffee-dark);
    }
    .btn-coffee {
      background-color: var(--coffee-accent);
      border-color: var(--coffee-accent);
      color: #fff;
    }
    .btn-coffee:hover {
      background-color: #B06B2C;
      border-color: #B06B2C;
      color: #fff;
    }
    .thumb-img {
      width: 84px;
      height: 54px;
      object-fit: cover;
      border-radius: 6px;
    }
    .badge-count-wood {
  background-color: #EFE4D6;
  color: #3E2723;
  border: 1px solid #DFCEBA;
  font-weight: 600;
}
  </style>
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark navbar-coffee shadow-sm mb-4">
    <div class="container">
      <a class="navbar-brand fw-bold" href="../index.php">Coffee Study Trà Vinh</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="adminNav">
        <div class="navbar-nav ms-auto align-items-lg-center gap-2 mt-2 mt-lg-0">
          <a class="nav-link" href="../index.php">Xem trang chủ</a>
          <a class="nav-link active" href="index.php">Quản trị</a>
          <a class="btn btn-sm btn-coffee ms-lg-2" href="create.php">+ Thêm quán</a>
        </div>
      </div>
    </div>
  </nav>

  <main class="container pb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h1 class="h4 fw-bold mb-0">Quản lý quán cà phê</h1>
        <small class="text-muted"><code>cafe_travinh</code></small>
      </div>
      <div class="d-flex align-items-center gap-2">
       <span class="badge badge-count-wood px-3 py-2"><?= count($cafes) ?> quán</span>
        <a href="create.php" class="btn btn-coffee btn-sm">+ Thêm quán mới</a>
      </div>
    </div>

    <?php if ($flash !== null): ?>
      <div class="alert alert-<?= h($flash['type']) ?> alert-dismissible fade show" role="alert">
        <?= h($flash['msg']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
      </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <?php if (empty($cafes)): ?>
          <div class="text-center py-5 text-muted">
            Chưa có quán cà phê nào trong cơ sở dữ liệu. Hãy bấm <strong>+ Thêm quán mới</strong> để bắt đầu.
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>ID</th>
                  <th>Ảnh</th>
                  <th>Tên quán &amp; Địa chỉ</th>
                  <th>Khu vực</th>
                  <th>Tiện ích</th>
                  <th class="text-end">Thao tác</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($cafes as $cafe): ?>
                  <?php
                  $imgName = trim((string)($cafe['image'] ?? ''));
                  $imgSrc = $imgName === '' ? '../assets/images/highlands.jpg' : '../assets/images/' . $imgName;
                  ?>
                  <tr>
                    <td><strong>#<?= (int)$cafe['id'] ?></strong></td>
                    <td>
                      <img
                        src="<?= h($imgSrc) ?>"
                        alt="<?= h($cafe['name']) ?>"
                        class="thumb-img"
                        onerror="this.onerror=null;this.src='https://placehold.co/120x80/4E342E/FFFDF9?text=Cafe';"
                      />
                    </td>
                    <td>
                      <div class="fw-bold">
                        <a href="../detail.php?id=<?= (int)$cafe['id'] ?>" class="text-decoration-none text-dark">
                          <?= h($cafe['name']) ?>
                        </a>
                      </div>
                      <div class="small text-muted"><?= h($cafe['address']) ?></div>
                      <div class="small text-secondary">Mở cửa: <?= h($cafe['hours']) ?></div>
                    </td>
                    <td><span class="badge bg-secondary-subtle text-dark"><?= h($cafe['area']) ?></span></td>
                    <td class="small"><?= h($cafe['amenities_text'] ?: 'Chưa chọn') ?></td>
                    <td class="text-end text-nowrap">
                      <a href="edit.php?id=<?= (int)$cafe['id'] ?>" class="btn btn-sm btn-outline-primary">Sửa</a>
                      <form
                        method="post"
                        action="delete.php"
                        class="d-inline"
                        onsubmit="return confirm('Bạn có chắc chắn muốn xóa quán này?');"
                      >
                        <input type="hidden" name="id" value="<?= (int)$cafe['id'] ?>" />
                        <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>