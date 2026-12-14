<?php
// Отключаем вывод ошибок PHP в браузер, чтобы они не ломали JSON
ini_set('display_errors', '0');
error_reporting(E_ALL);

// Устанавливаем Content-Type ДО любого вывода
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Подключаем данные (без header.php, чтобы не было HTML)
require __DIR__ . '/data/info.php';

/**
 * Отправляет JSON-ответ и завершает скрипт
 */
function reply(array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
    );
    exit;
}

try {
    // Определяем действие
    $action = $_GET['action'] ?? 'list';

    if ($action === 'list') {
        reply([
            'events' => $events,
            'count' => count($events),
        ]);
    }

    if ($action === 'latest') {
        $sorted = $events;
        usort($sorted, fn($a, $b) => strcmp($b['created_at'], $a['created_at']));
        reply([
            'events' => array_slice($sorted, 0, 3),
            'count' => 3,
        ]);
    }

    if ($action === 'by-date') {
        $controlDate = $_GET['date'] ?? '2026-11-20';
        $result = ['past' => [], 'today' => [], 'future' => []];
        foreach ($events as $event) {
            if ($event['event_date'] < $controlDate) {
                $result['past'][] = $event;
            } elseif ($event['event_date'] === $controlDate) {
                $result['today'][] = $event;
            } else {
                $result['future'][] = $event;
            }
        }
        reply([
            'control_date' => $controlDate,
            'past' => $result['past'],
            'today' => $result['today'],
            'future' => $result['future'],
            'counts' => [
                'past' => count($result['past']),
                'today' => count($result['today']),
                'future' => count($result['future']),
            ],
        ]);
    }

    // Неизвестное действие
    reply(['error' => 'Неизвестное действие. Используйте action=list, latest или by-date.'], 400);

} catch (Throwable $e) {
    // Любая внутренняя ошибка → JSON с текстом, а не HTML
    error_log((string) $e);
    reply(['error' => 'Внутренняя ошибка сервера.'], 500);
}