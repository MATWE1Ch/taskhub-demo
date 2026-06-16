<?php
/**
 * Обработчик логирования ошибок от клиента
 */
require_once 'config/config.php';
require_once 'config/functions.php';

header('Content-Type: application/json');

// Получаем данные
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    json_response(['success' => false, 'message' => 'Invalid JSON'], 400);
}

// Получаем ID пользователя если авторизован
$user_id = null;
if (is_logged_in()) {
    $user = get_current_user_data();
    if ($user) {
        $user_id = $user['id'];
    }
}

// Логируем ошибку
$error_type = $data['error_type'] ?? 'UnknownError';
$error_message = $data['error_message'] ?? 'No message';
$stack_trace = $data['stack_trace'] ?? null;

try {
    log_ajax_error($error_type, $error_message, $stack_trace, $user_id);
    json_response(['success' => true]);
} catch (Exception $e) {
    // Если не получилось залогировать через функцию, пишем в error_log
    error_log("Client Error: [$error_type] $error_message");
    json_response(['success' => false], 500);
}
?>

