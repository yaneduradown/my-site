<?php
require_once __DIR__ . '/bootstrap.php';

// Выход только через POST с CSRF
auth_check_post();

// Очищаем сессию
$_SESSION = [];

// Удаляем cookie сессии
$params = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $params['path'],
    'domain' => $params['domain'],
    'secure' => $params['secure'],
    'httponly' => $params['httponly'],
    'samesite' => $params['samesite'],
]);

// Уничтожаем сессию на сервере
session_destroy();

// Редирект на страницу входа
header('Location: login.php', true, 303);
exit;