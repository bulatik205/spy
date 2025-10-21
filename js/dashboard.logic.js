// Уберите объявление linkCounter из этого файла, оставьте только использование
// Вместо: let linkCounter = 0;

// Добавьте проверку, если переменная не инициализирована
if (typeof linkCounter === 'undefined') {
    window.linkCounter = 0;
}

document.addEventListener('DOMContentLoaded', function() {
    console.log('Документ загружен, инициализация...');
    console.log('Текущее значение linkCounter:', linkCounter);
    
    const photoArea = document.querySelector('.show--body--photo__img');
    const imageInput = document.getElementById('imageInput');
    
    if (photoArea && imageInput) {
        photoArea.addEventListener('click', function(e) {
            console.log('Клик по фото области!');
            e.preventDefault();
            e.stopPropagation();
            imageInput.click();
        });
        
        imageInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                console.log('Файл выбран:', file.name);
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('previewImage').src = e.target.result;
                    document.querySelector('.show--background__sp').src = e.target.result;
                };
                reader.readAsDataURL(file);
                
                uploadImage(file);
            }
        });
        
        console.log('Обработчики установлены успешно');
    } else {
        console.error('Не найдены необходимые элементы');
    }
});

// Объявите функции как глобальные, чтобы они были доступны в onclick
window.addLink = function() {
    const socialSelect = document.getElementById('socialSelect');
    const selectedValue = socialSelect.value;
    const selectedText = socialSelect.options[socialSelect.selectedIndex].text;

    const linkContainer = document.createElement('div');
    linkContainer.className = 'link--container';
    linkContainer.dataset.index = linkCounter;

    linkContainer.innerHTML = `
        <label>Название ссылки в ${selectedText}</label>
        <input type="text" 
               name="links[${linkCounter}][name]" 
               placeholder="${selectedText}">
        <label>Ссылка</label>
        <input type="text" 
               name="links[${linkCounter}][url]">
        <input type="hidden" 
               name="links[${linkCounter}][type]" 
               value="${selectedValue}">
        <input type="hidden" 
               name="links[${linkCounter}][id]" 
               value="new">
        <button type="button" onclick="deleteLink(this)">Удалить ссылку</button>
    `;

    document.getElementById('linksContainer').appendChild(linkContainer);
    linkCounter++;
}

window.deleteLink = function(button) {
    const container = button.closest('.link--container');
    container.remove();
    reindexLinks();
}

function reindexLinks() {
    const containers = document.querySelectorAll('.link--container');
    linkCounter = 0;

    containers.forEach((container, index) => {
        container.dataset.index = index;

        const nameInput = container.querySelector('input[name^="links"][name$="[name]"]');
        const urlInput = container.querySelector('input[name^="links"][name$="[url]"]');
        const typeInput = container.querySelector('input[name^="links"][name$="[type]"]');
        const idInput = container.querySelector('input[name^="links"][name$="[id]"]');

        if (nameInput) nameInput.name = `links[${index}][name]`;
        if (urlInput) urlInput.name = `links[${index}][url]`;
        if (typeInput) typeInput.name = `links[${index}][type]`;
        if (idInput) idInput.name = `links[${index}][id]`;

        linkCounter++;
    });

    linkCounter = containers.length;
}

// Обновленная функция uploadImage
function uploadImage(file) {
    const formData = new FormData();
    formData.append('image', file);
    
    fetch('../handlers/upload.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            console.log('Фото загружено! Путь:', data.filePath);
            saveImagePathToForm(data.filePath);
            showNotification('✅ Фото успешно загружено!', 'success');
        } else {
            showNotification(`❌ ${data.error}`, 'error');
            console.error('Ошибка загрузки:', data.error);
        }
    })
    .catch(error => {
        showNotification('❌ Ошибка сети при загрузке фото', 'error');
        console.error('Ошибка сети:', error);
    });
}

function saveImagePathToForm(filePath) {
    let hiddenField = document.getElementById('imagePathField');
    if (!hiddenField) {
        hiddenField = document.createElement('input');
        hiddenField.type = 'hidden';
        hiddenField.name = 'image_path';
        hiddenField.id = 'imagePathField';
        document.querySelector('.show--body').appendChild(hiddenField);
    }
    hiddenField.value = filePath;
    console.log('Путь к изображению сохранен:', filePath);
}

