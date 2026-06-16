<?php
// friends.php - Управление друзьями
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

// Обработка отправки запроса в друзья
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_request'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Ошибка безопасности';
    } else {
        $friend_id = (int)($_POST['friend_id'] ?? 0);
        
        if ($friend_id === $user['id']) {
            $errors[] = 'Вы не можете добавить себя в друзья';
        } elseif ($friend_id > 0) {
            $result = send_friend_request($user['id'], $friend_id);
            if ($result['success']) {
                $success = $result['message'];
            } else {
                $errors[] = $result['message'];
            }
        } else {
            $errors[] = 'Неверный ID пользователя';
        }
    }
}

// Обработка принятия запроса
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accept_request'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Ошибка безопасности';
    } else {
        $request_id = (int)($_POST['request_id'] ?? 0);
        $result = accept_friend_request($user['id'], $request_id);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Обработка отклонения запроса
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_request'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Ошибка безопасности';
    } else {
        $request_id = (int)($_POST['request_id'] ?? 0);
        $result = reject_friend_request($user['id'], $request_id);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Обработка удаления друга
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_friend'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Ошибка безопасности';
    } else {
        $friend_id = (int)($_POST['friend_id'] ?? 0);
        $result = remove_friend($user['id'], $friend_id);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Обработка отмены исходящего запроса
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_request'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Ошибка безопасности';
    } else {
        $request_id = (int)($_POST['request_id'] ?? 0);
        // Используем функцию reject, но от имени отправителя
        global $pdo;
        $stmt = $pdo->prepare("DELETE FROM friends WHERE id = ? AND user_id = ?");
        try {
            $stmt->execute([$request_id, $user['id']]);
            $success = 'Запрос отменен';
        } catch (PDOException $e) {
            error_log("Cancel request error: " . $e->getMessage());
            $errors[] = 'Ошибка при отмене запроса';
        }
    }
}

// Получаем данные для отображения
$friends = get_friends($user['id']);
$incoming_requests = get_friend_requests($user['id']);
$sent_requests = get_sent_requests($user['id']);

