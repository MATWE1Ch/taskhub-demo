<?php
// functions.php - Общие вспомогательные функции

require_once 'database.php';

// Санитизация данных
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    
    if (is_string($data)) {
        $data = trim($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    }
    
    return $data;
}

// Валидация email
function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Проверка авторизации
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Получение текущего пользователя (переименовано!)
function get_current_user_data() {
    if (!is_logged_in()) {
        return null;
    }
    
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error getting current user: " . $e->getMessage());
        return null;
    }
}

// Редирект если не авторизован
function require_login() {
    if (!is_logged_in()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        redirect('auth.php');
    }
}

// Хеширование пароля
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Проверка пароля
function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

// Генерация случайного токена
function generate_token($length = 32) {
    return bin2hex(random_bytes($length));
}

// Форматирование даты
function format_date($date, $format = 'd.m.Y') {
    if (!$date) return 'Нет срока';
    
    $timestamp = is_numeric($date) ? $date : strtotime($date);
    return date($format, $timestamp);
}

// Получение значения из массива с дефолтным значением
function get_value($array, $key, $default = '') {
    return isset($array[$key]) ? $array[$key] : $default;
}

// Валидация длины строки
function validate_length($string, $min = 0, $max = 255) {
    $length = mb_strlen($string);
    return $length >= $min && $length <= $max;
}

// Проверка загружаемого файла
function validate_file($file) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return false;
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    return in_array($mime_type, ALLOWED_TYPES);
}

// Загрузка файла
function upload_file($file, $destination) {
    if (!validate_file($file)) {
        return false;
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '.' . $extension;
    $filepath = $destination . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return $filename;
    }
    
    return false;
}

// Вывод JSON ответа
function json_response($data, $status = 200) {
    header('Content-Type: application/json');
    http_response_code($status);
    echo json_encode($data);
    exit();
}

