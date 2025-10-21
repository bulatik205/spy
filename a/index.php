<?php
session_start();
require_once "../api/config.php";

// Проверяем, есть ли уже авторизованный пользователь
if (isset($_SESSION['spy_auth'])) {
    $stmt = $main_pdo->prepare("SELECT username FROM users WHERE spy_auth = ?");
    $stmt->execute([$_SESSION['spy_auth']]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!empty($data)) {
        header('Location: /d');
        exit;
    } else {
        unset($_SESSION['spy_auth']);
    }
}


$telegram_id = $_GET['telegram_id'] ?? '';

// Если есть telegram_id, проверяем есть ли пользователь в БД
$existing_user = null;
if (!empty($telegram_id)) {
    $stmt = $main_pdo->prepare("SELECT * FROM users WHERE telegram_id = ?");
    $stmt->execute([$telegram_id]);
    $existing_user = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Авторизация - Ref</title>
    <style>
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 16px 20px;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            z-index: 10000;
            max-width: 300px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
            animation: slideIn 0.3s ease, fadeOut 0.3s ease 2.7s;
            animation-fill-mode: forwards;
        }

        .notification.success {
            background: linear-gradient(45deg, #4CAF50, #45a049);
            border-left: 4px solid #2E7D32;
        }

        .notification.error {
            background: linear-gradient(45deg, #f44336, #d32f2f);
            border-left: 4px solid #b71c1c;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes fadeOut {
            from {
                opacity: 1;
            }

            to {
                opacity: 0;
            }
        }

        /* Основные стили */
        * {
            font-family: "Montserrat", sans-serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background-color: #000;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }

        .auth-container {
            position: relative;
            width: 100%;
            max-width: 500px;
            padding: 2rem;
        }

        .auth-card {
            background: linear-gradient(135deg,
                    rgba(255, 255, 255, 0.1),
                    rgba(255, 255, 255, 0.05));
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 24px;
            padding: 3rem 2rem;
            box-shadow:
                0 8px 32px 0 rgba(0, 0, 0, 0.5),
                0 4px 16px 0 rgba(0, 0, 0, 0.3),
                inset 0 1px 0 0 rgba(255, 255, 255, 0.1);
            text-align: center;
        }

        .auth-icon {
            font-size: 3rem;
            margin-bottom: 1.5rem;
        }

        .auth-title {
            color: #fff;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.6);
        }

        .auth-subtitle {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 2rem;
            line-height: 1.5;
        }

        .form-group {
            margin-bottom: 1.5rem;
            text-align: left;
        }

        .form-group label {
            display: block;
            color: #fff;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            font-size: 16px;
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: rgba(255, 255, 255, 0.5);
            background: rgba(255, 255, 255, 0.15);
            box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.1);
        }

        .form-group input::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .code-inputs {
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .code-inputs input {
            width: 50px;
            height: 60px;
            text-align: center;
            font-size: 1.5rem;
            font-weight: bold;
        }

        .btn {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: #fff;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 1rem;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 25px rgba(255, 255, 255, 0.1);
        }

        .error-message {
            background: rgba(244, 67, 54, 0.2);
            border: 1px solid rgba(244, 67, 54, 0.5);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
            color: #fff;
        }

        .success-message {
            background: rgba(76, 175, 80, 0.2);
            border: 1px solid rgba(76, 175, 80, 0.5);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
            color: #fff;
        }

        .hidden {
            display: none;
        }
    </style>
</head>

<body>
    <div class="auth-container">
        <div class="auth-card">
            <?php if (empty($telegram_id)): ?>
                <!-- Шаг 1: Нет Telegram ID -->
                <div class="auth-icon">🔐</div>
                <h1 class="auth-title">Требуется авторизация</h1>
                <p class="auth-subtitle">
                    Для доступа к сайту необходимо авторизоваться через Telegram бота.
                </p>
                <div class="error-message">
                    <strong>Инструкция:</strong><br>
                    1. Перейдите в <a href="https://t.me/spy_ro_bot" style="color: #fff">бота</a><br>
                    2. Нажмите "Перейти на сайт"
                </div>
                <button class="btn btn-secondary" onclick="location.reload()">
                    🔄 Проверить снова
                </button>

            <?php elseif ($existing_user): ?>
                <!-- Шаг 2А: Пользователь УЖЕ существует - только код -->
                <div class="auth-icon">👋</div>
                <h1 class="auth-title">С возвращением, <?php echo htmlspecialchars($existing_user['username']); ?>!</h1>
                <p class="auth-subtitle">
                    Мы нашли ваш аккаунт. Введите код подтверждения из Telegram.
                </p>

                <input type="hidden" id="telegram_id" value="<?php echo htmlspecialchars($telegram_id); ?>">
                <input type="hidden" id="username" value="<?php echo htmlspecialchars($existing_user['username']); ?>">

                <div class="form-group">
                    <label>Код подтверждения</label>
                    <div class="code-inputs">
                        <input type="number" maxlength="1" oninput="moveToNext(this, 1)" autofocus>
                        <input type="number" maxlength="1" oninput="moveToNext(this, 2)">
                        <input type="number" maxlength="1" oninput="moveToNext(this, 3)">
                        <input type="number" maxlength="1" oninput="moveToNext(this, 4)">
                        <input type="number" maxlength="1" oninput="moveToNext(this, 5)">
                        <input type="number" maxlength="1" oninput="moveToNext(this, 6)">
                    </div>
                </div>

                <button type="button" class="btn" onclick="sendCodeForExistingUser()">
                    📨 Получить новый код
                </button>

                <button type="button" class="btn" onclick="verifyCode()" style="margin-top: 10px;">
                    ✅ Подтвердить код
                </button>

            <?php else: ?>
                <!-- Шаг 2Б: НОВЫЙ пользователь - имя + код -->
                <div class="auth-icon">👤</div>
                <h1 class="auth-title">Завершите регистрацию</h1>
                <p class="auth-subtitle">
                    Мы нашли ваш аккаунт Telegram!<br>
                    Введите имя и получите код подтверждения.
                </p>

                <form id="authForm">
                    <input type="hidden" id="telegram_id" value="<?php echo htmlspecialchars($telegram_id); ?>">

                    <div class="form-group">
                        <label for="username">Ваше имя</label>
                        <input type="text" id="username" name="username"
                            placeholder="Как к вам обращаться?" required
                            minlength="2" maxlength="50">
                    </div>

                    <button type="button" class="btn" onclick="sendCode()">
                        📨 Получить код в Telegram
                    </button>
                </form>

                <!-- Секция ввода кода (скрыта изначально) -->
                <div id="codeSection" class="hidden">
                    <div class="form-group">
                        <label>Код подтверждения</label>
                        <div class="code-inputs">
                            <input type="text" maxlength="1" oninput="moveToNext(this, 1)">
                            <input type="text" maxlength="1" oninput="moveToNext(this, 2)">
                            <input type="text" maxlength="1" oninput="moveToNext(this, 3)">
                            <input type="text" maxlength="1" oninput="moveToNext(this, 4)">
                            <input type="text" maxlength="1" oninput="moveToNext(this, 5)">
                            <input type="text" maxlength="1" oninput="moveToNext(this, 6)">
                        </div>
                    </div>

                    <button type="button" class="btn" onclick="verifyCode()">
                        ✅ Подтвердить код
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Функции остаются почти такими же, добавляем только новую

        // Для СУЩЕСТВУЮЩЕГО пользователя - отправка кода без имени
        function sendCodeForExistingUser() {
            const telegram_id = document.getElementById('telegram_id').value;
            const username = document.getElementById('username').value;

            const btn = event.target;
            btn.disabled = true;
            btn.textContent = '📨 Отправляем...';

            fetch('../handlers/telegram.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        telegram_id: telegram_id,
                        username: username // Отправляем существующее имя
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('✅ Новый код отправлен в Telegram!', 'success');
                    } else {
                        showNotification(`❌ ${data.error}`, 'error');
                    }
                })
                .catch(error => {
                    showNotification('❌ Ошибка сети', 'error');
                    console.error('Error:', error);
                })
                .finally(() => {
                    btn.disabled = false;
                    btn.textContent = '📨 Получить новый код';
                });
        }

        // Остальные функции остаются как были
        function sendCode() {
            const username = document.getElementById('username').value;
            const telegram_id = document.getElementById('telegram_id').value;

            if (!username || username.length < 2) {
                showNotification('❌ Введите имя (минимум 2 символа)', 'error');
                return;
            }

            const btn = event.target;
            btn.disabled = true;
            btn.textContent = '📨 Отправляем...';

            fetch('../handlers/telegram.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        telegram_id: telegram_id,
                        username: username
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('✅ Код отправлен в Telegram!', 'success');
                        document.getElementById('codeSection').classList.remove('hidden');
                        document.getElementById('authForm').style.display = 'none';
                    } else {
                        showNotification(`❌ ${data.error}`, 'error');
                    }
                })
                .catch(error => {
                    showNotification('❌ Ошибка сети', 'error');
                    console.error('Error:', error);
                })
                .finally(() => {
                    btn.disabled = false;
                    btn.textContent = '📨 Получить код в Telegram';
                });
        }

        function verifyCode() {
            const codeInputs = document.querySelectorAll('.code-inputs input');
            const code = Array.from(codeInputs).map(input => input.value).join('');
            const telegram_id = document.getElementById('telegram_id').value;

            if (code.length !== 6) {
                showNotification('❌ Введите все 6 цифр кода', 'error');
                return;
            }

            const btn = event.target;
            btn.disabled = true;
            btn.textContent = '⏳ Проверяем...';

            fetch('../handlers/telegram.ver.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        telegram_id: telegram_id,
                        code: code
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('✅ Авторизация успешна!', 'success');
                        setTimeout(() => {
                            window.location.href = '/';
                        }, 1500);
                    } else {
                        showNotification(`❌ ${data.error}`, 'error');
                        codeInputs.forEach(input => input.value = '');
                        codeInputs[0].focus();
                    }
                })
                .catch(error => {
                    showNotification('❌ Ошибка сети', 'error');
                    console.error('Error:', error);
                })
                .finally(() => {
                    btn.disabled = false;
                    btn.textContent = '✅ Подтвердить код';
                });
        }

        function moveToNext(input, nextIndex) {
            if (input.value.length === 1) {
                const nextInput = input.parentElement.querySelector(`input:nth-child(${nextIndex + 1})`);
                if (nextInput) nextInput.focus();
            }
        }

        function showNotification(message, type = 'success') {
            const existingNotification = document.querySelector('.notification');
            if (existingNotification) {
                existingNotification.remove();
            }

            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.textContent = message;

            document.body.appendChild(notification);

            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 3000);
        }
    </script>
</body>

</html>