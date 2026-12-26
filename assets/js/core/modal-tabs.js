// Onglets des écrans d'édition. Sur le dashboard, l'onglet actif reste dans l'adresse.

(function() {
  const sectionTargets = {
    parametres: ['enigme-tab-param', 'chasse-tab-param', 'organisateur-tab-param'],
    stats: ['enigme-tab-stats', 'chasse-tab-stats', 'organisateur-tab-stats'],
    animation: ['enigme-tab-animation', 'chasse-tab-animation', 'organisateur-tab-animation'],
    tentatives: ['enigme-tab-soumission'],
    revenus: ['organisateur-tab-revenus'],
  };

  function sectionForTarget(target) {
    return Object.keys(sectionTargets).find((section) => sectionTargets[section].includes(target)) || '';
  }

  function activateTab(container, buttons, button, syncUrl) {
    const target = button.dataset.target;
    if (!target || button.style.display === 'none') return;
    buttons.forEach((item) => {
      const selected = item === button;
      item.classList.toggle('active', selected);
      item.setAttribute('aria-selected', selected ? 'true' : 'false');
      item.tabIndex = selected ? 0 : -1;
    });
    container.querySelectorAll('.edition-tab-content').forEach((content) => {
      const selected = content.id === target;
      content.style.display = selected ? '' : 'none';
      content.classList.toggle('active', selected);
    });
    if (!syncUrl) return;
    const section = sectionForTarget(target);
    const shell = document.querySelector('.shell-edition');
    if (!section || !shell) return;
    const url = new URL(window.location.href);
    url.searchParams.set('section', section);
    window.history.replaceState({}, '', url);
  }

  document.addEventListener('DOMContentLoaded', () => {
    const shell = document.querySelector('.shell-edition');
    document.querySelectorAll('.edition-tabs').forEach((tabs) => {
      const container = tabs.closest('.edition-panel');
      if (!container) return;
      const buttons = Array.from(tabs.querySelectorAll('.edition-tab'));
      buttons.forEach((button) => {
        button.addEventListener('click', () => {
          activateTab(container, buttons, button, true);
        });
        button.addEventListener('keydown', (event) => {
          const visible = buttons.filter((item) => item.style.display !== 'none');
          const index = visible.indexOf(button);
          if (index < 0) return;
          let next = -1;
          if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
            next = (index + 1) % visible.length;
          } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
            next = (index - 1 + visible.length) % visible.length;
          } else if (event.key === 'Home') {
            next = 0;
          } else if (event.key === 'End') {
            next = visible.length - 1;
          }
          if (next < 0) return;
          event.preventDefault();
          visible[next].focus();
          activateTab(container, buttons, visible[next], true);
        });
      });

      if (!shell) return;
      const wanted = sectionTargets[shell.dataset.editionSection] || [];
      const initial = buttons.find(
        (button) => wanted.includes(button.dataset.target) && button.style.display !== 'none'
      );
      if (initial) {
        activateTab(container, buttons, initial, false);
      }
    });
    document.body.classList.add('shell-edition-tabs-ready');
  });
})();
