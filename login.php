<?php
require_once __DIR__ . '/auth.php';

$siteTitle = 'Студенческие конференции';
$pageTitle = 'Вход — ' . $siteTitle;
$currentPage = 'login';

// Если уже вошёл — сразу в профиль
if (auth_user() !== null) {
    header('Location: profile.php', true, 303);
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    auth_check_post();
    $email = strtolower(trim(auth_field($_POST, 'email')));
    $password = auth_field($_POST, 'password');
    $user = false;

    // Ищем пользователя только если email и пароль проходят базовую проверку
    if (strlen($email) <= 191 && filter_var($email, FILTER_VALIDATE_EMAIL) &&
        strlen($password) >= 12 && strlen($password) <= 72 && strpos($password, "\0") === false) {
        $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Резервный хеш — чтобы время ответа не зависело от того, есть ли пользователь
    $hash = $user ? $user['password_hash'] : '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    $validPassword = password_verify($password, $hash);

    if ($user && $validPassword) {
        // Успешный вход: меняем id сессии, сохраняем user_id, обновляем CSRF
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['auth_csrf'] = bin2hex(random_bytes(32));
        header('Location: profile.php', true, 303);
        exit;
    }

    // Одинаковое сообщение для неверного пароля и неизвестного email
    $error = 'Неверный email или пароль.';
}

require __DIR__ . '/includes/header.php';
?>
<h1>Вход</h1>

<?php if ($error !== ''): ?>
    <p role="alert" style="color: #dc3545;"><?= auth_e($error) ?></p>
<?php endif; ?>

<form class="form" method="post" action="login.php">
    <input type="hidden" name="csrf" value="<?= auth_e(auth_csrf()) ?>">

    <label>
        Email
        <input type="email" name="email" required autocomplete="username"
               value="<?= auth_e($email) ?>">
    </label>

    <label>
        Пароль
        <input type="password" name="password" required autocomplete="current-password">
    </label>

    <button type="submit">Войти</button>
</form>

<p><a href="register.php">Создать учётную запись</a></p>

<?php require __DIR__ . '/includes/footer.php'; ?>