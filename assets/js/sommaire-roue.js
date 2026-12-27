/**
 * Summary wheel: the central coin turns over to name the cell under the pointer or the focus.
 * There is no hover on a touch screen: a first tap names the cell, a second one opens it.
 *
 * An enigma seen behind its iron shutter, then opened by the player, loses this shutter before their eyes.
 */
(function () {
  const SWEEP_MS = 80;
  // Long enough to reach the coin from a cell, or to come back to it.
  const LEAVE_MS = 450;
  const SLIDE_MS = 1100;

  /** Enigmas last seen shut, in this browser: only these have a shutter to slide away. */
  const slideShutters = (wheel) => {
    const key = `cat-roue-volets-${wheel.dataset.roue}`;
    const ids = (name) => [...wheel.querySelectorAll(`[data-roue-${name}]`)]
      .map((element) => element.getAttribute(`data-roue-${name}`));
    let shut = [];
    try {
      shut = JSON.parse(window.localStorage.getItem(key)) || [];
    } catch (error) {
      // Private browsing: nothing slides.
    }
    const remember = (list) => {
      try {
        window.localStorage.setItem(key, JSON.stringify(list));
      } catch (error) {
        // Nothing to keep.
      }
    };
    const calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const opened = ids('volet').filter((id) => shut.includes(id));
    const waiting = ids('neuve');
    if (calm || !opened.length || !window.IntersectionObserver || !Element.prototype.animate) {
      remember(waiting);
      return;
    }
    // Leaving before the wheel is seen keeps the slide for the next visit.
    remember([...waiting, ...opened]);

    const turn = 360 / wheel.querySelectorAll('.roue__contour').length;
    const slide = (id, rank) => {
      const shutter = wheel.querySelector(`[data-roue-volet="${id}"]`);
      const delay = 500 + rank * 350;
      wheel.querySelector(`[data-roue-braise="${id}"]`).animate(
        [{ opacity: 0 }, { opacity: 0, offset: 0.35 }, { opacity: 1, offset: 0.7 }, { opacity: 0.55 }, { opacity: 1 }],
        { duration: SLIDE_MS * 2, delay, fill: 'backwards' },
      );
      shutter.animate(
        [{ transform: 'rotate(0deg)' }, { transform: `rotate(${turn + 1}deg)` }],
        { duration: SLIDE_MS, delay, easing: 'cubic-bezier(.6, 0, .3, 1)', fill: 'both' },
      ).onfinish = () => shutter.classList.remove('roue__volet--glisse');
    };
    opened.forEach((id) => {
      wheel.querySelector(`[data-roue-volet="${id}"]`).classList.add('roue__volet--glisse');
    });
    const watcher = new IntersectionObserver((entries) => {
      if (!entries.some((entry) => entry.isIntersecting)) return;
      watcher.disconnect();
      remember(waiting);
      opened.forEach(slide);
    }, { threshold: 0.5 });
    watcher.observe(wheel);
  };

  // Back from an enigma, the browser may show the page it kept, where the shutter is still closed.
  window.addEventListener('pageshow', (event) => {
    if (event.persisted && document.querySelector('[data-roue-neuve]')) window.location.reload();
  });

  document.querySelectorAll('[data-roue]').forEach((wheel) => {
    slideShutters(wheel);
    const centre = wheel.querySelector('[data-roue-centre]');
    const title = wheel.querySelector('[data-roue-titre]');
    const status = wheel.querySelector('[data-roue-etat]');
    const path = wheel.querySelector('[data-roue-voie]');
    const open = wheel.querySelector('[data-roue-ouvrir]');
    if (!centre || !title || !status || !path || !open) {
      return;
    }

    let touch = false;
    let named = null;
    let opening = 0;
    let closing = 0;
    const show = (cell) => {
      window.clearTimeout(opening);
      window.clearTimeout(closing);
      named = cell;
      title.textContent = cell.dataset.titre;
      status.textContent = cell.dataset.etat;
      path.textContent = cell.dataset.voie || '';
      path.dataset.teinte = cell.dataset.teinte || '';
      open.hidden = !cell.matches('a');
      centre.classList.toggle('roue__centre--lien', cell.matches('a'));
      centre.classList.toggle('roue__centre--tactile', touch && cell.matches('a'));
      centre.classList.add('roue__centre--visible');
    };
    const hide = (delay = 0) => {
      window.clearTimeout(opening);
      window.clearTimeout(closing);
      closing = window.setTimeout(() => {
        named = null;
        centre.classList.remove('roue__centre--visible', 'roue__centre--lien', 'roue__centre--tactile');
      }, delay);
    };

    wheel.querySelectorAll('.roue__case').forEach((cell) => {
      // Sweeping over a cell without stopping does not turn the coin.
      cell.addEventListener('mouseenter', () => {
        if (touch) return;
        window.clearTimeout(opening);
        opening = window.setTimeout(show, SWEEP_MS, cell);
      });
      cell.addEventListener('mouseleave', () => !touch && hide(LEAVE_MS));
      cell.addEventListener('focus', () => !touch && show(cell));
      cell.addEventListener('blur', () => !touch && hide());
      cell.addEventListener('click', (event) => {
        if (!touch || named === cell) {
          return;
        }
        event.preventDefault();
        show(cell);
      });
    });

    // The pointer may rest on the coin, to read it or to open the enigma it names.
    centre.addEventListener('mouseenter', () => window.clearTimeout(closing));
    centre.addEventListener('mouseleave', () => !touch && hide(LEAVE_MS));
    centre.addEventListener('click', () => {
      if (named && named.matches('a')) {
        window.location.assign(named.getAttribute('href'));
      }
    });
    document.addEventListener('pointerdown', (event) => {
      touch = event.pointerType === 'touch';
      if (touch && !event.target.closest('.roue__case, [data-roue-centre]')) {
        hide();
      }
    }, true);
  });
})();
