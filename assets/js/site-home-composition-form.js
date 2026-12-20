function serializeSiteHomeComposition(form) {
    const parts = [];
    form.querySelectorAll('textarea, input').forEach((field) => {
        if (!field.name || field.type === 'hidden' || field.type === 'submit') {
            return;
        }
        if (field.type === 'radio' || field.type === 'checkbox') {
            parts.push(field.name + '=' + (field.checked ? field.value : ''));
            return;
        }
        parts.push(field.name + '=' + field.value);
    });
    return parts.join('&');
}

function initSiteHomeCompositionForm() {
    const form = document.querySelector('[data-site-home-composition]');
    const button = form ? form.querySelector('[data-site-home-composition-save]') : null;
    if (!form || !button || form.dataset.siteHomeCompositionBound === 'true') {
        return;
    }

    form.dataset.siteHomeCompositionBound = 'true';
    const initial = serializeSiteHomeComposition(form);
    const syncButton = () => {
        button.disabled = serializeSiteHomeComposition(form) === initial;
    };

    form.addEventListener('input', syncButton);
    form.addEventListener('change', syncButton);
    syncButton();
}

document.addEventListener('DOMContentLoaded', initSiteHomeCompositionForm);
document.addEventListener('myaccountSectionLoaded', (event) => {
    if (event.detail && event.detail.section === 'outils') {
        initSiteHomeCompositionForm();
    }
});
