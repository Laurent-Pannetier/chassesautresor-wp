// Puzzle settings of a hunt: live total, then a grouped save.
(() => {
  const format = (text, ...values) => text.replace(/%(\d)\$d/g, (_, i) => values[i - 1]);

  const init = (box) => {
    const total = Number(box.dataset.total);
    const active = box.querySelector('#puzzle-actif');
    const list = box.querySelector('.puzzle-reglages__liste');
    const count = box.querySelector('.puzzle-reglages__total');
    const state = box.querySelector('.puzzle-reglages__etat');
    const rows = [...box.querySelectorAll('[data-source]')];
    let timer = 0;
    let sending = false;
    let again = false;

    const pieces = (row) => Math.max(0, Math.min(total, parseInt(row.querySelector('input').value, 10) || 0));

    const show = () => {
      const sum = rows.reduce((all, row) => all + pieces(row), 0);
      const text = sum === total ? box.dataset.ok : sum < total ? box.dataset.manque : box.dataset.trop;
      count.textContent = format(text, sum, total, Math.abs(total - sum));
      count.classList.toggle('est-complet', sum === total);
      list.hidden = !active.checked;
    };

    const send = async () => {
      if (sending) {
        again = true;
        return;
      }
      sending = true;
      state.textContent = box.dataset.envoi;
      const sources = {};
      rows.forEach((row) => {
        sources[row.dataset.source] = { pieces: pieces(row), rank: Number(row.querySelector('select').value) };
      });
      const body = new FormData();
      body.append('action', box.dataset.action);
      body.append('nonce', box.dataset.nonce);
      body.append('chasse_id', box.dataset.chasseId);
      body.append('puzzle', JSON.stringify({ active: active.checked, sources }));
      let done = false;
      try {
        const answer = await fetch(box.dataset.url, { method: 'POST', body, credentials: 'same-origin' });
        done = (await answer.json()).success === true;
      } catch (error) {
        done = false;
      }
      sending = false;
      state.textContent = done ? box.dataset.fait : box.dataset.erreur;
      state.classList.toggle('est-erreur', !done);
      if (again) {
        again = false;
        send();
      }
    };

    const changed = () => {
      show();
      clearTimeout(timer);
      timer = setTimeout(send, 600);
    };

    box.addEventListener('input', changed);
    // An empty or excessive number is shown as it is stored.
    box.addEventListener('focusout', (event) => {
      const row = event.target.matches('input[type="number"]') ? event.target.closest('[data-source]') : null;
      if (row) event.target.value = pieces(row);
    });
    show();
  };

  const start = () => document.querySelectorAll('#puzzle-reglages').forEach(init);
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
