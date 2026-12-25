function initRiddleResetStatsCard() {
    const root = document.querySelector('[data-riddle-reset]');
    if (!root || typeof riddleResetStatsCard === 'undefined' || root.dataset.riddleResetBound === 'true') {
        return;
    }

    const huntSelect = root.querySelector('[data-riddle-reset-hunt]');
    const select = root.querySelector('[data-riddle-reset-select]');
    const button = root.querySelector('[data-riddle-reset-submit]');
    const empty = root.querySelector('[data-riddle-reset-empty]');
    const catalogsNode = root.querySelector('[data-riddle-reset-catalogs]');
    if (!huntSelect || !select || !button) {
        return;
    }

    let catalogs = riddleResetStatsCard.catalogs || {};
    if (catalogsNode && catalogsNode.textContent) {
        try {
            catalogs = JSON.parse(catalogsNode.textContent);
        } catch (error) {
            catalogs = riddleResetStatsCard.catalogs || {};
        }
    }

    root.dataset.riddleResetBound = 'true';
    const fillRiddles = () => {
        const huntId = huntSelect.value;
        const list = huntId && catalogs[huntId] ? catalogs[huntId] : [];
        select.innerHTML = '';
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = riddleResetStatsCard.chooseRiddle || '';
        select.appendChild(placeholder);
        list.forEach((riddle) => {
            const option = document.createElement('option');
            option.value = String(riddle.id);
            option.textContent = riddle.title || String(riddle.id);
            option.setAttribute('data-title', riddle.title || '');
            option.setAttribute(
                'data-dependents',
                Array.isArray(riddle.dependents) ? riddle.dependents.join('|') : ''
            );
            select.appendChild(option);
        });
        const hasHunt = huntId !== '';
        select.disabled = !hasHunt || list.length === 0;
        if (empty) {
            empty.hidden = !hasHunt || list.length > 0;
        }
        button.disabled = select.value === '';
    };
    const syncButton = () => {
        button.disabled = huntSelect.value === '' || select.value === '';
    };
    huntSelect.addEventListener('change', fillRiddles);
    select.addEventListener('change', syncButton);
    fillRiddles();

    button.addEventListener('click', function (event) {
        event.preventDefault();
        const option = select.options[select.selectedIndex];
        if (!option || option.value === '' || huntSelect.value === '') {
            return;
        }

        const title = option.getAttribute('data-title') || option.textContent || '';
        const dependents = (option.getAttribute('data-dependents') || '')
            .split('|')
            .map((item) => item.trim())
            .filter(Boolean);
        const confirmText = dependents.length
            ? riddleResetStatsCard.confirmDependents
                .replace('%s', title)
                .replace('%s', dependents.join(', '))
            : riddleResetStatsCard.confirm.replace('%s', title);
        if (!window.confirm(confirmText)) {
            return;
        }

        button.disabled = true;
        select.disabled = true;
        huntSelect.disabled = true;
        const body = new URLSearchParams({
            action: 'cta_reset_riddle_stats',
            nonce: riddleResetStatsCard.nonce,
            hunt_id: huntSelect.value,
            riddle_id: option.value,
        });
        window.fetch(riddleResetStatsCard.ajax_url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            },
            body: body.toString(),
        })
            .then((response) => response.json())
            .then((data) => {
                if (data.success) {
                    window.alert(riddleResetStatsCard.success);
                    if (
                        typeof window.confirmSiteHomeCompositionLeave === 'function'
                        && !window.confirmSiteHomeCompositionLeave()
                    ) {
                        return;
                    }
                    window.location.reload();
                    return;
                }
                const message = typeof data.data === 'string' ? data.data : riddleResetStatsCard.error;
                window.alert(message);
            })
            .catch(() => {
                window.alert(riddleResetStatsCard.ajaxError);
            })
            .finally(() => {
                huntSelect.disabled = false;
                fillRiddles();
            });
    });
}

document.addEventListener('DOMContentLoaded', initRiddleResetStatsCard);
document.addEventListener('myaccountSectionLoaded', (event) => {
    if (event.detail && event.detail.section === 'outils') {
        initRiddleResetStatsCard();
    }
});
