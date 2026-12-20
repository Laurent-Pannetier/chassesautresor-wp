function initStatsFixturesCard() {
    const root = document.querySelector('[data-stats-fixtures]');
    if (!root || typeof statsFixturesCard === 'undefined' || root.dataset.statsFixturesBound === 'true') {
        return;
    }

    const huntSelect = root.querySelector('[data-stats-fixtures-hunt]');
    const actionButtons = root.querySelectorAll('[data-stats-fixtures-action]');
    if (!huntSelect || !actionButtons.length) {
        return;
    }

    root.dataset.statsFixturesBound = 'true';
    const syncButtons = () => {
        const ready = huntSelect.value !== '';
        actionButtons.forEach((button) => {
            button.disabled = !ready;
        });
    };
    huntSelect.addEventListener('change', syncButtons);
    syncButtons();

    actionButtons.forEach((button) => {
        button.addEventListener('click', function (event) {
            event.preventDefault();
            if (huntSelect.value === '') {
                return;
            }
            const action = button.getAttribute('data-stats-fixtures-action');
            const confirmText = action === 'purge'
                ? statsFixturesCard.confirmPurge
                : statsFixturesCard.confirmSeed;
            if (!window.confirm(confirmText)) {
                return;
            }

            huntSelect.disabled = true;
            actionButtons.forEach((item) => {
                item.disabled = true;
            });
            const ajaxAction = action === 'purge'
                ? 'cta_purge_statistics_fixtures'
                : 'cta_seed_statistics_fixtures';
            const body = new URLSearchParams({
                action: ajaxAction,
                nonce: statsFixturesCard.nonce,
                hunt_id: huntSelect.value,
            });

            window.fetch(statsFixturesCard.ajax_url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                },
                body: body.toString(),
            })
                .then((response) => response.json())
                .then((data) => {
                    if (data.success) {
                        window.alert((data.data && data.data.message) || statsFixturesCard.error);
                        window.location.reload();
                        return;
                    }
                    const message = typeof data.data === 'string' ? data.data : statsFixturesCard.error;
                    window.alert(message);
                })
                .catch(() => {
                    window.alert(statsFixturesCard.ajaxError);
                })
                .finally(() => {
                    huntSelect.disabled = false;
                    syncButtons();
                });
        });
    });
}

document.addEventListener('DOMContentLoaded', initStatsFixturesCard);
document.addEventListener('myaccountSectionLoaded', (event) => {
    if (event.detail && event.detail.section === 'outils') {
        initStatsFixturesCard();
    }
});
