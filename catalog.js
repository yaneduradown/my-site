document.addEventListener('DOMContentLoaded', () => {
    const cards = document.querySelectorAll('.card');
    const counter = document.getElementById('card-counter');
    
    // Обновить счётчик
    function updateCounter() {
        const visibleCards = document.querySelectorAll('.card:not([style*="display: none"])');
        if (counter) {
            counter.textContent = `Видимо карточек: ${visibleCards.length} из ${cards.length}`;
        }
    }
    
    // Добавить кнопку "Скрыть описание" к каждой карточке
    cards.forEach(card => {
        const description = card.querySelector('p:nth-of-type(2)');
        if (!description) return;
        
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.textContent = 'Скрыть';
        btn.style.marginTop = '8px';
        btn.style.padding = '4px 10px';
        btn.style.fontSize = '14px';
        btn.style.background = '#6c7d8a';
        btn.style.color = '#fff';
        btn.style.border = '0';
        btn.style.borderRadius = '4px';
        btn.style.cursor = 'pointer';
        
        btn.addEventListener('click', () => {
            const isVisible = description.style.display !== 'none';
            description.style.display = isVisible ? 'none' : 'block';
            btn.textContent = isVisible ? 'Показать' : 'Скрыть';
        });
        
        card.appendChild(btn);
    });
    
    // Общая кнопка "Скрыть/Показать описания"
    const toggleBtn = document.getElementById('toggle-descriptions');
    if (toggleBtn) {
        let allHidden = false;
        
        toggleBtn.addEventListener('click', () => {
            allHidden = !allHidden;
            
            cards.forEach(card => {
                const desc = card.querySelector('p:nth-of-type(2)');
                if (desc) {
                    desc.style.display = allHidden ? 'none' : 'block';
                }
            });
            
            toggleBtn.textContent = allHidden ? 'Показать описания' : 'Скрыть описания';
        });
    }
    
    // Инициализация счётчика
    updateCounter();
});