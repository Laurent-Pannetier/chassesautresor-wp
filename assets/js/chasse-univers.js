// Universe of a hunt: save the choice, then reload to show or hide its settings.
(() => {
  const init = (box) => {
    const select = box.querySelector('select');
    const state = box.querySelector('.univers__etat');
    let stored = select.value;

    select.addEventListener('change', async () => {
      select.disabled = true;
      state.textContent = '';
      const body = new FormData();
      body.append('action', box.dataset.action);
      body.append('nonce', box.dataset.nonce);
      body.append('chasse_id', box.dataset.chasseId);
      body.append('univers', select.value);
      let done = false;
      try {
        const answer = await fetch(box.dataset.url, { method: 'POST', body, credentials: 'same-origin' });
        done = (await answer.json()).success === true;
      } catch (error) {
        done = false;
      }
      select.disabled = false;
      if (done) {
        stored = select.value;
        window.location.reload();
        return;
      }
      select.value = stored;
      state.textContent = box.dataset.erreur;
    });
  };

  const start = () => document.querySelectorAll('[data-univers]').forEach(init);
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
