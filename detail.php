<?php
require_once __DIR__ . '/config/db.php';

$id = (int)($_GET['id'] ?? 0);
$cafe = null;
$amenities = [];
$errorMsg = '';

if ($id <= 0) {
    $errorMsg = 'ID quán cà phê không hợp lệ.';
} else {
    try {
        $stmt = $pdo->prepare("
            SELECT id, name, area, address, hours, image
            FROM cafes
            WHERE id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            $errorMsg = 'Không tìm thấy quán cà phê này trong cơ sở dữ liệu.';
        } else {
            $imgRaw = trim((string)($row['image'] ?? ''));
            if ($imgRaw === '') {
                $imgPath = 'assets/images/highlands.jpg';
            } elseif (
                strpos($imgRaw, 'assets/') === 0 ||
                strpos($imgRaw, 'http://') === 0 ||
                strpos($imgRaw, 'https://') === 0
            ) {
                $imgPath = $imgRaw;
            } else {
                $imgPath = 'assets/images/' . $imgRaw;
            }

            $cafe = [
                'id'      => (int)$row['id'],
                'name'    => (string)$row['name'],
                'area'    => (string)$row['area'],
                'address' => (string)$row['address'],
                'hours'   => (string)$row['hours'],
                'image'   => $imgPath,
            ];

            $stmtAm = $pdo->prepare("
                SELECT a.name
                FROM cafe_amenities ca
                INNER JOIN amenities a ON a.id = ca.amenity_id
                WHERE ca.cafe_id = :id
                ORDER BY a.id ASC
            ");
            $stmtAm->execute([':id' => $id]);
            $amenities = array_map(
                static fn(array $r): string => (string)$r['name'],
                $stmtAm->fetchAll()
            );
        }
    } catch (PDOException $e) {
        $errorMsg = 'Lỗi tải chi tiết quán: ' . $e->getMessage();
    }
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
  <title><?= $cafe ? h($cafe['name']) . ' — ' : '' ?>Chi tiết quán — Coffee Study Trà Vinh</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    :root {
      --coffee-dark: #3E2723;
      --coffee-mid: #5D4037;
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
    .detail-card {
      border: 1px solid #ECE3D8;
      border-radius: 16px;
      overflow: hidden;
      background-color: #fff;
    }
    .detail-img {
      width: 100%;
      max-height: 420px;
      object-fit: cover;
    }
    .badge-area {
      background-color: #EFE4D6;
      color: var(--coffee-dark);
      font-weight: 600;
    }
    .badge-amenity {
      background-color: #FFF9F2;
      color: var(--coffee-mid);
      border: 1px solid #E3D3C1;
    }
    .info-box {
      background-color: #FAF7F2;
      border: 1px solid #ECE3D8;
      border-radius: 12px;
    }
  </style>
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark navbar-coffee shadow-sm mb-4">
    <div class="container">
      <a class="navbar-brand fw-bold" href="index.php">Coffee Study Trà Vinh</a>
      <div class="navbar-nav ms-auto align-items-center gap-2">
        <a class="nav-link" href="index.php">Trang chủ</a>
        <a class="nav-link" href="index.php?fav=1">
          Yêu thích (<span id="favCount">0</span>)
        </a>
        <a class="nav-link" href="admin/index.php">Quản trị</a>
      </div>
    </div>
  </nav>

  <main class="container pb-5">
    <div class="mb-3">
      <a href="index.php" class="btn btn-sm btn-outline-secondary">&larr; Quay lại danh sách quán</a>
    </div>

    <?php if ($errorMsg !== ''): ?>
      <div class="alert alert-warning shadow-sm" role="alert">
        <?= h($errorMsg) ?>
      </div>
    <?php elseif ($cafe !== null): ?>
      <div class="card detail-card shadow-sm">
        <img
          id="detailImage"
          src="<?= h($cafe['image']) ?>"
          alt="<?= h($cafe['name']) ?>"
          class="detail-img"
        />
        <div class="card-body p-4 p-md-5">
          <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <h1 class="h3 fw-bold mb-0"><?= h($cafe['name']) ?></h1>
            <span class="badge badge-area px-3 py-2 fs-6"><?= h($cafe['area']) ?></span>
          </div>

          <div class="info-box p-3 p-md-4 mb-4">
            <p class="mb-2"><strong>Địa chỉ:</strong> <?= h($cafe['address']) ?></p>
            <p class="mb-2"><strong>Khu vực:</strong> <?= h($cafe['area']) ?></p>
            <p class="mb-0"><strong>Giờ mở cửa:</strong> <?= h($cafe['hours']) ?></p>
          </div>

          <div class="mb-4">
            <h2 class="h6 fw-bold mb-2">Tiện ích học tập</h2>
            <?php if (empty($amenities)): ?>
              <p class="text-muted small mb-0">Chưa cập nhật tiện ích cho quán này.</p>
            <?php else: ?>
              <div class="d-flex flex-wrap gap-2">
                <?php foreach ($amenities as $am): ?>
                  <span class="badge rounded-pill badge-amenity px-3 py-2"><?= h($am) ?></span>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top">
            <a href="index.php" class="btn btn-coffee">Xem thêm quán khác</a>
            <button
              id="btnToggleFav"
              type="button"
              class="btn btn-outline-secondary"
              data-cafe-id="<?= (int)$cafe['id'] ?>"
            >
              ♡ Lưu quán
            </button>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const favCountEl = document.getElementById("favCount");
    const btnToggleFav = document.getElementById("btnToggleFav");
    const detailImg = document.getElementById("detailImage");

    let favorites = JSON.parse(localStorage.getItem("tv_fav_cafes") || "[]");

    function updateFavCount() {
      if (favCountEl) {
        favCountEl.textContent = favorites.length;
      }
    }

    function renderFavButton() {
      if (!btnToggleFav) return;
      const id = Number(btnToggleFav.dataset.cafeId);
      const isFav = favorites.includes(id);
      btnToggleFav.className = isFav ? "btn btn-danger" : "btn btn-outline-secondary";
      btnToggleFav.textContent = isFav ? "♥ Đã lưu" : "♡ Lưu quán";
    }

    if (detailImg) {
      const fallbackText = encodeURIComponent(detailImg.alt || "Coffee Study Trà Vinh");
      detailImg.addEventListener("error", function () {
        this.onerror = null;
        this.src = `https://placehold.co/960x420/4E342E/FFFDF9?text=${fallbackText}`;
      });
    }

    if (btnToggleFav) {
      btnToggleFav.addEventListener("click", function () {
        const id = Number(this.dataset.cafeId);
        if (!id) return;
        favorites = favorites.includes(id)
          ? favorites.filter(item => item !== id)
          : [...favorites, id];
        localStorage.setItem("tv_fav_cafes", JSON.stringify(favorites));
        updateFavCount();
        renderFavButton();
      });
    }

    updateFavCount();
    renderFavButton();
  </script>
</body>
</html>