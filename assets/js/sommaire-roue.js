/**
 * Summary wheel: the name of the cell under the pointer or the focus covers the medallion.
 */
(function () {
  document.querySelectorAll('[data-roue]').forEach((wheel) => {
    const centre = wheel.querySelector('[data-roue-centre]');
    const title = wheel.querySelector('[data-roue-titre]');
    const status = wheel.querySelector('[data-roue-etat]');
    if (!centre || !title || !status) {
      return;
    }

    wheel.querySelectorAll('.roue__case').forEach((cell) => {
      const enter = () => {
        title.textContent = cell.dataset.titre;
        status.textContent = cell.dataset.etat;
        centre.classList.add('roue__centre--visible');
      };
      const leave = () => centre.classList.remove('roue__centre--visible');
      cell.addEventListener('mouseenter', enter);
      cell.addEventListener('focus', enter);
      cell.addEventListener('mouseleave', leave);
      cell.addEventListener('blur', leave);
    });
  });
})();
