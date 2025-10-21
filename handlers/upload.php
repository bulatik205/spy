<?php
session_start();
require("../api/config.php");
header('Content-Type: application/json');

if (!isset($_SESSION['spy_auth'])) {
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

if (!isset($_FILES['image'])) {
    echo json_encode(['success' => false, 'error' => 'No file uploaded']);
    exit;
}

$file = $_FILES['image'];

// Проверка ошибок загрузки
if ($file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'Upload error: ' . $file['error']]);
    exit;
}

// Проверка типа файла
$allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
if (!in_array($file['type'], $allowed_types)) {
    echo json_encode(['success' => false, 'error' => 'Invalid file type. Allowed: JPEG, PNG, GIF, WebP']);
    exit;
}

// Проверка размера файла (макс. 5MB)
if ($file['size'] > 5 * 1024 * 1024) {
    echo json_encode(['success' => false, 'error' => 'File too large. Max size: 5MB']);
    exit;
}

// Создаем папку для загрузок если её нет
$upload_dir = '../photo/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Генерируем уникальное имя файла
$file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$new_filename = uniqid() . '_' . $_SESSION['spy_auth'] . '.' . $file_extension;
$file_path = $upload_dir . $new_filename;

// Перемещаем файл
if (move_uploaded_file($file['tmp_name'], $file_path)) {
    $relative_path = 'https://polygon.bulatik.website/photo/' . $new_filename;
    $stmt = $main_pdo->prepare("UPDATE users SET avatar = ? WHERE spy_auth = ?");
    $stmt->execute([$relative_path, $_SESSION['spy_auth']]);
    echo json_encode([
        'success' => true, 
        'filePath' => $relative_path,
        'message' => 'File uploaded successfully'
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to move uploaded file']);
}
?>