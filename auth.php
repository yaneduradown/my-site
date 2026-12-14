<?php
// Функции для работы с текущим пользователем
// Подключает bootstrap.php (сессия + PDO + вспомогательные функции)

require_once __DIR__ . '/bootstrap.php';

/**
 * Возвращает текущего пользователя из БД или null, если гость
 */
function auth_user(): ?array {
    global $pdo;
    $id = $_SESSION['user_id'] ?? null;
    if (!is_int($id) || $id < 1) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        // Пользователь удалён из БД — чистим сессию
        unset($_SESSION['user_id']);
        return null;
    }
    return $user;
}

/**
 * Требует авторизованного пользователя.
 * Если гость — редирект на login.php с кодом 303.
 */
function auth_require_user(): array {
    $user = auth_user();
    if ($user === null) {
        header('Location: login.php', true, 303);
        exit;
    }
    return $user;
}