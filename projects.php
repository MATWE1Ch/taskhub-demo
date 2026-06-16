<?php
// projects.php - Проекты компании
require_once 'config/config.php';
require_once 'config/functions.php';

// Проверяем авторизацию
require_login();

// Получаем данные текущего пользователя
$user = get_current_user_data();
if (!$user) {
    session_destroy();
    redirect('auth.php');
}

// Параметры фильтрации и пагинации
$search = sanitize($_GET['search'] ?? '');
$status_filter = sanitize($_GET['status'] ?? 'all');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 12; // Проектов на страницу

// Получаем все проекты компании с фильтрацией
try {
    global $pdo;
    
    // Базовый запрос
    $where_conditions = [];
    $params = [];
    
    // Фильтр по поиску
    if (!empty($search)) {
        $where_conditions[] = "(p.name LIKE :search OR p.description LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }
    
    // Фильтр по статусу
    if ($status_filter !== 'all') {
        $where_conditions[] = "p.status = :status";
        $params[':status'] = $status_filter;
    }
    
    $where_sql = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // Подсчет общего количества проектов
    $count_sql = "SELECT COUNT(*) FROM projects p $where_sql";
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);
    $total_projects = $count_stmt->fetchColumn();
    $total_pages = ceil($total_projects / $per_page);
    
    // Получаем проекты с пагинацией
    $offset = ($page - 1) * $per_page;
    $sql = "SELECT p.*, u.first_name, u.last_name,
            (SELECT COUNT(*) FROM project_members pm WHERE pm.project_id = p.id) as members_count,
            (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.type = 'project') as tasks_count
            FROM projects p 
            LEFT JOIN users u ON p.created_by = u.id 
            $where_sql
            ORDER BY p.created_at DESC
            LIMIT :limit OFFSET :offset";
    
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $projects = $stmt->fetchAll();
    
    // Получаем общие задачи (проектные) 
    $tasks_sql = "SELECT t.*, p.name as project_name, u.first_name, u.last_name 
                 FROM tasks t 
                 LEFT JOIN projects p ON t.project_id = p.id 
                 LEFT JOIN users u ON t.assigned_to = u.id 
                 WHERE t.type = 'project' 
                 ORDER BY t.created_at DESC";
    $tasks_stmt = $pdo->prepare($tasks_sql);
    $tasks_stmt->execute();
    $project_tasks = $tasks_stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $projects = [];
    $project_tasks = [];
    $total_projects = 0;
    $total_pages = 0;
}

// Обработка создания нового проекта
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_project'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Ошибка безопасности';
    } else {
        $name = sanitize($_POST['name'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        
        if (empty($name)) {
            $errors[] = 'Название проекта обязательно';
        } else {
            try {
                $sql = "INSERT INTO projects (name, description, created_by) 
                        VALUES (:name, :description, :user_id)";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':name' => $name,
                    ':description' => $description,
                    ':user_id' => $user['id']
                ]);
                
                $success = 'Проект успешно создан!';
                redirect('projects.php'); // Перезагружаем страницу
                
            } catch (PDOException $e) {
                error_log("Project creation error: " . $e->getMessage());
                $errors[] = 'Ошибка при создании проекта';
            }
        }
    }
}
// Обработка обновления проекта (только создатель)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_project'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $project_id = (int)($_POST['project_id'] ?? 0);
    $name = sanitize($_POST['name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');

    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Ошибка безопасности';
    } elseif ($project_id <= 0) {
        $errors[] = 'Неверный проект';
    } elseif (empty($name)) {
        $errors[] = 'Название проекта обязательно';
    } else {
        try {
            // Проверяем владение
            $check = $pdo->prepare('SELECT created_by FROM projects WHERE id = :id');
            $check->execute([':id' => $project_id]);
            $row = $check->fetch();

            if (!$row || (int)$row['created_by'] !== (int)$user['id']) {
                $errors[] = 'У вас нет прав для редактирования этого проекта';
            } else {
                $upd = $pdo->prepare('UPDATE projects SET name = :name, description = :description WHERE id = :id AND created_by = :user_id');
                $upd->execute([
                    ':name' => $name,
                    ':description' => $description,
                    ':id' => $project_id,
                    ':user_id' => $user['id']
                ]);
                $success = 'Проект обновлен!';
                redirect('projects.php');
            }
        } catch (PDOException $e) {
            error_log('Project update error: ' . $e->getMessage());
            $errors[] = 'Ошибка при обновлении проекта';
        }
    }
}
// Обработка удаления проекта
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_project'])) {
    $project_id = $_POST['project_id'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Ошибка безопасности';
        exit;
    }
    
    if ($project_id) {
        try {
            // Сначала проверяем, есть ли задачи в проекте
            $check_sql = "SELECT COUNT(*) as task_count FROM tasks WHERE project_id = :project_id";
            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->execute([':project_id' => $project_id]);
            $task_count = $check_stmt->fetch()['task_count'];
            
            if ($task_count > 0) {
                $errors[] = 'Нельзя удалить проект с задачами. Сначала удалите или переместите задачи.';
            } else {
                $sql = "DELETE FROM projects WHERE id = :id AND created_by = :user_id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':id' => $project_id,
                    ':user_id' => $user['id']
                ]);
                
                $success = 'Проект успешно удален!';
                redirect('projects.php');
            }
            
        } catch (PDOException $e) {
            error_log("Project deletion error: " . $e->getMessage());
            $errors[] = 'Ошибка при удалении проекта';
        }
    }
    exit;
}

