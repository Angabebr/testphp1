<?php
require_once 'classes/User.php';
require_once 'classes/Session.php';

Session::start();

// Проверяем авторизацию
if (!Session::isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$user = new User();
$currentUser = Session::getUser();

// Обработка формы обновления профиля
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    $errors = [];
    
    // Валидация
    if (empty($name)) {
        $errors[] = 'Имя обязательно для заполнения';
    }
    
    if (empty($phone)) {
        $errors[] = 'Телефон обязателен для заполнения';
    } elseif (!preg_match('/^[\+]?[0-9\s\-\(\)]{10,}$/', $phone)) {
        $errors[] = 'Неверный формат телефона';
    }
    
    if (empty($email)) {
        $errors[] = 'Email обязателен для заполнения';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Неверный формат email';
    }
    
    // Проверка пароля только если он указан
    if (!empty($password)) {
        if (strlen($password) < 6) {
            $errors[] = 'Пароль должен содержать минимум 6 символов';
        }
        
        if ($password !== $confirm_password) {
            $errors[] = 'Пароли не совпадают';
        }
    }
    
    // Если нет ошибок валидации, обновляем профиль
    if (empty($errors)) {
        $result = $user->updateProfile($currentUser['id'], $name, $phone, $email, $password);
        
        if ($result['success']) {
            // Обновляем данные в сессии
            Session::updateUser(['name' => $name, 'email' => $email, 'phone' => $phone]);
            Session::setMessage($result['message'], 'success');
            header('Location: profile.php');
            exit;
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Получаем актуальные данные пользователя
$userData = $user->getUserById($currentUser['id']);
$message = Session::getMessage();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль пользователя</title>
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
            padding: 2rem 0;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .header h1 {
            margin-bottom: 0.5rem;
        }
        
        .header p {
            opacity: 0.9;
        }
        
        .profile-image {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            margin: 0 auto 1rem;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
        }
        
        .content {
            padding: 2rem;
        }
        
        .message {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            color: #555;
            font-weight: bold;
        }
        
        input[type="text"],
        input[type="email"],
        input[type="tel"],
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
        input[type="tel"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            transition: transform 0.2s;
            margin-right: 1rem;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-danger {
            background: #dc3545;
        }
        
        .error {
            background: #fee;
            color: #c33;
            padding: 0.75rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            border-left: 4px solid #c33;
        }
        
        .user-info {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 5px;
            margin-bottom: 2rem;
        }
        
        .user-info h3 {
            margin-bottom: 1rem;
            color: #333;
        }
        
        .user-info p {
            margin-bottom: 0.5rem;
            color: #666;
        }
        
        .password-note {
            font-size: 0.9rem;
            color: #666;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="profile-image">
                <?php echo strtoupper(substr($userData['name'], 0, 1)); ?>
            </div>
            <h1><?php echo htmlspecialchars($userData['name']); ?></h1>
            <p>Добро пожаловать в ваш профиль</p>
        </div>
        
        <div class="content">
            <?php if ($message): ?>
                <div class="message <?php echo $message['type']; ?>">
                    <?php echo htmlspecialchars($message['text']); ?>
                </div>
            <?php endif; ?>
            
            <div class="user-info">
                <h3>Информация о пользователе</h3>
                <p><strong>Имя:</strong> <?php echo htmlspecialchars($userData['name']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($userData['email']); ?></p>
                <p><strong>Телефон:</strong> <?php echo htmlspecialchars($userData['phone']); ?></p>
                <p><strong>Дата регистрации:</strong> <?php echo date('d.m.Y H:i', strtotime($userData['created_at'])); ?></p>
            </div>
            
            <?php if (!empty($errors)): ?>
                <div class="error">
                    <?php foreach ($errors as $error): ?>
                        <div><?php echo htmlspecialchars($error); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <h3>Редактировать профиль</h3>
                
                <div class="form-group">
                    <label for="name">Имя:</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($userData['name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="phone">Телефон:</label>
                    <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($userData['phone']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($userData['email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Новый пароль (оставьте пустым, если не хотите менять):</label>
                    <input type="password" id="password" name="password">
                    <div class="password-note">Минимум 6 символов</div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Повтор нового пароля:</label>
                    <input type="password" id="confirm_password" name="confirm_password">
                </div>
                
                <button type="submit" name="update_profile" class="btn">Обновить профиль</button>
                <a href="logout.php" class="btn btn-danger">Выйти</a>
            </form>
        </div>
    </div>
</body>
</html>
