# 🚀 TaskHub - Современная система управления задачами и проектами

![Version](https://img.shields.io/badge/version-3.0-blue.svg)
![PHP](https://img.shields.io/badge/PHP-8.0+-purple.svg)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-orange.svg)
![License](https://img.shields.io/badge/license-MIT-green.svg)

**TaskHub** - это мощная и красивая система управления задачами, проектами и командной работой с современным интерфейсом.

---

## ✨ Основные возможности

### 📋 Управление задачами
- ✅ Личные и проектные задачи
- ✅ Приоритеты (Высокий, Средний, Низкий)
- ✅ Статусы (Запланировано, В работе, Готово)
- ✅ Дедлайны с уведомлениями
- ✅ Описание и комментарии

### 📊 Канбан-доска
- ✅ Drag & Drop перетаскивание
- ✅ Три колонки: В плане, В работе, Готово
- ✅ Фильтрация и сортировка
- ✅ Визуальные индикаторы приоритетов

### 🎯 Проекты
- ✅ Создание и управление проектами
- ✅ Командная работа (участники проекта)
- ✅ Роли: Владелец, Со-владелец, Участник
- ✅ Поиск и фильтрация проектов
- ✅ Пагинация (12 проектов на страницу)
- ✅ Статусы проектов

### 👥 Система друзей
- ✅ Добавление друзей по User ID
- ✅ Подтверждение заявок
- ✅ Список друзей
- ✅ Добавление друзей в проекты

### 💬 Мотивационная доска
- ✅ Публикация мотивационных сообщений
- ✅ Система лайков
- ✅ Комментарии
- ✅ Аватары пользователей

### 👤 Профиль пользователя
- ✅ Загрузка аватара
- ✅ Редактирование информации
- ✅ Смена пароля
- ✅ Статистика (задачи, проекты, друзья)
- ✅ Настройки уведомлений

### 🔔 Уведомления
- ✅ Real-time уведомления
- ✅ Email уведомления
- ✅ Настройки получения уведомлений
- ✅ Дневной/недельный дайджест

### 🔐 Безопасность
- ✅ CSRF защита всех форм
- ✅ Prepared statements для SQL
- ✅ Хеширование паролей (bcrypt)
- ✅ Валидация на клиенте и сервере
- ✅ Защита папок через .htaccess

---

## 📁 Структура проекта

```
swag4/
├── 📄 index.php              # Главная страница (Мои задачи)
├── 📄 board.php              # Канбан-доска
├── 📄 projects.php           # Страница проектов
├── 📄 motivation.php         # Мотивационная доска
├── 📄 profile.php            # Профиль пользователя
├── 📄 auth.php               # Авторизация и регистрация
├── 📄 README.md              # Этот файл
│
├── 📂 api/                   # API endpoints
│   ├── api_user_stats.php
│   ├── api_motivation_like.php
│   ├── api_upload_avatar.php
│   ├── api_change_password.php
│   ├── api_notification_settings.php
│   ├── api_project_status.php
│   ├── auth_google.php
│   └── password_reset.php
│
├── 📂 config/                # Конфигурация
│   ├── config.php           # Основные настройки
│   ├── database.php         # Подключение к БД
│   ├── functions.php        # Вспомогательные функции
│   └── .htaccess            # Защита конфигов
│
├── 📂 assets/                # Статические ресурсы
│   ├── css/                 # Стили
│   │   ├── style.css
│   │   └── auth.css
│   ├── js/                  # JavaScript
│   │   ├── script.js
│   │   ├── board.js
│   │   ├── projects.js
│   │   ├── profile.js
│   │   └── notifications.js
│   └── images/              # Изображения
│
├── 📂 uploads/               # Загруженные файлы
│   ├── avatars/             # Аватары пользователей
│   ├── attachments/         # Вложения к задачам
│   └── .htaccess            # Защита от выполнения PHP
│
├── 📂 sql/                   # SQL скрипты
│   ├── database.sql         # Структура БД
│   └── .htaccess            # Защита SQL файлов
│
└── 📂 docs/                  # Документация
    ├── QUICK_START.md
    ├── FRONTEND_IMPLEMENTATION_COMPLETE.md
    ├── ADVANCED_FEATURES_GUIDE.md
    └── ...другие файлы документации
```

---

## 🛠️ Установка

### Требования
- PHP 8.0 или выше
- MySQL 5.7 или выше
- Apache/Nginx с mod_rewrite
- Composer (опционально)

### Шаг 1: Клонирование

```bash
# Клонируйте или скопируйте проект в htdocs
cd /Applications/XAMPP/xamppfiles/htdocs/
# или
cd /var/www/html/
```

### Шаг 2: Настройка базы данных

1. Создайте базу данных:
```sql
CREATE DATABASE taskhub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Импортируйте структуру:
```bash
mysql -u root -p taskhub < sql/database.sql
```

3. Настройте подключение в `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'taskhub');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### Шаг 3: Настройка прав доступа

```bash
# Дайте права на запись для папки uploads
chmod 755 uploads/
chmod 755 uploads/avatars/
chmod 755 uploads/attachments/
```

### Шаг 4: Запуск

Откройте в браузере:
```
http://localhost/swag4/
```

Зарегистрируйте первого пользователя!

---

## 🎨 Технологии

### Backend
- **PHP 8+** - серверная логика
- **MySQL** - база данных
- **PDO** - безопасная работа с БД
- **Sessions** - управление сессиями

### Frontend
- **HTML5** - семантическая разметка
- **CSS3** - современные стили (Grid, Flexbox)
- **JavaScript (ES6+)** - интерактивность
- **Fetch API** - AJAX запросы
- **Boxicons** - иконки

### Безопасность
- **CSRF tokens** - защита форм
- **Prepared statements** - защита от SQL injection
- **bcrypt** - хеширование паролей
- **Input validation** - валидация данных
- **.htaccess** - защита папок

---

## 📖 Документация

### Для начала работы
- 📘 [Быстрый старт](docs/QUICK_START.md)
- 📗 [Руководство по продвинутым функциям](docs/ADVANCED_FEATURES_GUIDE.md)
- 📙 [Frontend интеграция](docs/FRONTEND_IMPLEMENTATION_COMPLETE.md)

### API Документация
- Все API endpoints находятся в папке `/api/`
- Все запросы требуют CSRF токен
- Ответы в формате JSON

---

## 🔧 Конфигурация

### Основные настройки (`config/config.php`)
```php
define('SITE_URL', 'http://localhost/swag4');
define('SITE_NAME', 'TaskHub');
define('SESSION_LIFETIME', 86400); // 24 часа
```

### Email настройки
```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your@email.com');
define('SMTP_PASS', 'your_password');
```

---

## 🎯 Использование

### Создание задачи
```javascript
// Через API
fetch('api/create_task.php', {
    method: 'POST',
    body: formData
});
```

### Добавление друга
```javascript
// По User ID
fetch('add_friend.php', {
    method: 'POST',
    body: JSON.stringify({friend_id: 123})
});
```

---

## 🐛 Решение проблем

### База данных не подключается
- Проверьте настройки в `config/database.php`
- Убедитесь что MySQL запущен
- Проверьте права пользователя БД

### Не загружаются изображения
- Проверьте права на папку `uploads/`
- Убедитесь что `.htaccess` настроен правильно

### CSRF ошибки
- Очистите cookies браузера
- Проверьте что JavaScript включен

---

## 📊 Статистика проекта

- **Файлов:** 50+
- **Строк кода:** 15,000+
- **Функций PHP:** 100+
- **CSS классов:** 500+
- **JavaScript функций:** 80+

---

## 🤝 Вклад в проект

Мы приветствуем любой вклад! Пожалуйста:
1. Форкните репозиторий
2. Создайте ветку для вашей функции
3. Закоммитьте изменения
4. Отправьте Pull Request

---

## 📝 Лицензия

MIT License - используйте свободно в личных и коммерческих проектах.

---

## 👨‍💻 Автор

Разработано с ❤️ для эффективного управления задачами и проектами.

---

## 🔮 Roadmap

### В разработке
- [ ] Real-time чат для проектов
- [ ] Прикрепление файлов к задачам
- [ ] Темная тема (переключатель)
- [ ] Экспорт задач в PDF/Excel
- [ ] Мобильное приложение
- [ ] Интеграция с календарем
- [ ] Telegram бот для уведомлений

### Планируется
- [ ] Диаграмма Ганта
- [ ] Time tracking
- [ ] Отчеты и аналитика
- [ ] API для сторонних приложений
- [ ] Интеграции (Slack, Trello, etc.)

---

## ⭐ Благодарности

Спасибо всем, кто использует TaskHub для повышения продуктивности!

**Если проект вам помог - поставьте звезду! ⭐**

---

## 📞 Поддержка

Если у вас возникли вопросы:
1. Проверьте [документацию](docs/)
2. Посмотрите [FAQ](docs/FAQ.md)
3. Создайте Issue на GitHub

---

**TaskHub v3.0** - Делайте больше за меньшее время! 🚀

