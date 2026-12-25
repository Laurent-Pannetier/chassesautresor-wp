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
    startFixtureTimer(root);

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

function startFixtureTimer(root) {
    const timer = root.querySelector('[data-stats-fixtures-timer]');
    if (!timer || typeof statsFixturesCard === 'undefined' || !statsFixturesCard.timerLabel) {
        return;
    }
    const expires = Number(timer.getAttribute('data-expires') || '0');
    const clock = timer.getAttribute('data-clock') || '';
    if (!expires || !clock) {
        return;
    }

    const render = () => {
        const left = expires - Math.floor(Date.now() / 1000);
        if (left <= 0) {
            window.location.reload();
            return false;
        }
        const minutes = Math.floor(left / 60);
        const seconds = String(left % 60).padStart(2, '0');
        timer.textContent = statsFixturesCard.timerLabel
            .replace('%1$s', minutes + ':' + seconds)
            .replace('%2$s', clock);
        return true;
    };

    if (!render()) {
        return;
    }
    window.setInterval(render, 1000);
}

document.addEventListener('DOMContentLoaded', initStatsFixturesCard);
document.addEventListener('myaccountSectionLoaded', (event) => {
    if (event.detail && event.detail.section === 'outils') {
        initStatsFixturesCard();
    }
});
