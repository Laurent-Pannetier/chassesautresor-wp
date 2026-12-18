function initRiddleResetStatsCard() {
    const root = document.querySelector('[data-riddle-reset]');
    if (!root || typeof riddleResetStatsCard === 'undefined' || root.dataset.riddleResetBound === 'true') {
        return;
    }

    const select = root.querySelector('[data-riddle-reset-select]');
    const button = root.querySelector('[data-riddle-reset-submit]');
    if (!select || !button) {
        return;
    }

    root.dataset.riddleResetBound = 'true';
    const syncButton = () => {
        button.disabled = select.value === '';
    };
    select.addEventListener('change', syncButton);
    syncButton();

    button.addEventListener('click', function (event) {
        event.preventDefault();
        const option = select.options[select.selectedIndex];
        if (!option || option.value === '') {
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
        const body = new URLSearchParams({
            action: 'cta_reset_riddle_stats',
            nonce: riddleResetStatsCard.nonce,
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
                select.disabled = false;
                syncButton();
            });
    });
}

document.addEventListener('DOMContentLoaded', initRiddleResetStatsCard);
document.addEventListener('myaccountSectionLoaded', (event) => {
    if (event.detail && event.detail.section === 'outils') {
        initRiddleResetStatsCard();
    }
});
