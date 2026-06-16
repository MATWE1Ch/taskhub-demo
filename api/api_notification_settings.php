<?php
/**
 * API для управления настройками уведомлений
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/functions.php';

header('Content-Type: application/json');
require_login();

$user = get_current_user_data();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Сохранение настроек
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!validate_csrf_token($csrf_token)) {
        echo json_encode(['success' => false, 'message' => 'Ошибка безопасности']);
        exit;
    }
    
    $settings = [
        'email_tasks' => isset($_POST['emailTasks']) ? 1 : 0,
        'email_deadlines' => isset($_POST['emailDeadlines']) ? 1 : 0,
        'email_comments' => isset($_POST['emailComments']) ? 1 : 0,
        'email_projects' => isset($_POST['emailProjects']) ? 1 : 0,
        'email_friends' => isset($_POST['emailFriends']) ? 1 : 0,
        'daily_digest' => isset($_POST['dailyDigest']) ? 1 : 0,
        'weekly_digest' => isset($_POST['weeklyDigest']) ? 1 : 0,
    ];
    
    $result = save_notification_settings($user['id'], $settings);
    echo json_encode($result);
} else {
    // Загрузка настроек
    $settings = get_notification_settings($user['id']);
    echo json_encode(['success' => true, 'settings' => $settings]);
}
