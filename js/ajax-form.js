/**
 * AJAX-обработчик формы для задания 8
 * С сохранением логина и пароля на странице
 */

(function() {
    'use strict';
    
    document.cookie = "js_enabled=1; path=/; max-age=86400";
    
    const form = document.getElementById('support-form');
    
    if (!form) {
        console.error('❌ Форма с id="support-form" не найдена!');
        return;
    }
    
    console.log('✅ AJAX обработчик инициализирован');
    
    // Создаем контейнер для сообщений
    let messageDiv = document.getElementById('form-message');
    if (!messageDiv) {
        messageDiv = document.createElement('div');
        messageDiv.id = 'form-message';
        form.appendChild(messageDiv);
    }
    
    // Создаем контейнер для постоянного отображения логина/пароля
    let credentialsDiv = document.getElementById('saved-credentials');
    if (!credentialsDiv) {
        credentialsDiv = document.createElement('div');
        credentialsDiv.id = 'saved-credentials';
        credentialsDiv.style.marginTop = '20px';
        credentialsDiv.style.padding = '15px';
        credentialsDiv.style.borderRadius = '10px';
        credentialsDiv.style.background = '#e8f4fd';
        credentialsDiv.style.borderLeft = '4px solid #2196F3';
        credentialsDiv.style.display = 'none';
        form.parentNode.insertBefore(credentialsDiv, form.nextSibling);
    }
    
    // Проверяем, есть ли сохраненные данные в sessionStorage
    const savedLogin = sessionStorage.getItem('user_login');
    const savedPassword = sessionStorage.getItem('user_password');
    
    if (savedLogin && savedPassword) {
        credentialsDiv.style.display = 'block';
        credentialsDiv.innerHTML = `
            <strong style="font-size: 16px;">🔐 Вы уже авторизованы!</strong><br><br>
            <span style="font-size: 18px; font-family: monospace;">Логин: <strong>${savedLogin}</strong></span><br>
            <span style="font-size: 18px; font-family: monospace;">Пароль: <strong>${savedPassword}</strong></span><br><br>
            <a href="profile.php" style="display: inline-block; padding: 8px 16px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;">👉 Перейти в личный кабинет</a>
            <button id="clear-credentials" style="margin-left: 10px; padding: 8px 16px; background: #dc3545; color: white; border: none; border-radius: 5px; cursor: pointer;">🗑️ Очистить</button>
        `;
        
        document.getElementById('clear-credentials')?.addEventListener('click', () => {
            sessionStorage.removeItem('user_login');
            sessionStorage.removeItem('user_password');
            credentialsDiv.style.display = 'none';
            credentialsDiv.innerHTML = '';
        });
    }
    
    function showMessage(msg, type, isPermanent = false) {
        const bgColor = type === 'success' ? '#d4edda' : '#f8d7da';
        const textColor = type === 'success' ? '#155724' : '#721c24';
        const borderColor = type === 'success' ? '#28a745' : '#dc3545';
        
        messageDiv.innerHTML = `<div style="padding: 15px; border-radius: 8px; margin-top: 15px; background: ${bgColor}; color: ${textColor}; border-left: 4px solid ${borderColor}; font-size: 14px;">${msg}</div>`;
        
        if (!isPermanent) {
            setTimeout(() => {
                if (messageDiv.innerHTML.includes(msg)) {
                    messageDiv.innerHTML = '';
                }
            }, 10000);
        }
    }
    
    // Обработка отправки формы
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Собираем данные
        const formData = {
            name: document.getElementById('name')?.value.trim() || '',
            company: document.getElementById('company')?.value.trim() || '',
            email: document.getElementById('email')?.value.trim() || '',
            phone: document.getElementById('phone')?.value.trim() || '',
            tariff: document.getElementById('tariff')?.value || '',
            message: document.getElementById('message')?.value.trim() || ''
        };
        
        // Валидация
        const errors = [];
        if (!formData.name) {
            errors.push('Введите ваше имя');
        } else if (formData.name.length < 2) {
            errors.push('Имя должно быть не менее 2 символов');
        }
        
        if (!formData.phone) {
            errors.push('Введите номер телефона');
        } else if (formData.phone.replace(/\D/g, '').length < 10) {
            errors.push('Введите корректный номер телефона (минимум 10 цифр)');
        }
        
        if (!formData.email) {
            errors.push('Введите email');
        } else if (!/^[^\s@]+@([^\s@.,]+\.)+[^\s@.,]{2,}$/.test(formData.email)) {
            errors.push('Введите корректный email');
        }
        
        if (errors.length > 0) {
            showMessage('❌ ' + errors.join('<br>'), 'error');
            return;
        }
        
        // Блокируем кнопку
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Отправка...';
        
        try {
            const response = await fetch('api.php?action=submit', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(formData)
            });
            
            const result = await response.json();
            
            if (result.success) {
                // Сохраняем логин и пароль в sessionStorage
                if (result.login && result.password) {
                    sessionStorage.setItem('user_login', result.login);
                    sessionStorage.setItem('user_password', result.password);
                    
                    credentialsDiv.style.display = 'block';
                    credentialsDiv.innerHTML = `
                        <strong style="font-size: 16px;">✅ Заявка успешно отправлена!</strong><br><br>
                        <strong style="font-size: 16px;">🔐 Ваши данные для входа:</strong><br><br>
                        <span style="font-size: 20px; font-family: monospace;">Логин: <strong>${result.login}</strong></span><br>
                        <span style="font-size: 20px; font-family: monospace;">Пароль: <strong>${result.password}</strong></span><br><br>
                        <span style="color: #e67e22;">⚠️ Сохраните их! Они будут видны до закрытия страницы.</span><br><br>
                        <a href="profile.php" style="display: inline-block; padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; margin-right: 10px;">👉 Перейти в личный кабинет</a>
                        <button id="clear-credentials" style="padding: 10px 20px; background: #dc3545; color: white; border: none; border-radius: 5px; cursor: pointer;">🗑️ Скрыть</button>
                    `;
                    
                    document.getElementById('clear-credentials')?.addEventListener('click', () => {
                        sessionStorage.removeItem('user_login');
                        sessionStorage.removeItem('user_password');
                        credentialsDiv.style.display = 'none';
                        credentialsDiv.innerHTML = '';
                    });
                }
                
                showMessage('✅ ' + (result.message || 'Заявка отправлена!'), 'success', false);
                form.reset();
            } else {
                let errorMsg = '❌ ';
                if (result.errors) {
                    for (let field in result.errors) {
                        errorMsg += `<br>• ${result.errors[field]}`;
                    }
                } else if (result.error) {
                    errorMsg += result.error;
                } else {
                    errorMsg += 'Неизвестная ошибка';
                }
                showMessage(errorMsg, 'error');
            }
        } catch(error) {
            console.error('Ошибка:', error);
            showMessage('❌ Ошибка соединения с сервером', 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    });
    
    console.log('✅ Обработчик добавлен');
})();