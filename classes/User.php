<?php
require_once 'config/database.php';

class User {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDBConnection();
    }
    
    // Регистрация нового пользователя
    public function register($name, $phone, $email, $password) {
        // Проверяем уникальность email и телефона
        if ($this->emailExists($email)) {
            return ['success' => false, 'message' => 'Пользователь с таким email уже существует'];
        }
        
        if ($this->phoneExists($phone)) {
            return ['success' => false, 'message' => 'Пользователь с таким телефоном уже существует'];
        }
        
        // Хешируем пароль
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            $stmt = $this->pdo->prepare("INSERT INTO users (name, phone, email, password) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $phone, $email, $hashedPassword]);
            
            return ['success' => true, 'message' => 'Регистрация прошла успешно'];
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Ошибка при регистрации: ' . $e->getMessage()];
        }
    }
    
    // Авторизация пользователя
    public function login($login, $password) {
        // Ищем пользователя по email или телефону
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ? OR phone = ?");
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            return ['success' => true, 'user' => $user];
        } else {
            return ['success' => false, 'message' => 'Неверный логин или пароль'];
        }
    }
    
    // Обновление данных пользователя
    public function updateProfile($userId, $name, $phone, $email, $password = null) {
        // Проверяем уникальность email и телефона (исключая текущего пользователя)
        if ($this->emailExists($email, $userId)) {
            return ['success' => false, 'message' => 'Пользователь с таким email уже существует'];
        }
        
        if ($this->phoneExists($phone, $userId)) {
            return ['success' => false, 'message' => 'Пользователь с таким телефоном уже существует'];
        }
        
        try {
            if ($password) {
                // Обновляем с новым паролем
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $this->pdo->prepare("UPDATE users SET name = ?, phone = ?, email = ?, password = ? WHERE id = ?");
                $stmt->execute([$name, $phone, $email, $hashedPassword, $userId]);
            } else {
                // Обновляем без изменения пароля
                $stmt = $this->pdo->prepare("UPDATE users SET name = ?, phone = ?, email = ? WHERE id = ?");
                $stmt->execute([$name, $phone, $email, $userId]);
            }
            
            return ['success' => true, 'message' => 'Профиль обновлен успешно'];
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Ошибка при обновлении профиля: ' . $e->getMessage()];
        }
    }
    
    // Получение данных пользователя по ID
    public function getUserById($userId) {
        $stmt = $this->pdo->prepare("SELECT id, name, phone, email, created_at FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Проверка существования email
    private function emailExists($email, $excludeUserId = null) {
        if ($excludeUserId) {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $excludeUserId]);
        } else {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
            $stmt->execute([$email]);
        }
        return $stmt->fetchColumn() > 0;
    }
    
    // Проверка существования телефона
    private function phoneExists($phone, $excludeUserId = null) {
        if ($excludeUserId) {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE phone = ? AND id != ?");
            $stmt->execute([$phone, $excludeUserId]);
        } else {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE phone = ?");
            $stmt->execute([$phone]);
        }
        return $stmt->fetchColumn() > 0;
    }
}
?>
