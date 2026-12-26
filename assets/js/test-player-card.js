function initTestPlayerCard() {
    document.querySelectorAll('[data-test-player-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const question = form.dataset.confirm || '';
            if (question !== '' && !window.confirm(question)) {
                event.preventDefault();
                return;
            }
            if (
                typeof window.confirmSiteHomeCompositionLeave === 'function'
                && !window.confirmSiteHomeCompositionLeave()
            ) {
                event.preventDefault();
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', initTestPlayerCard);
