<?php
// Читаем мероприятия из базы variant_12 через PDO
// $pdo создаётся в config.php, который подключается до этого файла

require_once __DIR__ . '/../config.php';

$stmt = $pdo->query('SELECT id, title, content, created_at, event_date FROM events ORDER BY id ASC');
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Приводим id к целому числу (PDO возвращает строки по умолчанию в некоторых конфигурациях)
foreach ($events as &$event) {
    $event['id'] = (int) $event['id'];
}
unset($event);