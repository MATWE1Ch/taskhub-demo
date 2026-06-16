// profile.js - Только визуальные функции, формы отправляются нормально
document.addEventListener('DOMContentLoaded', function() {
    console.log('Profile JS loaded');
    
    // Инициализация
    initPasswordToggles();
    initAvatarUpload();
    initCharacterCounter();
    
    // Функция переключения видимости пароля
    function initPasswordToggles() {
        const toggleButtons = document.querySelectorAll('.toggle-password');
        
        toggleButtons.forEach(button => {
            button.addEventListener('click', function() {
                const input = this.parentElement.querySelector('input');
                const icon = this.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('bx-hide');
                    icon.classList.add('bx-show');
                } else {
                    input.type = 'password';
                    icon.classList.remove('bx-show');
                    icon.classList.add('bx-hide');
                }
            });
        });
    }
    
    // Функция загрузки аватара (реальная загрузка на сервер)
    function initAvatarUpload() {
        const avatarUploadBtn = document.getElementById('avatarUploadBtn');
        const avatarInput = document.getElementById('avatarInput');
        const avatarImage = document.getElementById('avatarImage');
        const uploadProgress = document.getElementById('uploadProgress');
        const progressBar = document.getElementById('progressBar');
        const progressText = document.getElementById('progressText');
        
        if (avatarUploadBtn && avatarInput) {
            avatarUploadBtn.addEventListener('click', function() {
                avatarInput.click();
            });
            
            avatarInput.addEventListener('change', async function(e) {
                const file = e.target.files[0];
                if (!file) return;
                
                // Валидация
                if (!file.type.startsWith('image/')) {
                    if (typeof notifications !== 'undefined') {
                        notifications.error('Пожалуйста, выберите изображение');
                    } else {
                    alert('Пожалуйста, выберите изображение');
                    }
                    return;
                }
                
                if (file.size > 5 * 1024 * 1024) {
                    if (typeof notifications !== 'undefined') {
                        notifications.error('Размер файла не должен превышать 5MB');
                    } else {
                    alert('Размер файла не должен превышать 5MB');
                    }
                    return;
                }
                
                // Показываем прогресс
                if (uploadProgress) {
                    uploadProgress.style.display = 'block';
                }
                
                // Создаем FormData
                const formData = new FormData();
                formData.append('avatar', file);
                
                try {
                    // Используем XMLHttpRequest для отслеживания прогресса
                    const xhr = new XMLHttpRequest();
                    
                    // Обработчик прогресса
                    xhr.upload.addEventListener('progress', (e) => {
                        if (e.lengthComputable) {
                            const percent = Math.round((e.loaded / e.total) * 100);
                            if (progressBar) progressBar.style.width = percent + '%';
                            if (progressText) progressText.textContent = percent + '%';
                        }
                    });
                    
                    // Обработчик завершения
                    xhr.addEventListener('load', () => {
                        if (xhr.status >= 200 && xhr.status < 300) {
                            try {
                                const result = JSON.parse(xhr.responseText);
                                if (result.success && result.avatar_url) {
                                    // Обновляем изображение
                    if (avatarImage) {
                                        avatarImage.src = result.avatar_url + '?t=' + new Date().getTime();
                                    }
                                    
                                    if (typeof notifications !== 'undefined') {
                                        notifications.success('Аватар успешно обновлен!');
                                    }
                                } else {
                                    throw new Error(result.message || 'Ошибка загрузки');
                                }
                            } catch (error) {
                                if (typeof notifications !== 'undefined') {
                                    notifications.error(error.message);
                                } else {
                                    alert('Ошибка: ' + error.message);
                                }
                            }
                        } else {
                            if (typeof notifications !== 'undefined') {
                                notifications.error('Ошибка загрузки аватара');
                            }
                        }
                        
                        // Скрываем прогресс
                        if (uploadProgress) {
                            setTimeout(() => {
                                uploadProgress.style.display = 'none';
                                if (progressBar) progressBar.style.width = '0%';
                                if (progressText) progressText.textContent = '0%';
                            }, 1000);
                        }
                    });
                    
                    // Обработчик ошибки
                    xhr.addEventListener('error', () => {
                        if (typeof notifications !== 'undefined') {
                            notifications.error('Ошибка сети при загрузке аватара');
                        }
                        if (uploadProgress) uploadProgress.style.display = 'none';
                    });
                    
                    // Добавляем CSRF токен
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    if (csrfToken) {
                        formData.append('csrf_token', csrfToken);
                    }
                    
                    // Отправляем запрос
                    xhr.open('POST', 'api_upload_avatar.php');
                    xhr.send(formData);
                    
                } catch (error) {
                    console.error('Avatar upload error:', error);
                    if (typeof notifications !== 'undefined') {
                        notifications.error('Ошибка при загрузке аватара');
                    }
                    if (uploadProgress) uploadProgress.style.display = 'none';
                }
            });
        }
    }
    
    // Счетчик символов для поля "О себе"
    function initCharacterCounter() {
        const bioTextarea = document.getElementById('bio');
        if (!bioTextarea) return;
        
        const counter = document.createElement('div');
        counter.className = 'char-counter';
        counter.style.fontSize = '0.8rem';
        counter.style.color = '#6B7280';
        counter.style.textAlign = 'right';
        counter.style.marginTop = '0.25rem';
        
        bioTextarea.parentNode.appendChild(counter);
        
        function updateCounter() {
            counter.textContent = `${bioTextarea.value.length}/500 символов`;
        }
        
        bioTextarea.addEventListener('input', updateCounter);
        updateCounter();
    }
    
    // Визуальная валидация формы
    function initFormValidation() {
        const profileForm = document.getElementById('profileForm');
        const passwordForm = document.getElementById('passwordForm');
        
        if (profileForm) {
            profileForm.addEventListener('submit', function() {
                validateProfileForm();
            });
        }
        
        if (passwordForm) {
            passwordForm.addEventListener('submit', function() {
                validatePasswordForm();
            });
        }
    }
    
    // Валидация формы профиля
    function validateProfileForm() {
        const firstName = document.getElementById('firstName');
        const lastName = document.getElementById('lastName');
        const email = document.getElementById('email');
        let isValid = true;
        
        clearErrors();
        
        if (!firstName.value.trim()) {
            markAsError(firstName, 'Имя обязательно');
            isValid = false;
        }
        
        if (!lastName.value.trim()) {
            markAsError(lastName, 'Фамилия обязательна');
            isValid = false;
        }
        
        if (!email.value.trim()) {
            markAsError(email, 'Email обязателен');
            isValid = false;
        } else if (!isValidEmail(email.value)) {
            markAsError(email, 'Неверный формат email');
            isValid = false;
        }
        
        return isValid;
    }
    
    // Валидация формы пароля
    function validatePasswordForm() {
        const newPassword = document.getElementById('newPassword');
        const confirmPassword = document.getElementById('confirmPassword');
        let isValid = true;
        
        clearErrors();
        
        if (newPassword && newPassword.value.length < 6) {
            markAsError(newPassword, 'Минимум 6 символов');
            isValid = false;
        }
        
        if (newPassword && confirmPassword && newPassword.value !== confirmPassword.value) {
            markAsError(confirmPassword, 'Пароли не совпадают');
            isValid = false;
        }
        
        return isValid;
    }
    
    // Показать ошибку
    function markAsError(input, message) {
        input.classList.add('error');
        
        let errorElement = input.nextElementSibling;
        if (!errorElement || !errorElement.classList.contains('error-message')) {
            errorElement = document.createElement('span');
            errorElement.className = 'error-message';
            input.parentNode.insertBefore(errorElement, input.nextSibling);
        }
        
        errorElement.textContent = message;
    }
    
    // Очистить ошибки
    function clearErrors() {
        const errorElements = document.querySelectorAll('.error-message');
        errorElements.forEach(element => element.remove());
        
        const errorInputs = document.querySelectorAll('.error');
        errorInputs.forEach(input => input.classList.remove('error'));
    }
    
    // Проверка email
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    
    // Инициализируем валидацию
    initFormValidation();
    
    // Загружаем статистику при загрузке страницы
    loadUserStatistics();
    
    // Инициализируем обработчик смены пароля
    initPasswordChange();
    
    // Инициализируем настройки уведомлений
    initNotificationSettings();
});

