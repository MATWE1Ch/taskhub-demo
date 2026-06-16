<?php
/**
 * Страница восстановления пароля
 */
require_once 'config/config.php';
require_once 'config/functions.php';

$errors = [];
$success = '';
$token = $_GET['token'] ?? '';
$step = $token ? 'reset' : 'request';

// Проверка токена
if ($step === 'reset') {
    $reset_data = verify_password_reset_token($token);
    if (!$reset_data) {
        $errors[] = 'Недействительная или истекшая ссылка для восстановления пароля';
        $step = 'request';
    }
}

// Обработка запроса на восстановление
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_reset'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Ошибка безопасности';
    } else {
        $email = sanitize($_POST['email'] ?? '');
        
        if (empty($email)) {
            $errors[] = 'Введите email';
        } elseif (!is_valid_email($email)) {
            $errors[] = 'Неверный формат email';
        } else {
            $result = create_password_reset_token($email);
            if ($result['success']) {
                $success = $result['message'];
                // В разработке показываем токен
                if (isset($result['token'])) {
                    $success .= ' <br><strong>Токен для разработки:</strong> <a href="reset_password.php?token=' . $result['token'] . '">Восстановить пароль</a>';
                }
            } else {
                $errors[] = $result['message'];
            }
        }
    }
}

// Обработка сброса пароля
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Ошибка безопасности';
    } else {
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $reset_token = $_POST['token'] ?? '';
        
        if (empty($new_password)) {
            $errors[] = 'Введите новый пароль';
        } elseif (strlen($new_password) < 6) {
            $errors[] = 'Пароль должен быть не менее 6 символов';
        } elseif ($new_password !== $confirm_password) {
            $errors[] = 'Пароли не совпадают';
        } else {
            $result = reset_password_with_token($reset_token, $new_password);
            if ($result['success']) {
                $success = $result['message'];
                $step = 'success';
            } else {
                $errors[] = $result['message'];
            }
        }
    }
}

$csrf_token = generate_csrf_token();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Восстановление пароля - TaskHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1>TaskHub</h1>
                <?php if ($step === 'request'): ?>
                <h2>Восстановление пароля</h2>
                <p>Введите email, который вы использовали при регистрации</p>
                <?php elseif ($step === 'reset'): ?>
                <h2>Создайте новый пароль</h2>
                <p>Введите новый пароль для вашей учетной записи</p>
                <?php else: ?>
                <h2>Пароль изменен!</h2>
                <?php endif; ?>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($success && $step === 'request'): ?>
                <div class="alert alert-success">
                    <p><?php echo $success; ?></p>
                </div>
            <?php endif; ?>

            <?php if ($step === 'request'): ?>
            <form method="POST" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="request_reset" value="1">

                <div class="form-group">
                    <label for="email">Email</label>
                    <div class="input-icon">
                        <i class='bx bx-envelope'></i>
                        <input type="email" id="email" name="email" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    Отправить ссылку для восстановления
                </button>

                <div class="auth-footer">
                    <a href="auth.php">Вернуться к входу</a>
                </div>
            </form>
            <?php elseif ($step === 'reset'): ?>
            <form method="POST" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="reset_password" value="1">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                <div class="form-group">
                    <label for="new_password">Новый пароль</label>
                    <div class="input-icon">
                        <i class='bx bx-lock'></i>
                        <input type="password" id="new_password" name="new_password" required minlength="6">
                    </div>
                    <small>Минимум 6 символов</small>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Подтвердите пароль</label>
                    <div class="input-icon">
                        <i class='bx bx-lock-alt'></i>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    Изменить пароль
                </button>
            </form>
            <?php else: ?>
            <div class="auth-success">
                <div class="success-icon">
                    <i class='bx bx-check-circle'></i>
                </div>
                <p>Ваш пароль успешно изменен!</p>
                <a href="auth.php" class="btn btn-primary btn-block">
                    Войти в систему
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
?>

