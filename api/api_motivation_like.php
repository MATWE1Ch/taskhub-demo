<?php
/**
 * API для работы с лайками мотивационных сообщений
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/functions.php';

header('Content-Type: application/json');

// Проверяем авторизацию
if (!is_logged_in()) {
    json_response(['success' => false, 'message' => 'Не авторизован'], 401);
}

$user = get_current_user_data();
if (!$user) {
    json_response(['success' => false, 'message' => 'Пользователь не найден'], 404);
}

// Обработка POST запросов
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!validate_csrf_token($csrf_token)) {
        json_response(['success' => false, 'message' => 'Ошибка безопасности'], 403);
    }
    
    $action = $_POST['action'] ?? '';
    $motivation_id = (int)($_POST['motivation_id'] ?? 0);
    
    if ($motivation_id <= 0) {
        json_response(['success' => false, 'message' => 'Неверный ID сообщения'], 400);
    }
    
    try {
        switch ($action) {
            case 'like':
                $result = like_motivation($motivation_id, $user['id']);
                json_response($result);
                break;
                
            case 'unlike':
                $result = unlike_motivation($motivation_id, $user['id']);
                json_response($result);
                break;
                
            case 'get_likers':
                $likers = get_motivation_likers($motivation_id);
                json_response(['success' => true, 'likers' => $likers]);
                break;
                
            default:
                json_response(['success' => false, 'message' => 'Неизвестное действие'], 400);
        }
        
    } catch (Exception $e) {
        error_log("Motivation like API error: " . $e->getMessage());
        log_ajax_error('motivation_like', $e->getMessage(), $e->getTraceAsString(), $user['id']);
        json_response(['success' => false, 'message' => 'Ошибка сервера'], 500);
    }
}

// Обработка GET запросов
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $motivation_id = (int)($_GET['motivation_id'] ?? 0);
    
    if ($motivation_id > 0) {
        $count = get_motivation_likes_count($motivation_id);
        $user_liked = has_user_liked_motivation($motivation_id, $user['id']);
        
        json_response([
            'success' => true,
            'likes_count' => $count,
            'user_has_liked' => $user_liked
        ]);
    } else {
        json_response(['success' => false, 'message' => 'Неверный ID'], 400);
    }
}

json_response(['success' => false, 'message' => 'Неподдерживаемый метод'], 405);
?>

