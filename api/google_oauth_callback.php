<?php
/**
 * Google OAuth Callback Handler
 */
require_once 'config.php';
require_once 'functions.php';
require_once 'google_oauth_config.php';

// Проверяем наличие кода авторизации
if (!isset($_GET['code'])) {
    // Если есть ошибка
    if (isset($_GET['error'])) {
        $error_message = htmlspecialchars($_GET['error']);
        redirect('auth.php?error=' . urlencode('Ошибка авторизации через Google: ' . $error_message));
    }
    redirect('auth.php?error=' . urlencode('Не получен код авторизации'));
}

$code = $_GET['code'];

try {
    // Получаем access token
    $token_data = get_google_access_token($code);
    
    if (!$token_data || !isset($token_data['access_token'])) {
        throw new Exception('Не удалось получить access token');
    }
    
    $access_token = $token_data['access_token'];
    
    // Получаем информацию о пользователе
    $google_user_info = get_google_user_info($access_token);
    
    if (!$google_user_info) {
        throw new Exception('Не удалось получить информацию о пользователе');
    }
    
    // Создаем или обновляем пользователя
    $user = create_or_update_google_user($google_user_info);
    
    if (!$user) {
        throw new Exception('Не удалось создать пользователя');
    }
    
    // Авторизуем пользователя
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['logged_in'] = true;
    
    // Создаем настройки уведомлений если их нет
    create_default_notification_settings($user['id']);
    
    // Перенаправляем на главную страницу
    redirect('index.php');
    
} catch (Exception $e) {
    error_log("Google OAuth error: " . $e->getMessage());
    redirect('auth.php?error=' . urlencode('Ошибка при авторизации через Google: ' . $e->getMessage()));
}
?>

