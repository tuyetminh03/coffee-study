<?php

function handleCafeImageUpload(array $fileInput, string $fallbackImage = 'highlands.jpg'): array
{
    if (empty($fileInput) || ($fileInput['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => $fallbackImage, 'error' => null];
    }

    if (($fileInput['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'filename' => $fallbackImage, 'error' => 'Tải ảnh lên thất bại (mã lỗi: ' . (int)$fileInput['error'] . ').'];
    }

    $tmpPath = (string)($fileInput['tmp_name'] ?? '');
    $origName = (string)($fileInput['name'] ?? '');
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];

    if (!in_array($ext, $allowedExt, true)) {
        return ['ok' => false, 'filename' => $fallbackImage, 'error' => 'Chỉ hỗ trợ ảnh định dạng JPG, JPEG, PNG hoặc WEBP.'];
    }

    $imgInfo = @getimagesize($tmpPath);
    if ($imgInfo === false) {
        return ['ok' => false, 'filename' => $fallbackImage, 'error' => 'Tệp tải lên không phải là hình ảnh hợp lệ.'];
    }

    $baseName = pathinfo($origName, PATHINFO_FILENAME);
    $safeBase = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $baseName);
    $safeBase = trim((string)$safeBase, '-');
    if ($safeBase === '') {
        $safeBase = 'cafe';
    }

    $targetDir = __DIR__ . '/../assets/images/';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $finalName = strtolower($safeBase) . '-' . time() . '.' . $ext;
    $targetPath = $targetDir . $finalName;

    if (!move_uploaded_file($tmpPath, $targetPath)) {
        return ['ok' => false, 'filename' => $fallbackImage, 'error' => 'Không thể lưu ảnh vào thư mục assets/images/.'];
    }

    return ['ok' => true, 'filename' => $finalName, 'error' => null];
}