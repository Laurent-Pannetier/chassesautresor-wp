/**
 * Summary wheel: the central coin turns over to name the cell under the pointer or the focus.
 * There is no hover on a touch screen: a first tap names the cell, a second one opens it.
 */
(function () {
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
    let closing = 0;
    const show = (cell) => {
      window.clearTimeout(closing);
      title.textContent = cell.dataset.titre;
      status.textContent = cell.dataset.etat;
      path.textContent = cell.dataset.voie || '';
      path.dataset.teinte = cell.dataset.teinte || '';
      centre.classList.add('roue__centre--visible');
    };
    const hide = () => {
      named = null;
      window.clearTimeout(closing);
      // Short wait: crossing the centre from one cell to another does not turn the coin twice.
      closing = window.setTimeout(() => {
        open.hidden = true;
        centre.classList.remove('roue__centre--visible', 'roue__centre--tactile');
      }, 120);
    };

    wheel.querySelectorAll('.roue__case').forEach((cell) => {
      cell.addEventListener('mouseenter', () => !touch && show(cell));
      cell.addEventListener('mouseleave', () => !touch && hide());
      cell.addEventListener('focus', () => !touch && show(cell));
      cell.addEventListener('blur', () => !touch && hide());
      cell.addEventListener('click', (event) => {
        if (!touch || named === cell) {
          return;
        }
        event.preventDefault();
        named = cell;
        show(cell);
        open.hidden = !cell.matches('a');
        centre.classList.toggle('roue__centre--tactile', cell.matches('a'));
      });
    });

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
