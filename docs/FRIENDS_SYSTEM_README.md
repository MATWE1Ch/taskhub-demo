# Система друзей и совместной работы над проектами

## Установка

### 1. Создание таблиц базы данных

Выполните SQL-скрипт `create_friends_tables.sql` в вашей базе данных:

```bash
# Через phpMyAdmin:
1. Откройте phpMyAdmin
2. Выберите базу данных taskhub_db
3. Перейдите на вкладку SQL
4. Скопируйте содержимое файла create_friends_tables.sql
5. Нажмите "Выполнить"

# Или через командную строку:
mysql -u root -p taskhub_db < create_friends_tables.sql
```

### 2. Проверка установки

После выполнения скрипта в базе данных должны появиться две новые таблицы:
- `friends` - таблица запросов в друзья и списка друзей
- `project_members` - таблица участников проектов

## Возможности системы

### 1. Управление друзьями

#### Добавление друзей по ID
1. Перейдите в раздел "Друзья" в главном меню
2. Нажмите кнопку "Добавить друга"
3. Введите ID пользователя (можно узнать в его профиле)
4. Нажмите "Отправить запрос"

#### Просмотр User ID
- Ваш User ID отображается в профиле под именем
- Нажмите на иконку копирования, чтобы скопировать ID в буфер обмена

#### Входящие запросы в друзья
1. Перейдите на вкладку "Входящие запросы"
2. Вы увидите список пользователей, отправивших вам запрос
3. Нажмите "Принять" или "Отклонить"

#### Исходящие запросы
- На вкладке "Исходящие запросы" вы можете видеть отправленные запросы
- Вы можете отменить запрос до его принятия

#### Управление друзьями
- На вкладке "Мои друзья" отображается список ваших друзей
- Нажмите "Удалить", чтобы убрать пользователя из друзей

### 2. Совместная работа над проектами

#### Добавление участников в проект
1. Перейдите в раздел "Проекты"
2. Найдите свой проект (только владелец может добавлять участников)
3. Нажмите кнопку "Участники"
4. В открывшемся окне выберите друга из списка
5. Нажмите "Добавить"

#### Просмотр участников проекта
- Участники проекта отображаются в карточке проекта
- Показываются бейджи с именами участников

#### Удаление участников
1. Откройте модальное окно "Участники" для проекта
2. В списке текущих участников нажмите "Удалить" напротив имени
3. Подтвердите действие

## Структура файлов

### Основные файлы:
- `friends.php` - страница управления друзьями
- `friends.js` - JavaScript для страницы друзей
- `get_project_members.php` - API для получения списка участников
- `create_friends_tables.sql` - SQL-скрипт для создания таблиц

### Обновленные файлы:
- `functions.php` - добавлены функции для работы с друзьями и участниками
- `profile.php` - добавлено отображение User ID
- `profile.js` - добавлена функция копирования ID
- `projects.php` - добавлен функционал управления участниками
- `projects.js` - добавлены функции для работы с участниками

### Навигация:
Обновлены файлы навигации во всех страницах:
- `index.php`
- `board.php`
- `projects.php`
- `motivation.php`
- `profile.php`

## Функции в functions.php

### Функции для работы с друзьями:
- `send_friend_request($user_id, $friend_id)` - отправить запрос в друзья
- `accept_friend_request($user_id, $request_id)` - принять запрос
- `reject_friend_request($user_id, $request_id)` - отклонить запрос
- `remove_friend($user_id, $friend_id)` - удалить из друзей
- `get_friends($user_id)` - получить список друзей
- `get_friend_requests($user_id)` - получить входящие запросы
- `get_sent_requests($user_id)` - получить исходящие запросы
- `are_friends($user_id, $friend_id)` - проверить дружбу
- `get_user_by_id($user_id)` - получить пользователя по ID

### Функции для работы с участниками проектов:
- `add_project_member($project_id, $user_id, $added_by, $role)` - добавить участника
- `remove_project_member($project_id, $user_id, $removed_by)` - удалить участника
- `get_project_members($project_id)` - получить список участников
- `get_user_projects($user_id)` - получить проекты пользователя

## Безопасность

### Реализованные меры:
1. **CSRF защита** - все формы защищены токенами
2. **Проверка прав** - только владелец может добавлять/удалять участников
3. **Валидация данных** - все входные данные проходят проверку
4. **SQL инъекции** - используются prepared statements
5. **Проверка дружбы** - можно добавлять в проект только друзей

## Рекомендуемые стили

Добавьте в `style.css` следующие стили для корректного отображения:

```css
/* Стили для страницы друзей */
.tabs {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    border-bottom: 2px solid #e5e7eb;
}

.tab-btn {
    padding: 10px 20px;
    background: none;
    border: none;
    cursor: pointer;
    font-size: 16px;
    color: #666;
    border-bottom: 3px solid transparent;
    transition: all 0.3s;
}

.tab-btn.active {
    color: #007bff;
    border-bottom-color: #007bff;
}

.tab-content {
    display: none;
    padding: 20px 0;
}

.tab-content.active {
    display: block;
}

.friends-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
}

.friend-card {
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    text-align: center;
}

.friend-avatar img {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    margin-bottom: 15px;
}

.member-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 8px;
    background: #e3f2fd;
    color: #1976d2;
    border-radius: 4px;
    font-size: 12px;
}

.form-section {
    margin-bottom: 20px;
    padding-bottom: 20px;
    border-bottom: 1px solid #e5e7eb;
}

.form-section:last-child {
    border-bottom: none;
}
```

## Поддержка

При возникновении проблем:
1. Проверьте, что таблицы созданы в базе данных
2. Убедитесь, что все файлы загружены на сервер
3. Проверьте права доступа к файлам
4. Посмотрите логи ошибок PHP

## Лицензия

© 2025 TaskHub

