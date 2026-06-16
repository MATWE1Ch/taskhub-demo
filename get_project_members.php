<?php
// get_project_members.php - API для получения списка участников проекта
require_once 'config/config.php';
require_once 'config/functions.php';

// Проверяем авторизацию
require_login();

// Устанавливаем заголовок JSON
header('Content-Type: application/json');

$user = get_current_user_data();
if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Не авторизован']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['get_members'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $project_id = (int)($_POST['project_id'] ?? 0);
    
    if (!validate_csrf_token($csrf_token)) {
        echo json_encode(['success' => false, 'message' => 'Ошибка безопасности']);
        exit;
    }
    
    if ($project_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Неверный ID проекта']);
        exit;
    }
    
    try {
        global $pdo;
        
        // Проверяем, является ли пользователь владельцем проекта
        $stmt = $pdo->prepare("SELECT created_by FROM projects WHERE id = ?");
        $stmt->execute([$project_id]);
        $project = $stmt->fetch();
        
        if (!$project || $project['created_by'] != $user['id']) {
            echo json_encode(['success' => false, 'message' => 'Нет прав для просмотра участников']);
            exit;
        }
        
        // Получаем участников проекта
        $members = get_project_members($project_id);
        
        echo json_encode([
            'success' => true,
            'members' => $members
        ]);
        
    } catch (Exception $e) {
        error_log("Get project members error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Ошибка сервера']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Неверный запрос']);
}
?>

