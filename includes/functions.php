<?php
// Функции для работы с мероприятиями

/**
 * Подсчитать количество мероприятий
 */
function countEvents(array $events): int {
    return count($events);
}

/**
 * Вычислить среднюю длину заголовка (в символах)
 */
function averageTitleLength(array $events): float {
    if (empty($events)) {
        return 0.0;
    }
    $totalLength = 0;
    foreach ($events as $event) {
        $totalLength += mb_strlen($event['title'], 'UTF-8');
    }
    return $totalLength / count($events);
}

/**
 * Разделить мероприятия на три группы относительно контрольной даты:
 * - past: event_date < controlDate (до)
 * - today: event_date === controlDate (в день)
 * - future: event_date > controlDate (после)
 * 
 * Правило сравнения: строковое сравнение дат в формате YYYY-MM-DD
 * работает корректно, так как формат ISO 8601 лексикографически упорядочен.
 */
function splitEventsByDate(array $events, string $controlDate): array {
    $result = [
        'past' => [],    // до контрольной даты
        'today' => [],   // в день контрольной даты
        'future' => [],  // после контрольной даты
    ];
    
    foreach ($events as $event) {
        if ($event['event_date'] < $controlDate) {
            $result['past'][] = $event;
        } elseif ($event['event_date'] === $controlDate) {
            $result['today'][] = $event;
        } else {
            $result['future'][] = $event;
        }
    }
    
    return $result;
}