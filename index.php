<?php
session_start();
require("api/config.php");

// Получаем путь из URL
$request_uri = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
$path = trim($request_uri, '/');

// Если путь пустой - показываем профиль пользователя "index"
if (empty($path)) {
    $path = 'index';
}

// Ищем пользователя по path или unique_path
$stmt = $main_pdo->prepare("SELECT * FROM users WHERE path = ? OR unique_path = ?");
$stmt->execute([$path, $path]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Если пользователь не найден - проверяем существование папки
if (!$user) {
    // Проверяем существование физической папки
    if (is_dir($path)) {
        // Если папка существует - отдаем её содержимое
        if (file_exists($path . '/index.html') || file_exists($path . '/index.php')) {
            if (file_exists($path . '/index.html')) {
                include($path . '/index.html');
            } else {
                include($path . '/index.php');
            }
            exit;
        } else {
            header("HTTP/1.0 403 Forbidden");
            echo "Доступ запрещен";
            exit;
        }
    } else {
        // Ни пользователя, ни папки - показываем профиль текущего пользователя из сессии
        showCurrentUserProfile();
        exit;
    }
}

// Получаем ссылки пользователя
$stmt = $main_pdo->prepare("SELECT * FROM links WHERE user_id = ?");
$stmt->execute([$user['id']]);
$links = $stmt->fetchAll(PDO::FETCH_ASSOC);

showUserProfile($user, $links);
exit;

// Функция для показа профиля пользователя
function showUserProfile($user, $links) {
    // Функция для получения иконки по типу
    function getSocialIcon($type) {
        $icons = [
            'telegram' => 'css/images/telegram-icon.png',
            'vk' => 'css/images/vk-icon.png',
            'blink' => 'css/images/blink-icon.png',
            'tiktok' => 'css/images/tiktok-icon.png',
            'other' => 'css/images/link-icon.png'
        ];
        return $icons[$type] ?? 'css/images/link-icon.png';
    }

    // Функция для получения названия соцсети
    function getSocialName($type) {
        $names = [
            'telegram' => 'Telegram',
            'vk' => 'ВКонтакте',
            'blink' => 'Блинк',
            'tiktok' => 'TikTok',
            'other' => 'Ссылка'
        ];
        return $names[$type] ?? 'Ссылка';
    }
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo htmlspecialchars($user['username'] ?? 'Spy'); ?></title>
        <link rel="stylesheet" href="css/index/index.css">
    </head>
    <body>
        <div class="show">
            <div class="show--background">
                <div class="show--background__pc"></div>
                <img class="show--background__sp" src="<?php echo htmlspecialchars($user['avatar'] ?? 'css/images/base.png'); ?>" alt="image">
                <div class="show--background__black"></div>
            </div>

            <div class="show--body">
                <div class="show--body--header">
                    <div class="show--body--header--body">
                        <h3>Профиль: </h3>
                        <h1><?php echo htmlspecialchars($user['username'] ?? 'Пользователь'); ?></h1>
                    </div>
                </div>

                <div class="show--body--info">
                    <div class="show--body--info--header">
                        <div class="show--body--info--header--photo">
                            <img src="<?php echo htmlspecialchars($user['avatar'] ?? 'css/images/base.png'); ?>" alt="<?php echo htmlspecialchars($user['username'] ?? 'Пользователь'); ?>">
                        </div>

                        <div class="show--body--info--header--name">
                            <h1><?php echo htmlspecialchars($user['username'] ?? 'Пользователь'); ?></h1>
                        </div>
                    </div>

                    <div class="show--body--info--social">
                        <div class="social-menu">
                            <?php if (!empty($links)): ?>
                                <?php foreach ($links as $link): ?>
                                    <a href="<?php echo htmlspecialchars($link['url']); ?>" class="social-item" target="_blank">
                                        <div class="social-icon">
                                            <img src="<?php echo htmlspecialchars($link['icon_href'] ?? getSocialIcon($link['type'])); ?>" alt="<?php echo htmlspecialchars(getSocialName($link['type'])); ?>">
                                        </div>
                                        <span><?php echo htmlspecialchars($link['name'] ?? getSocialName($link['type'])); ?></span>
                                    </a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p style="color: #fff;">Не густо...</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
}

// Функция для показа профиля текущего пользователя из сессии
function showCurrentUserProfile() {
    global $main_pdo;
    
    $user = null;
    $links = [];
    
    // Проверяем сессию
    if (isset($_SESSION['spy_auth'])) {
        $stmt = $main_pdo->prepare("SELECT * FROM users WHERE spy_auth = ?");
        $stmt->execute([$_SESSION['spy_auth']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            $stmt = $main_pdo->prepare("SELECT * FROM links WHERE user_id = ?");
            $stmt->execute([$user['id']]);
            $links = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
    
    // Если пользователь найден в сессии - показываем его профиль
    if ($user) {
        showUserProfile($user, $links);
    } else {
        // Иначе показываем профиль пользователя "index"
        $stmt = $main_pdo->prepare("SELECT * FROM users WHERE path = 'index' OR unique_path = 'index'");
        $stmt->execute();
        $indexUser = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($indexUser) {
            $stmt = $main_pdo->prepare("SELECT * FROM links WHERE user_id = ?");
            $stmt->execute([$indexUser['id']]);
            $indexLinks = $stmt->fetchAll(PDO::FETCH_ASSOC);
            showUserProfile($indexUser, $indexLinks);
        } else {
            // Если даже пользователя index нет - показываем базовый профиль
            showUserProfile(['username' => 'Spy', 'image_path' => 'css/images/timur.jpg'], []);
        }
    }
}
?>