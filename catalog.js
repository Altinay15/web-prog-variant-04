// Управление счётчиком видимых карточек и показом/скрытием описаний через DOM
document.addEventListener('DOMContentLoaded', () => {
    const grid = document.querySelector('.grid');
    if (!grid) {
        return;
    }

    const labelShowAll = 'Показать описания';
    const labelHideAll = 'Скрыть описания';
    const labelHideCard = 'Скрыть описание';
    const labelShowCard = 'Показать описание';

    // Блок счётчика видимых карточек над сеткой каталога
    const counterEl = document.createElement('p');
    counterEl.className = 'meta';
    counterEl.id = 'visible-cards-count';
    grid.parentNode.insertBefore(counterEl, grid);

    // Общая кнопка переключения описаний во всех карточках
    const toggleAllBtn = document.createElement('button');
    toggleAllBtn.type = 'button';
    toggleAllBtn.id = 'toggle-descriptions-btn';
    toggleAllBtn.textContent = labelHideAll;
    grid.parentNode.insertBefore(toggleAllBtn, grid);

    function isCardVisible(card) {
        if (card.hidden) {
            return false;
        }
        const style = window.getComputedStyle(card);
        return style.display !== 'none' && style.visibility !== 'hidden';
    }

    function updateVisibleCounter() {
        const cards = Array.from(grid.querySelectorAll('article.card'));
        const visibleCount = cards.filter(isCardVisible).length;
        counterEl.textContent = '';
        counterEl.append(document.createTextNode('Видимых карточек в каталоге: ' + String(visibleCount)));
    }

    function getDescriptionParagraph(card) {
        // В карточке описание — первый абзац <p> без класса meta
        const paragraphs = Array.from(card.querySelectorAll('p'));
        return paragraphs.find((p) => !p.classList.contains('meta')) || null;
    }

    function syncAllButtonLabel() {
        const cards = Array.from(grid.querySelectorAll('article.card'));
        const descriptions = cards
            .map(getDescriptionParagraph)
            .filter((p) => p !== null);

        if (descriptions.length === 0) {
            return;
        }

        const allHidden = descriptions.every((p) => p.hidden);
        toggleAllBtn.textContent = allHidden ? labelShowAll : labelHideAll;
    }

    // Добавляем индивидуальную кнопку переключения описания в каждую карточку
    const cards = Array.from(grid.querySelectorAll('article.card'));
    cards.forEach((card) => {
        const desc = getDescriptionParagraph(card);
        if (!desc) {
            return;
        }

        const cardBtn = document.createElement('button');
        cardBtn.type = 'button';
        cardBtn.className = 'card-toggle-desc';
        cardBtn.textContent = labelHideCard;

        cardBtn.addEventListener('click', () => {
            const nextHidden = !desc.hidden;
            desc.hidden = nextHidden;
            cardBtn.textContent = nextHidden ? labelShowCard : labelHideCard;
            syncAllButtonLabel();
        });

        card.appendChild(cardBtn);
    });

    toggleAllBtn.addEventListener('click', () => {
        const cardsNow = Array.from(grid.querySelectorAll('article.card'));
        const descriptions = cardsNow
            .map(getDescriptionParagraph)
            .filter((p) => p !== null);

        const shouldHide = descriptions.some((p) => !p.hidden);

        descriptions.forEach((desc) => {
            desc.hidden = shouldHide;
            const parentCard = desc.closest('article.card');
            const cardBtn = parentCard ? parentCard.querySelector('.card-toggle-desc') : null;
            if (cardBtn) {
                cardBtn.textContent = shouldHide ? labelShowCard : labelHideCard;
            }
        });

        toggleAllBtn.textContent = shouldHide ? labelShowAll : labelHideAll;
    });

    // Следим за изменениями карточек в сетке, чтобы счётчик всегда соответствовал DOM
    const observer = new MutationObserver(() => {
        updateVisibleCounter();
        syncAllButtonLabel();
    });
    observer.observe(grid, { childList: true, subtree: true, attributes: true, attributeFilter: ['hidden', 'style', 'class'] });

    updateVisibleCounter();
    syncAllButtonLabel();
});