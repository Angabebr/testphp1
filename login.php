<?php
require_once 'classes/User.php';
require_once 'classes/Session.php';

Session::start();

// Если пользователь уже авторизован, перенаправляем в профиль
if (Session::isLoggedIn()) {
    header('Location: profile.php');
    exit;
}

// Обработка формы авторизации
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $login = trim($_POST['login']);
    $password = $_POST['password'];
    $captcha_token = $_POST['smart-token'] ?? '';
    
    $errors = [];
    
    // Валидация
    if (empty($login)) {
        $errors[] = 'Логин обязателен для заполнения';
    }
    
    if (empty($password)) {
        $errors[] = 'Пароль обязателен для заполнения';
    }
    
    if (empty($captcha_token)) {
        $errors[] = 'Необходимо пройти проверку капчи';
    }
    
    // Проверка капчи
    if (!empty($captcha_token)) {
        $captcha_secret = 'YOUR_YANDEX_CAPTCHA_SECRET_KEY';
        $captcha_url = 'https://smartcaptcha.yandexcloud.net/validate';
        
        $captcha_data = [
            'secret' => $captcha_secret,
            'token' => $captcha_token,
            'ip' => $_SERVER['REMOTE_ADDR']
        ];
        
        $options = [
            'http' => [
                'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                'method' => 'POST',
                'content' => http_build_query($captcha_data)
            ]
        ];
        
        $context = stream_context_create($options);
        $result = file_get_contents($captcha_url, false, $context);
        $captcha_response = json_decode($result, true);
        
        if (!$captcha_response || !$captcha_response['status']) {
            $errors[] = 'Ошибка проверки капчи';
        }
    }
    
    // Если нет ошибок валидации, пытаемся авторизовать пользователя
    if (empty($errors)) {
        $user = new User();
        $result = $user->login($login, $password);
        
        if ($result['success']) {
            Session::setUser($result['user']);
            Session::setMessage('Добро пожаловать!', 'success');
            header('Location: profile.php');
            exit;
        } else {
            $errors[] = $result['message'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Авторизация</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .container {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
        }
        
        h1 {
            text-align: center;
            margin-bottom: 1.5rem;
            color: #333;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            color: #555;
            font-weight: bold;
        }
        
        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        
        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn {
            width: 100%;
            padding: 0.75rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .error {
            background: #fee;
            color: #c33;
            padding: 0.75rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            border-left: 4px solid #c33;
        }
        
        .links {
            text-align: center;
            margin-top: 1rem;
        }
        
        .links a {
            color: #667eea;
            text-decoration: none;
        }
        
        .links a:hover {
            text-decoration: underline;
        }
        
        .captcha-info {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Авторизация</h1>
        
        <?php if (!empty($errors)): ?>
            <div class="error">
                <?php foreach ($errors as $error): ?>
                    <div><?php echo htmlspecialchars($error); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="login">Логин (email или телефон):</label>
                <input type="text" id="login" name="login" value="<?php echo isset($_POST['login']) ? htmlspecialchars($_POST['login']) : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="password">Пароль:</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <div class="form-group">
                <div class="captcha-info">Для входа необходимо пройти проверку:</div>
                <div id="captcha-container"></div>
                <input type="hidden" name="smart-token" id="smart-token">
            </div>
            
            <button type="submit" name="login" class="btn">Войти</button>
        </form>
        
        <div class="links">
            <a href="register.php">Нет аккаунта? Зарегистрироваться</a>
        </div>
    </div>

    <script src="https://smartcaptcha.yandexcloud.net/captcha.js" defer></script>
    <script>
        function onSmartCaptchaReady() {
            const container = document.getElementById('captcha-container');
            const tokenInput = document.getElementById('smart-token');
            
            window.smartCaptcha.render(container, {
                sitekey: 'YOUR_YANDEX_CAPTCHA_SITE_KEY',
                callback: function(token) {
                    tokenInput.value = token;
                }
            });
        }
        
        // Ждем загрузки скрипта капчи
        if (window.smartCaptcha) {
            onSmartCaptchaReady();
        } else {
            window.addEventListener('load', onSmartCaptchaReady);
        }
    </script>
</body>
</html>
