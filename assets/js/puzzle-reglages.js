// Puzzle settings of a hunt: live total, then a grouped save.
(() => {
  const format = (text, ...values) => text.replace(/%(\d)\$d/g, (_, i) => values[i - 1]);

  const init = (box) => {
    const total = Number(box.dataset.total);
    const active = box.querySelector('#puzzle-actif');
    const list = box.querySelector('.puzzle-reglages__liste');
    const count = box.querySelector('.puzzle-reglages__total');
    const state = box.querySelector('.puzzle-reglages__etat');
    const summary = box.closest('details')?.querySelector('[data-puzzle-resume]');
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
      if (summary) {
        summary.textContent = active.checked ? format(summary.dataset.actif, sum, total) : summary.dataset.eteint;
        summary.classList.toggle('est-complet', active.checked && sum === total);
      }
    };

    // Equal parts; what is left goes one by one to the highest ranks, then to the last ones.
    const share = (amount, items, rank) => {
      const order = items.map((item, i) => i).sort((a, b) => rank(items[b]) - rank(items[a]) || b - a);
      const parts = items.map(() => Math.floor(amount / items.length));
      order.slice(0, amount % items.length).forEach((i) => { parts[i] += 1; });
      return parts;
    };

    // Riddles weigh the same, whatever their number of steps.
    const spread = () => {
      const rank = (row) => Number(row.querySelector('select').value);
      const riddles = [];
      rows.forEach((row) => {
        if (!row.classList.contains('puzzle-reglages__etape') || !riddles.length) riddles.push([]);
        if (!row.querySelector('input').disabled) riddles[riddles.length - 1].push(row);
      });
      const givers = riddles.filter((group) => group.length);
      const parts = share(total, givers, (group) => Math.max(...group.map(rank)));
      givers.forEach((group, g) => {
        share(parts[g], group, rank).forEach((value, i) => { group[i].querySelector('input').value = value; });
      });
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
    const auto = box.querySelector('.puzzle-reglages__repartir');
    auto?.addEventListener('click', () => {
      // The panel saves by itself: never wipe numbers typed by hand without asking.
      if (rows.some((row) => pieces(row) > 0) && !window.confirm(auto.dataset.confirmer)) return;
      spread();
      changed();
    });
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
