<?php
/**
 * Конфигурация для Google OAuth 2.0
 * 
 * ИНСТРУКЦИЯ ПО НАСТРОЙКЕ:
 * 1. Перейдите в Google Cloud Console (console.cloud.google.com)
 * 2. Создайте новый проект или выберите существующий
 * 3. Включите Google+ API в разделе "APIs & Services"
 * 4. Создайте OAuth 2.0 Client ID в разделе "Credentials"
 * 5. Добавьте redirect URI: http://your-domain.com/google_oauth_callback.php
 * 6. Скопируйте Client ID и Client Secret ниже
 */

// Google OAuth настройки
define('GOOGLE_OAUTH_CLIENT_ID', 'YOUR_CLIENT_ID_HERE');
define('GOOGLE_OAUTH_CLIENT_SECRET', 'YOUR_CLIENT_SECRET_HERE');
define('GOOGLE_OAUTH_REDIRECT_URI', 'http://localhost/swag4/google_oauth_callback.php'); // Измените на ваш URL

// Scopes для получения информации о пользователе
define('GOOGLE_OAUTH_SCOPES', [
    'https://www.googleapis.com/auth/userinfo.email',
    'https://www.googleapis.com/auth/userinfo.profile'
]);

/**
 * Генерация URL для авторизации через Google
 */
function get_google_auth_url() {
    $params = [
        'client_id' => GOOGLE_OAUTH_CLIENT_ID,
        'redirect_uri' => GOOGLE_OAUTH_REDIRECT_URI,
        'response_type' => 'code',
        'scope' => implode(' ', GOOGLE_OAUTH_SCOPES),
        'access_type' => 'offline',
        'prompt' => 'consent'
    ];
    
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
}

/**
 * Получение access token от Google
 */
function get_google_access_token($code) {
    $token_url = 'https://oauth2.googleapis.com/token';
    
    $params = [
        'code' => $code,
        'client_id' => GOOGLE_OAUTH_CLIENT_ID,
        'client_secret' => GOOGLE_OAUTH_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_OAUTH_REDIRECT_URI,
        'grant_type' => 'authorization_code'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $token_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code !== 200) {
        return false;
    }
    
    return json_decode($response, true);
}

/**
 * Получение информации о пользователе от Google
 */
function get_google_user_info($access_token) {
    $user_info_url = 'https://www.googleapis.com/oauth2/v2/userinfo';
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $user_info_url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $access_token]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code !== 200) {
        return false;
    }
    
    return json_decode($response, true);
}

/**
 * Создать или обновить пользователя через Google OAuth
 */
function create_or_update_google_user($google_user_info) {
    global $pdo;
    
    try {
        // Проверяем существует ли пользователь с Google ID
        $stmt = $pdo->prepare("SELECT * FROM users WHERE google_id = ?");
        $stmt->execute([$google_user_info['id']]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Обновляем существующего пользователя
            $stmt = $pdo->prepare("UPDATE users SET 
                                  email = ?, 
                                  first_name = ?, 
                                  last_name = ?,
                                  avatar = ?,
                                  email_verified = 1
                                  WHERE google_id = ?");
            
            $stmt->execute([
                $google_user_info['email'],
                $google_user_info['given_name'] ?? '',
                $google_user_info['family_name'] ?? '',
                $google_user_info['picture'] ?? null,
                $google_user_info['id']
            ]);
            
            return $user;
        } else {
            // Проверяем существует ли пользователь с таким email
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$google_user_info['email']]);
            $existing_user = $stmt->fetch();
            
            if ($existing_user) {
                // Привязываем Google аккаунт к существующему пользователю
                $stmt = $pdo->prepare("UPDATE users SET 
                                      google_id = ?, 
                                      auth_provider = 'google',
                                      avatar = ?,
                                      email_verified = 1
                                      WHERE id = ?");
                
                $stmt->execute([
                    $google_user_info['id'],
                    $google_user_info['picture'] ?? null,
                    $existing_user['id']
                ]);
                
                return $existing_user;
            } else {
                // Создаем нового пользователя
                $stmt = $pdo->prepare("INSERT INTO users 
                                      (email, first_name, last_name, google_id, auth_provider, avatar, email_verified, password) 
                                      VALUES (?, ?, ?, ?, 'google', ?, 1, ?)");
                
                // Генерируем случайный пароль (не используется для OAuth пользователей)
                $random_password = password_hash(bin2hex(random_bytes(32)), PASSWORD_BCRYPT);
                
                $stmt->execute([
                    $google_user_info['email'],
                    $google_user_info['given_name'] ?? '',
                    $google_user_info['family_name'] ?? '',
                    $google_user_info['id'],
                    $google_user_info['picture'] ?? null,
                    $random_password
                ]);
                
                $user_id = $pdo->lastInsertId();
                
                // Получаем созданного пользователя
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                
                return $stmt->fetch();
            }
        }
    } catch (PDOException $e) {
        error_log("Google OAuth user creation error: " . $e->getMessage());
        return false;
    }
}
?>