// Получение текущего URL
function current_url() {
    return (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . 
           "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

// ============================================
// ФУНКЦИИ ДЛЯ РАБОТЫ С ДРУЗЬЯМИ
// ============================================

// Отправить запрос в друзья
function send_friend_request($user_id, $friend_id) {
    global $pdo;
    
    // Проверяем, существует ли пользователь
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->execute([$friend_id]);
    if (!$stmt->fetch()) {
        return ['success' => false, 'message' => 'Пользователь не найден'];
    }
    
    // Проверяем, не отправлен ли уже запрос
    $stmt = $pdo->prepare("SELECT id, status FROM friends WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)");
    $stmt->execute([$user_id, $friend_id, $friend_id, $user_id]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        if ($existing['status'] === 'accepted') {
            return ['success' => false, 'message' => 'Вы уже друзья'];
        } elseif ($existing['status'] === 'pending') {
            return ['success' => false, 'message' => 'Запрос уже отправлен'];
        }
    }
    
    // Отправляем запрос
    $stmt = $pdo->prepare("INSERT INTO friends (user_id, friend_id, status) VALUES (?, ?, 'pending')");
    try {
        $stmt->execute([$user_id, $friend_id]);
        return ['success' => true, 'message' => 'Запрос в друзья отправлен'];
    } catch (PDOException $e) {
        error_log("Friend request error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при отправке запроса'];
    }
}

// Принять запрос в друзья
function accept_friend_request($user_id, $request_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("UPDATE friends SET status = 'accepted' WHERE id = ? AND friend_id = ? AND status = 'pending'");
    try {
        $stmt->execute([$request_id, $user_id]);
        if ($stmt->rowCount() > 0) {
            return ['success' => true, 'message' => 'Запрос принят'];
        }
        return ['success' => false, 'message' => 'Запрос не найден'];
    } catch (PDOException $e) {
        error_log("Accept friend error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при принятии запроса'];
    }
}

// Отклонить запрос в друзья
function reject_friend_request($user_id, $request_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("DELETE FROM friends WHERE id = ? AND friend_id = ? AND status = 'pending'");
    try {
        $stmt->execute([$request_id, $user_id]);
        return ['success' => true, 'message' => 'Запрос отклонен'];
    } catch (PDOException $e) {
        error_log("Reject friend error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при отклонении запроса'];
    }
}

// Удалить из друзей
function remove_friend($user_id, $friend_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("DELETE FROM friends WHERE ((user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)) AND status = 'accepted'");
    try {
        $stmt->execute([$user_id, $friend_id, $friend_id, $user_id]);
        return ['success' => true, 'message' => 'Друг удален'];
    } catch (PDOException $e) {
        error_log("Remove friend error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при удалении друга'];
    }
}

// Получить список друзей
function get_friends($user_id) {
    global $pdo;
    
    $sql = "SELECT u.id, u.first_name, u.last_name, u.email, u.position, u.department 
            FROM friends f
            INNER JOIN users u ON (
                CASE 
                    WHEN f.user_id = ? THEN f.friend_id = u.id
                    ELSE f.user_id = u.id
                END
            )
            WHERE (f.user_id = ? OR f.friend_id = ?) AND f.status = 'accepted'
            ORDER BY u.first_name, u.last_name";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $user_id, $user_id]);
    return $stmt->fetchAll();
}

// Получить входящие запросы в друзья
function get_friend_requests($user_id) {
    global $pdo;
    
    $sql = "SELECT f.id as request_id, u.id, u.first_name, u.last_name, u.email, u.position, f.created_at
            FROM friends f
            INNER JOIN users u ON f.user_id = u.id
            WHERE f.friend_id = ? AND f.status = 'pending'
            ORDER BY f.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

// Получить исходящие запросы в друзья
function get_sent_requests($user_id) {
    global $pdo;
    
    $sql = "SELECT f.id as request_id, u.id, u.first_name, u.last_name, u.email, u.position, f.created_at
            FROM friends f
            INNER JOIN users u ON f.friend_id = u.id
            WHERE f.user_id = ? AND f.status = 'pending'
            ORDER BY f.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

// Проверить, являются ли пользователи друзьями
function are_friends($user_id, $friend_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT id FROM friends WHERE ((user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)) AND status = 'accepted'");
    $stmt->execute([$user_id, $friend_id, $friend_id, $user_id]);
    return $stmt->fetch() !== false;
}

// Получить пользователя по ID
function get_user_by_id($user_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, email, position, department, bio, created_at FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

// ============================================
// ФУНКЦИИ ДЛЯ РАБОТЫ С УЧАСТНИКАМИ ПРОЕКТОВ
// ============================================

// Добавить участника в проект
function add_project_member($project_id, $user_id, $added_by, $role = 'member') {
    global $pdo;
    
    // Проверяем права (только владелец проекта может добавлять участников)
    $stmt = $pdo->prepare("SELECT created_by FROM projects WHERE id = ?");
    $stmt->execute([$project_id]);
    $project = $stmt->fetch();
    
    if (!$project || $project['created_by'] != $added_by) {
        return ['success' => false, 'message' => 'Нет прав для добавления участников'];
    }
    
    // Проверяем, является ли пользователь другом
    if (!are_friends($added_by, $user_id)) {
        return ['success' => false, 'message' => 'Можно добавлять только друзей'];
    }
    
    // Добавляем участника
    $stmt = $pdo->prepare("INSERT INTO project_members (project_id, user_id, added_by, role) VALUES (?, ?, ?, ?)");
    try {
        $stmt->execute([$project_id, $user_id, $added_by, $role]);
        return ['success' => true, 'message' => 'Участник добавлен в проект'];
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            return ['success' => false, 'message' => 'Пользователь уже является участником проекта'];
        }
        error_log("Add project member error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при добавлении участника'];
    }
}

// Удалить участника из проекта
function remove_project_member($project_id, $user_id, $removed_by) {
    global $pdo;
    
    // Проверяем права
    $stmt = $pdo->prepare("SELECT created_by FROM projects WHERE id = ?");
    $stmt->execute([$project_id]);
    $project = $stmt->fetch();
    
    if (!$project || $project['created_by'] != $removed_by) {
        return ['success' => false, 'message' => 'Нет прав для удаления участников'];
    }
    
    $stmt = $pdo->prepare("DELETE FROM project_members WHERE project_id = ? AND user_id = ?");
    try {
        $stmt->execute([$project_id, $user_id]);
        return ['success' => true, 'message' => 'Участник удален из проекта'];
    } catch (PDOException $e) {
        error_log("Remove project member error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при удалении участника'];
    }
}

// Получить участников проекта
function get_project_members($project_id) {
    global $pdo;
    
    $sql = "SELECT pm.role, u.id, u.first_name, u.last_name, u.email, u.position, pm.added_at
            FROM project_members pm
            INNER JOIN users u ON pm.user_id = u.id
            WHERE pm.project_id = ?
            ORDER BY 
                CASE pm.role
                    WHEN 'co-owner' THEN 1
                    WHEN 'member' THEN 2
                    ELSE 3
                END,
                pm.added_at ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$project_id]);
    return $stmt->fetchAll();
}

// Получить проекты пользователя (включая те, где он участник)
function get_user_projects($user_id) {
    global $pdo;
    
    $sql = "SELECT DISTINCT p.*, u.first_name, u.last_name,
            CASE 
                WHEN p.created_by = ? THEN 'owner'
                ELSE pm.role
            END as user_role
            FROM projects p
            LEFT JOIN users u ON p.created_by = u.id
            LEFT JOIN project_members pm ON p.id = pm.project_id AND pm.user_id = ?
            WHERE p.created_by = ? OR pm.user_id = ?
            ORDER BY p.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $user_id, $user_id, $user_id]);
    return $stmt->fetchAll();
}

// ============================================
// ФУНКЦИИ ДЛЯ РАБОТЫ С ЗАДАЧАМИ ПРОЕКТА
// ============================================

// Получить проект по ID с проверкой доступа
function get_project_with_access($project_id, $user_id) {
    global $pdo;
    
    $sql = "SELECT p.*, u.first_name, u.last_name,
            CASE 
                WHEN p.created_by = ? THEN 'owner'
                ELSE pm.role
            END as user_role
            FROM projects p
            LEFT JOIN users u ON p.created_by = u.id
            LEFT JOIN project_members pm ON p.id = pm.project_id AND pm.user_id = ?
            WHERE p.id = ? AND (p.created_by = ? OR pm.user_id = ?)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $user_id, $project_id, $user_id, $user_id]);
    return $stmt->fetch();
}

// Проверить, имеет ли пользователь доступ к проекту
function has_project_access($project_id, $user_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM projects p 
                          LEFT JOIN project_members pm ON p.id = pm.project_id 
                          WHERE p.id = ? AND (p.created_by = ? OR pm.user_id = ?)");
    $stmt->execute([$project_id, $user_id, $user_id]);
    $result = $stmt->fetch();
    return $result['count'] > 0;
}

// Проверить, является ли пользователь владельцем проекта
function is_project_owner($project_id, $user_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM projects WHERE id = ? AND created_by = ?");
    $stmt->execute([$project_id, $user_id]);
    $result = $stmt->fetch();
    return $result['count'] > 0;
}

// Проверить, является ли пользователь владельцем или соавладельцем проекта
function is_project_admin($project_id, $user_id) {
    global $pdo;
    
    // Проверяем, является ли владельцем
    if (is_project_owner($project_id, $user_id)) {
        return true;
    }
    
    // Проверяем, является ли соавладельцем
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM project_members 
                          WHERE project_id = ? AND user_id = ? AND role = 'co-owner'");
    $stmt->execute([$project_id, $user_id]);
    $result = $stmt->fetch();
    return $result['count'] > 0;
}

// Назначить соавладельца проекта
function set_co_owner($project_id, $user_id, $set_by) {
    global $pdo;
    
    // Проверяем права (только владелец может назначать соавладельцев)
    if (!is_project_owner($project_id, $set_by)) {
        return ['success' => false, 'message' => 'Только владелец проекта может назначать соавладельцев'];
    }
    
    // Проверяем, что пользователь является участником
    $stmt = $pdo->prepare("SELECT id, role FROM project_members WHERE project_id = ? AND user_id = ?");
    $stmt->execute([$project_id, $user_id]);
    $member = $stmt->fetch();
    
    if (!$member) {
        return ['success' => false, 'message' => 'Пользователь не является участником проекта'];
    }
    
    if ($member['role'] === 'co-owner') {
        return ['success' => false, 'message' => 'Пользователь уже является соавладельцем'];
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE project_members SET role = 'co-owner' WHERE project_id = ? AND user_id = ?");
        $stmt->execute([$project_id, $user_id]);
        
        return ['success' => true, 'message' => 'Соавладелец назначен'];
    } catch (PDOException $e) {
        error_log("Set co-owner error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при назначении соавладельца'];
    }
}

// Снять роль соавладельца
function remove_co_owner($project_id, $user_id, $removed_by) {
    global $pdo;
    
    // Проверяем права
    if (!is_project_owner($project_id, $removed_by)) {
        return ['success' => false, 'message' => 'Только владелец проекта может снимать соавладельцев'];
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE project_members SET role = 'member' WHERE project_id = ? AND user_id = ? AND role = 'co-owner'");
        $stmt->execute([$project_id, $user_id]);
        
        return ['success' => true, 'message' => 'Роль соавладельца снята'];
    } catch (PDOException $e) {
        error_log("Remove co-owner error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при снятии роли'];
    }
}

// Получить все задачи проекта
function get_project_tasks($project_id) {
    global $pdo;
    
    $sql = "SELECT t.*, u.first_name, u.last_name, u.email
            FROM tasks t
            LEFT JOIN users u ON t.assigned_to = u.id
            WHERE t.project_id = ?
            ORDER BY 
                FIELD(t.status, 'progress', 'planned', 'done'),
                FIELD(t.priority, 'high', 'medium', 'low'),
                t.deadline ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$project_id]);
    return $stmt->fetchAll();
}

// Создать задачу в проекте
function create_project_task($project_id, $created_by, $data) {
    global $pdo;
    
    // Проверяем права (владелец или соавладелец могут создавать задачи)
    if (!is_project_admin($project_id, $created_by)) {
        return ['success' => false, 'message' => 'Только владелец или соавладелец проекта может создавать задачи'];
    }
    
    $title = $data['title'] ?? '';
    $description = $data['description'] ?? '';
    $priority = $data['priority'] ?? 'medium';
    $deadline = $data['deadline'] ?? null;
    $assigned_to = $data['assigned_to'] ?? null;
    
    if (empty($title)) {
        return ['success' => false, 'message' => 'Название задачи обязательно'];
    }
    
    // Если задача назначена, проверяем, что это участник или владелец проекта
    if ($assigned_to) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM projects p 
                              LEFT JOIN project_members pm ON p.id = pm.project_id 
                              WHERE p.id = ? AND (p.created_by = ? OR pm.user_id = ?)");
        $stmt->execute([$project_id, $assigned_to, $assigned_to]);
        $result = $stmt->fetch();
        
        if ($result['count'] == 0) {
            return ['success' => false, 'message' => 'Можно назначать задачи только участникам проекта'];
        }
    }
    
    try {
        $sql = "INSERT INTO tasks (project_id, user_id, type, title, description, priority, deadline, assigned_to, status) 
                VALUES (?, ?, 'project', ?, ?, ?, ?, ?, 'planned')";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $project_id,
            $created_by,
            $title,
            $description,
            $priority,
            $deadline,
            $assigned_to
        ]);
        
        return ['success' => true, 'message' => 'Задача создана', 'task_id' => $pdo->lastInsertId()];
    } catch (PDOException $e) {
        error_log("Create project task error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при создании задачи'];
    }
}

// Обновить задачу проекта
function update_project_task($task_id, $user_id, $data) {
    global $pdo;
    
    // Получаем задачу
    $stmt = $pdo->prepare("SELECT t.*, p.created_by as project_owner, p.id as project_id FROM tasks t 
                          INNER JOIN projects p ON t.project_id = p.id 
                          WHERE t.id = ?");
    $stmt->execute([$task_id]);
    $task = $stmt->fetch();
    
    if (!$task) {
        return ['success' => false, 'message' => 'Задача не найдена'];
    }
    
    // Владелец или соавладелец могут редактировать задачи
    if (!is_project_admin($task['project_id'], $user_id)) {
        return ['success' => false, 'message' => 'Только владелец или соавладелец проекта может редактировать задачи'];
    }
    
    $title = $data['title'] ?? $task['title'];
    $description = $data['description'] ?? $task['description'];
    $priority = $data['priority'] ?? $task['priority'];
    $status = $data['status'] ?? $task['status'];
    $deadline = $data['deadline'] ?? $task['deadline'];
    $assigned_to = $data['assigned_to'] ?? $task['assigned_to'];
    
    try {
        $sql = "UPDATE tasks SET 
                title = ?, 
                description = ?, 
                priority = ?, 
                status = ?, 
                deadline = ?, 
                assigned_to = ?,
                updated_at = NOW()
                WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $title,
            $description,
            $priority,
            $status,
            $deadline,
            $assigned_to,
            $task_id
        ]);
        
        return ['success' => true, 'message' => 'Задача обновлена'];
    } catch (PDOException $e) {
        error_log("Update project task error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при обновлении задачи'];
    }
}

// Удалить задачу проекта
function delete_project_task($task_id, $user_id) {
    global $pdo;
    
    // Получаем задачу
    $stmt = $pdo->prepare("SELECT t.*, p.created_by as project_owner, p.id as project_id FROM tasks t 
                          INNER JOIN projects p ON t.project_id = p.id 
                          WHERE t.id = ?");
    $stmt->execute([$task_id]);
    $task = $stmt->fetch();
    
    if (!$task) {
        return ['success' => false, 'message' => 'Задача не найдена'];
    }
    
    // Владелец/соавладелец проекта может удалять любые задачи, участник - только свои
    $can_delete = is_project_admin($task['project_id'], $user_id) || ($task['assigned_to'] == $user_id);
    
    if (!$can_delete) {
        return ['success' => false, 'message' => 'Нет прав на удаление этой задачи'];
    }
    
    try {
        $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
        $stmt->execute([$task_id]);
        
        return ['success' => true, 'message' => 'Задача удалена'];
    } catch (PDOException $e) {
        error_log("Delete project task error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при удалении задачи'];
    }
}

// Изменить статус задачи
function update_task_status($task_id, $user_id, $new_status) {
    global $pdo;
    
    // Получаем задачу
    $stmt = $pdo->prepare("SELECT t.*, p.created_by as project_owner, p.id as project_id FROM tasks t 
                          INNER JOIN projects p ON t.project_id = p.id 
                          WHERE t.id = ?");
    $stmt->execute([$task_id]);
    $task = $stmt->fetch();
    
    if (!$task) {
        return ['success' => false, 'message' => 'Задача не найдена'];
    }
    
    // Владелец, соавладелец или исполнитель могут менять статус
    $can_update = is_project_admin($task['project_id'], $user_id) || ($task['assigned_to'] == $user_id);
    
    if (!$can_update) {
        return ['success' => false, 'message' => 'Нет прав на изменение статуса'];
    }
    
    $allowed_statuses = ['planned', 'progress', 'done'];
    if (!in_array($new_status, $allowed_statuses)) {
        return ['success' => false, 'message' => 'Неверный статус'];
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE tasks SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$new_status, $task_id]);
        
        return ['success' => true, 'message' => 'Статус обновлен'];
    } catch (PDOException $e) {
        error_log("Update task status error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при обновлении статуса'];
    }
}

// Получить все задачи пользователя (личные + проектные назначенные ему)
function get_user_all_tasks($user_id, $filters = []) {
    global $pdo;
    
    $where_conditions = [];
    $params = [];
    
    // Условие для статуса
    if (!empty($filters['status']) && $filters['status'] !== 'all') {
        $where_conditions[] = "t.status = :status";
        $params[':status'] = $filters['status'];
    }
    
    // Условие для приоритета
    if (!empty($filters['priority']) && $filters['priority'] !== 'all') {
        $where_conditions[] = "t.priority = :priority";
        $params[':priority'] = $filters['priority'];
    }
    
    $where_sql = !empty($where_conditions) ? 'AND ' . implode(' AND ', $where_conditions) : '';
    
    // Получаем личные задачи + проектные задачи, назначенные пользователю
    $sql = "SELECT t.*, 
            p.name as project_name,
            p.created_by as project_owner_id,
            u.first_name as project_owner_first_name,
            u.last_name as project_owner_last_name,
            assigned.first_name as assigned_first_name,
            assigned.last_name as assigned_last_name
            FROM tasks t
            LEFT JOIN projects p ON t.project_id = p.id
            LEFT JOIN users u ON p.created_by = u.id
            LEFT JOIN users assigned ON t.assigned_to = assigned.id
            WHERE (
                (t.type = 'personal' AND t.user_id = :user_id)
                OR 
                (t.type = 'project' AND t.assigned_to = :user_id2)
            )
            $where_sql
            ORDER BY 
                FIELD(t.status, 'progress', 'planned', 'done'),
                FIELD(t.priority, 'high', 'medium', 'low'),
                t.deadline ASC";
    
    $params[':user_id'] = $user_id;
    $params[':user_id2'] = $user_id;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Получить статистику проекта
function get_project_stats($project_id) {
    global $pdo;
    
    $stats = [
        'total_tasks' => 0,
        'completed_tasks' => 0,
        'in_progress_tasks' => 0,
        'planned_tasks' => 0,
        'total_members' => 0,
        'overdue_tasks' => 0
    ];
    
    // Подсчет задач
    $stmt = $pdo->prepare("SELECT 
                          COUNT(*) as total,
                          SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) as completed,
                          SUM(CASE WHEN status = 'progress' THEN 1 ELSE 0 END) as in_progress,
                          SUM(CASE WHEN status = 'planned' THEN 1 ELSE 0 END) as planned,
                          SUM(CASE WHEN deadline < NOW() AND status != 'done' THEN 1 ELSE 0 END) as overdue
                          FROM tasks WHERE project_id = ?");
    $stmt->execute([$project_id]);
    $result = $stmt->fetch();
    
    $stats['total_tasks'] = (int)$result['total'];
    $stats['completed_tasks'] = (int)$result['completed'];
    $stats['in_progress_tasks'] = (int)$result['in_progress'];
    $stats['planned_tasks'] = (int)$result['planned'];
    $stats['overdue_tasks'] = (int)$result['overdue'];
    
    // Подсчет участников
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM project_members WHERE project_id = ?");
    $stmt->execute([$project_id]);
    $result = $stmt->fetch();
    $stats['total_members'] = (int)$result['count'];
    
    return $stats;
}

// ===================================================================
// ФУНКЦИИ ДЛЯ РАБОТЫ С ЛАЙКАМИ МОТИВАЦИОННЫХ СООБЩЕНИЙ
// ===================================================================

/**
 * Поставить лайк мотивационному сообщению
 */
function like_motivation($motivation_id, $user_id) {
    global $pdo;
    
    try {
        // Проверяем, не лайкал ли уже пользователь
        $check = $pdo->prepare("SELECT id FROM motivation_likes WHERE motivation_id = ? AND user_id = ?");
        $check->execute([$motivation_id, $user_id]);
        
        if ($check->fetch()) {
            return ['success' => false, 'message' => 'Вы уже поставили лайк этому сообщению'];
        }
        
        // Добавляем лайк
        $stmt = $pdo->prepare("INSERT INTO motivation_likes (motivation_id, user_id) VALUES (?, ?)");
        $stmt->execute([$motivation_id, $user_id]);
        
        // Получаем новое количество лайков
        $count = get_motivation_likes_count($motivation_id);
        
        return ['success' => true, 'likes_count' => $count];
        
    } catch (PDOException $e) {
        error_log("Like motivation error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при добавлении лайка'];
    }
}

/**
 * Убрать лайк с мотивационного сообщения
 */
function unlike_motivation($motivation_id, $user_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("DELETE FROM motivation_likes WHERE motivation_id = ? AND user_id = ?");
        $stmt->execute([$motivation_id, $user_id]);
        
        // Получаем новое количество лайков
        $count = get_motivation_likes_count($motivation_id);
        
        return ['success' => true, 'likes_count' => $count];
        
    } catch (PDOException $e) {
        error_log("Unlike motivation error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при удалении лайка'];
    }
}

/**
 * Получить количество лайков мотивационного сообщения
 */
function get_motivation_likes_count($motivation_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT likes_count FROM motivations WHERE id = ?");
    $stmt->execute([$motivation_id]);
    $result = $stmt->fetch();
    
    return $result ? (int)$result['likes_count'] : 0;
}

/**
 * Проверить, лайкнул ли пользователь сообщение
 */
function has_user_liked_motivation($motivation_id, $user_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT id FROM motivation_likes WHERE motivation_id = ? AND user_id = ?");
    $stmt->execute([$motivation_id, $user_id]);
    
    return (bool)$stmt->fetch();
}

/**
 * Получить список пользователей, которые лайкнули сообщение
 */
function get_motivation_likers($motivation_id, $limit = 10) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT u.id, u.first_name, u.last_name, u.avatar, ml.created_at
                          FROM motivation_likes ml
                          INNER JOIN users u ON ml.user_id = u.id
                          WHERE ml.motivation_id = ?
                          ORDER BY ml.created_at DESC
                          LIMIT ?");
    $stmt->execute([$motivation_id, $limit]);
    
    return $stmt->fetchAll();
}

/**
 * Получить мотивационные сообщения с информацией о лайках
 */
function get_motivations_with_likes($user_id, $limit = 50, $offset = 0) {
    global $pdo;
    
    $sql = "SELECT m.*, 
            u.first_name, u.last_name, u.avatar,
            m.likes_count,
            EXISTS(SELECT 1 FROM motivation_likes ml 
                   WHERE ml.motivation_id = m.id AND ml.user_id = :user_id) as user_has_liked
            FROM motivations m 
            LEFT JOIN users u ON m.user_id = u.id 
            ORDER BY m.created_at DESC
            LIMIT :limit OFFSET :offset";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

// ===================================================================
// ФУНКЦИИ ДЛЯ ВОССТАНОВЛЕНИЯ ПАРОЛЯ
// ===================================================================

/**
 * Создать токен для восстановления пароля
 */
function create_password_reset_token($email) {
    global $pdo;
    
    // Проверяем существование пользователя
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        // Не раскрываем, что email не существует (безопасность)
        return ['success' => true, 'message' => 'Если email существует, на него отправлена ссылка для восстановления'];
    }
    
    try {
        // Генерируем безопасный токен
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Сохраняем токен
        $stmt = $pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$user['id'], $token, $expires_at]);
        
        // TODO: Отправить email с ссылкой для восстановления
        // send_password_reset_email($email, $token);
        
        return [
            'success' => true, 
            'message' => 'Ссылка для восстановления пароля отправлена на email',
            'token' => $token // Только для разработки! В продакшене не возвращать
        ];
        
    } catch (PDOException $e) {
        error_log("Password reset token error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при создании токена'];
    }
}

/**
 * Проверить токен восстановления пароля
 */
function verify_password_reset_token($token) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT pr.*, u.email 
                          FROM password_resets pr
                          INNER JOIN users u ON pr.user_id = u.id
                          WHERE pr.token = ? 
                          AND pr.used = 0 
                          AND pr.expires_at > NOW()");
    $stmt->execute([$token]);
    
    return $stmt->fetch();
}

/**
 * Сбросить пароль по токену
 */
function reset_password_with_token($token, $new_password) {
    global $pdo;
    
    // Проверяем токен
    $reset = verify_password_reset_token($token);
    
    if (!$reset) {
        return ['success' => false, 'message' => 'Недействительный или истекший токен'];
    }
    
    try {
        // Начинаем транзакцию
        $pdo->beginTransaction();
        
        // Обновляем пароль
        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE users SET password = ?, last_password_change = NOW() WHERE id = ?");
        $stmt->execute([$hashed_password, $reset['user_id']]);
        
        // Помечаем токен как использованный
        $stmt = $pdo->prepare("UPDATE password_resets SET used = 1 WHERE id = ?");
        $stmt->execute([$reset['id']]);
        
        $pdo->commit();
        
        return ['success' => true, 'message' => 'Пароль успешно изменен'];
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Reset password error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при изменении пароля'];
    }
}

// ===================================================================
// ФУНКЦИИ ДЛЯ СМЕНЫ ПАРОЛЯ
// ===================================================================

/**
 * Изменить пароль пользователя
 */
function change_password($user_id, $old_password, $new_password) {
    global $pdo;
    
    // Получаем текущий пароль
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        return ['success' => false, 'message' => 'Пользователь не найден'];
    }
    
    // Проверяем старый пароль
    if (!password_verify($old_password, $user['password'])) {
        return ['success' => false, 'message' => 'Неверный текущий пароль'];
    }
    
    // Валидация нового пароля
    if (strlen($new_password) < 6) {
        return ['success' => false, 'message' => 'Новый пароль должен быть не менее 6 символов'];
    }
    
    if ($old_password === $new_password) {
        return ['success' => false, 'message' => 'Новый пароль должен отличаться от текущего'];
    }
    
    try {
        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE users SET password = ?, last_password_change = NOW() WHERE id = ?");
        $stmt->execute([$hashed_password, $user_id]);
        
        return ['success' => true, 'message' => 'Пароль успешно изменен'];
        
    } catch (PDOException $e) {
        error_log("Change password error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при изменении пароля'];
    }
}

// ===================================================================
// ФУНКЦИИ ДЛЯ НАСТРОЕК УВЕДОМЛЕНИЙ
// ===================================================================

/**
 * Получить настройки уведомлений пользователя
 */
function get_notification_settings($user_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM user_notification_settings WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $settings = $stmt->fetch();
    
    // Если настроек нет, создаем дефолтные
    if (!$settings) {
        create_default_notification_settings($user_id);
        return get_notification_settings($user_id);
    }
    
    return $settings;
}

/**
 * Создать настройки уведомлений по умолчанию
 */
function create_default_notification_settings($user_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("INSERT IGNORE INTO user_notification_settings (user_id) VALUES (?)");
        $stmt->execute([$user_id]);
        return true;
    } catch (PDOException $e) {
        error_log("Create notification settings error: " . $e->getMessage());
        return false;
    }
}

/**
 * Обновить настройки уведомлений
 */
function update_notification_settings($user_id, $settings) {
    global $pdo;
    
    $allowed_fields = [
        'email_tasks', 'email_deadlines', 'email_comments', 
        'email_projects', 'email_friends', 'push_enabled',
        'daily_digest', 'weekly_digest'
    ];
    
    $updates = [];
    $values = [];
    
    foreach ($settings as $key => $value) {
        if (in_array($key, $allowed_fields)) {
            $updates[] = "$key = ?";
            $values[] = (int)$value;
        }
    }
    
    if (empty($updates)) {
        return ['success' => false, 'message' => 'Нет данных для обновления'];
    }
    
    try {
        $values[] = $user_id;
        $sql = "UPDATE user_notification_settings SET " . implode(', ', $updates) . " WHERE user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        
        return ['success' => true, 'message' => 'Настройки успешно сохранены'];
        
    } catch (PDOException $e) {
        error_log("Update notification settings error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при сохранении настроек'];
    }
}

// ===================================================================
// ФУНКЦИИ ДЛЯ ЗАГРУЗКИ АВАТАРОВ
// ===================================================================

/**
 * Загрузить аватар пользователя
 */
function upload_avatar($user_id, $file) {
    $upload_dir = 'uploads/avatars/';
    
    // Создаем директорию если её нет
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Валидация файла
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    if (!in_array($file['type'], $allowed_types)) {
        return ['success' => false, 'message' => 'Неподдерживаемый формат изображения. Используйте JPEG, PNG, GIF или WebP'];
    }
    
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'Размер файла не должен превышать 5MB'];
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Ошибка при загрузке файла'];
    }
    
    // Проверяем, что это действительно изображение
    $image_info = getimagesize($file['tmp_name']);
    if ($image_info === false) {
        return ['success' => false, 'message' => 'Файл не является изображением'];
    }
    
    try {
        global $pdo;
        
        // Удаляем старый аватар если есть
        $stmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $old_avatar = $stmt->fetchColumn();
        
        if ($old_avatar && file_exists($old_avatar)) {
            unlink($old_avatar);
        }
        
        // Генерируем уникальное имя файла
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'avatar_' . $user_id . '_' . time() . '.' . $extension;
        $filepath = $upload_dir . $filename;
        
        // Перемещаем файл
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            return ['success' => false, 'message' => 'Ошибка при сохранении файла'];
        }
        
        // Оптимизируем изображение
        optimize_image($filepath, $image_info[2]);
        
        // Обновляем путь к аватару в БД
        $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
        $stmt->execute([$filepath, $user_id]);
        
        return ['success' => true, 'avatar_url' => $filepath];
        
    } catch (Exception $e) {
        error_log("Avatar upload error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при загрузке аватара'];
    }
}

/**
 * Оптимизировать изображение
 */
function optimize_image($filepath, $image_type, $max_width = 300, $max_height = 300) {
    // Определяем тип изображения
    switch ($image_type) {
        case IMAGETYPE_JPEG:
            $source = imagecreatefromjpeg($filepath);
            break;
        case IMAGETYPE_PNG:
            $source = imagecreatefrompng($filepath);
            break;
        case IMAGETYPE_GIF:
            $source = imagecreatefromgif($filepath);
            break;
        case IMAGETYPE_WEBP:
            $source = imagecreatefromwebp($filepath);
            break;
        default:
            return false;
    }
    
    if (!$source) {
        return false;
    }
    
    // Получаем размеры
    $width = imagesx($source);
    $height = imagesy($source);
    
    // Вычисляем новые размеры с сохранением пропорций
    $ratio = min($max_width / $width, $max_height / $height);
    
    if ($ratio < 1) {
        $new_width = intval($width * $ratio);
        $new_height = intval($height * $ratio);
        
        // Создаем новое изображение
        $thumb = imagecreatetruecolor($new_width, $new_height);
        
        // Сохраняем прозрачность для PNG и GIF
        if ($image_type == IMAGETYPE_PNG || $image_type == IMAGETYPE_GIF) {
            imagealphablending($thumb, false);
            imagesavealpha($thumb, true);
            $transparent = imagecolorallocatealpha($thumb, 255, 255, 255, 127);
            imagefilledrectangle($thumb, 0, 0, $new_width, $new_height, $transparent);
        }
        
        // Ресайз
        imagecopyresampled($thumb, $source, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
        
        // Сохраняем
        switch ($image_type) {
            case IMAGETYPE_JPEG:
                imagejpeg($thumb, $filepath, 85);
                break;
            case IMAGETYPE_PNG:
                imagepng($thumb, $filepath, 8);
                break;
            case IMAGETYPE_GIF:
                imagegif($thumb, $filepath);
                break;
            case IMAGETYPE_WEBP:
                imagewebp($thumb, $filepath, 85);
                break;
        }
        
        imagedestroy($thumb);
    }
    
    imagedestroy($source);
    return true;
}

// ===================================================================
// ФУНКЦИИ ДЛЯ СТАТИСТИКИ ПРОФИЛЯ
// ===================================================================

/**
 * Получить динамическую статистику пользователя
 */
function get_user_statistics($user_id) {
    global $pdo;
    
    $stats = [];
    
    // Общая статистика задач
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_tasks,
            SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) as completed_tasks,
            SUM(CASE WHEN status = 'progress' THEN 1 ELSE 0 END) as in_progress_tasks,
            SUM(CASE WHEN status = 'planned' THEN 1 ELSE 0 END) as planned_tasks,
            SUM(CASE WHEN deadline < NOW() AND status != 'done' THEN 1 ELSE 0 END) as overdue_tasks
        FROM tasks 
        WHERE (user_id = ? AND type = 'personal') OR (assigned_to = ? AND type = 'project')
    ");
    $stmt->execute([$user_id, $user_id]);
    $task_stats = $stmt->fetch();
    
    $stats['total_tasks'] = (int)$task_stats['total_tasks'];
    $stats['completed_tasks'] = (int)$task_stats['completed_tasks'];
    $stats['in_progress_tasks'] = (int)$task_stats['in_progress_tasks'];
    $stats['planned_tasks'] = (int)$task_stats['planned_tasks'];
    $stats['overdue_tasks'] = (int)$task_stats['overdue_tasks'];
    
    // Процент выполнения
    $stats['completion_rate'] = $stats['total_tasks'] > 0 
        ? round(($stats['completed_tasks'] / $stats['total_tasks']) * 100, 1) 
        : 0;
    
    // Статистика проектов
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as own_projects FROM projects WHERE created_by = ?
    ");
    $stmt->execute([$user_id]);
    $stats['own_projects'] = (int)$stmt->fetchColumn();
    
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT project_id) as member_projects 
        FROM project_members WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $stats['member_projects'] = (int)$stmt->fetchColumn();
    
    // Статистика друзей
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as friends_count FROM friends 
        WHERE (user_id = ? OR friend_id = ?) AND status = 'accepted'
    ");
    $stmt->execute([$user_id, $user_id]);
    $stats['friends_count'] = (int)$stmt->fetchColumn();
    
    // Статистика за последние 7 дней
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as tasks_completed_week FROM tasks 
        WHERE (user_id = ? OR assigned_to = ?) 
        AND status = 'done' 
        AND updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $stmt->execute([$user_id, $user_id]);
    $stats['tasks_completed_week'] = (int)$stmt->fetchColumn();
    
    // Статистика мотивационных сообщений
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as motivation_count FROM motivations WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $stats['motivation_count'] = (int)$stmt->fetchColumn();
    
    return $stats;
}

