<?php
$siteTitle = 'Студенческие конференции';
$pageTitle = 'Мероприятия — ' . $siteTitle;
$currentPage = 'catalog';

// Открываем сессию для работы навигации
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config.php';
require __DIR__ . '/includes/functions.php';

// Контрольная дата варианта 12
$controlDate = '2026-11-20';

// === Размер порции ===
$perPage = 6;

// === Чтение и проверка GET-параметров ===
$rawQ = $_GET['q'] ?? '';
$rawEventDate = $_GET['event_date'] ?? '';
$rawSort = $_GET['sort'] ?? 'new';
$rawPage = $_GET['page'] ?? '1';

// Проверка q
if (!is_string($rawQ)) {
    http_response_code(400);
    echo '<p>Параметр q должен быть строкой.</p>';
    echo '<p><a href="catalog.php">Вернуться в каталог</a></p>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
if (mb_strlen($rawQ, 'UTF-8') > 100) {
    http_response_code(400);
    echo '<p>Поисковый запрос не должен превышать 100 символов.</p>';
    echo '<p><a href="catalog.php">Вернуться в каталог</a></p>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
$q = trim($rawQ);

// Проверка event_date
if (!is_string($rawEventDate)) {
    http_response_code(400);
    echo '<p>Параметр event_date должен быть строкой.</p>';
    echo '<p><a href="catalog.php">Вернуться в каталог</a></p>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
$eventDateFilter = trim($rawEventDate);
if ($eventDateFilter !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDateFilter)) {
    http_response_code(400);
    echo '<p>Формат event_date: ГГГГ-ММ-ДД.</p>';
    echo '<p><a href="catalog.php">Вернуться в каталог</a></p>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// Белый список сортировок
$orders = [
    'new'   => 'created_at DESC, id DESC',
    'old'   => 'created_at ASC, id ASC',
    'title' => 'title ASC, id ASC',
];
if (!is_string($rawSort) || !isset($orders[$rawSort])) {
    http_response_code(400);
    echo '<p>Неизвестная сортировка. Используйте new, old или title.</p>';
    echo '<p><a href="catalog.php">Вернуться в каталог</a></p>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
$orderBy = $orders[$rawSort];

// Проверка page
$requestedPage = is_string($rawPage)
    ? filter_var($rawPage, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;
if ($requestedPage === false) {
    http_response_code(400);
    echo '<p>Номер страницы должен быть положительным целым числом.</p>';
    echo '<p><a href="catalog.php">Вернуться в каталог</a></p>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// === Построение WHERE ===
$where = [];
$params = [];

if ($q !== '') {
    $where[] = 'title LIKE :q';
    $params['q'] = '%' . $q . '%';
}

if ($eventDateFilter !== '') {
    $where[] = 'event_date = :event_date';
    $params['event_date'] = $eventDateFilter;
}

$whereSql = '';
if (!empty($where)) {
    $whereSql = ' WHERE ' . implode(' AND ', $where);
}

// === Считаем общее количество ===
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM events' . $whereSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

// === Вычисляем страницы и смещение ===
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($requestedPage, $totalPages);
$offset = ($page - 1) * $perPage;

// === Получаем порцию ===
$sql = 'SELECT id, title, content, created_at, event_date FROM events' . $whereSql
    . ' ORDER BY ' . $orderBy . ' LIMIT :limit OFFSET :offset';
$stmt = $pdo->prepare($sql);
foreach ($params as $name => $value) {
    $stmt->bindValue(':' . $name, $value, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($events as &$event) {
    $event['id'] = (int) $event['id'];
}
unset($event);

// Статистика по текущей порции
$avgTitleLength = averageTitleLength($events);
$splitEvents = splitEventsByDate($events, $controlDate);

// === Ссылки сохраняют q, event_date, sort ===
function pageUrl(int $number, string $q, string $eventDate, string $sort): string {
    $params = [];
    if ($q !== '') $params['q'] = $q;
    if ($eventDate !== '') $params['event_date'] = $eventDate;
    if ($sort !== 'new') $params['sort'] = $sort;
    $params['page'] = $number;
    return 'catalog.php?' . http_build_query($params);
}
?>
<h1>Мероприятия</h1>

<!-- Статистика -->
<section class="stats">
    <h2>Статистика</h2>
    <p>Найдено мероприятий: <strong><?= $total ?></strong></p>
    <p>Средняя длина заголовка на странице: <strong><?= number_format($avgTitleLength, 1) ?></strong> символов</p>
    <p>До <?= htmlspecialchars($controlDate) ?>: <strong><?= count($splitEvents['past']) ?></strong></p>
    <p>В день <?= htmlspecialchars($controlDate) ?>: <strong><?= count($splitEvents['today']) ?></strong></p>
    <p>После <?= htmlspecialchars($controlDate) ?>: <strong><?= count($splitEvents['future']) ?></strong></p>
</section>

<!-- Форма поиска и фильтра -->
<form class="filters" action="catalog.php" method="get">
    <label>
        Поиск по названию
        <input type="search" name="q" maxlength="100"
               placeholder="Название мероприятия"
               value="<?= htmlspecialchars($q) ?>">
    </label>
    <label>
        Дата проведения (точное совпадение)
        <input type="date" name="event_date"
               value="<?= htmlspecialchars($eventDateFilter) ?>">
    </label>
    <label>
        Порядок
        <select name="sort">
            <option value="new" <?= $rawSort === 'new' ? 'selected' : '' ?>>Сначала новые</option>
            <option value="old" <?= $rawSort === 'old' ? 'selected' : '' ?>>Сначала старые</option>
            <option value="title" <?= $rawSort === 'title' ? 'selected' : '' ?>>По названию</option>
        </select>
    </label>
    <button type="submit">Найти</button>
    <a href="catalog.php" class="button" style="background: #6c7d8a;">Сбросить</a>
</form>

<?php if ($total === 0): ?>
    <p class="notice">Ничего не найдено. Измените параметры поиска или сбросьте фильтр.</p>
<?php else: ?>
    <p class="meta">Страница <strong><?= $page ?></strong> из <strong><?= $totalPages ?></strong></p>

    <h2>Мероприятия</h2>
    <div class="grid">
        <?php foreach ($events as $event): ?>
            <article class="card">
                <span class="tag"><?= htmlspecialchars($event['event_date']) ?></span>
                <h2><a href="detail.php?id=<?= $event['id'] ?>"><?= htmlspecialchars($event['title']) ?></a></h2>
                <p class="meta"><time datetime="<?= htmlspecialchars($event['event_date']) ?>"><?= htmlspecialchars($event['event_date']) ?></time></p>
                <p><?= htmlspecialchars($event['content']) ?></p>
                <a href="detail.php?id=<?= $event['id'] ?>">Подробнее</a>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if (!empty($splitEvents['today'])): ?>
        <h2>Мероприятия в день <?= htmlspecialchars($controlDate) ?> (на этой странице)</h2>
        <div class="grid">
            <?php foreach ($splitEvents['today'] as $event): ?>
                <article class="card highlight">
                    <span class="tag"><?= htmlspecialchars($event['event_date']) ?></span>
                    <h2><a href="detail.php?id=<?= $event['id'] ?>"><?= htmlspecialchars($event['title']) ?></a></h2>
                    <p class="meta"><time datetime="<?= htmlspecialchars($event['event_date']) ?>"><?= htmlspecialchars($event['event_date']) ?></time></p>
                    <p><?= htmlspecialchars($event['content']) ?></p>
                    <a href="detail.php?id=<?= $event['id'] ?>">Подробнее</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($totalPages > 1): ?>
        <nav aria-label="Страницы мероприятий" style="margin-top: 24px; display: flex; gap: 12px; align-items: center;">
            <?php if ($page > 1): ?>
                <a href="<?= pageUrl($page - 1, $q, $eventDateFilter, $rawSort) ?>" class="button" style="background: #6c7d8a;">← Назад</a>
            <?php endif; ?>
            <span>Страница <?= $page ?> из <?= $totalPages ?></span>
            <?php if ($page < $totalPages): ?>
                <a href="<?= pageUrl($page + 1, $q, $eventDateFilter, $rawSort) ?>" class="button" style="background: #6c7d8a;">Вперёд →</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<script src="catalog.js" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>