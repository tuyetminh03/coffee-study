<?php
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

try {
    $pdo->beginTransaction();

    // Xóa liên kết tiện ích của quán trước để tránh lỗi khóa ngoại
    $stmtDelAm = $pdo->prepare("DELETE FROM cafe_amenities WHERE cafe_id = :id");
    $stmtDelAm->execute([':id' => $id]);

    // Xóa bản ghi quán trong bảng cafes
    $stmtDelCafe = $pdo->prepare("DELETE FROM cafes WHERE id = :id");
    $stmtDelCafe->execute([':id' => $id]);

    $pdo->commit();
    header('Location: index.php?status=deleted');
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: index.php?status=del_error');
    exit;
}