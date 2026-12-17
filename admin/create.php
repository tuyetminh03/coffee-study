<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/upload_helper.php';

$areas = [
    'Phường 1', 'Phường 3', 'Phường 4', 'Phường 5',
    'Phường 6', 'Phường 7', 'Phường 9', 'Hòa Thuận',
    'Trần Phú / Phố Ẩm Thực',
];

$amenities = $pdo->query("SELECT id, name FROM amenities ORDER BY id ASC")->fetchAll();
$error = null;

$formData = [
    'name' => '',
    'area' => '',
    'address' => '',
    'hours' => '07:00 - 22:00',
    'amenities' => [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['name'] = trim((string)($_POST['name'] ?? ''));
    $formData['area'] = trim((string)($_POST['area'] ?? ''));
    $formData['address'] = trim((string)($_POST['address'] ?? ''));
    $formData['hours'] = trim((string)($_POST['hours'] ?? ''));
    $formData['amenities'] = array_map('intval', (array)($_POST['amenities'] ?? []));

    $upload = handleCafeImageUpload($_FILES['image_file'] ?? [], 'highlands.jpg');

    if ($formData['name'] === '' || $formData['area'] === '' || $formData['address'] === '' || $formData['hours'] === '') {
        $error = 'Vui lòng nhập đầy đủ Tên quán, Khu vực, Địa chỉ và Giờ mở cửa.';
    } elseif (!$upload['ok']) {
        $error = $upload['error'];
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO cafes (name, area, address, hours, image)
                VALUES (:name, :area, :address, :hours, :image)
            ");
            $stmt->execute([
                ':name' => $formData['name'],
                ':area' => $formData['area'],
                ':address' => $formData['address'],
                ':hours' => $formData['hours'],
                ':image' => $upload['filename'],
            ]);

            $cafeId = (int)$pdo->lastInsertId();
            if ($cafeId > 0 && !empty($formData['amenities'])) {
                $stmtAm = $pdo->prepare("INSERT IGNORE INTO cafe_amenities (cafe_id, amenity_id) VALUES (:cafe_id, :amenity_id)");
                foreach ($formData['amenities'] as $amId) {
                    if ($amId > 0) {
                        $stmtAm->execute([':cafe_id' => $cafeId, ':amenity_id' => $amId]);
                    }
                }
            }

            $pdo->commit();
            header('Location: index.php?status=created');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Lỗi lưu quán mới: ' . $e->getMessage();
        }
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
  <title>Thêm quán mới — Coffee Study Trà Vinh</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    :root { --coffee-dark: #3E2723; --coffee-accent: #C67D3B; --coffee-bg: #FAF7F2; }
    body { background-color: var(--coffee-bg); color: #2C211E; }
    .navbar-coffee { background-color: var(--coffee-dark); }
    .btn-coffee { background-color: var(--coffee-accent); border-color: var(--coffee-accent); color: #fff; }
    .btn-coffee:hover { background-color: #B06B2C; border-color: #B06B2C; color: #fff; }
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
    <h1 class="h4 fw-bold mb-3">Thêm quán cà phê mới</h1>

    <?php if ($error !== null): ?>
      <div class="alert alert-danger"><?= h($error) ?></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <form method="post" action="create.php" enctype="multipart/form-data">
          <div class="mb-3">
            <label class="form-label fw-semibold">Tên quán *</label>
            <input type="text" name="name" class="form-control" required value="<?= h($formData['name']) ?>" />
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Khu vực *</label>
            <select name="area" class="form-select" required>
              <option value="">-- Chọn khu vực --</option>
              <?php foreach ($areas as $areaOpt): ?>
                <option value="<?= h($areaOpt) ?>" <?= $formData['area'] === $areaOpt ? 'selected' : '' ?>>
                  <?= h($areaOpt) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Địa chỉ *</label>
            <input type="text" name="address" class="form-control" required value="<?= h($formData['address']) ?>" />
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Giờ mở cửa *</label>
            <input type="text" name="hours" class="form-control" required value="<?= h($formData['hours']) ?>" />
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Ảnh quán (lưu vào <code>assets/images/</code>)</label>
            <input type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp,image/*" class="form-control" />
            <div class="form-text">Nếu không chọn ảnh, hệ thống sẽ dùng ảnh mặc định <code>highlands.jpg</code>.</div>
          </div>

          <div class="mb-4">
            <label class="form-label fw-semibold d-block">Tiêu chí học tập</label>
            <?php foreach ($amenities as $am): ?>
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="amenities[]"
                  value="<?= (int)$am['id'] ?>" id="am_<?= (int)$am['id'] ?>"
                  <?= in_array((int)$am['id'], $formData['amenities'], true) ? 'checked' : '' ?> />
                <label class="form-check-label" for="am_<?= (int)$am['id'] ?>"><?= h($am['name']) ?></label>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-coffee">Lưu quán mới</button>
            <a href="index.php" class="btn btn-outline-secondary">Quay lại</a>
          </div>
        </form>
      </div>
    </div>
  </main>
</body>
</html>