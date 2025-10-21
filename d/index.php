<?php
session_start();
require("../api/config.php");

// Проверяем наличие spy_auth в сессии
if (!isset($_SESSION['spy_auth'])) {
    error_log("No spy_auth in session - redirecting to login");
    header("Location: https://polygon.bulatik.website/a");
    exit;
}

// Проверяем валидность spy_auth в базе данных
$stmt = $main_pdo->prepare("SELECT id FROM users WHERE spy_auth = ?");
$stmt->execute([$_SESSION['spy_auth']]);
$user = $stmt->fetch();

if (!$user) {
    error_log("Invalid spy_auth in session - redirecting to login");
    // Очищаем невалидную сессию
    unset($_SESSION['spy_auth']);
    header("Location: https://polygon.bulatik.website/a");
    exit;
}

$stmt = $main_pdo->prepare("SELECT * FROM users WHERE spy_auth = ?");
$stmt->execute([$_SESSION['spy_auth']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $main_pdo->prepare("SELECT * FROM links WHERE user_id = ?");
$stmt->execute([$user['id']]);
$links = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Функция для получения читаемого названия соцсети
function getSocialName($type)
{
    $names = [
        'telegram' => 'Телеграм',
        'vk' => 'ВКонтакте',
        'blink' => 'Блинк',
        'tiktok' => 'Тик Ток',
        'other' => 'Другая'
    ];
    return $names[$type] ?? 'Соцсеть';
}

// Установите начальное значение счетчика для JavaScript
$initialLinkCount = !empty($links) ? count($links) : 0;

if (empty($user)) {
    error_log("User not found - redirecting to login");
    header("Location: https://polygon.bulatik.website/a");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spy</title>
    <link rel="stylesheet" href="../css/d/index.css">
</head>

<body>
    <div class="show">
        <div class="show--background">
            <div class="show--background__pc"></div>
            <img class="show--background__sp" src="<?php echo (htmlspecialchars($user['avatar'])) ?>" alt="image">
            <div class="show--background__black"></div>
        </div>

        <div class="show--body">
            <div class="show--body--photo">
                <input type="file" id="imageInput" accept="image/*" class="hidden-input">
                <img class="show--body--photo__img" id="previewImage" src="<?php echo (htmlspecialchars($user['avatar'])) ?>" alt="image">
                <label for="imageInput" class="upload-label">Нажмите, чтобы изменить</label>
            </div>

            <div class="show--body--info">
                <div class="show--body--info--title">
                    <label for="title">Имя</label>
                    <input type="text" maxlength="16" minlength="2" id="title" name="title"
                        placeholder="Введите ваше имя" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>">
                </div>

                <div class="show--body--info--title">
                    <label for="path">Путь на профиль</label>
                    <input type="text" maxlength="16" minlength="2" id="path" name="path"
                        placeholder="polygon.bulatik.website/<?php echo htmlspecialchars($user['path'] ?: $user['unique_path']); ?>" 
                        value="<?php echo htmlspecialchars($user['path'] ?: $user['unique_path']); ?>">
                    </div>

                    <div class="show--body--info--title" onclick="copyLink()">
                        <label for="linkPath">Ссылка на профиль</label>
                        <div class="copy-link-container">
                            <input type="text" 
                                   id="linkPath" 
                                   name="linkPath" 
                                   value="polygon.bulatik.website/<?php echo htmlspecialchars($user['path'] ?: $user['unique_path']); ?>"
                                   readonly
                                   class="copy-input">
                        </div>
                    </div>

                <div class="show--body--info--links link">
                    <div class="link--add">
                        <label for="social--select">Добавить поле ввода</label>
                        <select name="social--select" id="socialSelect" required>
                            <option value="telegram">Телеграм</option>
                            <option value="vk">ВКонтакте</option>
                            <option value="blink">Блинк</option>
                            <option value="tiktok">Тик Ток</option>
                            <option value="other">Другая</option>
                        </select>
                        <button type="button" onclick="addLink()">Добавить поле</button>
                    </div>

                    <div class="link--all" id="linksContainer">
                        <!-- Существующие ссылки будут добавляться сюда -->
                        <?php if (!empty($links)): ?>
                            <?php foreach ($links as $index => $link): ?>
                                <div class="link--container" data-index="<?php echo $index; ?>">
                                    <label>Название ссылки в <?php echo htmlspecialchars(getSocialName($link['type'])); ?></label>
                                    <input type="text"
                                        name="links[<?php echo $index; ?>][name]"
                                        placeholder="<?php echo htmlspecialchars(getSocialName($link['type'])); ?>"
                                        value="<?php echo htmlspecialchars($link['name']); ?>">
                                    <label>Ссылка</label>
                                    <input type="text"
                                        name="links[<?php echo $index; ?>][url]"
                                        value="<?php echo htmlspecialchars($link['url']); ?>">
                                    <input type="hidden"
                                        name="links[<?php echo $index; ?>][type]"
                                        value="<?php echo htmlspecialchars($link['type']); ?>">
                                    <input type="hidden"
                                        name="links[<?php echo $index; ?>][id]"
                                        value="<?php echo htmlspecialchars($link['id']); ?>">
                                    <button type="button" onclick="deleteLink(this)">Удалить ссылку</button>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <button type="button" onclick="saveProfile()" class="save-button">Сохранить профиль</button>
            <button type="button" onclick="window.location = `/`" class="save-button">Как выглядит мой профиль?</button>
        </div>
    </div>
    <script>
        // Инициализируем счетчик на основе существующих ссылок
        let linkCounter = <?php echo $initialLinkCount; ?>;
    </script>
    <script src="../js/dashboard.logic.js"></script>
</body>

</html>