<?php
class Session {
    
    // Инициализация сессии
    public static function start() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    // Установка данных пользователя в сессию
    public static function setUser($user) {
        self::start();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_phone'] = $user['phone'];
        $_SESSION['logged_in'] = true;
    }
    
    // Проверка авторизации
    public static function isLoggedIn() {
        self::start();
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    // Получение ID пользователя
    public static function getUserId() {
        self::start();
        return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    }
    
    // Получение данных пользователя из сессии
    public static function getUser() {
        self::start();
        if (self::isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'name' => $_SESSION['user_name'],
                'email' => $_SESSION['user_email'],
                'phone' => $_SESSION['user_phone']
            ];
        }
        return null;
    }
    
    // Обновление данных пользователя в сессии
    public static function updateUser($user) {
        self::start();
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_phone'] = $user['phone'];
    }
    
    // Выход из системы
    public static function logout() {
        self::start();
        session_destroy();
        session_start();
    }
    
    // Установка сообщения
    public static function setMessage($message, $type = 'info') {
        self::start();
        $_SESSION['message'] = $message;
        $_SESSION['message_type'] = $type;
    }
    
    // Получение и удаление сообщения
    public static function getMessage() {
        self::start();
        if (isset($_SESSION['message'])) {
            $message = [
                'text' => $_SESSION['message'],
                'type' => $_SESSION['message_type'] ?? 'info'
            ];
            unset($_SESSION['message'], $_SESSION['message_type']);
            return $message;
        }
        return null;
    }
}
?>
