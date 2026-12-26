(function () {
  const config = window.ctaHuntLifecycle;
  if (!config) {
    return;
  }

  const applyView = (card, button, status, help, badgeLabel, icon, view) => {
    const active = !!view.checked;
    button.disabled = !!view.disabled;
    button.dataset.activate = active ? '0' : '1';
    button.textContent = active
      ? (config.reopenLabel || 'Rouvrir pour modifier')
      : (config.activateLabel || 'Activer la chasse');
    card.setAttribute('data-state', view.state || '');

    if (status) {
      status.textContent = view.status_label || '';
    }

    if (help) {
      if (view.help) {
        help.hidden = false;
        help.textContent = view.help;
      } else {
        help.hidden = true;
        help.textContent = '';
      }
    }

    if (badgeLabel) {
      badgeLabel.textContent = view.badge_label || '';
    }

    if (icon) {
      const nextIcon = view.badge_icon || 'fa-pen';
      icon.className = 'fas ' + nextIcon;
    }
  };

  const refreshHuntEditionScreen = () => {
    if (!document.querySelector('.edition-panel-chasse')) {
      return;
    }

    const saveApi = window.ctaShellEditionSave;
    const reload = () => {
      if (saveApi && typeof saveApi.allowLeave === 'function') {
        saveApi.allowLeave();
      }
      if (typeof config.reloadPage === 'function') {
        config.reloadPage();
        return;
      }
      window.location.reload();
    };

    if (
      saveApi
      && typeof saveApi.isDirty === 'function'
      && saveApi.isDirty()
      && typeof saveApi.save === 'function'
    ) {
      Promise.resolve(saveApi.save()).then((saved) => {
        if (saved) {
          reload();
        }
      });
      return;
    }

    reload();
  };

  const init = (root = document) => {
    root.querySelectorAll('[data-hunt-lifecycle]').forEach((card) => {
      if (card.dataset.lifecycleBound === '1') {
        return;
      }
      card.dataset.lifecycleBound = '1';

      const button = card.querySelector('[data-hunt-lifecycle-action]');
      const status = card.querySelector('[data-hunt-lifecycle-status]');
      const help = card.querySelector('[data-hunt-lifecycle-help]');
      const badgeLabel = card.querySelector('[data-hunt-lifecycle-badge-label]');
      const icon = card.querySelector('[data-hunt-lifecycle-icon]');
      if (!button) {
        return;
      }

      button.addEventListener('click', () => {
        const huntId = card.getAttribute('data-hunt-id');
        const activate = button.dataset.activate === '1' ? '1' : '0';
        const warning = activate === '1' ? config.activateWarning : config.reopenWarning;
        if (warning && !window.confirm(warning)) {
          return;
        }
        const nonce = config.nonces && config.nonces[huntId] ? config.nonces[huntId] : '';
        if (!nonce) {
          window.alert(config.errorMessage);
          return;
        }

        button.disabled = true;
        const body = new URLSearchParams({
          action: 'cta_toggle_hunt_lifecycle',
          nonce,
          hunt_id: huntId,
          activate,
        });

        fetch(config.ajaxUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
          },
          body: body.toString(),
        })
          .then((response) => response.json())
          .then((payload) => {
            const view = payload && payload.data && payload.data.view ? payload.data.view : null;
            if (!payload.success || !view) {
              button.disabled = false;
              window.alert(
                (payload && payload.data && payload.data.message) || config.errorMessage
              );
              return;
            }
            applyView(card, button, status, help, badgeLabel, icon, view);
            if (
              Object.prototype.hasOwnProperty.call(view, 'can_add_riddle')
              && typeof window.ctaSyncAddRiddleAvailability === 'function'
            ) {
              window.ctaSyncAddRiddleAvailability(
                !!view.can_add_riddle,
                view.add_riddle_url || '',
                huntId
              );
            }
            refreshHuntEditionScreen();
          })
          .catch(() => {
            button.disabled = false;
            window.alert(config.errorMessage);
          });
      });
    });
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => init(document));
  } else {
    init(document);
  }
})();
