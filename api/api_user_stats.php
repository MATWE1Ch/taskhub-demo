<?php
/**
 * API для получения статистики пользователя
 */
require_once 'config.php';
require_once 'functions.php';

header('Content-Type: application/json');

// Проверяем авторизацию
if (!is_logged_in()) {
    json_response(['success' => false, 'message' => 'Не авторизован'], 401);
}

$user = get_current_user_data();
if (!$user) {
    json_response(['success' => false, 'message' => 'Пользователь не найден'], 404);
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['success' => false, 'message' => 'Метод не поддерживается'], 405);
}

try {
    $stats = get_user_statistics($user['id']);
    json_response(['success' => true, 'stats' => $stats]);
    
} catch (Exception $e) {
    error_log("Get user stats API error: " . $e->getMessage());
    log_ajax_error('user_stats', $e->getMessage(), $e->getTraceAsString(), $user['id']);
    json_response(['success' => false, 'message' => 'Ошибка получения статистики'], 500);
}
?>

