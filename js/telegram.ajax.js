function sendTelegramMessage(messageText) {
    // Получаем telegram_id из URL
    const urlParams = new URLSearchParams(window.location.search);
    const telegramId = urlParams.get('telegram_id');
    
    if (!telegramId) {
        showNotification('❌ Telegram ID не найден в URL', 'error');
        return;
    }
    
    if (!messageText || messageText.trim() === '') {
        showNotification('❌ Введите текст сообщения', 'error');
        return;
    }
    
    const payload = {
        telegram_id: telegramId,
        message: messageText.trim()
    };
    
    // Показываем индикатор загрузки
    showNotification('📤 Отправляем сообщение...', 'success');
    
    fetch('../handlers/send_telegram.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('✅ Сообщение отправлено!', 'success');
            document.getElementById('messageInput').value = '';
        } else {
            showNotification(`❌ Ошибка: ${data.error}`, 'error');
        }
    })
    .catch(error => {
        showNotification('❌ Ошибка сети при отправке', 'error');
        console.error('Ошибка сети:', error);
    });
}