// ===================================================================
// ФУНКЦИИ ДЛЯ ПОИСКА ПРОЕКТОВ
// ===================================================================

/**
 * Поиск проектов с фильтрами
 */
function search_projects($user_id, $filters = []) {
    global $pdo;
    
    $where = [];
    $params = [];
    $joins = [];
    
    // Базовое условие - пользователь должен иметь доступ к проекту
    $where[] = "(p.created_by = :user_id OR pm.user_id = :user_id2)";
    $params[':user_id'] = $user_id;
    $params[':user_id2'] = $user_id;
    
    $joins[] = "LEFT JOIN project_members pm ON p.id = pm.project_id";
    
    // Поиск по тексту
    if (!empty($filters['search'])) {
        $where[] = "(p.name LIKE :search OR p.description LIKE :search2)";
        $search_term = '%' . $filters['search'] . '%';
        $params[':search'] = $search_term;
        $params[':search2'] = $search_term;
    }
    
    // Фильтр по статусу
    if (!empty($filters['status'])) {
        $where[] = "p.status = :status";
        $params[':status'] = $filters['status'];
    }
    
    // Сортировка
    $order_by = "p.created_at DESC";
    if (!empty($filters['sort'])) {
        switch ($filters['sort']) {
            case 'name_asc':
                $order_by = "p.name ASC";
                break;
            case 'name_desc':
                $order_by = "p.name DESC";
                break;
            case 'updated':
                $order_by = "p.updated_at DESC";
                break;
            case 'tasks':
                $order_by = "p.tasks_count DESC";
                break;
        }
    }
    
    $sql = "SELECT DISTINCT p.*, 
            u.first_name as owner_first_name, 
            u.last_name as owner_last_name
            FROM projects p
            " . implode(' ', $joins) . "
            LEFT JOIN users u ON p.created_by = u.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY $order_by";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    return $stmt->fetchAll();
}

