<?php
require_once "../api/config.php";
header('Content-Type: application/json');

session_start();

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['success' => false, 'error' => 'Invalid JSON']);
    exit;
}

$telegram_id = $data['telegram_id'] ?? '';
$code = $data['code'] ?? '';

// Проверяем сессию
if (!isset($_SESSION['verification_code']) || !isset($_SESSION['verification_telegram_id'])) {
    echo json_encode(['success' => false, 'error' => 'Сессия устарела. Запросите код снова.']);
    exit;
}

// Проверяем срок действия
if (time() > $_SESSION['code_expires']) {
    unset($_SESSION['verification_code'], $_SESSION['verification_telegram_id'], $_SESSION['verification_username']);
    echo json_encode(['success' => false, 'error' => 'Код устарел. Запросите новый.']);
    exit;
}

// Проверяем совпадение
if ($_SESSION['verification_telegram_id'] !== $telegram_id || $_SESSION['verification_code'] !== $code) {
    echo json_encode(['success' => false, 'error' => 'Неверный код']);
    exit;
}

try {
    $username = $_SESSION['verification_username'];
    
    $stmt = $main_pdo->prepare("SELECT id FROM users WHERE telegram_id = ?");
    $stmt->execute([$telegram_id]);
    $existing_user = $stmt->fetch();

    if ($existing_user) {
        // Обновляем существующего пользователя
        $stmt = $main_pdo->prepare("UPDATE users SET spy_auth = ? WHERE telegram_id = ?");
        $spy_auth = bin2hex(random_bytes(16));
        $_SESSION['spy_auth'] = $spy_auth;
        $stmt->execute([$spy_auth, $telegram_id]);
        $user_id = $existing_user['id'];
    } else {
        // Генерируем уникальный путь
        $max_attempts = 10; // Максимальное количество попыток
        $unique_path = '';
        $is_unique = false;
        
        for ($i = 0; $i < $max_attempts; $i++) {
            $unique_path = bin2hex(random_bytes(4)); // 8 символов
            
            // Проверяем уникальность
            $stmt = $main_pdo->prepare("SELECT id FROM users WHERE unique_path = ?");
            $stmt->execute([$unique_path]);
            $existing_path = $stmt->fetch();
            
            if (!$existing_path) {
                $is_unique = true;
                break;
            }
        }
        
        // Если не удалось сгенерировать уникальный путь, используем fallback
        if (!$is_unique) {
            $unique_path = 'user' . time() . rand(1000, 9999);
        }
        
        // Вставляем нового пользователя
        $stmt = $main_pdo->prepare("INSERT INTO users (username, telegram_id, spy_auth, unique_path, path) VALUES (?, ?, ?, ?, ?)");
        $spy_auth = bin2hex(random_bytes(16));
        $_SESSION['spy_auth'] = $spy_auth;
        $stmt->execute([$username, $telegram_id, $spy_auth, $unique_path, $unique_path]);
        $user_id = $main_pdo->lastInsertId();
    }

    // Очищаем verification данные
    unset($_SESSION['verification_code'], $_SESSION['verification_telegram_id'], $_SESSION['verification_username'], $_SESSION['code_expires']);

    echo json_encode([
        'success' => true,
        'user_id' => $user_id,
        'message' => 'Авторизация успешна'
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Ошибка базы данных: ' . $e->getMessage()
    ]);
}
?>