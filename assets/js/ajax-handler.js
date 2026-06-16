/**
 * Централизованная система обработки AJAX запросов
 * Универсальный обработчик для всех AJAX запросов с единообразной обработкой ошибок
 */

class AjaxHandler {
    constructor() {
        this.defaultHeaders = {
            'X-Requested-With': 'XMLHttpRequest'
        };
        
        this.csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }
    
    /**
     * Получить CSRF токен
     */
    getCsrfToken() {
        return this.csrfToken || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }
    
    /**
     * Универсальный метод для POST запросов
     */
    async post(url, data = {}, options = {}) {
        try {
            // Добавляем CSRF токен если это FormData
            if (data instanceof FormData) {
                if (!data.has('csrf_token')) {
                    data.append('csrf_token', this.getCsrfToken());
                }
            } else {
                // Для обычных объектов
                data.csrf_token = data.csrf_token || this.getCsrfToken();
            }
            
            const config = {
                method: 'POST',
                headers: { ...this.defaultHeaders, ...(options.headers || {}) },
                body: data instanceof FormData ? data : new URLSearchParams(data)
            };
            
            const response = await fetch(url, config);
            return await this.handleResponse(response, options);
            
        } catch (error) {
            return this.handleError(error, url, options);
        }
    }
    
    /**
     * Универсальный метод для GET запросов
     */
    async get(url, params = {}, options = {}) {
        try {
            // Добавляем параметры к URL
            const urlObj = new URL(url, window.location.origin);
            Object.keys(params).forEach(key => urlObj.searchParams.append(key, params[key]));
            
            const config = {
                method: 'GET',
                headers: { ...this.defaultHeaders, ...(options.headers || {}) }
            };
            
            const response = await fetch(urlObj.toString(), config);
            return await this.handleResponse(response, options);
            
        } catch (error) {
            return this.handleError(error, url, options);
        }
    }
    
    /**
     * Обработка ответа сервера
     */
    async handleResponse(response, options = {}) {
        const contentType = response.headers.get('content-type');
        
        // Обработка различных типов ответов
        let data;
        if (contentType && contentType.includes('application/json')) {
            data = await response.json();
        } else {
            data = await response.text();
        }
        
        // Проверка статуса
        if (!response.ok) {
            throw new Error(data.message || `HTTP ${response.status}: ${response.statusText}`);
        }
        
        // Вызываем callback успеха если указан
        if (options.onSuccess && typeof options.onSuccess === 'function') {
            options.onSuccess(data);
        }
        
        return { success: true, data, response };
    }
    
    /**
     * Обработка ошибок
     */
    handleError(error, url, options = {}) {
        console.error('AJAX Error:', error);
        
        // Логируем ошибку на сервер
        this.logError(error, url);
        
        // Показываем уведомление пользователю
        this.showErrorNotification(error.message || 'Произошла ошибка при выполнении запроса');
        
        // Вызываем callback ошибки если указан
        if (options.onError && typeof options.onError === 'function') {
            options.onError(error);
        }
        
        return { success: false, error: error.message, originalError: error };
    }
    
