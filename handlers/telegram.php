<?php
require_once "../api/config.php";
header('Content-Type: application/json');

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['success' => false, 'error' => 'Invalid JSON']);
    exit;
}

$telegram_id = $data['telegram_id'] ?? '';
$username = $data['username'] ?? '';

if (empty($telegram_id) || empty($username)) {
    echo json_encode(['success' => false, 'error' => 'Все поля обязательны']);
    exit;
}

// Генерируем 6-значный код
$verification_code = sprintf("%06d", mt_rand(1, 999999));

// Сохраняем код в сессию
session_start();
$_SESSION['verification_code'] = $verification_code;
$_SESSION['verification_telegram_id'] = $telegram_id;
$_SESSION['verification_username'] = $username;
$_SESSION['code_expires'] = time() + 300; // 5 минут

// Отправляем код через Telegram бота
$bot_token = ""; // ЗАМЕНИ НА РЕАЛЬНЫЙ ТОКЕН!
$api_url = "https://api.telegram.org/bot{$bot_token}/sendMessage";

$message = "🔐 *Код подтверждения*\n\n";
$message .= "Для завершения регистрации на Ref введите код:\n";
$message .= "```\n{$verification_code}\n```\n";
$message .= "_Код действителен 5 минут_";

$post_data = [
    'chat_id' => $telegram_id,
    'text' => $message,
    'parse_mode' => 'Markdown'
];

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $api_url,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $post_data,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_SSL_VERIFYPEER => false // На время отладки
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_error($ch);
curl_close($ch);

// ДЕТАЛЬНАЯ ДИАГНОСТИКА
error_log("Telegram API Response: " . $response);
error_log("HTTP Code: " . $http_code);
error_log("cURL Error: " . $curl_error);

$telegram_response = json_decode($response, true);

if ($http_code === 200 && $telegram_response['ok']) {
    echo json_encode([
        'success' => true,
        'message' => 'Код отправлен'
    ]);
} else {
    // Детальный анализ ошибки
    $error_message = 'Ошибка отправки кода';
    
    if ($curl_error) {
        $error_message = "cURL Error: " . $curl_error;
    } elseif (isset($telegram_response['description'])) {
        $error_message = "Telegram API: " . $telegram_response['description'];
        
        // Конкретные ошибки Telegram
        if (strpos($telegram_response['description'], 'chat not found') !== false) {
            $error_message = 'Пользователь не найден. Убедитесь, что бот запущен и вы писали ему.';
        } elseif (strpos($telegram_response['description'], 'bot was blocked') !== false) {
            $error_message = 'Бот заблокирован. Разблокируйте бота в Telegram.';
        }
    } elseif ($http_code !== 200) {
        $error_message = "HTTP Error: " . $http_code;
    }
    
    echo json_encode([
        'success' => false,
        'error' => $error_message,
        'debug' => [ // Только для отладки - удали в продакшене
            'http_code' => $http_code,
            'telegram_response' => $telegram_response,
            'curl_error' => $curl_error
        ]
    ]);
}
?>