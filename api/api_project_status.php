<?php
/**
 * API для изменения статуса проекта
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Метод не поддерживается'], 405);
}

$csrf_token = $_POST['csrf_token'] ?? '';

if (!validate_csrf_token($csrf_token)) {
    json_response(['success' => false, 'message' => 'Ошибка безопасности'], 403);
}

$project_id = (int)($_POST['project_id'] ?? 0);
$new_status = $_POST['status'] ?? '';

if ($project_id <= 0) {
    json_response(['success' => false, 'message' => 'Неверный ID проекта']);
}

if (empty($new_status)) {
    json_response(['success' => false, 'message' => 'Статус не указан']);
}

try {
    $result = change_project_status($project_id, $new_status, $user['id']);
    json_response($result);
    
} catch (Exception $e) {
    error_log("Change project status API error: " . $e->getMessage());
    log_ajax_error('project_status', $e->getMessage(), $e->getTraceAsString(), $user['id']);
    json_response(['success' => false, 'message' => 'Ошибка сервера'], 500);
}
?>

