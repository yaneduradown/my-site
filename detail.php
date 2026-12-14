<?php
$siteTitle = 'Студенческие конференции';
$currentPage = 'catalog';

// Открываем сессию (если ещё не открыта)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Инициализируем избранное и CSRF-токен
if (!isset($_SESSION['saved_events']) || !is_array($_SESSION['saved_events'])) {
    $_SESSION['saved_events'] = [];
}
if (!isset($_SESSION['saved_csrf']) || !is_string($_SESSION['saved_csrf'])) {
    $_SESSION['saved_csrf'] = bin2hex(random_bytes(32));
}

// === Получаем id из GET ===
$rawId = $_GET['id'] ?? null;

if (!is_string($rawId)) {
    http_response_code(400);
    $pageTitle = 'Некорректный запрос — ' . $siteTitle;
    require __DIR__ . '/includes/header.php';
    echo '<h1>Некорректный запрос</h1>';
    echo '<p>Параметр <code>id</code> должен быть строкой.</p>';
    echo '<p><a href="catalog.php">Вернуться в каталог</a></p>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    http_response_code(400);
    $pageTitle = 'Некорректный id — ' . $siteTitle;
    require __DIR__ . '/includes/header.php';
    echo '<h1>Некорректный идентификатор</h1>';
    echo '<p>Значение <code>id</code> должно быть положительным целым числом.</p>';
    echo '<p><a href="catalog.php">Вернуться в каталог</a></p>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// === Читаем мероприятие из БД ===
require_once __DIR__ . '/config.php';

$stmt = $pdo->prepare('SELECT id, title, content, created_at, event_date FROM events WHERE id = ?');
$stmt->execute([$id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if ($event === false) {
    http_response_code(404);
    $pageTitle = 'Мероприятие не найдено — ' . $siteTitle;
    require __DIR__ . '/includes/header.php';
    echo '<h1>Мероприятие не найдено</h1>';
    echo '<p>Запись с id=' . (int) $id . ' не существует.</p>';
    echo '<p><a href="catalog.php">Вернуться в каталог</a></p>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = htmlspecialchars($event['title']) . ' — ' . $siteTitle;
require __DIR__ . '/includes/header.php';

// Проверяем, есть ли мероприятие в избранном
$isSaved = in_array((int) $event['id'], $_SESSION['saved_events'], true);
?>
<p><a href="catalog.php">Вернуться в каталог</a></p>

<article class="prose">
    <h1><?= htmlspecialchars($event['title']) ?></h1>
    <p class="meta">
        <time datetime="<?= htmlspecialchars($event['event_date']) ?>">
            Дата проведения: <?= htmlspecialchars($event['event_date']) ?>
        </time>
    </p>
    <p class="meta">
        <time datetime="<?= htmlspecialchars($event['created_at']) ?>">
            Добавлено: <?= htmlspecialchars($event['created_at']) ?>
        </time>
    </p>
    <p><?= nl2br(htmlspecialchars($event['content'])) ?></p>
</article>

<form action="saved.php" method="post">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['saved_csrf']) ?>">
    <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
    <input type="hidden" name="action" value="<?= $isSaved ? 'remove' : 'add' ?>">
    <button type="submit" style="background: <?= $isSaved ? '#dc3545' : '#9b421b' ?>;">
        <?= $isSaved ? 'Убрать из избранного' : 'Добавить в избранное' ?>
    </button>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>