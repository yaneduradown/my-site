<?php
require_once __DIR__ . '/access.php';
auth_require_admin(); // ← проверка: гость → login, user → 403, admin → продолжаем

$siteTitle = 'Студенческие конференции';
$pageTitle = 'Управление — ' . $siteTitle;
$currentPage = 'admin';

$title = '';
$content = '';
$eventDate = '';
$editId = null;
$errors = [];
$success = '';

// === GET ?edit=id — предварительное заполнение формы ===
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $rawEditId = $_GET['edit'];
    $editId = filter_var($rawEditId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($editId !== false) {
        $stmt = $pdo->prepare('SELECT id, title, content, event_date FROM events WHERE id = ?');
        $stmt->execute([$editId]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($existing) {
            $title = $existing['title'];
            $content = $existing['content'];
            $eventDate = $existing['event_date'];
        } else {
            $errors['general'] = 'Мероприятие с id=' . $editId . ' не найдено.';
            $editId = null;
        }
    } else {
        $errors['general'] = 'Некорректный идентификатор для редактирования.';
    }
}

// === POST — создание / обновление / удаление ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $eventDate = trim($_POST['event_date'] ?? '');
    $editId = filter_var($_POST['edit_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    $titleLength = mb_strlen($title, 'UTF-8');
    if ($titleLength < 3 || $titleLength > 120) {
        $errors['title'] = 'Название должно содержать от 3 до 120 символов (сейчас: ' . $titleLength . ').';
    }

    $contentLength = mb_strlen($content, 'UTF-8');
    if ($contentLength < 20 || $contentLength > 3000) {
        $errors['content'] = 'Описание должно содержать от 20 до 3000 символов (сейчас: ' . $contentLength . ').';
    }

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDate)) {
        $dateParts = explode('-', $eventDate);
        $year = (int) $dateParts[0];
        $month = (int) $dateParts[1];
        $day = (int) $dateParts[2];
        if (checkdate($month, $day, $year)) {
            if ($eventDate < '2026-01-01' || $eventDate > '2027-12-31') {
                $errors['event_date'] = 'Дата должна быть в диапазоне 2026-01-01 — 2027-12-31.';
            }
        } else {
            $errors['event_date'] = 'Некорректная дата (например, 30 февраля).';
        }
    } else {
        $errors['event_date'] = 'Формат даты: ГГГГ-ММ-ДД (например, 2026-11-20).';
    }

    if (empty($errors)) {
        try {
            if ($action === 'create') {
                $stmt = $pdo->prepare(
                    'INSERT INTO events (title, content, created_at, event_date) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$title, $content, date('Y-m-d'), $eventDate]);
                header('Location: admin.php?created=1', true, 303);
                exit;
            }

            if ($action === 'update' && $editId !== false) {
                $stmt = $pdo->prepare(
                    'UPDATE events SET title = ?, content = ?, event_date = ? WHERE id = ?'
                );
                $stmt->execute([$title, $content, $eventDate, $editId]);
                if ($stmt->rowCount() === 0) {
                    $errors['general'] = 'Мероприятие с id=' . $editId . ' не найдено или не изменено.';
                } else {
                    header('Location: admin.php?updated=1', true, 303);
                    exit;
                }
            }

            if ($action === 'delete' && $editId !== false) {
                $stmt = $pdo->prepare('DELETE FROM events WHERE id = ?');
                $stmt->execute([$editId]);
                if ($stmt->rowCount() === 0) {
                    $errors['general'] = 'Мероприятие с id=' . $editId . ' уже удалено.';
                } else {
                    header('Location: admin.php?deleted=1', true, 303);
                    exit;
                }
            }

            $errors['general'] = 'Неизвестное действие.';
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $errors['title'] = 'Мероприятие с таким названием уже существует.';
            } else {
                error_log((string) $e);
                $errors['general'] = 'Ошибка базы данных. Проверьте журнал сервера.';
            }
        }
    }
}

