<?php
$siteTitle = 'Студенческие конференции';
$pageTitle = 'Мероприятия без перезагрузки — ' . $siteTitle;
$currentPage = 'catalog';

// Открываем сессию для работы навигации
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require __DIR__ . '/includes/header.php';
?>
<h1>Мероприятия без перезагрузки</h1>
<p id="api-status" role="status" aria-live="polite">Нажмите кнопку, чтобы загрузить список.</p>
<button id="load-btn" type="button">Загрузить записи</button>

<h2>Добавить мероприятие</h2>
<form id="add-form" class="form">
    <label>
        Название
        <input name="title" required minlength="3" maxlength="120">
    </label>
    <label>
        Описание
        <textarea name="content" required minlength="20" maxlength="3000"></textarea>
    </label>
    <label>
        Дата проведения (2026-01-01 — 2027-12-31)
        <input type="date" name="event_date" required min="2026-01-01" max="2027-12-31">
    </label>
    <button type="submit">Добавить</button>
</form>

<div id="api-list"></div>

<script>
const status = document.getElementById('api-status');
const list = document.getElementById('api-list');
const loadBtn = document.getElementById('load-btn');
const addForm = document.getElementById('add-form');

let events = [];

async function request(payload) {
    const options = payload === undefined ? {} : {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload)
    };
    
    let response;
    try {
        response = await fetch('api-events.php', options);
    } catch {
        throw new Error('Нет связи с сервером. Перед повтором обновите страницу.');
    }
    
    let data;
    try {
        data = await response.json();
    } catch {
        throw new Error('Сервер вернул не JSON. Проверьте ответ во вкладке Network.');
    }
    
    if (!response.ok) {
        throw new Error(data.error || `Ошибка HTTP ${response.status}`);
    }
    
    return data;
}

function setBusy(value) {
    document.querySelectorAll('button').forEach(btn => {
        btn.disabled = value;
    });
    addForm.querySelectorAll('input, textarea').forEach(field => {
        field.disabled = value;
    });
}

function render() {
    list.innerHTML = '';
    
    if (events.length === 0) {
        const empty = document.createElement('p');
        empty.textContent = 'Мероприятий пока нет.';
        list.appendChild(empty);
        return;
    }
    
    events.forEach(event => {
        const card = document.createElement('article');
        card.className = 'card';
        
        const title = document.createElement('h2');
        title.textContent = event.title;
        
        const date = document.createElement('p');
        date.className = 'meta';
        date.textContent = event.event_date;
        
        const content = document.createElement('p');
        content.textContent = event.content;
        
        const deleteBtn = document.createElement('button');
        deleteBtn.type = 'button';
        deleteBtn.textContent = 'Удалить';
        deleteBtn.style.background = '#dc3545';
        deleteBtn.style.marginTop = '8px';
        deleteBtn.addEventListener('click', async () => {
            if (!confirm(`Удалить «${event.title}»?`)) return;
            
            setBusy(true);
            status.textContent = 'Удаление…';
            
            try {
                await request({ action: 'delete', id: event.id });
                events = events.filter(e => e.id !== event.id);
                render();
                status.textContent = 'Мероприятие удалено.';
            } catch (err) {
                status.textContent = err.message;
            } finally {
                setBusy(false);
            }
        });
        
        card.append(title, date, content, deleteBtn);
        list.appendChild(card);
    });
}

async function loadEvents() {
    setBusy(true);
    status.textContent = 'Загрузка…';
    list.innerHTML = '';
    
    try {
        const data = await request();
        events = data.events;
        render();
        status.textContent = `Загружено ${data.count} мероприятий`;
    } catch (err) {
        status.textContent = err.message;
    } finally {
        setBusy(false);
    }
}

loadBtn.addEventListener('click', loadEvents);

addForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const formData = new FormData(addForm);
    const payload = {
        action: 'create',
        title: formData.get('title'),
        content: formData.get('content'),
        event_date: formData.get('event_date'),
    };
    
    setBusy(true);
    status.textContent = 'Добавление…';
    
    try {
        const data = await request(payload);
        events.unshift(data.item);
        render();
        addForm.reset();
        status.textContent = `Мероприятие «${data.item.title}» добавлено.`;
    } catch (err) {
        status.textContent = err.message;
    } finally {
        setBusy(false);
    }
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>