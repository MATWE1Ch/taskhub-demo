<?php
// project_view.php - Просмотр проекта и управление задачами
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

$errors = [];
$success = '';

// Получаем ID проекта
$project_id = (int)($_GET['id'] ?? 0);

if ($project_id <= 0) {
    redirect('projects.php');
}

// Получаем проект с проверкой доступа
$project = get_project_with_access($project_id, $user['id']);

if (!$project) {
    $_SESSION['error'] = 'Проект не найден или у вас нет доступа';
    redirect('projects.php');
}

// Проверяем, является ли пользователь владельцем
$is_owner = ($project['created_by'] == $user['id']);
$user_role = $project['user_role'] ?? 'member';

// Получаем участников проекта
$members = get_project_members($project_id);

// Получаем список всех участников и владельца для назначения задач
$assignable_users = [];
// Добавляем владельца
$owner = get_user_by_id($project['created_by']);
if ($owner) {
    $assignable_users[] = $owner;
}
// Добавляем участников
foreach ($members as $member) {
    $assignable_users[] = $member;
}

// Обработка создания задачи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_task'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Ошибка безопасности';
    } else {
        $data = [
            'title' => sanitize($_POST['title'] ?? ''),
            'description' => sanitize($_POST['description'] ?? ''),
            'priority' => sanitize($_POST['priority'] ?? 'medium'),
            'deadline' => sanitize($_POST['deadline'] ?? ''),
            'assigned_to' => (int)($_POST['assigned_to'] ?? 0) ?: null
        ];
        
        $result = create_project_task($project_id, $user['id'], $data);
        if ($result['success']) {
            $success = $result['message'];
            redirect('project_view.php?id=' . $project_id);
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Обработка обновления задачи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_task'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $task_id = (int)($_POST['task_id'] ?? 0);
    
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Ошибка безопасности';
    } else {
        $data = [
            'title' => sanitize($_POST['title'] ?? ''),
            'description' => sanitize($_POST['description'] ?? ''),
            'priority' => sanitize($_POST['priority'] ?? 'medium'),
            'status' => sanitize($_POST['status'] ?? 'planned'),
            'deadline' => sanitize($_POST['deadline'] ?? ''),
            'assigned_to' => (int)($_POST['assigned_to'] ?? 0) ?: null
        ];
        
        $result = update_project_task($task_id, $user['id'], $data);
        if ($result['success']) {
            $success = $result['message'];
            redirect('project_view.php?id=' . $project_id);
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Обработка удаления задачи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_task'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $task_id = (int)($_POST['task_id'] ?? 0);
    
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Ошибка безопасности';
    } else {
        $result = delete_project_task($task_id, $user['id']);
        if ($result['success']) {
            $success = $result['message'];
            redirect('project_view.php?id=' . $project_id);
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Обработка изменения статуса задачи (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $task_id = (int)($_POST['task_id'] ?? 0);
    $new_status = $_POST['status'] ?? '';
    
    if (!validate_csrf_token($csrf_token)) {
        json_response(['success' => false, 'error' => 'CSRF'], 403);
    }
    
    $result = update_task_status($task_id, $user['id'], $new_status);
    json_response($result);
}

// Получаем задачи проекта
$tasks = get_project_tasks($project_id);

// Получаем статистику
$stats = get_project_stats($project_id);

$csrf_token = generate_csrf_token();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($project['name']); ?> - TaskHub</title>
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

    <main class="main">
        <div class="container">
            <!-- Хлебные крошки -->
            <div class="breadcrumbs">
                <a href="projects.php"><i class='bx bx-folder'></i> Проекты</a>
                <span>/</span>
                <span><?php echo htmlspecialchars($project['name']); ?></span>
            </div>

            <!-- Заголовок проекта -->
            <div class="project-header-view">
                <div class="project-header-info">
                    <h1 class="project-title-large"><?php echo htmlspecialchars($project['name']); ?></h1>
                    <?php if (!empty($project['description'])): ?>
                        <p class="project-description-large"><?php echo htmlspecialchars($project['description']); ?></p>
                    <?php endif; ?>
                    <div class="project-meta-info">
                        <span class="meta-item">
                            <i class='bx bx-user'></i>
                            Владелец: <?php echo htmlspecialchars($project['first_name'] . ' ' . $project['last_name']); ?>
                        </span>
                        <span class="meta-item">
                            <i class='bx bx-calendar'></i>
                            Создан: <?php echo date('d.m.Y', strtotime($project['created_at'])); ?>
                        </span>
                        <span class="meta-item">
                            <i class='bx bx-shield'></i>
                            Ваша роль: <?php echo $is_owner ? 'Владелец' : 'Участник'; ?>
                        </span>
                    </div>
                </div>
                <div class="project-header-actions">
                    <a href="projects.php" class="btn btn-secondary">
                        <i class='bx bx-arrow-back'></i> К проектам
                    </a>
                    <?php if ($is_owner): ?>
                    <button class="btn btn-primary" onclick="openManageMembersModal(<?php echo $project_id; ?>, '<?php echo htmlspecialchars($project['name']); ?>')">
                        <i class='bx bx-user-plus'></i> Участники
                    </button>
                    <?php endif; ?>
                </div>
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

            <!-- Статистика проекта -->
            <div class="project-stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <i class='bx bx-task'></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $stats['total_tasks']; ?></div>
                        <div class="stat-label">Всего задач</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                        <i class='bx bx-time'></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $stats['in_progress_tasks']; ?></div>
                        <div class="stat-label">В работе</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                        <i class='bx bx-check-circle'></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $stats['completed_tasks']; ?></div>
                        <div class="stat-label">Завершено</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                        <i class='bx bx-error'></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $stats['overdue_tasks']; ?></div>
                        <div class="stat-label">Просрочено</div>
                    </div>
                </div>
            </div>

            <!-- Участники проекта -->
            <?php if (!empty($assignable_users)): ?>
            <div class="project-section">
                <h3 class="section-title">Участники проекта (<?php echo count($assignable_users); ?>)</h3>
                <div class="members-grid">
                    <?php foreach ($assignable_users as $member): ?>
                    <div class="member-card-small">
                        <div class="member-avatar-small">
                            <img src="assets/images/profile-circle-svgrepo-com.svg" alt="Avatar">
                        </div>
                        <div class="member-info-small">
                            <div class="member-name-small">
                                <?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>
                            </div>
                            <?php if ($member['id'] == $project['created_by']): ?>
                                <span class="member-role-badge owner">Владелец</span>
                            <?php else: ?>
                                <span class="member-role-badge">Участник</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Задачи проекта -->
            <div class="project-section">
                <div class="section-header-flex">
                    <h3 class="section-title">Задачи проекта</h3>
                    <?php if ($is_owner): ?>
                    <button class="btn btn-primary" id="addTaskBtn">
                        <i class='bx bx-plus'></i> Добавить задачу
                    </button>
                    <?php endif; ?>
                </div>

                <?php if (empty($tasks)): ?>
                    <div class="empty-state">
                        <i class='bx bx-task'></i>
                        <h3>Задач пока нет</h3>
                        <p>Создайте первую задачу для проекта</p>
                    </div>
                <?php else: ?>
                    <div class="tasks-kanban">
                        <!-- Запланированные -->
                        <div class="kanban-column">
                            <div class="kanban-header">
                                <h4>Запланированы</h4>
                                <span class="task-count"><?php echo $stats['planned_tasks']; ?></span>
                            </div>
                            <div class="kanban-tasks">
                                <?php foreach ($tasks as $task): ?>
                                    <?php if ($task['status'] === 'planned'): ?>
                                        <?php include 'task_card_template.php'; ?>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- В работе -->
                        <div class="kanban-column">
                            <div class="kanban-header">
                                <h4>В работе</h4>
                                <span class="task-count"><?php echo $stats['in_progress_tasks']; ?></span>
                            </div>
                            <div class="kanban-tasks">
                                <?php foreach ($tasks as $task): ?>
                                    <?php if ($task['status'] === 'progress'): ?>
                                        <?php include 'task_card_template.php'; ?>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Завершено -->
                        <div class="kanban-column">
                            <div class="kanban-header">
                                <h4>Завершено</h4>
                                <span class="task-count"><?php echo $stats['completed_tasks']; ?></span>
                            </div>
                            <div class="kanban-tasks">
                                <?php foreach ($tasks as $task): ?>
                                    <?php if ($task['status'] === 'done'): ?>
                                        <?php include 'task_card_template.php'; ?>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Модальное окно создания/редактирования задачи -->
    <div class="modal" id="taskModal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="taskModalTitle">Добавить задачу</h3>
                <button class="modal-close" onclick="closeTaskModal()">&times;</button>
            </div>
            <form method="POST" id="taskForm">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="create_task" value="1" id="taskFormAction">
                <input type="hidden" name="task_id" value="" id="taskFormId">
                
                <div class="form-group">
                    <label for="taskTitle">Название задачи *</label>
                    <input type="text" id="taskTitle" name="title" required placeholder="Введите название задачи" class="modal-input">
                </div>
                
                <div class="form-group">
                    <label for="taskDescription">Описание</label>
                    <textarea id="taskDescription" name="description" rows="3" placeholder="Описание задачи" class="modal-textarea"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="taskPriority">Приоритет</label>
                        <select id="taskPriority" name="priority" class="modal-select">
                            <option value="high">Высокий</option>
                            <option value="medium" selected>Средний</option>
                            <option value="low">Низкий</option>
                        </select>
                    </div>
                    
                    <div class="form-group" id="taskStatusGroup" style="display: none;">
                        <label for="taskStatus">Статус</label>
                        <select id="taskStatus" name="status" class="modal-select">
                            <option value="planned">Запланирована</option>
                            <option value="progress">В работе</option>
                            <option value="done">Готово</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="taskDeadline">Срок выполнения</label>
                        <input type="date" id="taskDeadline" name="deadline" class="modal-input">
                    </div>
                    
                    <div class="form-group">
                        <label for="taskAssignee">Исполнитель</label>
                        <select id="taskAssignee" name="assigned_to" class="modal-select">
                            <option value="">Не назначен</option>
                            <?php foreach ($assignable_users as $assignee): ?>
                            <option value="<?php echo $assignee['id']; ?>">
                                <?php echo htmlspecialchars($assignee['first_name'] . ' ' . $assignee['last_name']); ?>
                                <?php if ($assignee['id'] == $project['created_by']): ?>(Владелец)<?php endif; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeTaskModal()">Отмена</button>
                    <button type="submit" class="btn btn-primary" id="taskSubmitBtn">Создать задачу</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Модальное окно управления участниками (копия из projects.php) -->
    <div class="modal" id="manageMembersModal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="membersModalTitle">Управление участниками</h3>
                <button class="modal-close" onclick="closeManageMembersModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <p style="text-align: center; color: var(--muted);">
                    <a href="projects.php" class="btn btn-primary">Управление участниками в списке проектов</a>
                </p>
            </div>
            
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeManageMembersModal()">Закрыть</button>
            </div>
        </div>
    </div>

    <footer class="footer">
        <div class="container">
            <p>© 2025 TaskHub</p>
        </div>
    </footer>

    <script src="project_view.js"></script>
    <script src="assets/js/script.js"></script>
    <script src="assets/js/notifications.js"></script>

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

