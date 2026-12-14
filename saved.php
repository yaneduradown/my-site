<?php
// === ВСЯ ЛОГИКА PHP ДО ВЫВОДА HTML ===

// Открываем сессию
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Инициализируем массив избранного
if (!isset($_SESSION['saved_events']) || !is_array($_SESSION['saved_events'])) {
    $_SESSION['saved_events'] = [];
}

// CSRF-токен
if (!isset($_SESSION['saved_csrf']) || !is_string($_SESSION['saved_csrf'])) {
    $_SESSION['saved_csrf'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/config.php';

$siteTitle = 'Студенческие конференции';
$pageTitle = 'Избранное — ' . $siteTitle;
$currentPage = 'saved';

$message = '';
$error = '';

// === Обработка POST (добавление/удаление) ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    $action = $_POST['action'] ?? '';
    $rawId = $_POST['id'] ?? '';
    $id = false;

    if (is_string($rawId)) {
        $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    }

    // Проверка CSRF
    if (!is_string($token) || !hash_equals($_SESSION['saved_csrf'], $token)) {
        http_response_code(403);
        $error = 'Токен формы устарел. Обновите страницу и попробуйте снова.';
    } elseif (!is_string($action) || ($action !== 'add' && $action !== 'remove')) {
        http_response_code(422);
        $error = 'Неизвестная операция.';
    } elseif ($id === false) {
        http_response_code(422);
        $error = 'Некорректный идентификатор.';
    } else {
        // Проверяем существование мероприятия
        $stmt = $pdo->prepare('SELECT id, title FROM events WHERE id = ?');
        $stmt->execute([$id]);
        $event = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$event) {
            http_response_code(404);
            $error = 'Мероприятие не найдено.';
        } else {
            if ($action === 'add') {
                if (!in_array($id, $_SESSION['saved_events'], true)) {
                    $_SESSION['saved_events'][] = $id;
                }
                $message = 'Мероприятие «' . htmlspecialchars($event['title']) . '» добавлено в избранное.';
            } else {
                $_SESSION['saved_events'] = array_values(
                    array_filter($_SESSION['saved_events'], fn($savedId) => $savedId !== $id)
                );
                $message = 'Мероприятие «' . htmlspecialchars($event['title']) . '» удалено из избранного.';
            }

            // POST → 303 → GET (header() вызывается ДО любого HTML)
            header('Location: saved.php', true, 303);
            exit;
        }
    }
}

// === Чистка сессии: убираем id несуществующих мероприятий ===
if (!empty($_SESSION['saved_events'])) {
    $placeholders = str_repeat('?,', count($_SESSION['saved_events']) - 1) . '?';
    $stmt = $pdo->prepare("SELECT id FROM events WHERE id IN ($placeholders)");
    $stmt->execute($_SESSION['saved_events']);
    $existingIds = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'id');
    $_SESSION['saved_events'] = array_values(
        array_filter($_SESSION['saved_events'], fn($savedId) => in_array($savedId, $existingIds, true))
    );
}

// === Читаем избранные мероприятия из БД ===
$savedEvents = [];
if (!empty($_SESSION['saved_events'])) {
    $placeholders = str_repeat('?,', count($_SESSION['saved_events']) - 1) . '?';
    $stmt = $pdo->prepare(
        "SELECT id, title, content, event_date FROM events WHERE id IN ($placeholders) ORDER BY id DESC"
    );
    $stmt->execute($_SESSION['saved_events']);
    $savedEvents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($savedEvents as &$event) {
        $event['id'] = (int) $event['id'];
    }
    unset($event);
}

// === ТЕПЕРЬ начинаем вывод HTML ===
require __DIR__ . '/includes/header.php';
?>
<h1>Избранное</h1>

<?php if ($message): ?>
    <div class="notice" style="background: #d4edda; border-color: #28a745; color: #155724;">
        <?= $message ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="notice" style="background: #f8d7da; border-color: #dc3545; color: #721c24;">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<p>Сохранено мероприятий: <strong><?= count($_SESSION['saved_events']) ?></strong></p>

<?php if (empty($savedEvents)): ?>
    <p class="notice">Пока здесь нет сохранённых записей.</p>
<?php else: ?>
    <div class="grid">
        <?php foreach ($savedEvents as $event): ?>
            <article class="card">
                <span class="tag"><?= htmlspecialchars($event['event_date']) ?></span>
                <h2><a href="detail.php?id=<?= $event['id'] ?>"><?= htmlspecialchars($event['title']) ?></a></h2>
                <p class="meta"><time datetime="<?= htmlspecialchars($event['event_date']) ?>"><?= htmlspecialchars($event['event_date']) ?></time></p>
                <p><?= htmlspecialchars($event['content']) ?></p>
                <form action="saved.php" method="post" style="display: inline; margin-top: 8px;">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['saved_csrf']) ?>">
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="id" value="<?= $event['id'] ?>">
                    <button type="submit" style="background: #dc3545; padding: 4px 10px; font-size: 14px;">Убрать из избранного</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<p style="margin-top: 24px;"><a href="catalog.php" class="button">Перейти в каталог</a></p>

<?php require __DIR__ . '/includes/footer.php'; ?>