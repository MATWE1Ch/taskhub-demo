<?php
/**
 * API для смены пароля пользователя
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/functions.php';

header('Content-Type: application/json');
require_login();

$user = get_current_user_data();
$csrf_token = $_POST['csrf_token'] ?? '';

if (!validate_csrf_token($csrf_token)) {
    echo json_encode(['success' => false, 'message' => 'Ошибка безопасности']);
    exit;
}

$old_password = $_POST['old_password'] ?? '';
$new_password = $_POST['new_password'] ?? '';

$result = change_user_password($user['id'], $old_password, $new_password);
echo json_encode($result);
