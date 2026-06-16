<?php
/**
 * Восстановление пароля через email
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/functions.php';

// Если пользователь уже авторизован, перенаправляем
if (is_logged_in()) {
    redirect('../index.php');
}

$errors = [];
$success = '';
$step = $_GET['step'] ?? 'request';

// Обработка запроса на восстановление
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_reset'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Ошибка безопасности';
    } else {
        $email = sanitize($_POST['email'] ?? '');
        
        if (empty($email)) {
            $errors[] = 'Email обязателен';
        } elseif (!is_valid_email($email)) {
            $errors[] = 'Неверный формат email';
        } else {
            // TODO: Реализовать отправку email с токеном
            $success = 'Если email существует в системе, на него будет отправлена ссылка для восстановления пароля';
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
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1>Восстановление пароля</h1>
                <p>Введите email для получения ссылки</p>
            </div>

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

            <form method="POST" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="request_reset" value="1">

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required autofocus>
                </div>

                <button type="submit" class="btn btn-primary btn-full">
                    Отправить ссылку
                </button>
            </form>

            <div class="auth-footer">
                <a href="../auth.php">← Вернуться к входу</a>
            </div>
        </div>
    </div>
</body>
</html>

