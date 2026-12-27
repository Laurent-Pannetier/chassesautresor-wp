// Universe of a hunt: save the choice, then reload to show or hide its settings.
(() => {
  const SHOW_KEY = 'cat-univers-montrer';

  const init = (menu) => {
    const state = menu.querySelector('.univers-menu__etat');
    const buttons = [...menu.querySelectorAll('button[data-valeur]')];

    const save = async (value) => {
      const body = new FormData();
      body.append('action', menu.dataset.action);
      body.append('nonce', menu.dataset.nonce);
      body.append('chasse_id', menu.dataset.chasseId);
      body.append('univers', value);
      try {
        const answer = await fetch(menu.dataset.url, { method: 'POST', body, credentials: 'same-origin' });
        return (await answer.json()).success === true;
      } catch (error) {
        return false;
      }
    };

    buttons.forEach((button) => button.addEventListener('click', async () => {
      if (button.getAttribute('aria-pressed') === 'true') {
        menu.open = false;
        return;
      }
      buttons.forEach((item) => { item.disabled = true; });
      state.textContent = '';
      if (await save(button.dataset.valeur)) {
        if (button.dataset.valeur) sessionStorage.setItem(SHOW_KEY, '1');
        window.location.reload();
        return;
      }
      buttons.forEach((item) => { item.disabled = false; });
      state.textContent = menu.dataset.erreur;
    }));

    document.addEventListener('click', (event) => {
      if (!menu.contains(event.target)) menu.open = false;
    });
    menu.addEventListener('keydown', (event) => {
      if (event.key !== 'Escape' || !menu.open) return;
      menu.open = false;
      menu.querySelector('summary').focus();
    });
  };

  // The settings appear far below the menu: bring them into view after the change.
  const showSettings = () => {
    if (!sessionStorage.getItem(SHOW_KEY)) return;
    sessionStorage.removeItem(SHOW_KEY);
    const option = document.querySelector('.univers__option');
    if (!option) return;
    const reveal = () => option.scrollIntoView({ block: 'center' });
    if (document.readyState === 'complete') reveal();
    else window.addEventListener('load', reveal, { once: true });
  };

  const start = () => {
    document.querySelectorAll('[data-univers]').forEach(init);
    showSettings();
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
