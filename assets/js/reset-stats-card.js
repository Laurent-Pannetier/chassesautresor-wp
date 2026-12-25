function initResetStatsCard() {
    const buttons = document.querySelectorAll('[data-reset-stats]');
    const dialog = document.getElementById('outils-reset-dialog');
    const word = dialog ? dialog.querySelector('[data-reset-stats-word]') : null;
    const confirmButton = dialog ? dialog.querySelector('[data-reset-stats-confirm]') : null;
    const cancelButton = dialog ? dialog.querySelector('[data-reset-stats-cancel]') : null;
    if (!buttons.length || typeof resetStatsCard === 'undefined') {
        return;
    }

    const syncConfirm = () => {
        if (confirmButton && word) {
            confirmButton.disabled = word.value !== 'EFFACER';
        }
    };

    const closeDialog = () => {
        if (!dialog) {
            return;
        }
        dialog.hidden = true;
        if (word) {
            word.value = '';
        }
        syncConfirm();
    };

    const submitReset = () => {
        if (!word || word.value !== 'EFFACER') {
            return;
        }
        buttons.forEach((button) => {
            button.disabled = true;
        });
        if (confirmButton) {
            confirmButton.disabled = true;
        }
        fetch(resetStatsCard.ajax_url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            },
            body: 'action=cta_reset_stats&nonce=' + encodeURIComponent(resetStatsCard.nonce)
                + '&confirm=' + encodeURIComponent(word.value),
        })
            .then((resp) => resp.json())
            .then((data) => {
                if (data.success) {
                    alert(resetStatsCard.success);
                    if (
                        typeof window.confirmSiteHomeCompositionLeave === 'function'
                        && !window.confirmSiteHomeCompositionLeave()
                    ) {
                        return;
                    }
                    window.location.reload();
                } else {
                    alert(`${resetStatsCard.error} ${data.data || ''}`.trim());
                }
            })
            .catch(() => {
                alert(resetStatsCard.ajaxError);
            })
            .finally(() => {
                buttons.forEach((button) => {
                    button.disabled = false;
                });
                syncConfirm();
            });
    };

    buttons.forEach((btn) => {
        if (btn.dataset.resetStatsBound === 'true') {
            return;
        }
        btn.dataset.resetStatsBound = 'true';
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            if (!dialog || !word) {
                return;
            }
            dialog.hidden = false;
            word.focus();
            syncConfirm();
        });
    });

    if (word && word.dataset.resetStatsWordBound !== 'true') {
        word.dataset.resetStatsWordBound = 'true';
        word.addEventListener('input', syncConfirm);
    }
    if (confirmButton && confirmButton.dataset.resetStatsConfirmBound !== 'true') {
        confirmButton.dataset.resetStatsConfirmBound = 'true';
        confirmButton.addEventListener('click', submitReset);
    }
    if (cancelButton && cancelButton.dataset.resetStatsCancelBound !== 'true') {
        cancelButton.dataset.resetStatsCancelBound = 'true';
        cancelButton.addEventListener('click', closeDialog);
    }
}

document.addEventListener('DOMContentLoaded', initResetStatsCard);
document.addEventListener('myaccountSectionLoaded', (e) => {
    if (e.detail.section === 'outils') {
        initResetStatsCard();
    }
});