// Функция копирования User ID (вызывается из HTML)
function copyUserId(userId) {
    // Создаем временный элемент для копирования
    const tempInput = document.createElement('input');
    tempInput.style.position = 'absolute';
    tempInput.style.left = '-9999px';
    tempInput.value = userId;
    document.body.appendChild(tempInput);
    
    // Выделяем и копируем текст
    tempInput.select();
    tempInput.setSelectionRange(0, 99999); // Для мобильных устройств
    
    try {
        document.execCommand('copy');
        // Показываем уведомление об успешном копировании
        if (typeof notifications !== 'undefined') {
            notifications.success('ID скопирован в буфер обмена');
        } else {
            alert('ID скопирован: ' + userId);
        }
    } catch (err) {
        console.error('Ошибка копирования:', err);
        alert('Не удалось скопировать ID. Ваш ID: ' + userId);
    }
    
    // Удаляем временный элемент
    document.body.removeChild(tempInput);
}

// Загрузка статистики пользователя
async function loadUserStatistics() {
    try {
        const response = await fetch('api_user_stats.php');
        const result = await response.json();
        
        if (result.success && result.stats) {
            const stats = result.stats;
            
            // Обновляем значения
            document.getElementById('statCompletedTasks').textContent = stats.completed_tasks;
            document.getElementById('statProjects').textContent = stats.own_projects + stats.member_projects;
            document.getElementById('statCompletionRate').textContent = stats.completion_rate + '%';
            document.getElementById('statFriends').textContent = stats.friends_count;
        }
    } catch (error) {
        console.error('Error loading statistics:', error);
        // Показываем прочерки при ошибке
        document.getElementById('statCompletedTasks').textContent = '-';
        document.getElementById('statProjects').textContent = '-';
        document.getElementById('statCompletionRate').textContent = '-';
        document.getElementById('statFriends').textContent = '-';
    }
}

