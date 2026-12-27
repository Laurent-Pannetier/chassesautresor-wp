/**
 * Summary wheel: the central coin turns over to name the cell under the pointer or the focus.
 * There is no hover on a touch screen: a first tap names the cell, a second one opens it.
 */
(function () {
  const SWEEP_MS = 80;
  // Long enough to reach the coin from a cell, or to come back to it.
  const LEAVE_MS = 450;

  document.querySelectorAll('[data-roue]').forEach((wheel) => {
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
