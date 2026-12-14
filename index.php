<?php
$siteTitle = 'Студенческие конференции';
$pageTitle = 'Главная — ' . $siteTitle;
$currentPage = 'index';

// Открываем сессию для работы навигации
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/data/info.php';

// Последние 3 записи (по created_at DESC)
$sorted = $events;
usort($sorted, fn($a, $b) => strcmp($b['created_at'], $a['created_at']));
$latest = array_slice($sorted, 0, 3);
?>
<section class="hero">
    <h1><?= htmlspecialchars($siteTitle) ?></h1>
    <p>Лекции, мастер-классы и встречи для студентов.</p>
    <a class="button" href="catalog.php">Открыть каталог</a>
</section>
<h2>Последние обновления</h2>
<div class="grid">
    <?php foreach ($latest as $event): ?>
        <article class="card">
            <span class="tag"><?= htmlspecialchars($event['event_date']) ?></span>
            <h2><a href="detail.php?id=<?= (int) $event['id'] ?>"><?= htmlspecialchars($event['title']) ?></a></h2>
            <p class="meta"><time datetime="<?= htmlspecialchars($event['event_date']) ?>"><?= htmlspecialchars($event['event_date']) ?></time></p>
            <p><?= htmlspecialchars($event['content']) ?></p>
            <a href="detail.php?id=<?= (int) $event['id'] ?>">Подробнее</a>
        </article>
    <?php endforeach; ?>
</div>
<h2>О проекте</h2>
<p><?= htmlspecialchars($siteTitle) ?> — небольшой учебный сайт. Все имена и записи вымышлены.</p>
<?php require __DIR__ . '/includes/footer.php'; ?>