// Обработка добавления участника в проект
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_member'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $project_id = (int)($_POST['project_id'] ?? 0);
    $friend_id = (int)($_POST['friend_id'] ?? 0);
    
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Ошибка безопасности';
    } else {
        $result = add_project_member($project_id, $friend_id, $user['id']);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Обработка удаления участника из проекта
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_member'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $project_id = (int)($_POST['project_id'] ?? 0);
    $member_id = (int)($_POST['member_id'] ?? 0);
    
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Ошибка безопасности';
    } else {
        $result = remove_project_member($project_id, $member_id, $user['id']);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Обработка назначения соавладельца
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_co_owner'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $project_id = (int)($_POST['project_id'] ?? 0);
    $member_id = (int)($_POST['member_id'] ?? 0);
    
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Ошибка безопасности';
    } else {
        $result = set_co_owner($project_id, $member_id, $user['id']);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Обработка снятия роли соавладельца
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_co_owner'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $project_id = (int)($_POST['project_id'] ?? 0);
    $member_id = (int)($_POST['member_id'] ?? 0);
    
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Ошибка безопасности';
    } else {
        $result = remove_co_owner($project_id, $member_id, $user['id']);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Получаем список друзей для добавления в проекты
$friends = get_friends($user['id']);

$csrf_token = generate_csrf_token();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaskHub - Проекты</title>
    <meta name="csrf-token" content="<?php echo htmlspecialchars($csrf_token); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <a href="index.php" class="logo">TaskHub</a>
            <nav class="nav">
                <a href="index.php" class="nav-link">Мои задачи</a>
                <a href="board.php" class="nav-link">Доска</a>
                <a href="projects.php" class="nav-link active">Проекты</a>
                <a href="friends.php" class="nav-link">Друзья</a>
                <a href="motivation.php" class="nav-link">Мотивация</a>
            </nav>
            <a href="profile.php" class="user-profile">
                <img src="assets/images/profile-circle-svgrepo-com.svg" alt="Профиль" class="user-avatar">
                <span class="user-name"><?php echo htmlspecialchars($user['first_name']); ?></span>
            </a>
            <button class="menu-toggle" aria-label="Открыть меню">
                <i class='bx bx-menu'></i>
            </button>
        </div>
    </header>
<!-- Мобильное меню -->
<div class="mobile-menu" id="mobileMenu">
    <div class="mobile-menu-content">
        <div class="mobile-menu-header">
            <h3>Меню</h3>
            <button class="mobile-menu-close">&times;</button>
        </div>
        
        <nav class="mobile-nav">
            <a href="index.php" class="mobile-nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">
                <i class='bx bx-task'></i>
                Мои задачи
            </a>
            <a href="board.php" class="mobile-nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'board.php' ? 'active' : ''; ?>">
                <i class='bx bx-board'></i>
                Доска
            </a>
            <a href="projects.php" class="mobile-nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'projects.php' ? 'active' : ''; ?>">
                <i class='bx bx-folder'></i>
                Проекты
            </a>
            <a href="friends.php" class="mobile-nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'friends.php' ? 'active' : ''; ?>">
                <i class='bx bx-user-plus'></i>
                Друзья
            </a>
            <a href="motivation.php" class="mobile-nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'motivation.php' ? 'active' : ''; ?>">
                <i class='bx bx-trophy'></i>
                Мотивация
            </a>
        </nav>
        
        <div class="mobile-user-section">
            <?php if (isset($user) && $user): ?>
                <a href="profile.php" class="mobile-user-profile">
                    <img src="assets/images/avatar-placeholder.png" alt="Профиль" class="mobile-user-avatar">
                    <div class="mobile-user-info">
                        <div class="mobile-user-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                        <div class="mobile-user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                    </div>
                </a>
                <a href="profile.php?logout=true" class="mobile-nav-link">
                    <i class='bx bx-log-out'></i>
                    Выйти
                </a>
            <?php else: ?>
                <div class="mobile-auth-buttons">
                    <a href="auth.php?action=login" class="btn btn-primary" style="width: 100%; justify-content: center;">
                        <i class='bx bx-log-in'></i>
                        Войти
                    </a>
                    <a href="auth.php?action=register" class="btn btn-secondary" style="width: 100%; justify-content: center;">
                        <i class='bx bx-user-plus'></i>
                        Регистрация
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
    <main class="main">
        <div class="container">
        <div class="page-header">
    <h1 class="page-title">Проекты компании</h1>
    <button class="btn btn-primary" id="openProjectModalBtn">
    <i class='bx bx-plus'></i> Новый проект
</button>
</div>

            <!-- Вывод сообщений -->
            <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <p><?php echo htmlspecialchars($success); ?></p>
            </div>
            <?php endif; ?>

            <!-- Панель фильтров и поиска -->
            <div class="filters-panel">
                <form method="GET" action="projects.php" class="filters-form" id="filtersForm">
                    <div class="search-box">
                        <i class='bx bx-search'></i>
                        <input type="text" 
                               name="search" 
                               id="searchInput"
                               placeholder="Поиск проектов..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <select name="status" id="statusFilter" onchange="this.form.submit()">
                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Все статусы</option>
                            <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Активные</option>
                            <option value="paused" <?php echo $status_filter === 'paused' ? 'selected' : ''; ?>>На паузе</option>
                            <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Завершенные</option>
                        </select>
                    </div>
                    
                    <?php if (!empty($search) || $status_filter !== 'all'): ?>
                    <a href="projects.php" class="btn btn-secondary btn-sm">
                        <i class='bx bx-x'></i> Сбросить
                    </a>
                    <?php endif; ?>
                </form>
                
                <div class="results-info">
                    <span>Найдено проектов: <strong><?php echo $total_projects; ?></strong></span>
                </div>
            </div>

            <!-- Сетка проектов -->
            <div class="projects-grid" id="projectsGrid">
                <?php if (empty($projects)): ?>
                    <div class="empty-state">
                        <i class='bx bx-folder'></i>
                        <h3>Проектов пока нет</h3>
                        <p>Создайте первый проект для вашей команды</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($projects as $project): ?>
                    <div class="project-card" data-status="<?php echo $project['status']; ?>">
                        <div class="project-header">
                            <h3 class="project-title"><?php echo htmlspecialchars($project['name']); ?></h3>
                            <span class="project-status status-<?php echo $project['status']; ?>">
                                <?php 
                                $status_names = [
                                    'active' => 'Активный',
                                    'completed' => 'Завершен',
                                    'archived' => 'В архиве'
                                ];
                                echo $status_names[$project['status']];
                                ?>
                            </span>
                        </div>
                        
                        <?php if (!empty($project['description'])): ?>
                            <p class="project-description"><?php echo htmlspecialchars($project['description']); ?></p>
                        <?php endif; ?>
                        
                        <div class="project-stats">
                            <div class="stat">
                                <i class='bx bx-task'></i>
                                <span>
                                    <?php 
                                    $task_count = 0;
                                    foreach ($project_tasks as $task) {
                                        if ($task['project_id'] == $project['id']) {
                                            $task_count++;
                                        }
                                    }
                                    echo $task_count . ' задач';
                                    ?>
                                </span>
                            </div>
                            <div class="stat">
                                <i class='bx bx-user'></i>
                                <span><?php echo htmlspecialchars($project['first_name'] . ' ' . $project['last_name']); ?></span>
                            </div>
                            <div class="stat">
                                <i class='bx bx-calendar'></i>
                                <span><?php echo date('d.m.Y', strtotime($project['created_at'])); ?></span>
                            </div>
                        </div>
                        
                        <?php 
                        // Получаем участников проекта
                        $members = get_project_members($project['id']);
                        ?>
                        
                        <?php if (!empty($members)): ?>
                        <div class="project-members">
                            <h4 style="font-size: 14px; margin: 10px 0 5px 0; color: #666;">Участники:</h4>
                            <div style="display: flex; flex-wrap: wrap; gap: 5px;">
                                <?php foreach ($members as $member): ?>
                                <span class="member-badge" title="<?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>">
                                    <i class='bx bx-user'></i>
                                    <?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name'][0] . '.'); ?>
                                </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="project-actions">
                            <button class="btn btn-secondary" onclick="viewProject(<?php echo $project['id']; ?>)">
                                <i class='bx bx-show'></i> Просмотр
                            </button>
                            <?php 
                            // Проверяем, является ли пользователь владельцем или соавладельцем
                            $is_owner = ((int)$project['created_by'] === (int)$user['id']);
                            $is_admin = $is_owner || is_project_admin($project['id'], $user['id']);
                            ?>
                            <?php if ($is_admin): ?>
                            <button class="btn btn-primary" onclick="openManageMembersModal(<?php echo $project['id']; ?>, '<?php echo htmlspecialchars($project['name']); ?>')">
                                <i class='bx bx-user-plus'></i> Участники
                            </button>
                            <button class="btn btn-primary" onclick="openEditProjectModal(<?php echo $project['id']; ?>, <?php echo htmlspecialchars(json_encode($project['name']), ENT_QUOTES); ?>, <?php echo htmlspecialchars(json_encode($project['description']), ENT_QUOTES); ?>)">
                                <i class='bx bx-edit'></i> Редактировать
                            </button>
                            <?php endif; ?>
                            <?php if ($is_owner): ?>
                            <button class="btn btn-danger" onclick="deleteProject(<?php echo $project['id']; ?>, '<?php echo htmlspecialchars($project['name']); ?>')">
                                <i class='bx bx-trash'></i> Удалить
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Пагинация -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $status_filter !== 'all' ? '&status=' . urlencode($status_filter) : ''; ?>" 
                   class="pagination-btn">
                    <i class='bx bx-chevron-left'></i> Назад
                </a>
                <?php endif; ?>
                
                <div class="pagination-numbers">
                    <?php
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);
                    
                    if ($start > 1): ?>
                        <a href="?page=1<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $status_filter !== 'all' ? '&status=' . urlencode($status_filter) : ''; ?>" 
                           class="pagination-number">1</a>
                        <?php if ($start > 2): ?>
                            <span class="pagination-dots">...</span>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <?php for ($i = $start; $i <= $end; $i++): ?>
                        <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $status_filter !== 'all' ? '&status=' . urlencode($status_filter) : ''; ?>" 
                           class="pagination-number <?php echo $i === $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($end < $total_pages): ?>
                        <?php if ($end < $total_pages - 1): ?>
                            <span class="pagination-dots">...</span>
                        <?php endif; ?>
                        <a href="?page=<?php echo $total_pages; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $status_filter !== 'all' ? '&status=' . urlencode($status_filter) : ''; ?>" 
                           class="pagination-number"><?php echo $total_pages; ?></a>
                    <?php endif; ?>
                </div>
                
                <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $status_filter !== 'all' ? '&status=' . urlencode($status_filter) : ''; ?>" 
                   class="pagination-btn">
                    Вперед <i class='bx bx-chevron-right'></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Список задач проектов -->
            <div class="section-header">
                <h2>Задачи проектов</h2>
            </div>

            <div class="tasks-list">
                <?php if (empty($project_tasks)): ?>
                    <div class="empty-state">
                        <i class='bx bx-task'></i>
                        <h3>Задач в проектах пока нет</h3>
                        <p>Начните добавлять задачи к проектам</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($project_tasks as $task): ?>
                    <div class="task-card" data-priority="<?php echo $task['priority']; ?>" data-status="<?php echo $task['status']; ?>">
                        <div class="task-content">
                            <h3 class="task-title"><?php echo htmlspecialchars($task['title']); ?></h3>
                            <?php if (!empty($task['description'])): ?>
                                <p class="task-description"><?php echo htmlspecialchars($task['description']); ?></p>
                            <?php endif; ?>
                            <div class="task-meta">
                                <span class="task-project"><?php echo htmlspecialchars($task['project_name']); ?></span>
                                <span class="task-priority priority-<?php echo $task['priority']; ?>">
                                    <?php 
                                    $priority_names = ['high' => 'Высокий', 'medium' => 'Средний', 'low' => 'Низкий'];
                                    echo $priority_names[$task['priority']];
                                    ?>
                                </span>
                                <?php if ($task['assigned_to']): ?>
                                    <span class="task-assignee">
                                        <i class='bx bx-user'></i>
                                        <?php echo htmlspecialchars($task['first_name'] . ' ' . $task['last_name']); ?>
                                    </span>
                                <?php endif; ?>
                                <?php if ($task['deadline']): ?>
                                    <span class="task-deadline">
                                        <i class='bx bx-calendar'></i> 
                                        <?php echo date('d.m.Y', strtotime($task['deadline'])); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="task-actions">
                            <span class="task-status status-<?php echo $task['status']; ?>">
                                <?php 
                                $status_names = [
                                    'planned' => 'В плане',
                                    'progress' => 'В работе', 
                                    'done' => 'Готово'
                                ];
                                echo $status_names[$task['status']];
                                ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Модальное окно создания проекта -->
    <div class="modal" id="projectModal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Создать новый проект</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form id="projectForm" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="create_project" value="1">
                
                <div class="form-group">
                    <label for="projectName">Название проекта *</label>
                    <input type="text" id="projectName" name="name" required placeholder="Введите название проекта">
                </div>
                
                <div class="form-group">
                    <label for="projectDescription">Описание проекта</label>
                    <textarea id="projectDescription" name="description" rows="3" placeholder="Описание проекта (необязательно)"></textarea>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" id="cancelProject">Отмена</button>
                    <button type="submit" class="btn btn-primary">Создать проект</button>
                </div>
            </form>
        </div>
    </div>
