<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle ?? 'Студенческие конференции') ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<a class="skip" href="#main">К содержимому</a>
<header>
    <a class="brand" href="index.php"><?= htmlspecialchars($siteTitle ?? 'Студенческие конференции') ?></a>
    <nav aria-label="Основная навигация">
        <a href="index.php"<?= ($currentPage ?? '') === 'index' ? ' aria-current="page"' : '' ?>>Главная</a>
        <a href="catalog.php"<?= ($currentPage ?? '') === 'catalog' ? ' aria-current="page"' : '' ?>>Мероприятия</a>
        <a href="contacts.php"<?= ($currentPage ?? '') === 'contacts' ? ' aria-current="page"' : '' ?>>Контакты</a>
        <a href="saved.php"<?= ($currentPage ?? '') === 'saved' ? ' aria-current="page"' : '' ?>>Избранное</a>
        <?php
        // Проверяем, вошёл ли пользователь (по сессии)
        $isUserLoggedIn = isset($_SESSION['user_id']) && is_int($_SESSION['user_id']) && $_SESSION['user_id'] > 0;
        
        if ($isUserLoggedIn):
        ?>
            <a href="profile.php"<?= ($currentPage ?? '') === 'login' ? ' aria-current="page"' : '' ?>>Профиль</a>
            <a href="admin.php"<?= ($currentPage ?? '') === 'admin' ? ' aria-current="page"' : '' ?>>Управление</a>
        <?php else: ?>
            <a href="login.php"<?= ($currentPage ?? '') === 'login' ? ' aria-current="page"' : '' ?>>Вход</a>
        <?php endif; ?>
    </nav>
</header>
<main class="guide" id="main">