<?php
require_once __DIR__ . '/bootstrap.php';

$siteTitle = 'Студенческие конференции';
$pageTitle = 'Регистрация — ' . $siteTitle;
$currentPage = 'login';

$errors = [];
$name = '';
$email = '';
$registered = isset($_GET['done']) && $_GET['done'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    auth_check_post();
    $name = trim(auth_field($_POST, 'name'));
    $email = strtolower(trim(auth_field($_POST, 'email')));
    $password = auth_field($_POST, 'password');
    $confirmation = auth_field($_POST, 'confirmation');

    // Валидация имени: 1–80 символов
    if ($name === '' || mb_strlen($name, 'UTF-8') > 80) {
        $errors[] = 'Имя должно содержать от 1 до 80 символов.';
    }

    // Валидация email: до 191 байта, корректный формат
    if (strlen($email) > 191 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Введите корректный email длиной не более 191 байта.';
    }

    // Валидация пароля: 12–72 байта, без нулевого байта
    if (strlen($password) < 12 || strlen($password) > 72 || strpos($password, "\0") !== false) {
        $errors[] = 'Пароль должен содержать от 12 до 72 байт без нулевого байта.';
    }

    // Совпадение паролей
    if ($password !== $confirmation) {
        $errors[] = 'Пароли не совпадают.';
    }

    // Если ошибок нет — INSERT
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'user')"
            );
            $stmt->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_BCRYPT),
            ]);
            header('Location: register.php?done=1', true, 303);
            exit;
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $errors[] = 'Этот email уже зарегистрирован.';
            } else {
                error_log((string) $exception);
                http_response_code(500);
                $errors[] = 'Не удалось создать пользователя. Проверьте журнал сервера.';
            }
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<h1>Регистрация</h1>

<?php if ($registered): ?>
    <div class="notice" style="background: #d4edda; border-color: #28a745; color: #155724;">
        Регистрация завершена. Теперь можно <a href="login.php">войти</a> в свою учётную запись.
    </div>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
    <p role="alert" style="color: #dc3545;"><?= auth_e($error) ?></p>
<?php endforeach; ?>

<form class="form" method="post" action="register.php">
    <input type="hidden" name="csrf" value="<?= auth_e(auth_csrf()) ?>">

    <label>
        Имя
        <input name="name" maxlength="80" required autocomplete="name"
               value="<?= auth_e($name) ?>">
    </label>

    <label>
        Email
        <input type="email" name="email" maxlength="191" required autocomplete="email"
               value="<?= auth_e($email) ?>">
        <small>Этот email будет использоваться для входа.</small>
    </label>

    <p id="password-hint">
        Пароль: 12–72 байта. Латинская буква занимает один байт, русская обычно два.
        Для первой проверки используйте латинские буквы и цифры.
    </p>

    <label>
        Пароль
        <input type="password" name="password" required autocomplete="new-password"
               aria-describedby="password-hint">
    </label>

    <label>
        Повтор пароля
        <input type="password" name="confirmation" required autocomplete="new-password">
    </label>

    <button type="submit">Создать учётную запись</button>
</form>

<p><a href="login.php">Уже есть учётная запись</a></p>

<?php require __DIR__ . '/includes/footer.php'; ?>