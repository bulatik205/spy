<?php
session_start();
require("../api/config.php");
header('Content-Type: application/json');

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['success' => false, 'error' => 'Invalid JSON: ' . json_last_error_msg(), "json" => $json]);
    exit;
}

$userName = $data['user_name'] ?? '';
$imagePath = $data['image_path'] ?? '';
$path = $data['path'] ?? '';
$links = $data['links'] ?? [];

$stmt = $main_pdo->prepare("SELECT * FROM users WHERE spy_auth = ?");
$stmt->execute([$_SESSION['spy_auth']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['success' => false, 'error' => 'Пользователь не найден']);
    exit;
}

$changes = [];

// Зарезервированные пути которые нельзя использовать
$reserved_paths = ['a', 'd', 'api', 'css', 'handlers', 'js', 'metrica', 'photo', 'admin', 'dashboard', 'login', 'auth', 'uploads', 'vendor', 'includes'];

// Проверка и обновление пути
if ($path !== $user['path']) {
    // СЛУЧАЙ 1: Пользователь хочет сбросить путь (оставил пустым)
    if (empty($path)) {
        // Просто очищаем path, unique_path остается неизменным
        $stmt = $main_pdo->prepare("UPDATE users SET path = NULL WHERE id = ?");
        if ($stmt->execute([$user['id']])) {
            $changes[] = 'Путь сброшен до уникального';
        } else {
            echo json_encode(['success' => false, 'error' => 'Ошибка сброса пути']);
            exit;
        }
    }
    // СЛУЧАЙ 2: Пользователь ввел новый путь
    else {
        // Проверяем длину
        if (strlen($path) > 255) {
            echo json_encode(['success' => false, 'error' => "Длина пути '$path' превышает 255 символов"]);
            exit;
        }
        
        // Проверяем на зарезервированные пути
        if (in_array(strtolower($path), $reserved_paths)) {
            echo json_encode(['success' => false, 'error' => "Путь '$path' зарезервирован системой. Выберите другой путь."]);
            exit;
        }
        
        // Проверяем допустимые символы (только латиница, цифры, дефисы и подчеркивания)
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $path)) {
            echo json_encode(['success' => false, 'error' => "Путь может содержать только латинские буквы, цифры, дефисы и подчеркивания"]);
            exit;
        }
        
        // Проверяем уникальность по path (чтобы не было дублей среди кастомных путей)
        $stmt = $main_pdo->prepare("SELECT id FROM users WHERE path = ? AND id != ?");
        $stmt->execute([$path, $user['id']]);
        $existingUser = $stmt->fetch();

        if ($existingUser) {
            echo json_encode(['success' => false, 'error' => "Путь polygon.bulatik.website/$path занят. Придумайте другой"]);
            exit;
        }
        
        // ДОПОЛНИТЕЛЬНАЯ ЗАЩИТА: проверяем что путь не совпадает с чужим unique_path
        $stmt = $main_pdo->prepare("SELECT id FROM users WHERE unique_path = ? AND id != ?");
        $stmt->execute([$path, $user['id']]);
        $existingUniquePath = $stmt->fetch();
        
        if ($existingUniquePath) {
            echo json_encode(['success' => false, 'error' => "Этот путь совпадает с уникальным идентификатором другого пользователя. Выберите другой путь."]);
            exit;
        }
        
        // Обновляем ТОЛЬКО path, unique_path остается оригинальным
        $stmt = $main_pdo->prepare("UPDATE users SET path = ? WHERE id = ?");
        if ($stmt->execute([$path, $user['id']])) {
            $changes[] = 'Путь обновлен';
        } else {
            echo json_encode(['success' => false, 'error' => 'Ошибка обновления пути']);
            exit;
        }
    }
}

// Обновляем имя пользователя
if (!empty($userName) && $userName !== $user['username']) {
    $stmt = $main_pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
    if ($stmt->execute([$userName, $user['id']])) {
        $changes[] = 'Имя обновлено';
    } else {
        echo json_encode(['success' => false, 'error' => 'Ошибка обновления имени']);
        exit;
    }
}

// Обновляем изображение (если нужно)
if (!empty($imagePath)) {
    $stmt = $main_pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
    if ($stmt->execute([$imagePath, $user['id']])) {
        $changes[] = 'Изображение обновлено';
    }
}

try {
    $main_pdo->beginTransaction();

    // Удаляем старые ссылки
    $stmt = $main_pdo->prepare("DELETE FROM links WHERE user_id = ?");
    $stmt->execute([$user['id']]);

    // Добавляем новые ссылки
    $sql = "INSERT INTO links(`user_id`, `type`, `name`, `url`, `icon_href`) VALUES (?, ?, ?, ?, ?)";
    $stmt = $main_pdo->prepare($sql);

    foreach ($links as $link) {
        if (!empty($link["url"]) && !empty($link["name"]) && !empty($link["type"])) {
            $icon_href = "https://polygon.bulatik.website/photo/" . $link["type"] . ".png";
            $stmt->execute([
                $user['id'],
                $link["type"],
                $link["name"],
                $link["url"],
                $icon_href
            ]);
        }
    }

    $main_pdo->commit();
    $changes[] = 'Ссылки обновлены: ' . count($links);
} catch (Exception $e) {
    $main_pdo->rollBack();
    echo json_encode(['success' => false, 'error' => 'Ошибка сохранения ссылок: ' . $e->getMessage()]);
    exit;
}

// Определяем какой путь показывать фронтенду
$display_path = empty($path) ? $user['unique_path'] : $path;

echo json_encode([
    'success' => true,
    'message' => 'Профиль обновлен',
    'changes' => $changes,
    'user_id' => $user['id'],
    'final_path' => $display_path
]);