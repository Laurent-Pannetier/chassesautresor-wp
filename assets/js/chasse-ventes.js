/* Sales tiles follow the period of the page; every accounts action redraws the accounts. */
function initChasseVentes() {
  const tiles = document.getElementById('chasse-ventes');
  const accounts = document.getElementById('chasse-ventes-comptes');
  const periodNav = document.getElementById('chasse-periode');
  if (!tiles || !accounts || !periodNav || !window.ChasseVentes) {
    return;
  }
  const message = document.getElementById('chasse-ventes-message');
  let figures = JSON.parse(tiles.dataset.tuiles || '{}');
  let busy = false;

  function period() {
    const pressed = periodNav.querySelector('button[aria-pressed="true"]');
    return (pressed && pressed.dataset.period) || 'total';
  }

  function drawTiles(name) {
    Object.entries(figures[name] || {}).forEach(([stat, tile]) => {
      const card = tiles.querySelector(`[data-stat="${stat}"]`);
      if (!card) {
        return;
      }
      card.querySelector('.stat-value').textContent = tile.value;
      let detail = card.querySelector('.stat-detail');
      if (!detail && tile.detail) {
        detail = document.createElement('p');
        detail.className = 'stat-detail';
        card.append(detail);
      }
      if (detail) {
        detail.textContent = tile.detail;
      }
    });
  }

  function say(text, isError) {
    message.textContent = text;
    message.classList.toggle('ventes-message--erreur', Boolean(isError));
  }

  function send(task, data) {
    if (busy) {
      return Promise.resolve(false);
    }
    busy = true;
    accounts.setAttribute('aria-busy', 'true');
    say(ChasseVentes.enCours);
    data.set('action', ChasseVentes.action);
    data.set('nonce', ChasseVentes.nonce);
    data.set('chasse_id', ChasseVentes.chasseId);
    data.set('tache', task);
    return fetch(ChasseVentes.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data })
      .then((response) => response.json())
      .then((result) => {
        if (!result.success) {
          say(typeof result.data === 'string' ? result.data : ChasseVentes.erreur, true);
          return false;
        }
        figures = result.data.tuiles;
        drawTiles(period());
        accounts.innerHTML = result.data.html;
        say(task === 'actualiser' ? '' : ChasseVentes.enregistre);
        return true;
      })
      .catch(() => {
        say(ChasseVentes.erreur, true);
        return false;
      })
      .finally(() => {
        busy = false;
        accounts.removeAttribute('aria-busy');
      });
  }

  const toggle = document.getElementById('chasse-ventes-voir');
  const detail = document.getElementById('chasse-ventes-detail');
  if (toggle && detail) {
    toggle.addEventListener('click', () => {
      detail.hidden = !detail.hidden;
      toggle.setAttribute('aria-expanded', String(!detail.hidden));
    });
  }

  periodNav.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-period]');
    if (button) {
      drawTiles(button.dataset.period);
    }
  });

  const refresh = document.getElementById('chasse-stats-refresh');
  if (refresh) {
    refresh.addEventListener('click', () => {
      // Never throw away an expense being typed.
      const open = accounts.querySelector('.ventes-ajout[open]');
      if (!open) {
        send('actualiser', new FormData());
      }
    });
  }

  accounts.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-ventes-tache]');
    if (form) {
      event.preventDefault();
      send(form.dataset.ventesTache, new FormData(form));
    }
  });

  accounts.addEventListener('change', (event) => {
    const input = event.target.closest('input[data-ventes-envoi]');
    if (input && input.files.length > 0) {
      const { form } = input;
      send(form.dataset.ventesTache, new FormData(form));
    }
  });

  accounts.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-ventes-tache]');
    if (!button || !window.confirm(button.dataset.confirm)) {
      return;
    }
    const data = new FormData();
    ['code', 'frais'].forEach((name) => {
      if (button.dataset[name]) {
        data.set(name, button.dataset[name]);
      }
    });
    send(button.dataset.ventesTache, data);
  });

  drawTiles(period());
}

if (typeof module !== 'undefined' && module.exports) {
  module.exports = { initChasseVentes };
} else if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initChasseVentes);
} else {
  initChasseVentes();
}
