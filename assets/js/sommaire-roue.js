/**
 * Summary wheel: the centre shows the cell under the pointer or the focus.
 */
(function () {
  document.querySelectorAll('[data-roue]').forEach((wheel) => {
    const title = wheel.querySelector('[data-roue-titre]');
    const status = wheel.querySelector('[data-roue-etat]');
    if (!title || !status) {
      return;
    }

    const initial = [title.textContent, status.textContent];
    const show = (first, second) => {
      title.textContent = first;
      status.textContent = second;
    };

    wheel.querySelectorAll('.roue__case').forEach((cell) => {
      const enter = () => show(cell.dataset.titre, cell.dataset.etat);
      const leave = () => show(initial[0], initial[1]);
      cell.addEventListener('mouseenter', enter);
      cell.addEventListener('focus', enter);
      cell.addEventListener('mouseleave', leave);
      cell.addEventListener('blur', leave);
    });
  });
})();