$csrf_token = generate_csrf_token();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaskHub - Друзья</title>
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
                <a href="projects.php" class="nav-link">Проекты</a>
                <a href="friends.php" class="nav-link active">Друзья</a>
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
                <a href="index.php" class="mobile-nav-link">
                    <i class='bx bx-task'></i>
                    Мои задачи
                </a>
                <a href="board.php" class="mobile-nav-link">
                    <i class='bx bx-board'></i>
                    Доска
                </a>
                <a href="projects.php" class="mobile-nav-link">
                    <i class='bx bx-folder'></i>
                    Проекты
                </a>
                <a href="friends.php" class="mobile-nav-link active">
                    <i class='bx bx-user-plus'></i>
                    Друзья
                </a>
                <a href="motivation.php" class="mobile-nav-link">
                    <i class='bx bx-trophy'></i>
                    Мотивация
                </a>
            </nav>
            
            <div class="mobile-user-section">
                <?php if (isset($user) && $user): ?>
                    <a href="profile.php" class="mobile-user-profile">
                        <img src="assets/images/profile-circle-svgrepo-com.svg" alt="Профиль" class="mobile-user-avatar">
                        <div class="mobile-user-info">
                            <div class="mobile-user-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                            <div class="mobile-user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                        </div>
                    </a>
                    <a href="profile.php?logout=true" class="mobile-nav-link">
                        <i class='bx bx-log-out'></i>
                        Выйти
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <main class="main">
        <div class="container">
            <div class="page-header">
                <h1 class="page-title">Друзья</h1>
                <button class="btn btn-primary" id="addFriendBtn">
                    <i class='bx bx-user-plus'></i> Добавить друга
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

            <!-- Вкладки -->
            <div class="tabs">
                <button class="tab-btn active" data-tab="friends">
                    Мои друзья (<?php echo count($friends); ?>)
                </button>
                <button class="tab-btn" data-tab="incoming">
                    Входящие запросы (<?php echo count($incoming_requests); ?>)
                </button>
                <button class="tab-btn" data-tab="sent">
                    Исходящие запросы (<?php echo count($sent_requests); ?>)
                </button>
            </div>

            <!-- Мои друзья -->
            <div class="tab-content active" id="friends-tab">
                <?php if (empty($friends)): ?>
                    <div class="empty-state">
                        <i class='bx bx-user-plus'></i>
                        <h3>У вас пока нет друзей</h3>
                        <p>Добавьте друзей по их ID, чтобы сотрудничать в проектах</p>
                    </div>
                <?php else: ?>
                    <div class="friends-grid">
                        <?php foreach ($friends as $friend): ?>
                        <div class="friend-card">
                            <div class="friend-avatar">
                                <img src="assets/images/profile-circle-svgrepo-com.svg" alt="Avatar">
                            </div>
                            <div class="friend-info">
                                <h3 class="friend-name">
                                    <?php echo htmlspecialchars($friend['first_name'] . ' ' . $friend['last_name']); ?>
                                </h3>
                                <p class="friend-id">ID: <?php echo $friend['id']; ?></p>
                                <?php if (!empty($friend['position'])): ?>
                                    <p class="friend-position"><?php echo htmlspecialchars($friend['position']); ?></p>
                                <?php endif; ?>
                                <?php if (!empty($friend['department'])): ?>
                                    <p class="friend-department">
                                        <?php 
                                        $dept_names = [
                                            'development' => 'Разработка',
                                            'design' => 'Дизайн',
                                            'management' => 'Менеджмент',
                                            'marketing' => 'Маркетинг',
                                            'hr' => 'HR'
                                        ];
                                        echo $dept_names[$friend['department']] ?? $friend['department'];
                                        ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                            <div class="friend-actions">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                    <input type="hidden" name="friend_id" value="<?php echo $friend['id']; ?>">
                                    <button type="submit" name="remove_friend" class="btn btn-danger btn-sm" 
                                            onclick="return confirm('Вы уверены, что хотите удалить этого друга?')">
                                        <i class='bx bx-user-minus'></i> Удалить
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Входящие запросы -->
            <div class="tab-content" id="incoming-tab">
                <?php if (empty($incoming_requests)): ?>
                    <div class="empty-state">
                        <i class='bx bx-notification'></i>
                        <h3>Нет входящих запросов</h3>
                        <p>У вас нет новых запросов в друзья</p>
                    </div>
                <?php else: ?>
                    <div class="requests-list">
                        <?php foreach ($incoming_requests as $request): ?>
                        <div class="request-card">
                            <div class="friend-avatar">
                                <img src="assets/images/profile-circle-svgrepo-com.svg" alt="Avatar">
                            </div>
                            <div class="request-info">
                                <h3 class="friend-name">
                                    <?php echo htmlspecialchars($request['first_name'] . ' ' . $request['last_name']); ?>
                                </h3>
                                <p class="friend-id">ID: <?php echo $request['id']; ?></p>
                                <?php if (!empty($request['position'])): ?>
                                    <p class="friend-position"><?php echo htmlspecialchars($request['position']); ?></p>
                                <?php endif; ?>
                                <p class="request-date">
                                    <i class='bx bx-time'></i> 
                                    <?php echo date('d.m.Y H:i', strtotime($request['created_at'])); ?>
                                </p>
                            </div>
                            <div class="request-actions">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                    <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                                    <button type="submit" name="accept_request" class="btn btn-primary btn-sm">
                                        <i class='bx bx-check'></i> Принять
                                    </button>
                                    <button type="submit" name="reject_request" class="btn btn-secondary btn-sm">
                                        <i class='bx bx-x'></i> Отклонить
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Исходящие запросы -->
            <div class="tab-content" id="sent-tab">
                <?php if (empty($sent_requests)): ?>
                    <div class="empty-state">
                        <i class='bx bx-send'></i>
                        <h3>Нет исходящих запросов</h3>
                        <p>Вы не отправили никаких запросов в друзья</p>
                    </div>
                <?php else: ?>
                    <div class="requests-list">
                        <?php foreach ($sent_requests as $request): ?>
                        <div class="request-card">
                            <div class="friend-avatar">
                                <img src="assets/images/profile-circle-svgrepo-com.svg" alt="Avatar">
                            </div>
                            <div class="request-info">
                                <h3 class="friend-name">
                                    <?php echo htmlspecialchars($request['first_name'] . ' ' . $request['last_name']); ?>
                                </h3>
                                <p class="friend-id">ID: <?php echo $request['id']; ?></p>
                                <?php if (!empty($request['position'])): ?>
                                    <p class="friend-position"><?php echo htmlspecialchars($request['position']); ?></p>
                                <?php endif; ?>
                                <p class="request-date">
                                    <i class='bx bx-time'></i> 
                                    <?php echo date('d.m.Y H:i', strtotime($request['created_at'])); ?>
                                </p>
                            </div>
                            <div class="request-actions">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                    <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                                    <button type="submit" name="cancel_request" class="btn btn-secondary btn-sm">
                                        <i class='bx bx-x'></i> Отменить
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Модальное окно добавления друга -->
    <div class="modal" id="addFriendModal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Добавить друга</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" id="addFriendForm">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="send_request" value="1">
                
                <div class="form-group">
                    <label for="friendId">ID пользователя *</label>
                    <input type="number" id="friendId" name="friend_id" required 
                           placeholder="Введите ID пользователя" min="1" class="modal-input">
                    <small class="form-hint">Узнайте ID пользователя в его профиле</small>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" id="cancelAddFriend">Отмена</button>
                    <button type="submit" class="btn btn-primary">Отправить запрос</button>
                </div>
            </form>
        </div>
    </div>

    <footer class="footer">
        <div class="container">
            <p>© 2025 TaskHub</p>
        </div>
    </footer>

    <script src="friends.js"></script>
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