document.getElementById('title').addEventListener('input', function (e) {
    console.log('Имя изменено:', e.target.value);
});

// Функция для показа уведомлений
function showNotification(message, type = 'success') {
    // Удаляем предыдущие уведомления
    const existingNotification = document.querySelector('.notification');
    if (existingNotification) {
        existingNotification.remove();
    }
    
    // Создаем новое уведомление
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.textContent = message;
    
    // Добавляем на страницу
    document.body.appendChild(notification);
    
    // Автоматически удаляем через 3 секунды
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 3000);
}

window.saveProfile = function() {
    const userName = document.getElementById('title').value;
    const pathInput = document.getElementById('path');
    const path = pathInput.value.trim();
    const imagePathField = document.getElementById('imagePathField');
    const imagePath = imagePathField ? imagePathField.value : null;
    
    const links = [];
    document.querySelectorAll('.link--container').forEach(container => {
        const nameInput = container.querySelector('input[name^="links"][name$="[name]"]');
        const urlInput = container.querySelector('input[name^="links"][name$="[url]"]');
        const typeInput = container.querySelector('input[name^="links"][name$="[type]"]');
        const idInput = container.querySelector('input[name^="links"][name$="[id]"]');
        
        if (nameInput && urlInput && typeInput && idInput) {
            links.push({
                id: idInput.value,
                name: nameInput.value,
                url: urlInput.value,
                type: typeInput.value
            });
        }
    });
    
    const formData = {
        path: path, 
        user_name: userName,
        image_path: imagePath,
        links: links
    };
    
    console.log('Данные для сохранения:', formData);
    
    fetch('../handlers/edit.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(formData)
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.text().then(text => {
            try {
                return JSON.parse(text);
            } catch (e) {
                throw new Error('Invalid JSON response: ' + text.substring(0, 100));
            }
        });
    })
    .then(data => {
        console.log('Parsed data:', data);
        if (data.success) {
            // Обновляем поле пути из ответа сервера
            document.getElementById('path').value = data.final_path;
            
            // Обновляем ссылку в кликабельном инпуте
            const linkPathInput = document.getElementById('linkPath');
            linkPathInput.value = `polygon.bulatik.website/${data.final_path}`;
            
            // Если есть блок с текущей ссылкой - обновляем его тоже
            const currentLinkElement = document.querySelector('small');
            if (currentLinkElement) {
                currentLinkElement.textContent = `Текущая ссылка: polygon.bulatik.website/${data.final_path}`;
            }
            
            showNotification('✅ Профиль успешно сохранен!', 'success');
        } else {
            showNotification(`❌ ${data.error}`, 'error');
        }
    })
    .catch(error => {
        showNotification('❌ Ошибка сети при сохранении профиля', 'error');
        console.error('Ошибка:', error);
    });
}

window.copyLink = function() {
    const linkInput = document.getElementById('linkPath');
    
    // Выделяем текст в инпуте
    linkInput.select();
    linkInput.setSelectionRange(0, 99999); // Для мобильных устройств
    
    try {
        // Пытаемся использовать современный Clipboard API
        navigator.clipboard.writeText(linkInput.value).then(function() {
            showNotification('✅ Ссылка скопирована в буфер обмена!', 'success');
            
            // Визуальная обратная связь на кнопке
            const copyButton = document.querySelector('.copy-button');
            const originalText = copyButton.textContent;
            copyButton.textContent = 'Скопировано!';
            copyButton.style.background = '#28a745';
            
            setTimeout(() => {
                copyButton.textContent = originalText;
                copyButton.style.background = '';
            }, 2000);
            
        }).catch(function(err) {
            // Fallback для старых браузеров
            fallbackCopyText(linkInput);
        });
    } catch (err) {
        // Fallback если Clipboard API не поддерживается
        fallbackCopyText(linkInput);
    }
}

// Fallback метод для старых браузеров
function fallbackCopyText(inputElement) {
    try {
        const successful = document.execCommand('copy');
        if (successful) {
            showNotification('✅ Ссылка скопирована в буфер обмена!', 'success');
        } else {
            showNotification('❌ Не удалось скопировать ссылку', 'error');
        }
    } catch (err) {
        showNotification('❌ Ошибка копирования: ' + err, 'error');
    }
}

// Дополнительно: копирование по клику на само поле ввода
document.getElementById('linkPath').addEventListener('click', function() {
    this.select();
});