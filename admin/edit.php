<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/upload_helper.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$stmtCafe = $pdo->prepare("SELECT id, name, area, address, hours, image FROM cafes WHERE id = :id");
$stmtCafe->execute([':id' => $id]);
$cafe = $stmtCafe->fetch();

if (!$cafe) {
    header('Location: index.php');
    exit;
}

$areas = [
    'Phường 1', 'Phường 3', 'Phường 4', 'Phường 5',
    'Phường 6', 'Phường 7', 'Phường 9', 'Hòa Thuận',
    'Trần Phú / Phố Ẩm Thực',
];

$amenities = $pdo->query("SELECT id, name FROM amenities ORDER BY id ASC")->fetchAll();
$stmtAm = $pdo->prepare("SELECT amenity_id FROM cafe_amenities WHERE cafe_id = :cafe_id");
$stmtAm->execute([':cafe_id' => $id]);
$selectedAmenities = array_map('intval', $stmtAm->fetchAll(PDO::FETCH_COLUMN));

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $area = trim((string)($_POST['area'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    $hours = trim((string)($_POST['hours'] ?? ''));
    $selectedAmenities = array_map('intval', (array)($_POST['amenities'] ?? []));

    $currentImage = (string)($cafe['image'] ?: 'highlands.jpg');
    $upload = handleCafeImageUpload($_FILES['image_file'] ?? [], $currentImage);

    if ($name === '' || $area === '' || $address === '' || $hours === '') {
        $error = 'Vui lòng nhập đầy đủ Tên quán, Khu vực, Địa chỉ và Giờ mở cửa.';
    } elseif (!$upload['ok']) {
        $error = $upload['error'];
    } else {
        try {
            $pdo->beginTransaction();

            $stmtUpd = $pdo->prepare("
                UPDATE cafes
                SET name = :name, area = :area, address = :address, hours = :hours, image = :image
                WHERE id = :id
            ");
            $stmtUpd->execute([
                ':name' => $name,
                ':area' => $area,
                ':address' => $address,
                ':hours' => $hours,
                ':image' => $upload['filename'],
                ':id' => $id,
            ]);

            $stmtDel = $pdo->prepare("DELETE FROM cafe_amenities WHERE cafe_id = :cafe_id");
            $stmtDel->execute([':cafe_id' => $id]);

            if (!empty($selectedAmenities)) {
                $stmtIns = $pdo->prepare("INSERT IGNORE INTO cafe_amenities (cafe_id, amenity_id) VALUES (:cafe_id, :amenity_id)");
                foreach ($selectedAmenities as $amId) {
                    if ($amId > 0) {
                        $stmtIns->execute([':cafe_id' => $id, ':amenity_id' => $amId]);
                    }
                }
            }

            $pdo->commit();
            header('Location: index.php?status=updated');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Lỗi cập nhật quán: ' . $e->getMessage();
        }
    }

    $cafe['name'] = $name;
    $cafe['area'] = $area;
    $cafe['address'] = $address;
    $cafe['hours'] = $hours;
    if ($upload['ok']) {
        $cafe['image'] = $upload['filename'];
    }
}

function h(?string $val): string
{
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}

$imgName = trim((string)($cafe['image'] ?? ''));
$imgSrc = $imgName === '' ? '../assets/images/highlands.jpg' : '../assets/images/' . $imgName;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sửa quán #<?= (int)$cafe['id'] ?> — Coffee Study Trà Vinh</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    :root { --coffee-dark: #3E2723; --coffee-accent: #C67D3B; --coffee-bg: #FAF7F2; }
    body { background-color: var(--coffee-bg); color: #2C211E; }
    .navbar-coffee { background-color: var(--coffee-dark); }
    .btn-coffee { background-color: var(--coffee-accent); border-color: var(--coffee-accent); color: #fff; }
    .btn-coffee:hover { background-color: #B06B2C; border-color: #B06B2C; color: #fff; }
    .preview-img { width: 160px; height: 105px; object-fit: cover; border-radius: 8px; }
  </style>
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark navbar-coffee shadow-sm mb-4">
    <div class="container">
      <a class="navbar-brand fw-bold" href="../index.php">Coffee Study Trà Vinh</a>
      <div class="navbar-nav ms-auto gap-2">
        <a class="nav-link" href="index.php">Danh sách quản trị</a>
        <a class="nav-link" href="../index.php">Trang chủ</a>
      </div>
    </div>
  </nav>

  <main class="container pb-5" style="max-width: 720px;">
    <h1 class="h4 fw-bold mb-3">Cập nhật quán #<?= (int)$cafe['id'] ?></h1>

    <?php if ($error !== null): ?>
      <div class="alert alert-danger"><?= h($error) ?></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <form method="post" action="edit.php?id=<?= (int)$cafe['id'] ?>" enctype="multipart/form-data">
          <input type="hidden" name="id" value="<?= (int)$cafe['id'] ?>" />

          <div class="mb-3">
            <label class="form-label fw-semibold">Tên quán *</label>
            <input type="text" name="name" class="form-control" required value="<?= h($cafe['name']) ?>" />
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Khu vực *</label>
            <select name="area" class="form-select" required>
              <?php foreach ($areas as $areaOpt): ?>
                <option value="<?= h($areaOpt) ?>" <?= $cafe['area'] === $areaOpt ? 'selected' : '' ?>>
                  <?= h($areaOpt) ?>
                </option>
              <?php endforeach; ?>
              <?php if (!in_array($cafe['area'], $areas, true)): ?>
                <option value="<?= h($cafe['area']) ?>" selected><?= h($cafe['area']) ?></option>
              <?php endif; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Địa chỉ *</label>
            <input type="text" name="address" class="form-control" required value="<?= h($cafe['address']) ?>" />
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Giờ mở cửa *</label>
            <input type="text" name="hours" class="form-control" required value="<?= h($cafe['hours']) ?>" />
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold d-block">Ảnh hiện tại</label>
            <img src="<?= h($imgSrc) ?>" alt="<?= h($cafe['name']) ?>" class="preview-img mb-2"
              onerror="this.onerror=null;this.src='https://placehold.co/240x160/4E342E/FFFDF9?text=Cafe';" />
            <div class="small text-muted mb-2">File đang dùng: <code><?= h($cafe['image']) ?></code></div>
            <input type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp,image/*" class="form-control" />
            <div class="form-text">Để trống nếu muốn giữ nguyên ảnh hiện tại.</div>
          </div>

          <div class="mb-4">
            <label class="form-label fw-semibold d-block">Tiêu chí học tập</label>
            <?php foreach ($amenities as $am): ?>
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="amenities[]"
                  value="<?= (int)$am['id'] ?>" id="am_<?= (int)$am['id'] ?>"
                  <?= in_array((int)$am['id'], $selectedAmenities, true) ? 'checked' : '' ?> />
                <label class="form-check-label" for="am_<?= (int)$am['id'] ?>"><?= h($am['name']) ?></label>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-coffee">Lưu thay đổi</button>
            <a href="index.php" class="btn btn-outline-secondary">Hủy</a>
          </div>
        </form>
      </div>
    </div>
  </main>
</body>
</html>