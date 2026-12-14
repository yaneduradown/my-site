<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

$currentUser = auth_user();
$userRole = $currentUser ? $currentUser['role'] : null;

function reply(array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

try {
    $method = $_SERVER['REQUEST_METHOD'];
    
    if ($method === 'GET') {
        $stmt = $pdo->query('SELECT id, title, content, created_at, event_date FROM events ORDER BY id DESC');
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($events as &$event) {
            $event['id'] = (int) $event['id'];
        }
        unset($event);
        reply([
            'events' => $events,
            'count' => count($events),
            'csrf' => ($currentUser !== null && $userRole === 'admin') ? auth_csrf() : null,
        ]);
    }
    
    if ($method !== 'POST') {
        header('Allow: GET, POST');
        reply(['error' => 'Метод не поддерживается.'], 405);
    }
    
    // === ПРОВЕРКИ АВТОРИЗАЦИИ ===
    if ($currentUser === null) {
        reply(['error' => 'Сначала войдите в систему.'], 401);
    }
    if ($userRole !== 'admin') {
        reply(['error' => 'Недостаточно прав.'], 403);
    }
    if (!auth_valid_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        reply(['error' => 'Обновите список и повторите действие: неверный токен.'], 403);
    }
    // === КОНЕЦ ПРОВЕРОК ===
    
    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($contentType !== 'application/json') {
        reply(['error' => 'Ожидается application/json.'], 415);
    }
    
    try {
        $data = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        reply(['error' => 'Некорректный JSON.'], 400);
    }
    
    if (!is_array($data) || !isset($data['action']) || !is_string($data['action'])) {
        reply(['error' => 'Укажите операцию action.'], 400);
    }
    
    if ($data['action'] === 'create') {
        $title = is_string($data['title'] ?? null) ? trim($data['title']) : '';
        $content = is_string($data['content'] ?? null) ? trim($data['content']) : '';
        $eventDate = is_string($data['event_date'] ?? null) ? trim($data['event_date']) : '';
        
        $titleLength = mb_strlen($title, 'UTF-8');
        if ($titleLength < 3 || $titleLength > 120) {
            reply(['error' => 'Название должно содержать от 3 до 120 символов (сейчас: ' . $titleLength . ').'], 422);
        }
        
        $contentLength = mb_strlen($content, 'UTF-8');
        if ($contentLength < 20 || $contentLength > 3000) {
            reply(['error' => 'Описание должно содержать от 20 до 3000 символов (сейчас: ' . $contentLength . ').'], 422);
        }
        
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDate)) {
            reply(['error' => 'Формат даты: ГГГГ-ММ-ДД.'], 422);
        }
        
        $dateParts = explode('-', $eventDate);
        if (!checkdate((int) $dateParts[1], (int) $dateParts[2], (int) $dateParts[0])) {
            reply(['error' => 'Некорректная дата.'], 422);
        }
        if ($eventDate < '2026-01-01' || $eventDate > '2027-12-31') {
            reply(['error' => 'Дата должна быть в диапазоне 2026-01-01 — 2027-12-31.'], 422);
        }
        
        $stmt = $pdo->prepare(
            'INSERT INTO events (title, content, created_at, event_date) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$title, $content, date('Y-m-d'), $eventDate]);
        
        reply([
            'item' => [
                'id' => (int) $pdo->lastInsertId(),
                'title' => $title,
                'content' => $content,
                'event_date' => $eventDate,
            ],
        ], 201);
    }
    
    if ($data['action'] === 'delete') {
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            reply(['error' => 'Некорректный идентификатор.'], 422);
        }
        
        $stmt = $pdo->prepare('DELETE FROM events WHERE id = ?');
        $stmt->execute([$id]);
        
        if ($stmt->rowCount() === 0) {
            reply(['error' => 'Мероприятие не найдено. Обновите список.'], 404);
        }
        
        reply(['deleted' => $id]);
    }
    
    reply(['error' => 'Неизвестная операция.'], 400);
    
} catch (Throwable $e) {
    error_log((string) $e);
    reply(['error' => 'Ошибка сервера. Проверьте журнал PHP.'], 500);
}