function initEnigmeStats() {
  const container = document.getElementById('enigme-stats');
  const periodNav = document.getElementById('enigme-periode');
  if (!container || !periodNav || container.dataset.statsBound === '1') {
    return;
  }
  container.dataset.statsBound = '1';

  const cards = {
    participants: container.querySelector('[data-stat="participants"] .stat-value'),
    solved: container.querySelector('[data-stat="solved"] .stat-value'),
    solvedDetail: container.querySelector('[data-stat="solved"] .stat-detail'),
    tentatives: container.querySelector('[data-stat="tentatives"] .stat-value'),
    points: container.querySelector('[data-stat="points"] .stat-value'),
    pending: container.querySelector('[data-stat="pending"]'),
    pendingValue: container.querySelector('[data-stat="pending"] .stat-value'),
  };
  const status = document.getElementById('enigme-stats-status');
  const refreshButton = document.getElementById('enigme-stats-refresh');
  let currentPeriod = 'total';
  let statsRequest = 0;
  let statsController = null;
  let lastUpdatedAt = '';

  function setStatus(kind, time) {
    if (!status) {
      return;
    }
    if (kind === 'loading') {
      status.textContent = status.dataset.loading || '';
      return;
    }
    if (kind === 'error') {
      status.textContent = status.dataset.error || '';
      return;
    }
    const template = status.dataset.updated || '%s';
    status.textContent = template.replace('%s', time || '');
  }

  function applyStats(stats) {
    if (cards.participants && typeof stats.participants !== 'undefined') {
      cards.participants.textContent = stats.participants;
    }
    if (cards.solved && typeof stats.solved !== 'undefined') {
      cards.solved.textContent = stats.solved;
    }
    if (cards.solvedDetail && typeof stats.solved_rate !== 'undefined') {
      const rate = Math.round(Number(stats.solved_rate) || 0);
      cards.solvedDetail.textContent = rate + ' % de ceux qui l’ont commencée';
    }
    if (cards.tentatives && typeof stats.tentatives !== 'undefined') {
      cards.tentatives.textContent = stats.tentatives;
    }
    if (cards.points && typeof stats.points !== 'undefined') {
      cards.points.textContent = stats.points;
    }
    if (cards.pending && typeof stats.pending !== 'undefined') {
      if (cards.pendingValue) {
        cards.pendingValue.textContent = stats.pending;
      }
      cards.pending.style.display = Number(stats.pending) > 0 ? '' : 'none';
    }
  }

  function loadStats(periode, fresh, announce) {
    currentPeriod = periode || 'total';
    const requestId = ++statsRequest;
    if (statsController) {
      statsController.abort();
    }
    statsController = typeof AbortController === 'function' ? new AbortController() : null;
    setStatus('loading');
    if (refreshButton) {
      refreshButton.disabled = true;
    }
    const params = new URLSearchParams({
      action: 'enigme_recuperer_stats',
      enigme_id: EnigmeStats.enigmeId,
      periode: currentPeriod,
      nonce: EnigmeStats.nonce,
    });
    if (fresh) {
      params.set('fresh', '1');
    }
    const options = {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      credentials: 'same-origin',
      body: params,
    };
    if (statsController) {
      options.signal = statsController.signal;
    }

    return fetch(EnigmeStats.ajaxUrl, options)
      .then((response) => response.json())
      .then((res) => {
        if (requestId !== statsRequest) {
          return false;
        }
        if (!res.success) {
          setStatus('error');
          return false;
        }
        applyStats(res.data || {});
        lastUpdatedAt = (res.data && res.data.updated_at) || '';
        if (announce) {
          setStatus('updated', lastUpdatedAt);
        }
        return true;
      })
      .catch((error) => {
        if (requestId !== statsRequest || (error && error.name === 'AbortError')) {
          return false;
        }
        setStatus('error');
        return false;
      })
      .finally(() => {
        if (requestId === statsRequest && refreshButton) {
          refreshButton.disabled = false;
        }
      });
  }

  periodNav.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-period]');
    if (!button) {
      return;
    }
    const periode = button.dataset.period || 'total';
    periodNav.querySelectorAll('button[data-period]').forEach((item) => {
      item.setAttribute('aria-pressed', item === button ? 'true' : 'false');
    });
    loadStats(periode, false, true);
  });

  const participantsWrapper = document.querySelector('#enigme-tab-stats .liste-participants');
  let charger = null;
  if (participantsWrapper) {
    const postId = EnigmeStats.enigmeId;
    const searchInput = document.getElementById('enigme-player-search');
    const listStatus = document.getElementById('enigme-players-status');
    let searchTimer = 0;
    let listRequest = 0;
    let listController = null;

    function setListStatus(kind) {
      if (!listStatus) {
        return;
      }
      if (kind === 'loading') {
        listStatus.textContent = listStatus.dataset.loading || '';
        return;
      }
      if (kind === 'error') {
        listStatus.textContent = listStatus.dataset.error || '';
        return;
      }
      listStatus.textContent = '';
    }

    charger = function charger(
      page = 1,
      orderby = participantsWrapper.dataset.orderby || 'activite',
      order = participantsWrapper.dataset.order || 'desc',
      focusOrderby = ''
    ) {
      const search = participantsWrapper.dataset.search || '';
      const requestId = ++listRequest;
      if (listController) {
        listController.abort();
      }
      listController = typeof AbortController === 'function' ? new AbortController() : null;
      setListStatus('loading');
      const options = {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
          action: 'enigme_lister_participants',
          enigme_id: postId,
          page,
          orderby,
          order,
          search,
          nonce: EnigmeStats.nonce,
        }),
      };
      if (listController) {
        options.signal = listController.signal;
      }

      return fetch(EnigmeStats.ajaxUrl, options)
        .then((r) => r.json())
        .then((res) => {
          if (requestId !== listRequest) {
            return false;
          }
          if (!res.success) {
            setListStatus('error');
            return false;
          }
          participantsWrapper.innerHTML = res.data.html;
          participantsWrapper.dataset.page = res.data.page;
          participantsWrapper.dataset.pages = res.data.pages;
          participantsWrapper.dataset.order = order;
          participantsWrapper.dataset.orderby = orderby;
          setListStatus('ready');
          if (focusOrderby) {
            const header = participantsWrapper.querySelector(
              'button.sort[data-orderby="' + focusOrderby + '"]'
            );
            if (header) {
              header.focus();
            }
          }
          return true;
        })
        .catch((error) => {
          if (requestId !== listRequest || (error && error.name === 'AbortError')) {
            return false;
          }
          setListStatus('error');
          return false;
        });
    };

    function hintTexts() {
      return (typeof EnigmeStats !== 'undefined' && EnigmeStats.texts) ? EnigmeStats.texts : {};
    }

    function toggleHints(button) {
      const row = button.closest('tr');
      if (!row) return;
      const existing = row.nextElementSibling;
      if (existing && existing.classList.contains('participant-hints-detail')) {
        const open = existing.hidden;
        existing.hidden = !open;
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        return;
      }

      const detail = document.createElement('tr');
      detail.className = 'participant-hints-detail';
      const cell = document.createElement('td');
      cell.colSpan = row.cells.length;
      cell.textContent = '…';
      detail.appendChild(cell);
      row.after(detail);
      button.setAttribute('aria-expanded', 'true');

      const texts = hintTexts();
      fetch(EnigmeStats.ajaxUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
          action: 'enigme_indices_participant',
          enigme_id: postId,
          user_id: button.dataset.userId || '',
          nonce: EnigmeStats.nonce,
        }),
      })
        .then((r) => r.json())
        .then((res) => {
          if (!res.success) {
            cell.textContent = texts.error || 'Impossible de charger ces indices.';
            return;
          }
          cell.innerHTML = res.data.html;
        })
        .catch(() => {
          cell.textContent = texts.error || 'Impossible de charger ces indices.';
        });
    }

    participantsWrapper.addEventListener('pager:change', (e) => {
      charger(
        e.detail.page,
        participantsWrapper.dataset.orderby || 'activite',
        participantsWrapper.dataset.order || 'desc'
      );
    });

    participantsWrapper.addEventListener('click', (e) => {
      const btn = e.target.closest('button');
      if (!btn) return;
      if (btn.classList.contains('participant-hints')) {
        e.preventDefault();
        toggleHints(btn);
        return;
      }
      if (btn.classList.contains('sort')) {
        e.preventDefault();
        const orderby = btn.dataset.orderby || 'activite';
        let order = participantsWrapper.dataset.order || 'desc';
        if (participantsWrapper.dataset.orderby !== orderby) {
          order = orderby === 'activite' ? 'desc' : 'asc';
        } else {
          order = order === 'asc' ? 'desc' : 'asc';
        }
        charger(1, orderby, order, orderby);
      }
    });

    if (searchInput) {
      searchInput.addEventListener('input', () => {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(() => {
          participantsWrapper.dataset.search = searchInput.value.trim();
          charger(
            1,
            participantsWrapper.dataset.orderby || 'activite',
            participantsWrapper.dataset.order || 'desc'
          );
        }, 250);
      });
    }
  }

  if (refreshButton) {
    refreshButton.addEventListener('click', () => {
      const figures = loadStats(currentPeriod, true, false);
      let list = Promise.resolve(true);
      if (charger && participantsWrapper) {
        list = charger(
          Number(participantsWrapper.dataset.page || 1),
          participantsWrapper.dataset.orderby || 'activite',
          participantsWrapper.dataset.order || 'desc'
        );
      }
      Promise.all([figures, list]).then((results) => {
        if (results[0] && results[1]) {
          setStatus('updated', lastUpdatedAt);
        } else if (!results[0]) {
          setStatus('error');
        }
      });
    });
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initEnigmeStats);
} else {
  initEnigmeStats();
}
