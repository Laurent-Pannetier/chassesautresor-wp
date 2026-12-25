function initResetStatsCard() {
    const buttons = document.querySelectorAll('[data-reset-stats]');
    const dialog = document.getElementById('outils-reset-dialog');
    const word = dialog ? dialog.querySelector('[data-reset-stats-word]') : null;
    const confirmButton = dialog ? dialog.querySelector('[data-reset-stats-confirm]') : null;
    const cancelButton = dialog ? dialog.querySelector('[data-reset-stats-cancel]') : null;
    if (!buttons.length || typeof resetStatsCard === 'undefined') {
        return;
    }

    let opener = null;

    const syncConfirm = () => {
        if (confirmButton && word) {
            confirmButton.disabled = word.value !== 'EFFACER';
        }
    };

    const dialogIsOpen = () => {
        if (!dialog) {
            return false;
        }
        return dialog.open === true || dialog.hasAttribute('open');
    };

    const closeDialog = () => {
        if (!dialog) {
            return;
        }
        if (word) {
            word.value = '';
        }
        syncConfirm();
        if (typeof dialog.close === 'function' && dialogIsOpen()) {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
        if (opener && typeof opener.focus === 'function') {
            opener.focus();
        }
    };

    const openDialog = (button) => {
        if (!dialog || !word) {
            return;
        }
        opener = button;
        if (word) {
            word.value = '';
        }
        syncConfirm();
        if (typeof dialog.showModal === 'function') {
            if (!dialogIsOpen()) {
                dialog.showModal();
            }
        } else {
            dialog.setAttribute('open', '');
        }
        word.focus();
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
            openDialog(btn);
        });
    });

    if (dialog && dialog.dataset.resetStatsDialogBound !== 'true') {
        dialog.dataset.resetStatsDialogBound = 'true';
        dialog.addEventListener('cancel', (event) => {
            event.preventDefault();
            closeDialog();
        });
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                closeDialog();
            }
        });
        dialog.addEventListener('close', () => {
            if (word) {
                word.value = '';
            }
            syncConfirm();
            if (opener && typeof opener.focus === 'function') {
                opener.focus();
            }
        });
    }

    if (word && word.dataset.resetStatsWordBound !== 'true') {
        word.dataset.resetStatsWordBound = 'true';
        word.addEventListener('input', syncConfirm);
        word.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
            }
        });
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
