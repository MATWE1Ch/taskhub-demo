-- ===================================================================
-- SQL СКРИПТ ДЛЯ ПРОДВИНУТЫХ ФУНКЦИЙ TASKHUB
-- Версия: 3.0
-- Дата: 28 октября 2025
-- ===================================================================

-- 1. ЛАЙКИ ДЛЯ МОТИВАЦИОННЫХ СООБЩЕНИЙ
-- ===================================================================
CREATE TABLE IF NOT EXISTS motivation_likes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    motivation_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (motivation_id) REFERENCES motivations(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    -- Один пользователь может поставить только один лайк сообщению
    UNIQUE KEY unique_like (motivation_id, user_id),
    
    -- Индексы для быстрого поиска
    INDEX idx_motivation_likes_motivation (motivation_id),
    INDEX idx_motivation_likes_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 2. ВОССТАНОВЛЕНИЕ ПАРОЛЯ (токены)
-- ===================================================================
CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    -- Индексы
    UNIQUE KEY unique_token (token),
    INDEX idx_password_resets_user (user_id),
    INDEX idx_password_resets_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 3. НАСТРОЙКИ УВЕДОМЛЕНИЙ
-- ===================================================================
CREATE TABLE IF NOT EXISTS user_notification_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    
    -- Email уведомления
    email_tasks TINYINT(1) DEFAULT 1 COMMENT 'Уведомления о новых задачах',
    email_deadlines TINYINT(1) DEFAULT 1 COMMENT 'Напоминания о дедлайнах',
    email_comments TINYINT(1) DEFAULT 1 COMMENT 'Комментарии к задачам',
    email_projects TINYINT(1) DEFAULT 1 COMMENT 'Обновления проектов',
    email_friends TINYINT(1) DEFAULT 1 COMMENT 'Запросы в друзья',
    
    -- Push уведомления (для будущего расширения)
    push_enabled TINYINT(1) DEFAULT 0,
    
    -- Digest уведомления
    daily_digest TINYINT(1) DEFAULT 0 COMMENT 'Ежедневная сводка',
    weekly_digest TINYINT(1) DEFAULT 1 COMMENT 'Еженедельная сводка',
    
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_settings (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 4. ОБНОВЛЕНИЕ ТАБЛИЦЫ USERS ДЛЯ АВАТАРОВ И OAUTH
-- ===================================================================
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS avatar VARCHAR(255) DEFAULT NULL COMMENT 'Путь к аватару',
ADD COLUMN IF NOT EXISTS google_id VARCHAR(255) DEFAULT NULL COMMENT 'Google OAuth ID',
ADD COLUMN IF NOT EXISTS auth_provider ENUM('local', 'google') DEFAULT 'local',
ADD COLUMN IF NOT EXISTS email_verified TINYINT(1) DEFAULT 0,
ADD COLUMN IF NOT EXISTS last_password_change DATETIME DEFAULT NULL;

-- Индексы для OAuth
ALTER TABLE users ADD INDEX IF NOT EXISTS idx_google_id (google_id);


-- 5. СТАТУСЫ ПРОЕКТОВ
-- ===================================================================
ALTER TABLE projects 
ADD COLUMN IF NOT EXISTS status ENUM('active', 'archived', 'on_hold', 'completed') DEFAULT 'active',
ADD COLUMN IF NOT EXISTS archived_at DATETIME DEFAULT NULL,
ADD COLUMN IF NOT EXISTS completed_at DATETIME DEFAULT NULL;

-- Индексы для фильтрации
ALTER TABLE projects ADD INDEX IF NOT EXISTS idx_projects_status (status);
ALTER TABLE projects ADD INDEX IF NOT EXISTS idx_projects_created_by (created_by);


-- 6. ПОЛНОТЕКСТОВЫЙ ПОИСК ДЛЯ ПРОЕКТОВ
-- ===================================================================
ALTER TABLE projects ADD FULLTEXT INDEX IF NOT EXISTS idx_projects_search (name, description);


-- 7. ИСТОРИЯ ИЗМЕНЕНИЙ ЗАДАЧ (для валидации дедлайнов)
-- ===================================================================
CREATE TABLE IF NOT EXISTS task_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_id INT NOT NULL,
    user_id INT NOT NULL,
    action VARCHAR(50) NOT NULL COMMENT 'created, updated, status_changed, deleted',
    old_value TEXT DEFAULT NULL,
    new_value TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    INDEX idx_task_history_task (task_id),
    INDEX idx_task_history_user (user_id),
    INDEX idx_task_history_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 8. НАПОМИНАНИЯ О ДЕДЛАЙНАХ
-- ===================================================================
CREATE TABLE IF NOT EXISTS deadline_reminders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_id INT NOT NULL,
    user_id INT NOT NULL,
    reminder_time DATETIME NOT NULL,
    sent TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    INDEX idx_deadline_reminders_task (task_id),
    INDEX idx_deadline_reminders_time (reminder_time),
    INDEX idx_deadline_reminders_sent (sent)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 9. СИСТЕМНЫЙ ЛОГ ОШИБОК (для отладки AJAX)
-- ===================================================================
CREATE TABLE IF NOT EXISTS system_error_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    error_type VARCHAR(100) NOT NULL,
    error_message TEXT NOT NULL,
    stack_trace TEXT DEFAULT NULL,
    request_url VARCHAR(500) DEFAULT NULL,
    request_method VARCHAR(10) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    
    INDEX idx_error_log_user (user_id),
    INDEX idx_error_log_type (error_type),
    INDEX idx_error_log_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 10. ДОБАВЛЕНИЕ ПОЛЕЙ ДЛЯ ПАГИНАЦИИ В ТАБЛИЦЫ
-- ===================================================================
-- Уже есть created_at во всех таблицах, это достаточно


-- 11. ПРОСМОТРЫ ПРОЕКТОВ (для статистики)
-- ===================================================================
CREATE TABLE IF NOT EXISTS project_views (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    user_id INT DEFAULT NULL,
    viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    
    INDEX idx_project_views_project (project_id),
    INDEX idx_project_views_user (user_id),
    INDEX idx_project_views_date (viewed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 12. СЧЕТЧИКИ ДЛЯ ОПТИМИЗАЦИИ (денормализация)
-- ===================================================================
ALTER TABLE motivations 
ADD COLUMN IF NOT EXISTS likes_count INT DEFAULT 0,
ADD COLUMN IF NOT EXISTS edited TINYINT(1) DEFAULT 0,
ADD COLUMN IF NOT EXISTS edited_at DATETIME DEFAULT NULL;

ALTER TABLE projects
ADD COLUMN IF NOT EXISTS tasks_count INT DEFAULT 0,
ADD COLUMN IF NOT EXISTS members_count INT DEFAULT 0,
ADD COLUMN IF NOT EXISTS views_count INT DEFAULT 0;


-- ===================================================================
-- ТРИГГЕРЫ ДЛЯ АВТОМАТИЧЕСКОГО ОБНОВЛЕНИЯ СЧЕТЧИКОВ
-- ===================================================================

-- Триггер для подсчета лайков мотивационных сообщений
DELIMITER //

DROP TRIGGER IF EXISTS trigger_motivation_likes_insert//
CREATE TRIGGER trigger_motivation_likes_insert
AFTER INSERT ON motivation_likes
FOR EACH ROW
BEGIN
    UPDATE motivations 
    SET likes_count = likes_count + 1 
    WHERE id = NEW.motivation_id;
END//

DROP TRIGGER IF EXISTS trigger_motivation_likes_delete//
CREATE TRIGGER trigger_motivation_likes_delete
AFTER DELETE ON motivation_likes
FOR EACH ROW
BEGIN
    UPDATE motivations 
    SET likes_count = likes_count - 1 
    WHERE id = OLD.motivation_id;
END//

-- Триггер для подсчета участников проекта
DROP TRIGGER IF EXISTS trigger_project_members_insert//
CREATE TRIGGER trigger_project_members_insert
AFTER INSERT ON project_members
FOR EACH ROW
BEGIN
    UPDATE projects 
    SET members_count = members_count + 1 
    WHERE id = NEW.project_id;
END//

DROP TRIGGER IF EXISTS trigger_project_members_delete//
CREATE TRIGGER trigger_project_members_delete
AFTER DELETE ON project_members
FOR EACH ROW
BEGIN
    UPDATE projects 
    SET members_count = members_count - 1 
    WHERE id = OLD.project_id;
END//

-- Триггер для подсчета задач проекта
DROP TRIGGER IF EXISTS trigger_tasks_insert//
CREATE TRIGGER trigger_tasks_insert
AFTER INSERT ON tasks
FOR EACH ROW
BEGIN
    IF NEW.project_id IS NOT NULL THEN
        UPDATE projects 
        SET tasks_count = tasks_count + 1 
        WHERE id = NEW.project_id;
    END IF;
END//

DROP TRIGGER IF EXISTS trigger_tasks_delete//
CREATE TRIGGER trigger_tasks_delete
AFTER DELETE ON tasks
FOR EACH ROW
BEGIN
    IF OLD.project_id IS NOT NULL THEN
        UPDATE projects 
        SET tasks_count = tasks_count - 1 
        WHERE id = OLD.project_id;
    END IF;
END//

DELIMITER ;


-- ===================================================================
-- НАЧАЛЬНЫЕ ДАННЫЕ
-- ===================================================================

-- Создаем настройки уведомлений для существующих пользователей
INSERT IGNORE INTO user_notification_settings (user_id)
SELECT id FROM users;

-- Обновляем счетчики для существующих данных
UPDATE motivations m 
SET likes_count = (
    SELECT COUNT(*) FROM motivation_likes ml WHERE ml.motivation_id = m.id
);

UPDATE projects p 
SET members_count = (
    SELECT COUNT(*) FROM project_members pm WHERE pm.project_id = p.id
),
tasks_count = (
    SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.type = 'project'
);


-- ===================================================================
-- ПРОВЕРКА УСТАНОВКИ
-- ===================================================================
SELECT 'Installation completed successfully!' AS status;


