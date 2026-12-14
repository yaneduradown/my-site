<?php
$siteTitle = 'Студенческие конференции';
$pageTitle = 'Контакты — ' . $siteTitle;
$currentPage = 'contacts';

// Открываем сессию для работы навигации
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config.php';

// Читаем контакты из БД
$stmt = $pdo->query('SELECT name, email, role FROM contacts ORDER BY id ASC');
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<h1>Контакты</h1>
<div class="grid">
    <?php foreach ($contacts as $contact): ?>
        <section class="card">
            <h2><?= htmlspecialchars($contact['name']) ?></h2>
            <p><a href="mailto:<?= htmlspecialchars($contact['email']) ?>"><?= htmlspecialchars($contact['email']) ?></a></p>
            <p>Роль: <?= htmlspecialchars($contact['role']) ?></p>
        </section>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>