// === Читаем список мероприятий для таблицы ===
$stmt = $pdo->query('SELECT id, title, event_date FROM events ORDER BY id ASC');
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($events as &$event) {
    $event['id'] = (int) $event['id'];
}
unset($event);

// === Сообщения об успехе (после редиректа) ===
if (isset($_GET['created']) && $_GET['created'] === '1') {
    $success = 'Мероприятие успешно добавлено.';
} elseif (isset($_GET['updated']) && $_GET['updated'] === '1') {
    $success = 'Мероприятие успешно обновлено.';
} elseif (isset($_GET['deleted']) && $_GET['deleted'] === '1') {
    $success = 'Мероприятие успешно удалено.';
}

// === ТЕПЕРЬ начинаем вывод HTML ===
require __DIR__ . '/includes/header.php';
?>
<h1>Управление мероприятиями</h1>

<?php if ($success): ?>
    <div class="notice" style="background: #d4edda; border-color: #28a745; color: #155724;">
        <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>

<?php if (isset($errors['general'])): ?>
    <div class="notice" style="background: #f8d7da; border-color: #dc3545; color: #721c24;">
        <?= htmlspecialchars($errors['general']) ?>
    </div>
<?php endif; ?>

<h2><?= $editId ? 'Редактировать мероприятие (id=' . $editId . ')' : 'Новое мероприятие' ?></h2>

<form class="form" action="admin.php" method="post">
    <?php if ($editId): ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="edit_id" value="<?= $editId ?>">
    <?php else: ?>
        <input type="hidden" name="action" value="create">
    <?php endif; ?>

    <label>
        Название
        <input name="title" required minlength="3" maxlength="120"
               value="<?= htmlspecialchars($title) ?>">
        <?php if (isset($errors['title'])): ?>
            <small style="color: #dc3545;"><?= htmlspecialchars($errors['title']) ?></small>
        <?php endif; ?>
    </label>

    <label>
        Описание
        <textarea name="content" required minlength="20" maxlength="3000"><?= htmlspecialchars($content) ?></textarea>
        <?php if (isset($errors['content'])): ?>
            <small style="color: #dc3545;"><?= htmlspecialchars($errors['content']) ?></small>
        <?php endif; ?>
    </label>

    <label>
        Дата проведения (2026-01-01 — 2027-12-31)
        <input type="date" name="event_date" required min="2026-01-01" max="2027-12-31"
               value="<?= htmlspecialchars($eventDate) ?>">
        <?php if (isset($errors['event_date'])): ?>
            <small style="color: #dc3545;"><?= htmlspecialchars($errors['event_date']) ?></small>
        <?php endif; ?>
    </label>

    <div style="display: flex; gap: 12px;">
        <button type="submit"><?= $editId ? 'Сохранить изменения' : 'Создать мероприятие' ?></button>
        <?php if ($editId): ?>
            <a href="admin.php" class="button" style="background: #6c7d8a;">Отмена</a>
        <?php endif; ?>
    </div>
</form>

<h2>Список мероприятий (<?= count($events) ?>)</h2>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th scope="col">ID</th>
                <th scope="col">Название</th>
                <th scope="col">Дата проведения</th>
                <th scope="col">Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($events as $event): ?>
                <tr>
                    <td><?= $event['id'] ?></td>
                    <td><?= htmlspecialchars($event['title']) ?></td>
                    <td><?= htmlspecialchars($event['event_date']) ?></td>
                    <td>
                        <a href="admin.php?edit=<?= $event['id'] ?>">Редактировать</a>
                        <form action="admin.php" method="post" style="display: inline;"
                              onsubmit="return confirm('Удалить это мероприятие?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="edit_id" value="<?= $event['id'] ?>">
                            <button type="submit" style="background: #dc3545; padding: 4px 10px; font-size: 14px;">Удалить</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>