// Инициализация смены пароля
function initPasswordChange() {
    const passwordForm = document.getElementById('passwordForm');
    if (!passwordForm) return;
    
    passwordForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const oldPassword = document.getElementById('currentPassword').value;
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        
        // Валидация
        if (!oldPassword || !newPassword || !confirmPassword) {
            if (typeof notifications !== 'undefined') {
                notifications.error('Заполните все поля');
            } else {
                alert('Заполните все поля');
            }
            return;
        }
        
        if (newPassword.length < 6) {
            if (typeof notifications !== 'undefined') {
                notifications.error('Новый пароль должен быть не менее 6 символов');
            } else {
                alert('Новый пароль должен быть не менее 6 символов');
            }
            return;
        }
        
        if (newPassword !== confirmPassword) {
            if (typeof notifications !== 'undefined') {
                notifications.error('Новые пароли не совпадают');
            } else {
                alert('Новые пароли не совпадают');
            }
            return;
        }
        
        try {
            const formData = new FormData();
            formData.append('old_password', oldPassword);
            formData.append('new_password', newPassword);
            formData.append('confirm_password', confirmPassword);
            
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (csrfToken) {
                formData.append('csrf_token', csrfToken);
            }
            
            const response = await fetch('api_change_password.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                if (typeof notifications !== 'undefined') {
                    notifications.success('Пароль успешно изменен!');
                } else {
                    alert('Пароль успешно изменен!');
                }
                passwordForm.reset();
            } else {
                if (typeof notifications !== 'undefined') {
                    notifications.error(result.message || 'Ошибка при смене пароля');
                } else {
                    alert(result.message || 'Ошибка при смене пароля');
                }
            }
        } catch (error) {
            console.error('Password change error:', error);
            if (typeof notifications !== 'undefined') {
                notifications.error('Ошибка при смене пароля');
            } else {
                alert('Ошибка при смене пароля');
            }
        }
    });
}

// Инициализация настроек уведомлений
function initNotificationSettings() {
    const notifForm = document.getElementById('notificationForm');
    if (!notifForm) return;
    
    // Загружаем текущие настройки
    loadNotificationSettings();
    
    // Обработчик сохранения
    notifForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(notifForm);
        
        try {
            const response = await fetch('api_notification_settings.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                if (typeof notifications !== 'undefined') {
                    notifications.success('Настройки сохранены!');
                } else {
                    alert('Настройки сохранены!');
                }
            } else {
                if (typeof notifications !== 'undefined') {
                    notifications.error(result.message || 'Ошибка при сохранении');
                } else {
                    alert(result.message || 'Ошибка при сохранении');
                }
            }
        } catch (error) {
            console.error('Settings save error:', error);
            if (typeof notifications !== 'undefined') {
                notifications.error('Ошибка при сохранении настроек');
            } else {
                alert('Ошибка при сохранении настроек');
            }
        }
    });
}

// Загрузка настроек уведомлений
async function loadNotificationSettings() {
    try {
        const response = await fetch('api_notification_settings.php');
        const result = await response.json();
        
        if (result.success && result.settings) {
            const settings = result.settings;
            
            // Обновляем чекбоксы
            const checkboxes = {
                'emailTasks': 'email_tasks',
                'emailDeadlines': 'email_deadlines',
                'emailComments': 'email_comments',
                'emailProjects': 'email_projects',
                'emailFriends': 'email_friends',
                'dailyDigest': 'daily_digest',
                'weeklyDigest': 'weekly_digest'
            };
            
            for (const [elementId, settingKey] of Object.entries(checkboxes)) {
                const checkbox = document.getElementById(elementId);
                if (checkbox && settings[settingKey] !== undefined) {
                    checkbox.checked = settings[settingKey] == 1;
                }
            }
        }
    } catch (error) {
        console.error('Error loading notification settings:', error);
    }
}

console.log('Profile script loaded successfully');