// ===================================================================
// ФУНКЦИИ ДЛЯ СТАТУСОВ ПРОЕКТОВ
// ===================================================================

/**
 * Изменить статус проекта
 */
function change_project_status($project_id, $new_status, $user_id) {
    global $pdo;
    
    $allowed_statuses = ['active', 'archived', 'on_hold', 'completed'];
    
    if (!in_array($new_status, $allowed_statuses)) {
        return ['success' => false, 'message' => 'Недопустимый статус'];
    }
    
    // Проверяем права доступа
    if (!is_project_admin($project_id, $user_id)) {
        return ['success' => false, 'message' => 'У вас нет прав для изменения статуса проекта'];
    }
    
    try {
        $additional_field = '';
        $additional_value = null;
        
        if ($new_status === 'archived') {
            $additional_field = ', archived_at = NOW()';
        } elseif ($new_status === 'completed') {
            $additional_field = ', completed_at = NOW()';
        }
        
        $sql = "UPDATE projects SET status = ?{$additional_field} WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$new_status, $project_id]);
        
        return ['success' => true, 'message' => 'Статус проекта изменен'];
        
    } catch (PDOException $e) {
        error_log("Change project status error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при изменении статуса'];
    }
}

// ===================================================================
// ФУНКЦИИ ДЛЯ ПАГИНАЦИИ
// ===================================================================

/**
 * Универсальная функция пагинации
 */
function paginate($total_items, $current_page = 1, $items_per_page = 20) {
    $total_pages = max(1, ceil($total_items / $items_per_page));
    $current_page = max(1, min($current_page, $total_pages));
    $offset = ($current_page - 1) * $items_per_page;
    
    return [
        'total_items' => $total_items,
        'total_pages' => $total_pages,
        'current_page' => $current_page,
        'items_per_page' => $items_per_page,
        'offset' => $offset,
        'has_previous' => $current_page > 1,
        'has_next' => $current_page < $total_pages,
        'previous_page' => max(1, $current_page - 1),
        'next_page' => min($total_pages, $current_page + 1)
    ];
}

/**
 * Генерация HTML для пагинации
 */
function render_pagination($pagination, $base_url = '') {
    if ($pagination['total_pages'] <= 1) {
        return '';
    }
    
    $html = '<div class="pagination">';
    
    // Previous button
    if ($pagination['has_previous']) {
        $html .= '<a href="' . $base_url . '?page=' . $pagination['previous_page'] . '" class="pagination-btn">&laquo; Назад</a>';
    } else {
        $html .= '<span class="pagination-btn disabled">&laquo; Назад</span>';
    }
    
    // Page numbers
    $start_page = max(1, $pagination['current_page'] - 2);
    $end_page = min($pagination['total_pages'], $pagination['current_page'] + 2);
    
    if ($start_page > 1) {
        $html .= '<a href="' . $base_url . '?page=1" class="pagination-number">1</a>';
        if ($start_page > 2) {
            $html .= '<span class="pagination-dots">...</span>';
        }
    }
    
    for ($i = $start_page; $i <= $end_page; $i++) {
        if ($i == $pagination['current_page']) {
            $html .= '<span class="pagination-number active">' . $i . '</span>';
        } else {
            $html .= '<a href="' . $base_url . '?page=' . $i . '" class="pagination-number">' . $i . '</a>';
        }
    }
    
    if ($end_page < $pagination['total_pages']) {
        if ($end_page < $pagination['total_pages'] - 1) {
            $html .= '<span class="pagination-dots">...</span>';
        }
        $html .= '<a href="' . $base_url . '?page=' . $pagination['total_pages'] . '" class="pagination-number">' . $pagination['total_pages'] . '</a>';
    }
    
    // Next button
    if ($pagination['has_next']) {
        $html .= '<a href="' . $base_url . '?page=' . $pagination['next_page'] . '" class="pagination-btn">Вперед &raquo;</a>';
    } else {
        $html .= '<span class="pagination-btn disabled">Вперед &raquo;</span>';
    }
    
    $html .= '</div>';
    
    return $html;
}

// ===================================================================
// ФУНКЦИИ ДЛЯ ВАЛИДАЦИИ ДЕДЛАЙНОВ
// ===================================================================

/**
 * Проверить и создать напоминания о дедлайнах
 */
function create_deadline_reminders($task_id, $deadline, $assigned_to) {
    global $pdo;
    
    if (!$deadline || !$assigned_to) {
        return false;
    }
    
    try {
        $deadline_time = strtotime($deadline);
        $now = time();
        
        // Удаляем старые напоминания
        $stmt = $pdo->prepare("DELETE FROM deadline_reminders WHERE task_id = ?");
        $stmt->execute([$task_id]);
        
        // Создаем напоминания за 24 часа, 3 часа и 1 час до дедлайна
        $reminder_intervals = [
            24 * 3600, // 24 hours
            3 * 3600,  // 3 hours
            1 * 3600   // 1 hour
        ];
        
        foreach ($reminder_intervals as $interval) {
            $reminder_time = $deadline_time - $interval;
            
            if ($reminder_time > $now) {
                $stmt = $pdo->prepare("INSERT INTO deadline_reminders (task_id, user_id, reminder_time) 
                                      VALUES (?, ?, ?)");
                $stmt->execute([$task_id, $assigned_to, date('Y-m-d H:i:s', $reminder_time)]);
            }
        }
        
        return true;
        
    } catch (PDOException $e) {
        error_log("Create deadline reminders error: " . $e->getMessage());
        return false;
    }
}

/**
 * Валидация дедлайна
 */
function validate_deadline($deadline) {
    if (empty($deadline)) {
        return ['valid' => true]; // Дедлайн необязателен
    }
    
    $deadline_time = strtotime($deadline);
    
    if ($deadline_time === false) {
        return ['valid' => false, 'error' => 'Неверный формат даты'];
    }
    
    $now = time();
    $min_deadline = $now + 3600; // Минимум через 1 час
    $max_deadline = $now + (365 * 24 * 3600); // Максимум через 1 год
    
    if ($deadline_time < $min_deadline) {
        return ['valid' => false, 'error' => 'Дедлайн должен быть не ранее чем через 1 час'];
    }
    
    if ($deadline_time > $max_deadline) {
        return ['valid' => false, 'error' => 'Дедлайн не может быть более чем через 1 год'];
    }
    
    return ['valid' => true, 'deadline' => date('Y-m-d H:i:s', $deadline_time)];
}

// ===================================================================
// ФУНКЦИИ ДЛЯ ЛОГИРОВАНИЯ ОШИБОК
// ===================================================================

/**
 * Логировать AJAX ошибку
 */
function log_ajax_error($error_type, $error_message, $stack_trace = null, $user_id = null) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO system_error_log 
                              (user_id, error_type, error_message, stack_trace, request_url, request_method, user_agent, ip_address) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $user_id,
            $error_type,
            $error_message,
            $stack_trace,
            $_SERVER['REQUEST_URI'] ?? null,
            $_SERVER['REQUEST_METHOD'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null,
            $_SERVER['REMOTE_ADDR'] ?? null
        ]);
        
        return true;
        
    } catch (PDOException $e) {
        error_log("Error logging failed: " . $e->getMessage());
        return false;
    }
}

?>
