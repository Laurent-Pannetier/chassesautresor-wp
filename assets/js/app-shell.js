(function () {
  var root = document.documentElement;
  var shell = document.querySelector('.app-shell');
  if (!shell) {
    return;
  }

  var revealHuntBanner = function () {
    if (window.location.hash !== '#enigmes' || !document.querySelector('.hunt-banner')) {
      return;
    }
    if (window.history && typeof window.history.replaceState === 'function') {
      window.history.replaceState(null, '', window.location.pathname + window.location.search);
    }
    if (typeof window.scrollTo === 'function') {
      window.scrollTo(0, 0);
    }
  };

  revealHuntBanner();
  window.addEventListener('load', revealHuntBanner);

  var readTheme = function () {
    return root.getAttribute('data-theme') === 'day' ? 'day' : 'night';
  };

  var closeNav = function () {
    shell.classList.remove('is-nav-open');
    var toggle = shell.querySelector('[data-app-nav-toggle]');
    if (toggle) {
      toggle.setAttribute('aria-expanded', 'false');
    }
  };

  var applyTheme = function (theme) {
    var next = theme === 'day' ? 'day' : 'night';
    root.setAttribute('data-theme', next);
    shell.setAttribute('data-theme', next);
    document.cookie = 'cta_theme=' + next + '; path=/; max-age=31536000; samesite=lax';
    shell.querySelectorAll('[data-theme-value]').forEach(function (button) {
      var active = button.getAttribute('data-theme-value') === next;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
  };

  applyTheme(readTheme());

  var setHuntExpanded = function (huntId, expanded) {
    var button = shell.querySelector('[data-hunt-accordion][data-hunt-id="' + huntId + '"]');
    var list = document.getElementById('app-nav-hunt-' + huntId + '-enigmes');
    if (!button || !list) {
      return;
    }
    button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    if (expanded) {
      list.removeAttribute('hidden');
    } else {
      list.setAttribute('hidden', '');
    }
  };

  var collapseOtherHunts = function (huntId) {
    shell.querySelectorAll('[data-hunt-accordion]').forEach(function (button) {
      var otherId = button.getAttribute('data-hunt-id');
      if (otherId && otherId !== huntId) {
        setHuntExpanded(otherId, false);
      }
    });
  };

  shell.addEventListener('click', function (event) {
    var target = event.target;
    if (!target || typeof target.closest !== 'function') {
      return;
    }

    var themeButton = target.closest('[data-theme-value]');
    if (themeButton) {
      applyTheme(themeButton.getAttribute('data-theme-value'));
      return;
    }

    var huntToggle = target.closest('[data-hunt-accordion]');
    if (huntToggle) {
      var huntId = huntToggle.getAttribute('data-hunt-id');
      var expand = huntToggle.getAttribute('aria-expanded') !== 'true';
      if (expand) {
        collapseOtherHunts(huntId);
      }
      setHuntExpanded(huntId, expand);
      return;
    }

    var cancelCreate = target.closest('[data-trophy-create-cancel]');
    if (cancelCreate) {
      var createForm = cancelCreate.closest('form');
      var createPanel = cancelCreate.closest('.trophy-create');
      if (createForm && typeof createForm.reset === 'function') {
        createForm.reset();
      }
      if (createPanel) {
        createPanel.removeAttribute('open');
      }
      return;
    }

    var toggle = target.closest('[data-app-nav-toggle]');
    if (toggle) {
      var open = !shell.classList.contains('is-nav-open');
      shell.classList.toggle('is-nav-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      return;
    }

    if (target.closest('[data-app-nav-close]')) {
      closeNav();
    }
  });

  shell.querySelectorAll('.app-sidebar a').forEach(function (link) {
    link.addEventListener('click', function () {
      if (window.matchMedia('(max-width: 767px)').matches) {
        closeNav();
      }
    });
  });

  var switcherToggle = shell.querySelector('[data-hunt-switcher-toggle]');
  var switcher = shell.querySelector('[data-hunt-switcher]');

  var setSwitcherOpen = function (open) {
    if (!switcherToggle || !switcher) {
      return;
    }
    switcherToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) {
      switcher.removeAttribute('hidden');
    } else {
      switcher.setAttribute('hidden', '');
    }
  };

  if (switcherToggle && switcher) {
    switcherToggle.addEventListener('click', function (event) {
      event.stopPropagation();
      setSwitcherOpen(switcher.hasAttribute('hidden'));
    });
    document.addEventListener('click', function (event) {
      if (switcher.hasAttribute('hidden')) {
        return;
      }
      var target = event.target;
      if (target && typeof target.closest === 'function' && target.closest('[data-hunt-switcher]')) {
        return;
      }
      setSwitcherOpen(false);
    });
  }

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closeNav();
      setSwitcherOpen(false);
    }
  });
})();

// Test accounts list ("Vision joueur"): a click outside or Escape closes it.
(function () {
  var list = document.querySelector('[data-vision-joueur]');
  if (!list) {
    return;
  }
  document.addEventListener('click', function (event) {
    if (list.open && !list.contains(event.target)) {
      list.open = false;
    }
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && list.open) {
      list.open = false;
      list.querySelector('summary').focus();
    }
  });
})();

if (typeof module !== 'undefined' && module.exports) {
  module.exports = {};
}
