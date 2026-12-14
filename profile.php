<?php
require_once __DIR__ . '/auth.php';

$siteTitle = 'Студенческие конференции';
$user = auth_require_user();
$pageTitle = 'Мой профиль — ' . $siteTitle;
$currentPage = 'login';

// Запрещаем кэширование страницы профиля
header('Cache-Control: no-store');

require __DIR__ . '/includes/header.php';
?>
<h1>Здравствуйте, <?= auth_e($user['name']) ?>!</h1>

<p>Email: <?= auth_e($user['email']) ?></p>
<p>Роль: <?= auth_e($user['role']) ?></p>

<?php if ($user['role'] === 'admin'): ?>
    <p><a href="admin.php" class="button" style="display: inline-block; background: #9b421b; color: #fff; padding: 10px 18px; text-decoration: none; border-radius: 4px;">Управление мероприятиями</a></p>
<?php endif; ?>

<form method="post" action="logout.php">
    <input type="hidden" name="csrf" value="<?= auth_e(auth_csrf()) ?>">
    <button type="submit">Выйти</button>
</form>

<p><a href="catalog.php">Перейти в каталог</a></p>

<?php require __DIR__ . '/includes/footer.php'; ?>