<!-- Модальное окно создания проекта -->


<script>
// Простой и понятный JavaScript прямо в HTML
document.addEventListener('DOMContentLoaded', function() {
    console.log('Projects page loaded');
    
    // Элементы
    const openBtn = document.getElementById('openProjectModalBtn');
    const modal = document.getElementById('projectModal');
    const closeBtn = document.getElementById('modalClose');
    const cancelBtn = document.getElementById('cancelProject');
    const form = document.getElementById('projectForm');
    
    // Открытие модального окна
    if (openBtn && modal) {
        openBtn.addEventListener('click', function() {
            console.log('Opening modal');
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            
            // Фокус на поле ввода
            const nameInput = document.getElementById('projectName');
            if (nameInput) {
                setTimeout(() => nameInput.focus(), 100);
            }
        });
    } else {
        console.error('Open button or modal not found');
    }
    
    // Закрытие модального окна
    function closeModal() {
        console.log('Closing modal');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
            
            // Очистка формы
            if (form) {
                form.reset();
            }
        }
    }
    
    // Вешаем обработчики закрытия
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    
    // Закрытие по клику вне окна
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeModal();
            }
        });
    }
    
    // Закрытие по ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal && modal.style.display === 'flex') {
            closeModal();
        }
    });
    
    // Редактирование проекта реализовано через модальное окно (см. projects.js)

    // Валидация формы
    if (form) {
        form.addEventListener('submit', function(e) {
            const nameInput = document.getElementById('projectName');
            if (nameInput && !nameInput.value.trim()) {
                e.preventDefault();
                alert('Название проекта обязательно!');
                nameInput.focus();
            }
        });
    }
    
});
</script>
    <!-- Модальное окно редактирования проекта -->
    <div class="modal" id="editProjectModal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Редактировать проект</h3>
                <button class="modal-close" data-edit-close>&times;</button>
            </div>
            <form id="editProjectForm" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="update_project" value="1">
                <input type="hidden" name="project_id" id="editProjectId" value="">
                
                <div class="form-group">
                    <label for="editProjectName">Название проекта *</label>
                    <input type="text" id="editProjectName" name="name" required placeholder="Введите название проекта">
                </div>
                
                <div class="form-group">
                    <label for="editProjectDescription">Описание проекта</label>
                    <textarea id="editProjectDescription" name="description" rows="3" placeholder="Описание проекта (необязательно)"></textarea>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" id="editCancelProject">Отмена</button>
                    <button type="submit" class="btn btn-primary">Сохранить</button>
                </div>
            </form>
        </div>
    </div>
    <!-- Модальное окно управления участниками -->
    <div class="modal" id="manageMembersModal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="membersModalTitle">Управление участниками</h3>
                <button class="modal-close" onclick="closeManageMembersModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <!-- Добавление участника -->
                <?php if (!empty($friends)): ?>
                <div class="form-section">
                    <h4>Добавить участника</h4>
                    <form method="POST" id="addMemberForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="add_member" value="1">
                        <input type="hidden" name="project_id" id="addMemberProjectId" value="">
                        
                        <div class="form-group">
                            <label for="friendSelect">Выберите друга:</label>
                            <select name="friend_id" id="friendSelect" class="modal-select" required>
                                <option value="">-- Выберите друга --</option>
                                <?php foreach ($friends as $friend): ?>
                                <option value="<?php echo $friend['id']; ?>">
                                    <?php echo htmlspecialchars($friend['first_name'] . ' ' . $friend['last_name']); ?>
                                    (ID: <?php echo $friend['id']; ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class='bx bx-user-plus'></i> Добавить
                        </button>
                    </form>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class='bx bx-user-plus'></i>
                    <p>У вас нет друзей для добавления в проект</p>
                    <a href="friends.php" class="btn btn-primary">Добавить друзей</a>
                </div>
                <?php endif; ?>
                
                <!-- Список текущих участников -->
                <div class="form-section" id="currentMembersSection">
                    <h4>Текущие участники</h4>
                    <div id="membersList">
                        <!-- Будет заполнено JavaScript -->
                    </div>
                </div>
            </div>
            
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeManageMembersModal()">Закрыть</button>
            </div>
        </div>
    </div>

    <footer class="footer">
        <div class="container">
            <p>© 2024 TaskHub. Slade Digital Practice.</p>
        </div>
    </footer>

    <script src="assets/js/projects.js"></script>
    <script src="assets/js/script.js"></script>
    <!-- Подключаем систему уведомлений -->
<script src="assets/js/notifications.js"></script>

<!-- Инициализируем уведомления из PHP -->
<?php if (!empty($success)): ?>
<script>
    notifications.success('<?php echo addslashes($success); ?>');
</script>
<?php endif; ?>

<?php if (!empty($errors)): ?>
<script>
    <?php foreach ($errors as $error): ?>
        notifications.error('<?php echo addslashes($error); ?>');
    <?php endforeach; ?>
</script>
<?php endif; ?>
</body>
</html>