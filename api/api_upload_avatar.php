<?php
/**
 * API для загрузки аватара пользователя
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

if (!isset($_FILES['avatar'])) {
    echo json_encode(['success' => false, 'message' => 'Файл не выбран']);
    exit;
}

$result = upload_user_avatar($user['id'], $_FILES['avatar']);
echo json_encode($result);
