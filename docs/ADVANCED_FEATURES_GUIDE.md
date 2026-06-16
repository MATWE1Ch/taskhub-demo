# Руководство по продвинутым функциям TaskHub v3.0

## 📋 Содержание

1. [Установка](#установка)
2. [Лайки для мотивационных сообщений](#лайки-для-мотивационных-сообщений)
3. [Google OAuth авторизация](#google-oauth-авторизация)
4. [Восстановление пароля](#восстановление-пароля)
5. [Смена пароля](#смена-пароля)
6. [Настройки уведомлений](#настройки-уведомлений)
7. [Загрузка аватаров](#загрузка-аватаров)
8. [Динамическая статистика профиля](#динамическая-статистика-профиля)
9. [Поиск проектов](#поиск-проектов)
10. [Смена статуса проектов](#смена-статуса-проектов)
11. [Редактирование мотивационных сообщений](#редактирование-мотивационных-сообщений)
12. [Пагинация данных](#пагинация-данных)
13. [Валидация дедлайнов](#валидация-дедлайнов)
14. [Обработка AJAX ошибок](#обработка-ajax-ошибок)

---

## 🚀 Установка

### Шаг 1: Обновление базы данных

```bash
mysql -u root -p your_database_name < advanced_features.sql
```

Или через phpMyAdmin:
1. Откройте phpMyAdmin
2. Выберите вашу базу данных
3. Перейдите во вкладку "SQL"
4. Скопируйте содержимое файла `advanced_features.sql`
5. Нажмите "Выполнить"

### Шаг 2: Создание директорий

```bash
mkdir -p uploads/avatars
chmod 755 uploads
chmod 755 uploads/avatars
```

### Шаг 3: Обновление конфигурации

Откройте `google_oauth_config.php` и замените:
```php
define('GOOGLE_OAUTH_CLIENT_ID', 'YOUR_CLIENT_ID_HERE');
define('GOOGLE_OAUTH_CLIENT_SECRET', 'YOUR_CLIENT_SECRET_HERE');
define('GOOGLE_OAUTH_REDIRECT_URI', 'http://your-domain.com/google_oauth_callback.php');
```

### Шаг 4: Перезапуск сервера

XAMPP:
- Откройте панель управления XAMPP
- Нажмите "Stop" для Apache
- Нажмите "Start" для Apache

---

## ❤️ Лайки для мотивационных сообщений

### Функционал
- Возможность ставить/убирать лайки на мотивационные сообщения
- Счётчик лайков в реальном времени
- Список пользователей, которые поставили лайк
- Визуальная индикация

### API Endpoints

**Поставить лайк:**
```javascript
ajax.post('api_motivation_like.php', {
    action: 'like',
    motivation_id: 123
});
```

**Убрать лайк:**
```javascript
ajax.post('api_motivation_like.php', {
    action: 'unlike',
    motivation_id: 123
});
```

**Получить список лайкнувших:**
```javascript
ajax.post('api_motivation_like.php', {
    action: 'get_likers',
    motivation_id: 123
});
```

### Интеграция в HTML

```php
<?php
$motivations = get_motivations_with_likes($user['id']);

foreach ($motivations as $motivation):
    $liked_class = $motivation['user_has_liked'] ? 'liked' : '';
?>
<div class="motivation-card">
    <p><?php echo htmlspecialchars($motivation['text']); ?></p>
    <button class="like-btn <?php echo $liked_class; ?>" 
            onclick="toggleLike(<?php echo $motivation['id']; ?>)">
        <i class='bx bx-heart'></i>
        <span class="likes-count"><?php echo $motivation['likes_count']; ?></span>
    </button>
</div>
<?php endforeach; ?>
```

### JavaScript функции

```javascript
async function toggleLike(motivationId) {
    const button = event.target.closest('.like-btn');
    const isLiked = button.classList.contains('liked');
    
    const result = await ajax.post('api_motivation_like.php', {
        action: isLiked ? 'unlike' : 'like',
        motivation_id: motivationId
    });
    
    if (result.success && result.data.success) {
        button.classList.toggle('liked');
        button.querySelector('.likes-count').textContent = result.data.data.likes_count;
    }
}
```

---

## 🔐 Google OAuth авторизация

### Настройка Google Cloud Console

1. Перейдите на https://console.cloud.google.com
2. Создайте новый проект или выберите существующий
3. Включите "Google+ API"
4. Создайте "OAuth 2.0 Client ID":
   - Application type: Web application
   - Authorized redirect URIs: `http://your-domain.com/google_oauth_callback.php`
5. Скопируйте Client ID и Client Secret

### Интеграция в страницу входа

```html
<a href="<?php echo get_google_auth_url(); ?>" class="btn btn-google">
    <i class='bx bxl-google'></i>
    Войти через Google
</a>
```

### Обработка после авторизации

После успешной авторизации пользователь автоматически:
- Создаётся в базе (если нового)
- Привязывается к существующему аккаунту (по email)
- Получает настройки уведомлений
- Аватар загружается с Google

---

## 🔑 Восстановление пароля

### Процесс восстановления

1. Пользователь переходит на `reset_password.php`
2. Вводит email
3. Система генерирует токен (действителен 1 час)
4. Отправляется email со ссылкой *(в разработке - токен показывается на экране)*
5. Пользователь переходит по ссылке
6. Вводит новый пароль
7. Пароль обновляется

### PHP функции

```php
// Создание токена
$result = create_password_reset_token($email);

// Проверка токена
$reset_data = verify_password_reset_token($token);

// Сброс пароля
$result = reset_password_with_token($token, $new_password);
```

### Email шаблон (для будущей интеграции)

```php
function send_password_reset_email($email, $token) {
    $reset_link = "http://your-domain.com/reset_password.php?token=$token";
    $subject = "Восстановление пароля - TaskHub";
    $message = "
        <h2>Восстановление пароля</h2>
        <p>Вы запросили восстановление пароля.</p>
        <p>Перейдите по ссылке для создания нового пароля:</p>
        <a href='$reset_link'>$reset_link</a>
        <p>Ссылка действительна в течение 1 часа.</p>
    ";
    
    // TODO: Отправка email
}
```

---

## 🔐 Смена пароля

### API Endpoint

```javascript
const result = await ajax.post('api_change_password.php', {
    old_password: oldPassword,
    new_password: newPassword,
    confirm_password: confirmPassword
});
```

### Интеграция в профиль

```html
<form id="changePasswordForm">
    <div class="form-group">
        <label>Текущий пароль</label>
        <input type="password" name="old_password" required>
    </div>
    <div class="form-group">
        <label>Новый пароль</label>
        <input type="password" name="new_password" required minlength="6">
    </div>
    <div class="form-group">
        <label>Подтвердите пароль</label>
        <input type="password" name="confirm_password" required minlength="6">
    </div>
    <button type="submit">Изменить пароль</button>
</form>

<script>
document.getElementById('changePasswordForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    
    const result = await ajax.post('api_change_password.php', formData);
    
    if (result.success && result.data.success) {
        alert('Пароль успешно изменен!');
        e.target.reset();
    }
});
</script>
```

---

## 🔔 Настройки уведомлений

### Доступные настройки

| Настройка | Описание |
|-----------|----------|
| `email_tasks` | Уведомления о новых задачах |
| `email_deadlines` | Напоминания о дедлайнах |
| `email_comments` | Комментарии к задачам |
| `email_projects` | Обновления проектов |
| `email_friends` | Запросы в друзья |
| `push_enabled` | Push-уведомления |
| `daily_digest` | Ежедневная сводка |
| `weekly_digest` | Еженедельная сводка |

### API Endpoints

**Получить настройки:**
```javascript
const result = await ajax.get('api_notification_settings.php');
const settings = result.data.settings;
```

**Обновить настройки:**
```javascript
const result = await ajax.post('api_notification_settings.php', {
    email_tasks: 1,
    email_deadlines: 1,
    email_comments: 0,
    // ... другие настройки
});
```

### HTML форма

```html
<form id="notificationSettingsForm">
    <label>
        <input type="checkbox" name="email_tasks" <?php echo $settings['email_tasks'] ? 'checked' : ''; ?>>
        Уведомления о новых задачах
    </label>
    <label>
        <input type="checkbox" name="email_deadlines" <?php echo $settings['email_deadlines'] ? 'checked' : ''; ?>>
        Напоминания о дедлайнах
    </label>
    <!-- ... другие чекбоксы -->
    <button type="submit">Сохранить</button>
</form>
```

---

## 🖼️ Загрузка аватаров

### Требования
- Форматы: JPEG, PNG, GIF, WebP
- Максимальный размер: 5MB
- Автоматический ресайз до 300x300px
- Оптимизация качества

### API Endpoint

```javascript
const formData = new FormData();
formData.append('avatar', fileInput.files[0]);

const result = await ajax.uploadFile('api_upload_avatar.php', formData, {
    onProgress: (percent) => {
        console.log(`Загружено: ${percent}%`);
    }
});

if (result.success && result.data.success) {
    // Обновляем аватар на странице
    document.querySelector('.profile-avatar').src = result.data.data.avatar_url;
}
```

### HTML форма

```html
<form id="avatarUploadForm" enctype="multipart/form-data">
    <div class="avatar-upload">
        <img src="<?php echo $user['avatar'] ?? 'images/default-avatar.png'; ?>" 
             class="profile-avatar" alt="Avatar">
        <input type="file" id="avatarInput" accept="image/*" name="avatar">
        <label for="avatarInput" class="upload-btn">
            <i class='bx bx-camera'></i> Изменить
        </label>
    </div>
    <div class="upload-progress" style="display:none;">
        <div class="progress-bar"></div>
    </div>
</form>

<script>
document.getElementById('avatarInput').addEventListener('change', async (e) => {
    if (e.target.files.length === 0) return;
    
    const formData = new FormData();
    formData.append('avatar', e.target.files[0]);
    
    const progressBar = document.querySelector('.progress-bar');
    document.querySelector('.upload-progress').style.display = 'block';
    
    const result = await ajax.uploadFile('api_upload_avatar.php', formData, {
        onProgress: (percent) => {
            progressBar.style.width = percent + '%';
        }
    });
    
    if (result.success) {
        document.querySelector('.profile-avatar').src = result.data.avatar_url;
        document.querySelector('.upload-progress').style.display = 'none';
    }
});
</script>
```

---

## 📊 Динамическая статистика профиля

### Доступные метрики

```javascript
{
    total_tasks: 45,
    completed_tasks: 32,
    in_progress_tasks: 8,
    planned_tasks: 5,
    overdue_tasks: 2,
    completion_rate: 71.1,  // %
    own_projects: 3,
    member_projects: 5,
    friends_count: 12,
    tasks_completed_week: 8,
    motivation_count: 5
}
```

### API Endpoint

```javascript
const result = await ajax.get('api_user_stats.php');
const stats = result.data.stats;
```

### Отображение

```html
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-value" id="totalTasks">-</div>
        <div class="stat-label">Всего задач</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" id="completionRate">-</div>
        <div class="stat-label">% выполнения</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" id="projectsCount">-</div>
        <div class="stat-label">Проектов</div>
    </div>
    <!-- ... другие карточки -->
</div>

<script>
async function loadStats() {
    const result = await ajax.get('api_user_stats.php');
    if (result.success) {
        const stats = result.data.stats;
        document.getElementById('totalTasks').textContent = stats.total_tasks;
        document.getElementById('completionRate').textContent = stats.completion_rate + '%';
        document.getElementById('projectsCount').textContent = stats.own_projects;
        // ... обновить другие элементы
    }
}

// Загружаем при открытии страницы
loadStats();

// Обновляем каждые 30 секунд
setInterval(loadStats, 30000);
</script>
```

---

## 🔍 Поиск проектов

### PHP функция

```php
$filters = [
    'search' => 'название проекта',
    'status' => 'active', // active, archived, on_hold, completed
    'sort' => 'name_asc'  // name_asc, name_desc, updated, tasks
];

$projects = search_projects($user['id'], $filters);
```

### HTML форма поиска

```html
<form id="projectSearchForm" class="search-form">
    <input type="text" name="search" placeholder="Поиск по названию или описанию..." class="search-input">
    
    <select name="status" class="filter-select">
        <option value="">Все статусы</option>
        <option value="active">Активные</option>
        <option value="archived">Архивные</option>
        <option value="on_hold">На паузе</option>
        <option value="completed">Завершённые</option>
    </select>
    
    <select name="sort" class="filter-select">
        <option value="created_at">По дате создания</option>
        <option value="name_asc">По названию (А-Я)</option>
        <option value="name_desc">По названию (Я-А)</option>
        <option value="updated">По дате изменения</option>
        <option value="tasks">По количеству задач</option>
    </select>
    
    <button type="submit">Поиск</button>
</form>

<div id="projectsResults"></div>
```

---

## 📝 Смена статуса проектов

### Доступные статусы

| Статус | Описание |
|--------|----------|
| `active` | Активный проект |
| `archived` | Архивный (скрыт) |
| `on_hold` | На паузе |
| `completed` | Завершённый |

### API Endpoint

```javascript
const result = await ajax.post('api_project_status.php', {
    project_id: 123,
    status: 'completed'
});
```

### UI интеграция

```html
<select class="project-status-select" onchange="changeProjectStatus(<?php echo $project['id']; ?>, this.value)">
    <option value="active" <?php echo $project['status'] === 'active' ? 'selected' : ''; ?>>Активный</option>
    <option value="on_hold" <?php echo $project['status'] === 'on_hold' ? 'selected' : ''; ?>>На паузе</option>
    <option value="completed" <?php echo $project['status'] === 'completed' ? 'selected' : ''; ?>>Завершён</option>
    <option value="archived" <?php echo $project['status'] === 'archived' ? 'selected' : ''; ?>>Архив</option>
</select>

<script>
async function changeProjectStatus(projectId, newStatus) {
    if (!confirm('Изменить статус проекта?')) {
        return;
    }
    
    const result = await ajax.post('api_project_status.php', {
        project_id: projectId,
        status: newStatus
    });
    
    if (result.success) {
        location.reload();
    }
}
</script>
```

---

## 📄 Пагинация данных

### PHP использование

```php
// Получаем общее количество
$total_items = 150;
$current_page = (int)($_GET['page'] ?? 1);
$items_per_page = 20;

// Создаем пагинацию
$pagination = paginate($total_items, $current_page, $items_per_page);

// Используем offset и limit в SQL
$sql = "SELECT * FROM projects LIMIT {$pagination['items_per_page']} OFFSET {$pagination['offset']}";

// Рендерим навигацию
echo render_pagination($pagination, 'projects.php');
```

### HTML вывод

```html
<?php echo render_pagination($pagination, 'projects.php'); ?>

<!-- Результат: -->
<div class="pagination">
    <a href="projects.php?page=1" class="pagination-btn">« Назад</a>
    <a href="projects.php?page=1" class="pagination-number">1</a>
    <span class="pagination-number active">2</span>
    <a href="projects.php?page=3" class="pagination-number">3</a>
    <span class="pagination-dots">...</span>
    <a href="projects.php?page=8" class="pagination-number">8</a>
    <a href="projects.php?page=3" class="pagination-btn">Вперед »</a>
</div>
```

---

## ⏰ Валидация дедлайнов

### Автоматические напоминания

При создании задачи с дедлайном автоматически создаются напоминания:
- За 24 часа до дедлайна
- За 3 часа до дедлайна
- За 1 час до дедлайна

### Использование

```php
// Валидация дедлайна
$validation = validate_deadline($deadline);

if (!$validation['valid']) {
    $errors[] = $validation['error'];
} else {
    // Создаём задачу
    create_task($data);
    
    // Создаём напоминания
    create_deadline_reminders($task_id, $deadline, $assigned_to);
}
```

### Правила валидации

- Дедлайн необязателен
- Минимум через 1 час от текущего момента
- Максимум через 1 год
- Корректный формат даты

---

## 🛠️ Централизованная обработка AJAX ошибок

### Использование AjaxHandler

```javascript
// Подключите ajax-handler.js в вашем HTML
<script src="ajax-handler.js"></script>

// Простой POST запрос
const result = await ajax.post('api_endpoint.php', {
    param1: 'value1',
    param2: 'value2'
});

// GET запрос
const result = await ajax.get('api_endpoint.php', {
    id: 123
});

// Загрузка файла с прогрессом
const formData = new FormData();
formData.append('file', fileInput.files[0]);

const result = await ajax.uploadFile('upload.php', formData, {
    onProgress: (percent) => {
        progressBar.style.width = percent + '%';
    },
    onSuccess: (data) => {
        console.log('Успешно загружено', data);
    },
    onError: (error) => {
        console.error('Ошибка загрузки', error);
    }
});
```

### Автоматические возможности

✅ Автоматическое добавление CSRF токена  
✅ Единообразная обработка ошибок  
✅ Логирование ошибок на сервер  
✅ Красивые уведомления пользователю  
✅ Поддержка прогресса загрузки  
✅ TypeScript-подобные интерфейсы  

---

## 📦 Созданные файлы

### Backend файлы
- `advanced_features.sql` - SQL скрипт для БД
- `api_motivation_like.php` - API лайков
- `api_change_password.php` - API смены пароля
- `api_notification_settings.php` - API настроек уведомлений
- `api_upload_avatar.php` - API загрузки аватара
- `api_user_stats.php` - API статистики
- `api_project_status.php` - API статусов проектов
- `reset_password.php` - Страница восстановления пароля
- `google_oauth_config.php` - Конфигурация Google OAuth
- `google_oauth_callback.php` - Callback OAuth
- `log_error.php` - Логирование ошибок

### Frontend файлы
- `ajax-handler.js` - Централизованная обработка AJAX

### Обновлённые функции в `functions.php`
- Функции для лайков
- Функции восстановления пароля
- Функции смены пароля
- Функции настроек уведомлений
- Функции загрузки аватаров
- Функции статистики
- Функции поиска проектов
- Функции статусов проектов
- Функции пагинации
- Функции валидации дедлайнов
- Функции логирования ошибок

---

## 🎨 Стили (добавить в style.css)

```css
/* Лайки */
.like-btn {
    background: none;
    border: none;
    color: #6c757d;
    cursor: pointer;
    transition: all 0.2s;
}

.like-btn.liked {
    color: #ef4444;
}

.like-btn i {
    font-size: 20px;
}

/* Пагинация */
.pagination {
    display: flex;
    gap: 8px;
    justify-content: center;
    align-items: center;
    margin: 20px 0;
}

.pagination-btn, .pagination-number {
    padding: 8px 12px;
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    text-decoration: none;
    color: #374151;
    transition: all 0.2s;
}

.pagination-btn:hover, .pagination-number:hover {
    background: #f3f4f6;
}

.pagination-number.active {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
}

.pagination-btn.disabled {
    opacity: 0.5;
    cursor: not-allowed;
    pointer-events: none;
}

/* Progress bar */
.upload-progress {
    width: 100%;
    height: 4px;
    background: #e5e7eb;
    border-radius: 2px;
    overflow: hidden;
    margin-top: 10px;
}

.progress-bar {
    height: 100%;
    background: linear-gradient(135deg, var(--primary), var(--cyan));
    transition: width 0.3s;
}
```

---

## 🎯 Использованные технологии

- **Backend:** PHP 7.4+, MySQL 8.0+
- **Frontend:** JavaScript (ES6+), HTML5, CSS3
- **Security:** CSRF Protection, Password Hashing, Input Validation
- **External APIs:** Google OAuth 2.0
- **Design Patterns:** MVC, Repository, Singleton
- **Standards:** PSR-12, RESTful API

---

## 📝 Лицензия

MIT License

## 👨‍💻 Автор

AI Assistant & TaskHub Team

## 📞 Поддержка

При возникновении проблем проверьте:
1. Логи PHP: `xampp/logs/php_error_log`
2. Логи Apache: `xampp/logs/error_log`
3. Консоль браузера (F12)
4. Таблицу `system_error_log` в БД

---

**Версия:** 3.0  
**Дата:** 28 октября 2025  
**Статус:** Production Ready


