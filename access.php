<?php
require_once __DIR__ . '/auth.php';

function auth_require_admin(): array {
    $user = auth_require_user();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        
        // Показываем красивую страницу ошибки
        $siteTitle = 'Студенческие конференции';
        $pageTitle = 'Доступ запрещён — ' . $siteTitle;
        $currentPage = 'admin';
        
        require __DIR__ . '/includes/header.php';
        ?>
        <h1>Доступ запрещён</h1>
        <div class="notice" style="background: #f8d7da; border-color: #dc3545; color: #721c24;">
            <p>Недостаточно прав. Управление мероприятиями доступно только администратору.</p>
            <p>Если вы считаете, что это ошибка, обратитесь к администратору сайта.</p>
        </div>
        <p><a href="catalog.php">Вернуться в каталог</a></p>
        <?php
        require __DIR__ . '/includes/footer.php';
        exit;
    }
    return $user;
}