    /**
     * Логирование ошибки на сервер
     */
    async logError(error, url) {
        try {
            const errorData = {
                error_type: error.name || 'AjaxError',
                error_message: error.message || 'Unknown error',
                stack_trace: error.stack || null,
                request_url: url,
                timestamp: new Date().toISOString()
            };
            
            // Отправляем без ожидания ответа
            fetch('log_error.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(errorData)
            }).catch(() => {}); // Игнорируем ошибки логирования
            
        } catch (e) {
            // Игнорируем ошибки при логировании
            console.error('Failed to log error:', e);
        }
    }
    
    /**
     * Показать уведомление об ошибке
     */
    showErrorNotification(message) {
        // Используем систему уведомлений если доступна
        if (typeof notifications !== 'undefined' && notifications.error) {
            notifications.error(message);
        } else if (typeof Notification !== 'undefined' && Notification.permission === 'granted') {
            new Notification('Ошибка', { body: message, icon: '/images/error-icon.png' });
        } else {
            // Fallback - показываем alert или создаем кастомное уведомление
            this.showCustomNotification(message, 'error');
        }
    }
    
    /**
     * Показать кастомное уведомление
     */
    showCustomNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <i class='bx ${this.getIconForType(type)}'></i>
            <span>${message}</span>
            <button class="notification-close">&times;</button>
        `;
        
        // Добавляем стили если их нет
        this.ensureNotificationStyles();
        
        // Добавляем на страницу
        let container = document.querySelector('.notification-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'notification-container';
            document.body.appendChild(container);
        }
        
        container.appendChild(notification);
        
        // Анимация появления
        setTimeout(() => notification.classList.add('show'), 10);
        
        // Обработчик закрытия
        const closeBtn = notification.querySelector('.notification-close');
        closeBtn.addEventListener('click', () => this.removeNotification(notification));
        
        // Автоматическое удаление через 5 секунд
        setTimeout(() => this.removeNotification(notification), 5000);
    }
    
    /**
     * Удалить уведомление
     */
    removeNotification(notification) {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
    }
    
    /**
     * Получить иконку для типа уведомления
     */
    getIconForType(type) {
        const icons = {
            'error': 'bx-error-circle',
            'success': 'bx-check-circle',
            'warning': 'bx-error',
            'info': 'bx-info-circle'
        };
        return icons[type] || icons.info;
    }
    
    /**
     * Убедиться что стили уведомлений присутствуют
     */
    ensureNotificationStyles() {
        if (document.getElementById('ajax-notification-styles')) {
            return;
        }
        
        const styles = `
            .notification-container {
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 10000;
                max-width: 400px;
            }
            
            .notification {
                background: white;
                border-left: 4px solid #7c3aed;
                border-radius: 8px;
                padding: 15px 20px;
                margin-bottom: 10px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                display: flex;
                align-items: center;
                gap: 12px;
                opacity: 0;
                transform: translateX(400px);
                transition: all 0.3s ease;
            }
            
            .notification.show {
                opacity: 1;
                transform: translateX(0);
            }
            
            .notification i {
                font-size: 24px;
            }
            
            .notification-error {
                border-left-color: #ef4444;
            }
            
            .notification-error i {
                color: #ef4444;
            }
            
            .notification-success {
                border-left-color: #10b981;
            }
            
            .notification-success i {
                color: #10b981;
            }
            
            .notification-warning {
                border-left-color: #f59e0b;
            }
            
            .notification-warning i {
                color: #f59e0b;
            }
            
            .notification-info {
                border-left-color: #06b6d4;
            }
            
            .notification-info i {
                color: #06b6d4;
            }
            
            .notification span {
                flex: 1;
                color: #374151;
            }
            
            .notification-close {
                background: none;
                border: none;
                font-size: 20px;
                color: #9ca3af;
                cursor: pointer;
                padding: 0;
                width: 24px;
                height: 24px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 4px;
                transition: all 0.2s;
            }
            
            .notification-close:hover {
                background: #f3f4f6;
                color: #374151;
            }
            
            @media (max-width: 768px) {
                .notification-container {
                    left: 10px;
                    right: 10px;
                    max-width: none;
                }
                
                .notification {
                    transform: translateY(-100px);
                }
                
                .notification.show {
                    transform: translateY(0);
                }
            }
        `;
        
        const styleSheet = document.createElement('style');
        styleSheet.id = 'ajax-notification-styles';
        styleSheet.textContent = styles;
        document.head.appendChild(styleSheet);
    }
    
    /**
     * Загрузка файла с прогрессом
     */
    async uploadFile(url, formData, options = {}) {
        return new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            
            // Добавляем CSRF токен
            if (!formData.has('csrf_token')) {
                formData.append('csrf_token', this.getCsrfToken());
            }
            
            // Обработчик прогресса
            if (options.onProgress) {
                xhr.upload.addEventListener('progress', (e) => {
                    if (e.lengthComputable) {
                        const percentComplete = (e.loaded / e.total) * 100;
                        options.onProgress(percentComplete);
                    }
                });
            }
            
            // Обработчик завершения
            xhr.addEventListener('load', () => {
                if (xhr.status >= 200 && xhr.status < 300) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (options.onSuccess) options.onSuccess(response);
                        resolve({ success: true, data: response });
                    } catch (e) {
                        reject(new Error('Invalid JSON response'));
                    }
                } else {
                    const error = new Error(`HTTP ${xhr.status}`);
                    if (options.onError) options.onError(error);
                    reject(error);
                }
            });
            
            // Обработчик ошибки
            xhr.addEventListener('error', () => {
                const error = new Error('Network error');
                if (options.onError) options.onError(error);
                this.handleError(error, url, options);
                reject(error);
            });
            
            xhr.open('POST', url);
            xhr.send(formData);
        });
    }
}

// Создаем глобальный экземпляр
const ajax = new AjaxHandler();

// Экспортируем для использования в других модулях
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ajax;
}


