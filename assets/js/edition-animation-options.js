function closeAnimationMenus(except) {
  document.querySelectorAll('.edition-animation-add.show-options').forEach((card) => {
    if (card === except) return;
    card.classList.remove('show-options');
    const btn = card.querySelector('.cta-indice-pour, .cta-solution-pour');
    if (btn) btn.setAttribute('aria-expanded', 'false');
  });
}

function initAnimationMenu(card, buttonSelector) {
  if (!card || card.dataset.menuBound) return;
  const btn = card.querySelector(buttonSelector);
  const options = card.querySelector('.cta-indice-options, .cta-solution-options');
  if (!btn || !options) return;
  card.dataset.menuBound = '1';
  options.setAttribute('role', 'menu');

  function hide(restoreFocus) {
    card.classList.remove('show-options');
    btn.setAttribute('aria-expanded', 'false');
    if (restoreFocus) btn.focus();
  }

  function show() {
    closeAnimationMenus(card);
    card.classList.add('show-options');
    btn.setAttribute('aria-expanded', 'true');
  }

  btn.addEventListener('click', (e) => {
    e.preventDefault();
    e.stopPropagation();
    if (card.classList.contains('show-options')) {
      hide(false);
      return;
    }
    show();
  });

  options.addEventListener('click', (e) => {
    e.stopPropagation();
    hide(false);
  });

  card.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape' || !card.classList.contains('show-options')) return;
    e.preventDefault();
    hide(true);
  });
}

function initAllIndicesOptions() {
  document.querySelectorAll('.champ-indices.edition-animation-add').forEach((card) => {
    initAnimationMenu(card, '.cta-indice-pour');
  });
}

function initAllSolutionsOptions() {
  document.querySelectorAll('.champ-solutions.edition-animation-add').forEach((card) => {
    initAnimationMenu(card, '.cta-solution-pour');
  });
  initDisabledSolutionButtons();
}

function initDisabledSolutionButtons() {
  document
    .querySelectorAll('.cta-solution-chasse, .cta-solution-enigme')
    .forEach((btn) => {
      if (btn.dataset.scrollBound) return;
      btn.dataset.scrollBound = '1';
      btn.addEventListener('click', (e) => {
        if (!btn.classList.contains('disabled')) return;
        e.preventDefault();
        const targetId =
          (window.ChasseSolutions && ChasseSolutions.scrollTarget) ||
          '#chasse-section-solutions';
        const anchor = document.querySelector(targetId);
        if (anchor) {
          anchor.scrollIntoView({ behavior: 'smooth' });
        }
      });
    });
}

function bindAnimationMenuDismiss() {
  if (document.documentElement.dataset.animationMenusBound) return;
  document.documentElement.dataset.animationMenusBound = '1';
  document.addEventListener('click', () => {
    closeAnimationMenus(null);
  });
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    const open = document.querySelector('.edition-animation-add.show-options');
    if (!open) return;
    const btn = open.querySelector('.cta-indice-pour, .cta-solution-pour');
    closeAnimationMenus(null);
    if (btn) btn.focus();
  });
}

function initAnimationMenus() {
  initAllIndicesOptions();
  initAllSolutionsOptions();
  bindAnimationMenuDismiss();
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initAnimationMenus);
} else {
  initAnimationMenus();
}
