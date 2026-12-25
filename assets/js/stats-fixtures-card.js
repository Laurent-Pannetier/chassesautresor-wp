function confirmUnsavedHomeText() {
    if (typeof window.confirmSiteHomeCompositionLeave === 'function') {
        return window.confirmSiteHomeCompositionLeave();
    }
    return true;
}

function initStatsFixturesCard() {
    const root = document.querySelector('[data-stats-fixtures]');
    if (!root || typeof statsFixturesCard === 'undefined' || root.dataset.statsFixturesBound === 'true') {
        return;
    }

    const huntSelect = root.querySelector('[data-stats-fixtures-hunt]');
    const seedButton = root.querySelector('[data-stats-fixtures-action="seed"]');
    const purgeButton = root.querySelector('[data-stats-fixtures-action="purge"]');
    const status = root.querySelector('[data-stats-fixtures-status]');
    if (!huntSelect || !seedButton || !purgeButton) {
        return;
    }

    root.dataset.statsFixturesBound = 'true';
    const fixtureCount = () => Number(root.getAttribute('data-stats-fixtures-count') || '0');
    const syncButtons = () => {
        seedButton.disabled = huntSelect.value === '';
        purgeButton.disabled = fixtureCount() <= 0;
    };
    huntSelect.addEventListener('change', syncButtons);
    syncButtons();
    startFixtureTimer(root, status, purgeButton);

    [seedButton, purgeButton].forEach((button) => {
        button.addEventListener('click', function (event) {
            event.preventDefault();
            const action = button.getAttribute('data-stats-fixtures-action');
            if (action === 'seed' && huntSelect.value === '') {
                return;
            }
            if (action === 'purge' && fixtureCount() <= 0) {
                return;
            }
            const confirmText = action === 'purge'
                ? statsFixturesCard.confirmPurge
                : statsFixturesCard.confirmSeed;
            if (!window.confirm(confirmText)) {
                return;
            }
            if (!confirmUnsavedHomeText()) {
                return;
            }

            huntSelect.disabled = true;
            seedButton.disabled = true;
            purgeButton.disabled = true;
            const ajaxAction = action === 'purge'
                ? 'cta_purge_statistics_fixtures'
                : 'cta_seed_statistics_fixtures';
            const body = new URLSearchParams({
                action: ajaxAction,
                nonce: statsFixturesCard.nonce,
            });
            if (action === 'seed') {
                body.set('hunt_id', huntSelect.value);
            }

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

function startFixtureTimer(root, status, purgeButton) {
    const timer = root.querySelector('[data-stats-fixtures-timer]');
    if (!timer || typeof statsFixturesCard === 'undefined' || !statsFixturesCard.timerLabel) {
        return;
    }
    const expires = Number(timer.getAttribute('data-expires') || '0');
    const clock = timer.getAttribute('data-clock') || '';
    if (!expires || !clock) {
        return;
    }

    let timerId = 0;
    const render = () => {
        const left = expires - Math.floor(Date.now() / 1000);
        if (left <= 0) {
            if (status) {
                status.textContent = statsFixturesCard.expired || 'Les joueurs de test ont expiré.';
            }
            timer.textContent = statsFixturesCard.expired || 'Les joueurs de test ont expiré.';
            root.setAttribute('data-stats-fixtures-count', '0');
            if (purgeButton) {
                purgeButton.disabled = true;
            }
            if (timerId) {
                window.clearInterval(timerId);
                timerId = 0;
            }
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
    timerId = window.setInterval(render, 1000);
}

document.addEventListener('DOMContentLoaded', initStatsFixturesCard);
document.addEventListener('myaccountSectionLoaded', (event) => {
    if (event.detail && event.detail.section === 'outils') {
        initStatsFixturesCard();
    }
});
