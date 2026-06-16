<?php
/**
 * Google OAuth аутентификация
 * Требует настройки Google OAuth credentials
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/functions.php';

// Если пользователь уже авторизован, перенаправляем
if (is_logged_in()) {
    redirect('../index.php');
}

// TODO: Настроить Google OAuth
// Для работы необходимо:
// 1. Получить Client ID и Client Secret в Google Cloud Console
// 2. Настроить Redirect URI
// 3. Установить Google API PHP Client

echo json_encode([
    'success' => false,
    'message' => 'Google OAuth требует настройки. См. документацию в docs/GOOGLE_OAUTH_SETUP.md'
]);

