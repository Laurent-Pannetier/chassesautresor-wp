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

function huntIdFromField(field) {
    const match = field.name && field.name.match(/\[(\d+)\]/);
    return match ? match[1] : '';
}

function syncSiteHomePlacement(form) {
    const featured = form.querySelector('input[name="featured_hunt_id"]:checked');
    const featuredId = featured ? featured.value : '';
    form.querySelectorAll('input[type="checkbox"]').forEach((field) => {
        const huntId = huntIdFromField(field);
        if (!huntId) {
            return;
        }
        const isFeatured = huntId === featuredId;
        if (field.name.indexOf('head[') === 0) {
            if (isFeatured) {
                field.checked = true;
                field.disabled = true;
            } else {
                field.disabled = false;
            }
            return;
        }
        if (field.name.indexOf('archive[') === 0) {
            if (isFeatured) {
                field.checked = false;
                field.disabled = true;
            } else {
                field.disabled = false;
            }
        }
    });
}

function siteHomeCompositionIsDirty() {
    const form = document.querySelector('[data-site-home-composition]');
    if (!form || !form.dataset.siteHomeCompositionInitial) {
        return false;
    }
    return serializeSiteHomeComposition(form) !== form.dataset.siteHomeCompositionInitial;
}

function confirmSiteHomeCompositionLeave() {
    if (!siteHomeCompositionIsDirty()) {
        return true;
    }
    return window.confirm('Le texte de l’accueil n’est pas enregistré. Continuer ?');
}

function initSiteHomeCompositionForm() {
    const form = document.querySelector('[data-site-home-composition]');
    const button = form ? form.querySelector('[data-site-home-composition-save]') : null;
    if (!form || !button || form.dataset.siteHomeCompositionBound === 'true') {
        return;
    }

    form.dataset.siteHomeCompositionBound = 'true';
    const initial = serializeSiteHomeComposition(form);
    form.dataset.siteHomeCompositionInitial = initial;
    const editorial = form.querySelector('textarea[name="editorial"]');
    const growEditorial = () => {
        if (!editorial) {
            return;
        }
        editorial.style.height = 'auto';
        editorial.style.height = editorial.scrollHeight + 'px';
    };
    const syncButton = () => {
        button.disabled = serializeSiteHomeComposition(form) === initial;
    };

    form.addEventListener('input', () => {
        growEditorial();
        syncButton();
    });
    form.addEventListener('change', (event) => {
        if (event.target && event.target.name === 'featured_hunt_id') {
            syncSiteHomePlacement(form);
        }
        syncButton();
    });
    growEditorial();
    syncButton();
}

window.siteHomeCompositionIsDirty = siteHomeCompositionIsDirty;
window.confirmSiteHomeCompositionLeave = confirmSiteHomeCompositionLeave;

document.addEventListener('DOMContentLoaded', initSiteHomeCompositionForm);
document.addEventListener('myaccountSectionLoaded', (event) => {
    if (event.detail && event.detail.section === 'outils') {
        initSiteHomeCompositionForm();
    }
});
