<?php
/**
 * Недостающие функции для полной работоспособности системы
 * Скопируйте эти функции в ваш файл functions.php
 */

// ===================================================================
// ФУНКЦИИ ДЛЯ ЗАГРУЗКИ АВАТАРА
// ===================================================================

/**
 * Загрузка аватара пользователя
 */
function upload_user_avatar($user_id, $file) {
    global $pdo;
    
    // Проверка ошибок загрузки
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [
            'success' => false,
            'message' => 'Ошибка при загрузке файла'
        ];
    }
    
    // Проверка типа файла
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_types)) {
        return [
            'success' => false,
            'message' => 'Недопустимый тип файла. Разрешены: JPG, PNG, GIF, WebP'
        ];
    }
    
    // Проверка размера (5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        return [
            'success' => false,
            'message' => 'Файл слишком большой. Максимум 5MB'
        ];
    }
    
    // Создаем папку для аватаров, если её нет
    $upload_dir = 'uploads/avatars/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Генерируем уникальное имя файла
    $extension = match($mime_type) {
        'image/jpeg', 'image/jpg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        default => 'jpg'
    };
    
    $filename = 'avatar_' . $user_id . '_' . time() . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    // Удаляем старый аватар, если есть
    try {
        $stmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $old_avatar = $stmt->fetchColumn();
        
        if ($old_avatar && file_exists($old_avatar)) {
            unlink($old_avatar);
        }
    } catch (PDOException $e) {
        error_log("Error deleting old avatar: " . $e->getMessage());
    }
    
    // Перемещаем загруженный файл
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        // Обновляем базу данных
        try {
            $stmt = $pdo->prepare("UPDATE users SET avatar = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$filepath, $user_id]);
            
            return [
                'success' => true,
                'message' => 'Аватар успешно загружен',
                'avatar_url' => $filepath
            ];
        } catch (PDOException $e) {
            error_log("Error updating avatar in DB: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Ошибка при сохранении в базу данных'
            ];
        }
    } else {
        return [
            'success' => false,
            'message' => 'Ошибка при сохранении файла'
        ];
    }
}

// ===================================================================
// ФУНКЦИИ ДЛЯ СМЕНЫ ПАРОЛЯ
// ===================================================================

/**
 * Смена пароля пользователя
 */
function change_user_password($user_id, $old_password, $new_password) {
    global $pdo;
    
    // Проверка длины нового пароля
    if (strlen($new_password) < 6) {
        return [
            'success' => false,
            'message' => 'Новый пароль должен быть не менее 6 символов'
        ];
    }
    
    try {
        // Получаем текущий хеш пароля
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return [
                'success' => false,
                'message' => 'Пользователь не найден'
            ];
        }
        
        // Проверяем старый пароль
        if (!verify_password($old_password, $user['password_hash'])) {
            return [
                'success' => false,
                'message' => 'Неверный текущий пароль'
            ];
        }
        
        // Хешируем новый пароль
        $new_hash = hash_password($new_password);
        
        // Обновляем пароль
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$new_hash, $user_id]);
        
        return [
            'success' => true,
            'message' => 'Пароль успешно изменен'
        ];
        
    } catch (PDOException $e) {
        error_log("Error changing password: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Ошибка при смене пароля'
        ];
    }
}

// ===================================================================
// ФУНКЦИИ ДЛЯ НАСТРОЕК УВЕДОМЛЕНИЙ
// ===================================================================

/**
 * Получение настроек уведомлений пользователя
 */
function get_notification_settings($user_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM notification_settings WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $settings = $stmt->fetch();
        
        // Если настроек нет, создаем с дефолтными значениями
        if (!$settings) {
            $default_settings = [
                'email_tasks' => 1,
                'email_deadlines' => 1,
                'email_comments' => 1,
                'email_projects' => 1,
                'email_friends' => 1,
                'daily_digest' => 0,
                'weekly_digest' => 1
            ];
            
            $stmt = $pdo->prepare("
                INSERT INTO notification_settings 
                (user_id, email_tasks, email_deadlines, email_comments, email_projects, email_friends, daily_digest, weekly_digest) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $user_id,
                $default_settings['email_tasks'],
                $default_settings['email_deadlines'],
                $default_settings['email_comments'],
                $default_settings['email_projects'],
                $default_settings['email_friends'],
                $default_settings['daily_digest'],
                $default_settings['weekly_digest']
            ]);
            
            return $default_settings;
        }
        
        return $settings;
        
    } catch (PDOException $e) {
        error_log("Error getting notification settings: " . $e->getMessage());
        return [];
    }
}

/**
 * Сохранение настроек уведомлений
 */
function save_notification_settings($user_id, $settings) {
    global $pdo;
    
    try {
        // Проверяем, существуют ли настройки
        $stmt = $pdo->prepare("SELECT id FROM notification_settings WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $exists = $stmt->fetch();
        
        if ($exists) {
            // Обновляем существующие
            $stmt = $pdo->prepare("
                UPDATE notification_settings 
                SET email_tasks = ?, 
                    email_deadlines = ?, 
                    email_comments = ?, 
                    email_projects = ?, 
                    email_friends = ?,
                    daily_digest = ?,
                    weekly_digest = ?,
                    updated_at = NOW()
                WHERE user_id = ?
            ");
            
            $stmt->execute([
                $settings['email_tasks'],
                $settings['email_deadlines'],
                $settings['email_comments'],
                $settings['email_projects'],
                $settings['email_friends'],
                $settings['daily_digest'],
                $settings['weekly_digest'],
                $user_id
            ]);
        } else {
            // Создаем новые
            $stmt = $pdo->prepare("
                INSERT INTO notification_settings 
                (user_id, email_tasks, email_deadlines, email_comments, email_projects, email_friends, daily_digest, weekly_digest) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $user_id,
                $settings['email_tasks'],
                $settings['email_deadlines'],
                $settings['email_comments'],
                $settings['email_projects'],
                $settings['email_friends'],
                $settings['daily_digest'],
                $settings['weekly_digest']
            ]);
        }
        
        return [
            'success' => true,
            'message' => 'Настройки сохранены'
        ];
        
    } catch (PDOException $e) {
        error_log("Error saving notification settings: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Ошибка при сохранении настроек'
        ];
    }
}

// ===================================================================
// SQL ДЛЯ СОЗДАНИЯ ТАБЛИЦЫ НАСТРОЕК УВЕДОМЛЕНИЙ
// ===================================================================

/*
CREATE TABLE IF NOT EXISTS `notification_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `email_tasks` tinyint(1) DEFAULT 1,
  `email_deadlines` tinyint(1) DEFAULT 1,
  `email_comments` tinyint(1) DEFAULT 1,
  `email_projects` tinyint(1) DEFAULT 1,
  `email_friends` tinyint(1) DEFAULT 1,
  `daily_digest` tinyint(1) DEFAULT 0,
  `weekly_digest` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `notification_settings_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
*/

// ===================================================================
// SQL ДЛЯ ДОБАВЛЕНИЯ ПОЛЯ AVATAR В ТАБЛИЦУ USERS
// ===================================================================

/*
ALTER TABLE `users` 
ADD COLUMN `avatar` VARCHAR(255) NULL DEFAULT NULL AFTER `bio`;
*/

