function initChasseStats() {
  const container = document.getElementById('chasse-stats');
  const periodNav = document.getElementById('chasse-periode');
  if (!container || !periodNav) {
    return;
  }

  const cards = {
    inscrits: container.querySelector('[data-stat="inscrits"]'),
    actifs: container.querySelector('[data-stat="actifs"] .stat-value'),
    visitesChasse: container.querySelector('[data-stat="visites_chasse"] .stat-value'),
    visiteursChasse: container.querySelector('[data-stat="visiteurs_chasse"] .stat-value'),
    visiteursAccueil: container.querySelector('[data-stat="visiteurs_accueil"] .stat-value'),
  };
  const progressionLink = document.getElementById('chasse-stats-progression');
  const allowedPeriods = ['jour', 'semaine', 'mois', 'total'];
  const inscritsLabel = cards.inscrits ? cards.inscrits.querySelector('h3') : null;
  const inscritsValue = cards.inscrits ? cards.inscrits.querySelector('.stat-value') : null;
  const labels = {
    inscrits: periodNav.dataset.inscritsLabel || 'Inscrits',
    nouveaux: periodNav.dataset.nouveauxLabel || 'Nouveaux inscrits',
  };
  const status = document.getElementById('chasse-stats-status');
  const refreshButton = document.getElementById('chasse-stats-refresh');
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

  function applyStats(periode, stats) {
    if (inscritsLabel) {
      inscritsLabel.textContent = periode === 'total' ? labels.inscrits : labels.nouveaux;
    }
    if (inscritsValue && typeof stats.inscrits !== 'undefined') {
      inscritsValue.textContent = stats.inscrits;
    }
    if (cards.actifs && typeof stats.actifs !== 'undefined') {
      cards.actifs.textContent = stats.actifs;
    }
    if (cards.visitesChasse && typeof stats.visites_chasse !== 'undefined') {
      cards.visitesChasse.textContent = stats.visites_chasse;
    }
    if (cards.visiteursChasse && typeof stats.visiteurs_chasse !== 'undefined') {
      cards.visiteursChasse.textContent = stats.visiteurs_chasse;
    }
    if (cards.visiteursAccueil && typeof stats.visiteurs_accueil !== 'undefined') {
      cards.visiteursAccueil.textContent = stats.visiteurs_accueil;
    }
    const note = periode === 'total'
      ? container.dataset.audienceTotalNote
      : container.dataset.audiencePeriodNote;
    if (note) {
      container.querySelectorAll('[data-stat="visites_chasse"] .stat-note')
        .forEach((item) => {
          item.textContent = note;
        });
    }
    const noteKind = { jour: 'DayNote', total: 'TotalNote' }[periode] || 'PeriodNote';
    [['visiteurs_chasse', 'visitors'], ['visiteurs_accueil', 'home']].forEach(([stat, prefix]) => {
      const text = container.dataset[prefix + noteKind];
      const item = container.querySelector(`[data-stat="${stat}"] .stat-note`);
      if (text && item) {
        item.textContent = text;
      }
    });
  }

  function periodFromPage() {
    const pressed = periodNav.querySelector('button[aria-pressed="true"]');
    const fromButton = pressed && pressed.dataset.period ? pressed.dataset.period : '';
    if (allowedPeriods.indexOf(fromButton) !== -1) {
      return fromButton;
    }
    const fromUrl = new URLSearchParams(window.location.search).get('periode') || 'total';
    return allowedPeriods.indexOf(fromUrl) !== -1 ? fromUrl : 'total';
  }

  function rememberPeriod(periode) {
    if (!window.history || typeof window.history.replaceState !== 'function') {
      return;
    }
    const url = new URL(window.location.href);
    url.searchParams.set('periode', periode);
    window.history.replaceState({}, '', url);
    if (progressionLink) {
      const next = new URL(progressionLink.href, window.location.origin);
      next.searchParams.set('periode', periode);
      progressionLink.href = next.pathname + next.search + next.hash;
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
      action: 'chasse_recuperer_stats',
      chasse_id: ChasseStats.chasseId,
      periode: currentPeriod,
      nonce: ChasseStats.nonce,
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

    return fetch(ChasseStats.ajaxUrl, options)
      .then((response) => response.json())
      .then((res) => {
        if (requestId !== statsRequest) {
          return false;
        }
        if (!res.success) {
          setStatus('error');
          return false;
        }
        applyStats(currentPeriod, res.data || {});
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
    rememberPeriod(periode);
    loadStats(periode, false, true);
  });

  currentPeriod = periodFromPage();

  const participantsWrapper = document.querySelector('#chasse-tab-stats .liste-participants');
  let charger = null;
  if (participantsWrapper) {
    const searchInput = document.getElementById('chasse-player-search');
    const listStatus = document.getElementById('chasse-players-status');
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
          action: 'chasse_lister_participants',
          chasse_id: ChasseStats.chasseId,
          page,
          orderby,
          order,
          search,
          nonce: ChasseStats.nonce,
        }),
      };
      if (listController) {
        options.signal = listController.signal;
      }

      return fetch(ChasseStats.ajaxUrl, options)
        .then((response) => response.json())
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

    participantsWrapper.addEventListener('stats:refresh', () => {
      charger(
        Number(participantsWrapper.dataset.page || 1),
        participantsWrapper.dataset.orderby || 'activite',
        participantsWrapper.dataset.order || 'desc'
      );
    });

    participantsWrapper.addEventListener('pager:change', (e) => {
      const orderby = participantsWrapper.dataset.orderby || 'activite';
      const order = participantsWrapper.dataset.order || 'desc';
      charger(e.detail.page, orderby, order);
    });

    participantsWrapper.addEventListener('click', (e) => {
      const toggle = e.target.closest('button.stats-player-toggle');
      if (toggle) {
        const detail = document.getElementById(toggle.getAttribute('aria-controls') || '');
        const expanded = toggle.getAttribute('aria-expanded') === 'true';
        toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
        if (detail) {
          detail.hidden = expanded;
        }
        return;
      }
      const btn = e.target.closest('button.sort');
      if (!btn) {
        return;
      }
      e.preventDefault();
      const orderby = btn.dataset.orderby || 'activite';
      let order = participantsWrapper.dataset.order || 'desc';
      if (participantsWrapper.dataset.orderby !== orderby) {
        order = orderby === 'activite' ? 'desc' : 'asc';
      } else {
        order = order === 'asc' ? 'desc' : 'asc';
      }
      charger(1, orderby, order, orderby);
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

  const resetButton = document.getElementById('audience-reset');
  if (resetButton && window.ChasseStats && ChasseStats.resetNonce) {
    resetButton.addEventListener('click', () => {
      if (!window.confirm(ChasseStats.resetConfirm || '')) {
        return;
      }
      const body = new URLSearchParams({
        action: 'cat_audience_reset',
        nonce: ChasseStats.resetNonce,
      });
      fetch(ChasseStats.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString(),
      })
        .then((response) => response.json())
        .then((payload) => {
          if (payload && payload.success) {
            window.location.reload();
            return;
          }
          setStatus('error');
        })
        .catch(() => {
          setStatus('error');
        });
    });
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
  document.addEventListener('DOMContentLoaded', initChasseStats);
} else {
  initChasseStats();
}
