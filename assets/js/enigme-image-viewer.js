/**
 * Viewer d’images d’énigme : lecture verticale et loupe.
 * Couvre le hero (`[data-enigme-gallery]`). Les images d’étapes débloquées
 * s’ajoutent sous la bande (y compris via AJAX).
 *
 * La colonne fait au plus 1380 px et touche les bords sur un écran plus
 * étroit. Le défilement est celui de la page. La réponse, les indices et
 * le texte restent sous la dernière image. Le lien Accueil reste dans le
 * coin haut droit.
 *
 * Une bande est demandée dans une fenêtre : un demi-écran au-dessus,
 * l’écran visible, et un écran en dessous. Au rechargement, l’écran
 * d’avant est restauré avant la file, et la découpe commence par la
 * bande qui s’y trouve. Cette bande part en priorité haute, le coussin
 * en priorité basse. Une bande encore en transfert qui sort de cette
 * fenêtre perd son src, pour laisser les connexions à ce qui est à
 * l’écran. Une bande déjà peinte garde son fichier. Tant que les pixels
 * manquent, le cadre garde la proportion : fond fixe hors écran, fondu
 * seulement sur la bande visible. Tant que son fichier est en cours de
 * découpe, elle attend. Chaque série écrite s’affiche sans attendre la
 * fin de la planche, et une réponse perdue est redemandée. Une bande
 * visible qui ne répond plus est redemandée. La lightbox d’une bande
 * ouvre cette bande. Le défilement garde les bandes compressées. Un clic
 * demande un petit carré du fichier d’origine autour de ce point. Le
 * disque l’affiche agrandi et fixe : il ne suit plus le pointeur. Le
 * défilement le garde sur le même pixel, et le cache si ce pixel sort de
 * l’écran. Un second clic ou Échap l’éteint. Au doigt, un double tap
 * agrandit le point touché, et un simple tap ferme le zoom déjà ouvert.
 * Un doigt qui glisse pour défiler ne le ferme pas.
 * Un pincement ouvre la lightbox.
 */
(function () {
  window.__enigmeViewerDispose?.();

  const CLOSE_LABEL =
    (window.EnigmeImageViewer && window.EnigmeImageViewer.closeLabel) || 'Fermer';
  const nativeSizeLabel =
    (window.EnigmeImageViewer && window.EnigmeImageViewer.nativeSizeLabel) ||
    'Taille originale';
  const pageLabelTemplate =
    (window.EnigmeImageViewer && window.EnigmeImageViewer.pageLabel) || 'Page %1$d / %2$d';
  const prevPageLabel =
    (window.EnigmeImageViewer && window.EnigmeImageViewer.prevPageLabel) || 'Page précédente';
  const nextPageLabel =
    (window.EnigmeImageViewer && window.EnigmeImageViewer.nextPageLabel) || 'Page suivante';
  const pagesListLabel =
    (window.EnigmeImageViewer && window.EnigmeImageViewer.pagesListLabel) ||
    'Pages de l’énigme';
  const showPageLabel =
    (window.EnigmeImageViewer && window.EnigmeImageViewer.showPageLabel) ||
    'Afficher la page %d';
  const showControlsTemplate =
    (window.EnigmeImageViewer && window.EnigmeImageViewer.showControlsLabel) ||
    'Afficher les commandes, page %1$d / %2$d';
  const homeLabel =
    (window.EnigmeImageViewer && window.EnigmeImageViewer.homeLabel) || 'Accueil';
  const homeUrl = (window.EnigmeImageViewer && window.EnigmeImageViewer.homeUrl) || '/';

  const formatPageLabel = (current, total) =>
    pageLabelTemplate
      .replace('%1$d', String(current))
      .replace('%2$d', String(total))
      .replace('%d', String(current));

  const formatShowPageLabel = (pageNumber) =>
    showPageLabel.replace('%d', String(pageNumber));

  const formatShowControlsLabel = (current, total) =>
    showControlsTemplate
      .replace('%1$d', String(current))
      .replace('%2$d', String(total))
      .replace('%d', String(current));

  const paintPageCounter = (current, total) => {
    const counter = document.querySelector('.comic-page-counter');
    if (!counter) {
      return;
    }
    if (total < 2) {
      counter.hidden = true;
      counter.textContent = '';
      counter.removeAttribute('aria-label');
      return;
    }
    counter.hidden = false;
    counter.textContent = `${current} / ${total}`;
    counter.setAttribute('aria-label', formatShowControlsLabel(current, total));
  };

  const DOT_PAGE_LIMIT = 6;

  const pagerElement = (gallery) =>
    gallery.querySelector('.galerie-enigme__pager') ||
    document.querySelector('.galerie-enigme__pager');

  const comicTrackActive = (gallery) =>
    gallery.classList.contains('is-comic-active') ||
    (gallery.hasAttribute('data-comic-reader') &&
      document.body.classList.contains('comic-reader'));

  const clearPagerTrack = (gallery) => {
    const pager = pagerElement(gallery);
    if (!pager) {
      return;
    }
    pager.querySelector('.galerie-enigme__track')?.remove();
    pager.classList.remove('is-counter-only');
    delete pager.dataset.enigmeGalleryRef;
    const label = pager.querySelector('.galerie-enigme__page-label');
    if (label?.hasAttribute('aria-live')) {
      pager.setAttribute('aria-live', label.getAttribute('aria-live'));
      label.removeAttribute('aria-live');
    }
  };

  const syncPagerTrack = (gallery, activeIndex) => {
    const pager = pagerElement(gallery);
    const total = gallery.querySelectorAll('.galerie-enigme__slide').length;
    if (!pager || total < 2) {
      return;
    }
    if (gallery.id) {
      pager.dataset.enigmeGalleryRef = gallery.id;
    }

    let track = pager.querySelector('.galerie-enigme__track');
    if (!track) {
      track = document.createElement('div');
      track.className = 'galerie-enigme__track';
      const label = pager.querySelector('.galerie-enigme__page-label');
      if (pager.hasAttribute('aria-live') && label && !label.hasAttribute('aria-live')) {
        label.setAttribute('aria-live', pager.getAttribute('aria-live'));
        pager.removeAttribute('aria-live');
      }
      pager.insertBefore(track, label || null);
    }

    const ensureNav = (direction) => {
      const name = direction < 0 ? 'prev' : 'next';
      let button = track.querySelector(`.galerie-enigme__pager-nav--${name}`);
      if (!button) {
        button = document.createElement('button');
        button.type = 'button';
        button.className = `galerie-enigme__pager-nav galerie-enigme__pager-nav--${name}`;
        button.dataset.galleryStep = String(direction);
        button.setAttribute('aria-label', direction < 0 ? prevPageLabel : nextPageLabel);
        const glyph = document.createElement('span');
        glyph.setAttribute('aria-hidden', 'true');
        glyph.textContent = direction < 0 ? '\u2039' : '\u203a';
        button.appendChild(glyph);
        if (direction < 0) {
          track.prepend(button);
        } else {
          track.appendChild(button);
        }
      }
      button.disabled = direction < 0 ? activeIndex <= 0 : activeIndex >= total - 1;
      return button;
    };

    const prev = ensureNav(-1);
    const next = ensureNav(1);
    const showDots = total <= DOT_PAGE_LIMIT;
    pager.classList.toggle('is-counter-only', !showDots);

    const existingDots = track.querySelector('.galerie-enigme__dots');
    if (!showDots) {
      existingDots?.remove();
      return;
    }

    const dots = existingDots || document.createElement('div');
    if (!existingDots) {
      dots.className = 'galerie-enigme__dots';
      dots.setAttribute('role', 'tablist');
      dots.setAttribute('aria-label', pagesListLabel);
    }
    track.insertBefore(dots, next);
    if (track.firstElementChild !== prev) {
      track.prepend(prev);
    }
    if (dots.childElementCount !== total) {
      dots.replaceChildren();
      for (let index = 0; index < total; index += 1) {
        const dot = document.createElement('button');
        dot.type = 'button';
        dot.className = 'galerie-enigme__dot';
        dot.setAttribute('role', 'tab');
        dot.dataset.galleryGoto = String(index);
        dot.setAttribute('aria-label', formatShowPageLabel(index + 1));
        dots.appendChild(dot);
      }
    }
    dots.querySelectorAll('.galerie-enigme__dot').forEach((dot) => {
      const isActive = Number(dot.dataset.galleryGoto) === activeIndex;
      dot.classList.toggle('is-active', isActive);
      dot.setAttribute('aria-selected', isActive ? 'true' : 'false');
    });
  };

  const galleryFor = (node) => {
    const host = node.closest?.('[data-enigme-gallery]');
    if (host) {
      return host;
    }
    const ref = node.closest?.('[data-enigme-gallery-ref]')?.getAttribute('data-enigme-gallery-ref');
    if (ref) {
      const match = document.getElementById(ref);
      if (match) {
        return match;
      }
    }
    return document.querySelector('[data-enigme-gallery]');
  };

  const updateGalleryChrome = (gallery, activeIndex) => {
    const slides = gallery.querySelectorAll('.galerie-enigme__slide');
    const total = slides.length;
    gallery.dataset.galleryPageCount = String(total);

    const pager = gallery.querySelector('.galerie-enigme__page-label')
      || document.querySelector('.galerie-enigme__page-label');
    if (pager && total > 0) {
      pager.textContent = formatPageLabel(activeIndex + 1, total);
    }
    if (total > 0) {
      paintPageCounter(activeIndex + 1, total);
    }

    const prev = gallery.querySelector('.galerie-enigme__nav--prev');
    const next = gallery.querySelector('.galerie-enigme__nav--next');
    if (prev) {
      prev.disabled = activeIndex <= 0;
    }
    if (next) {
      next.disabled = activeIndex >= total - 1;
    }

    if (comicTrackActive(gallery)) {
      syncPagerTrack(gallery, activeIndex);
    }
  };

  const ensureGalleryControls = (gallery) => {
    const stage = gallery.querySelector('.galerie-enigme__stage');
    if (!stage) {
      return;
    }

    if (!gallery.querySelector('.galerie-enigme__nav--prev')) {
      const prev = document.createElement('button');
      prev.type = 'button';
      prev.className = 'galerie-enigme__nav galerie-enigme__nav--prev';
      prev.dataset.galleryStep = '-1';
      prev.setAttribute('aria-label', prevPageLabel);
      prev.innerHTML = '<span aria-hidden="true">&lsaquo;</span>';
      stage.insertBefore(prev, stage.firstChild);
    }

    if (!gallery.querySelector('.galerie-enigme__nav--next')) {
      const next = document.createElement('button');
      next.type = 'button';
      next.className = 'galerie-enigme__nav galerie-enigme__nav--next';
      next.dataset.galleryStep = '1';
      next.setAttribute('aria-label', nextPageLabel);
      next.innerHTML = '<span aria-hidden="true">&rsaquo;</span>';
      stage.appendChild(next);
    }

    if (!gallery.querySelector('.galerie-enigme__pager')) {
      const pager = document.createElement('div');
      pager.className = 'galerie-enigme__pager';
      pager.setAttribute('aria-live', 'polite');
      const label = document.createElement('span');
      label.className = 'galerie-enigme__page-label';
      pager.appendChild(label);
      const thumbs = gallery.querySelector('.galerie-enigme__thumbs');
      if (thumbs) {
        gallery.insertBefore(pager, thumbs);
      } else {
        gallery.appendChild(pager);
      }
    }

    if (!gallery.querySelector('.galerie-enigme__thumbs')) {
      const thumbs = document.createElement('div');
      thumbs.className = 'galerie-enigme__thumbs';
      thumbs.setAttribute('role', 'tablist');
      thumbs.setAttribute('aria-label', pagesListLabel);
      gallery.appendChild(thumbs);
    }
  };

  const PAGE_TURN_MS = 340;

  const prefersReducedMotion = () =>
    window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches === true;

  const clearPageTurn = (gallery) => {
    if (gallery._pageTurnTimer) {
      window.clearTimeout(gallery._pageTurnTimer);
      gallery._pageTurnTimer = null;
    }
    gallery.querySelectorAll('.galerie-enigme__slide').forEach((slide) => {
      slide.classList.remove('is-leaving', 'is-incoming', 'is-from-next', 'is-from-prev');
      if (!slide.classList.contains('is-active')) {
        slide.hidden = true;
      }
    });
  };

  const preloadNearbySlides = (gallery, index) => {
    const slides = gallery.querySelectorAll('.galerie-enigme__slide');
    [index - 1, index + 1].forEach((neighbor) => {
      const img = slides[neighbor]?.querySelector('img');
      if (img && img.loading === 'lazy') {
        img.loading = 'eager';
      }
    });
  };

  const scrollStripIntoView = (slide) => {
    if (!slide || typeof slide.scrollIntoView !== 'function') {
      return;
    }
    slide.scrollIntoView({
      behavior: prefersReducedMotion() ? 'auto' : 'smooth',
      block: 'start',
    });
  };

  const selectGallerySlide = (gallery, index, options = {}) => {
    const slides = [...gallery.querySelectorAll('.galerie-enigme__slide')];
    const thumbs = gallery.querySelectorAll('[data-gallery-goto]');
    if (!slides.length) {
      return -1;
    }

    const previousIndex = slides.findIndex((slide) => slide.classList.contains('is-active'));
    const target = Math.max(0, Math.min(index, slides.length - 1));

    slides.forEach((slide, slideIndex) => {
      const isActive = slideIndex === target;
      slide.classList.remove('is-leaving', 'is-incoming', 'is-from-next', 'is-from-prev');
      slide.classList.toggle('is-active', isActive);
      slide.hidden = false;
      slide.dataset.galleryIndex = String(slideIndex);
      const img = slide.querySelector('img');
      if (img) {
        img.classList.toggle('image-active', isActive);
        if (isActive) {
          img.id = 'image-enigme-active';
          if (img.loading === 'lazy') {
            img.loading = 'eager';
          }
        } else if (img.id === 'image-enigme-active') {
          img.removeAttribute('id');
        }
      }
    });

    thumbs.forEach((thumb) => {
      const isActive = Number(thumb.dataset.galleryGoto) === target;
      thumb.classList.toggle('is-active', isActive);
      thumb.setAttribute('aria-selected', isActive ? 'true' : 'false');
    });

    updateGalleryChrome(gallery, target);
    if (options.scroll !== false && previousIndex !== target) {
      scrollStripIntoView(slides[target]);
    }
    if (previousIndex !== target) {
      gallery.dispatchEvent(
        new CustomEvent('comic-page-change', {
          bubbles: true,
          detail: { index: target, source: options.source || '' },
        })
      );
    }
    return target;
  };

  const bandViewport = () =>
    window.innerHeight || document.documentElement?.clientHeight || 800;

  const SCROLL_KEY = 'cta-reader-scroll:';
  const FOCUS_COOKIE = 'cta_band_focus';

  const readScrollTop = () => {
    const scrolling = document.scrollingElement;
    return (
      window.scrollY
      || (scrolling && scrolling.scrollTop)
      || document.documentElement.scrollTop
      || document.body.scrollTop
      || 0
    );
  };

  const scrollStorageKey = () => SCROLL_KEY + (window.location?.pathname || '');

  const savedScroll = () => {
    try {
      return Number(window.sessionStorage?.getItem(scrollStorageKey())) || 0;
    } catch (error) {
      return 0;
    }
  };

  const rememberScroll = () => {
    try {
      window.sessionStorage?.setItem(scrollStorageKey(), String(readScrollTop()));
    } catch (error) {
      // Navigation privée : la file continue sans souvenir.
    }
  };

  const restoreScroll = () => {
    const saved = savedScroll();
    if (saved <= 80 || readScrollTop() >= 40) {
      return;
    }
    if (window.history && 'scrollRestoration' in window.history) {
      window.history.scrollRestoration = 'manual';
    }
    window.scrollTo(0, saved);
  };

  const FOCUS_LIMIT = 8;

  const readFocusEntries = () => {
    const prefix = `${FOCUS_COOKIE}=`;
    const raw = document.cookie.split('; ').find((part) => part.startsWith(prefix));
    if (!raw) {
      return [];
    }
    return raw
      .slice(prefix.length)
      .split('_')
      .map((part) => {
        const match = /^(\d+):(\d+)$/.exec(part);
        return match ? { id: match[1], index: match[2] } : null;
      })
      .filter(Boolean);
  };

  const rememberFocus = (imageId, index) => {
    if (!imageId || index < 0) {
      return;
    }
    const id = String(imageId);
    const nextIndex = String(index);
    const current = readFocusEntries();
    const last = current[current.length - 1];
    if (last && last.id === id && last.index === nextIndex) {
      return;
    }
    const entries = current.filter((entry) => entry.id !== id);
    entries.push({ id, index: nextIndex });
    while (entries.length > FOCUS_LIMIT) {
      entries.shift();
    }
    const value = entries.map((entry) => `${entry.id}:${entry.index}`).join('_');
    document.cookie = `${FOCUS_COOKIE}=${value}; Path=/; SameSite=Lax`;
  };

  const bandScore = (image) => {
    const rect = image.getBoundingClientRect();
    if (!rect || rect.height <= 0) {
      return Number.POSITIVE_INFINITY;
    }
    const height = bandViewport();
    const visible = rect.bottom > 0 && rect.top < height;
    const distance = Math.abs((rect.top + rect.bottom) / 2 - height / 2);
    return (visible ? 0 : 1000000) + distance;
  };

  const focusOf = (slide) => {
    const bands = [...slide.querySelectorAll('[data-webtoon-band]')];
    let index = -1;
    let score = Number.POSITIVE_INFINITY;
    bands.forEach((image, bandIndex) => {
      const next = bandScore(image);
      if (next < score) {
        score = next;
        index = bandIndex;
      }
    });
    return { index, score };
  };

  const pointOnImage = (image, x, y) => {
    if (!(image instanceof HTMLImageElement)) {
      return false;
    }
    const rect = contentRect(image);
    return Boolean(rect && containsPoint(rect, x, y));
  };

  const imageUnderPointer = (event, trigger, remembered) => {
    if (!trigger) {
      return null;
    }
    const x = event.clientX;
    const y = event.clientY;
    const node = event.target instanceof Element ? event.target : null;
    const direct = node?.closest?.('img');
    if (direct instanceof HTMLImageElement && trigger.contains(direct)) {
      const rect = contentRect(direct);
      if (!rect || containsPoint(rect, x, y)) {
        return direct;
      }
    }
    const fromPoint = document.elementFromPoint?.(x, y);
    const pointed = fromPoint instanceof Element ? fromPoint.closest('img') : null;
    if (
      pointed instanceof HTMLImageElement
      && pointed !== direct
      && trigger.contains(pointed)
      && pointOnImage(pointed, x, y)
    ) {
      return pointed;
    }
    const hit = [...trigger.querySelectorAll('img')].find((image) => pointOnImage(image, x, y));
    if (hit) {
      return hit;
    }
    if (remembered instanceof HTMLImageElement && trigger.contains(remembered) && pointOnImage(remembered, x, y)) {
      return remembered;
    }
    return null;
  };

  const zoomSource = (image, trigger) => {
    if (image?.hasAttribute('data-webtoon-band')) {
      return (
        image.getAttribute('data-band-src') ||
        image.currentSrc ||
        image.getAttribute('src') ||
        ''
      );
    }
    return trigger?.getAttribute('data-enigme-lightbox-src') || '';
  };

  const BAND_STALL_MS = 20000;
  const BAND_STALL_RESTARTS = 2;

  const createWebtoonBandScheduler = (gallery) => {
    // Les effets posés sur une planche ne sont pas des bandes : interrompus hors écran,
    // ils ne seraient jamais relancés.
    const images = () => [
      ...gallery.querySelectorAll('.galerie-enigme__slide img:not(.planche-effect)'),
    ];
    const loadAborts = new WeakMap();
    const timers = new Set();
    let stopped = false;
    let tracking = false;
    let lastScrollTop = null;

    const later = (delay) => {
      const id = window.setTimeout(() => {
        timers.delete(id);
        if (!stopped) {
          sync();
        }
      }, delay);
      timers.add(id);
    };

    const visibleRect = (rect) =>
      rect.height > 0 && rect.bottom > 0 && rect.top < bandViewport();

    // `outside` : au-delà d’un demi-écran au-dessus, ou d’un écran sous la fenêtre.
    const zoneFor = (rect) => {
      if (rect.height <= 0) {
        return 'unmeasured';
      }
      const height = bandViewport();
      if (rect.bottom <= -height * 0.5 || rect.top >= height * 2) {
        return 'outside';
      }
      if (rect.top < height && rect.bottom > 0) {
        return 'visible';
      }
      return 'near';
    };

    const decodingFor = (image, zone) => {
      if (image.decoding === 'async' || image.getAttribute('decoding') === 'async') {
        image.dataset.bandNeedsPaint = '1';
      }
      const mode = zone === 'visible' ? 'sync' : 'auto';
      image.decoding = mode;
      if (image.getAttribute('decoding') && image.getAttribute('decoding') !== mode) {
        image.setAttribute('decoding', mode);
      }
    };

    const applyPriority = (image, zone) => {
      const priority = zone === 'visible' ? 'high' : 'low';
      if (image.getAttribute('fetchpriority') !== priority) {
        image.setAttribute('fetchpriority', priority);
      }
    };

    const isPainted = (image) =>
      image.dataset.bandState === 'ready'
      || (image.complete && image.naturalWidth > 0 && Boolean(image.getAttribute('src')));

    const markFrame = (image, zone) => {
      const frame = image.closest?.('.webtoon-band-frame');
      if (!frame) {
        return;
      }
      const waiting = !isPainted(image);
      frame.classList.toggle('is-waiting', waiting);
      frame.classList.toggle('is-visible', waiting && zone === 'visible');
      if (waiting) {
        frame.setAttribute('aria-busy', 'true');
        return;
      }
      frame.removeAttribute('aria-busy');
    };

    // Annule le transfert d’une bande sortie de la fenêtre. Le fichier déjà peint reste.
    const releaseUnfinished = (image) => {
      if (!(image instanceof HTMLImageElement) || image.dataset.bandPending === '1') {
        return;
      }
      if (isPainted(image)) {
        return;
      }
      const hasSrc = Boolean(image.getAttribute('src'));
      if (!hasSrc && image.dataset.bandState !== 'loading') {
        return;
      }
      loadAborts.get(image)?.abort();
      loadAborts.delete(image);
      image.removeAttribute('src');
      image.removeAttribute('srcset');
      image.removeAttribute('fetchpriority');
      delete image.dataset.bandState;
      delete image.dataset.bandStartedAt;
      delete image.dataset.bandRestarts;
      image.loading = 'lazy';
      if (image.getAttribute('loading')) {
        image.setAttribute('loading', 'lazy');
      }
    };

    const rememberOffscreenLoad = (image) => {
      if (image.naturalWidth > 0 && !visibleRect(image.getBoundingClientRect())) {
        image.dataset.bandNeedsPaint = '1';
      }
    };

    // Chrome abandonne un décodage async qui croise un défilement rapide
    // et ne peint plus l’image, alors que le fichier est chargé. Une image
    // déjà peinte pendant qu’elle était visible n’est pas retouchée.
    const nudgePaint = (image) => {
      if (image.dataset.bandNeedsPaint !== '1' || image.dataset.bandPainted === '1') {
        return;
      }
      if (image.naturalWidth <= 0 || !visibleRect(image.getBoundingClientRect())) {
        return;
      }
      image.dataset.bandPainted = '1';
      const reveal = () => {
        image.style.transform = 'translateZ(0)';
        window.requestAnimationFrame(() => {
          if (!stopped) {
            image.style.transform = '';
          }
        });
      };
      if (typeof image.decode !== 'function') {
        reveal();
        return;
      }
      image.decode().then(reveal).catch(() => {
        const attempts = Number(image.dataset.bandPaintAttempts || 0) + 1;
        image.dataset.bandPaintAttempts = String(attempts);
        if (attempts < 3) {
          delete image.dataset.bandPainted;
        }
      });
    };

    const startImage = (image, zone) => {
      if (!(image instanceof HTMLImageElement)) {
        return;
      }
      if (image.dataset.bandPending === '1') {
        return;
      }
      const hasSrc = Boolean(image.getAttribute('src'));
      if (Number(image.dataset.bandAttempts || 0) >= 3 && !(image.complete && hasSrc)) {
        return;
      }

      decodingFor(image, zone);
      applyPriority(image, zone);
      if (image.dataset.bandState === 'ready' && hasSrc) {
        nudgePaint(image);
        return;
      }
      if (image.dataset.bandState === 'loading' && hasSrc && !image.complete) {
        const started = Number(image.dataset.bandStartedAt || 0);
        const restarts = Number(image.dataset.bandRestarts || 0);
        const stalled = started > 0 && Date.now() - started >= BAND_STALL_MS;
        const inWindow = zone === 'visible' || zone === 'near';
        if (!inWindow || !stalled || restarts >= BAND_STALL_RESTARTS) {
          return;
        }
        image.dataset.bandRestarts = String(restarts + 1);
        loadAborts.get(image)?.abort();
        loadAborts.delete(image);
        image.removeAttribute('src');
        image.removeAttribute('srcset');
        delete image.dataset.bandState;
        delete image.dataset.bandStartedAt;
      }

      image.loading = 'eager';
      image.setAttribute('loading', 'eager');
      const srcset = image.dataset.bandSrcset || '';
      if (srcset && image.getAttribute('srcset') !== srcset) {
        image.srcset = srcset;
      }
      const next = image.dataset.bandSrc || '';
      const attempts = Number(image.dataset.bandAttempts || 0);
      if (next && attempts > 0 && image.getAttribute('src') === next) {
        image.removeAttribute('src');
      }
      if (next && image.getAttribute('src') !== next) {
        image.src = next;
      }
      if (!image.getAttribute('src')) {
        delete image.dataset.bandState;
        return;
      }
      const settleLoaded = () => {
        image.dataset.bandState = 'ready';
        delete image.dataset.bandStartedAt;
        delete image.dataset.bandRestarts;
        rememberOffscreenLoad(image);
        nudgePaint(image);
      };

      if (image.complete) {
        loadAborts.get(image)?.abort();
        settleLoaded();
        return;
      }

      loadAborts.get(image)?.abort();
      const controller = new AbortController();
      loadAborts.set(image, controller);
      const signal = controller.signal;
      image.dataset.bandState = 'loading';
      image.dataset.bandStartedAt = String(Date.now());
      image.addEventListener('load', () => {
        if (stopped) {
          return;
        }
        settleLoaded();
        sync();
      }, { once: true, signal });
      image.addEventListener('error', () => {
        if (stopped) {
          return;
        }
        const failed = Number(image.dataset.bandAttempts || 0) + 1;
        image.dataset.bandAttempts = String(failed);
        image.dataset.bandNeedsPaint = '1';
        delete image.dataset.bandState;
        delete image.dataset.bandStartedAt;
        if (failed < 3) {
          later(300 * failed);
        }
      }, { once: true, signal });
      // Le fichier peut arriver entre l’attribution du src et l’écouteur.
      if (image.complete) {
        settleLoaded();
      }
    };

    const promoteLazyImage = (image) => {
      if (!(image instanceof HTMLImageElement) || image.hasAttribute('data-webtoon-band')) {
        return;
      }
      const lazy = image.loading === 'lazy' || image.getAttribute('loading') === 'lazy';
      const asyncDecode = image.decoding === 'async' || image.getAttribute('decoding') === 'async';
      if (!lazy && !asyncDecode) {
        return;
      }
      const zone = zoneFor(image.getBoundingClientRect());
      if (zone !== 'visible' && zone !== 'near') {
        return;
      }
      if (lazy) {
        image.loading = 'eager';
        image.setAttribute('loading', 'eager');
      }
      decodingFor(image, zone);
      if (zone === 'visible') {
        nudgePaint(image);
      }
    };

    const sync = () => {
      if (stopped) {
        return;
      }
      const list = images();
      const zones = new Map();
      let started = false;
      list.forEach((image) => {
        let zone = zoneFor(image.getBoundingClientRect());
        // Planche gagnée : elle arrive pendant la lecture du message, même loin de l’écran.
        if (image.dataset.bandKeep === '1' && zone !== 'visible') {
          zone = 'near';
        }
        zones.set(image, zone);
        if (zone === 'outside') {
          releaseUnfinished(image);
          return;
        }
        if (zone === 'visible' || zone === 'near') {
          started = true;
        }
      });
      // La bande sous les yeux part avant le reste de l’écran, puis le coussin.
      const ranked = (zone) => list
        .filter((image) => zones.get(image) === zone)
        .sort((left, right) => bandScore(left) - bandScore(right));
      ranked('visible').forEach((image) => startImage(image, 'visible'));
      ranked('near').forEach((image) => startImage(image, 'near'));
      if (!started && list[0] && list.every((image) => zones.get(image) === 'unmeasured')) {
        if (savedScroll() > bandViewport()) {
          later(50);
        } else {
          startImage(list[0], 'visible');
          zones.set(list[0], 'visible');
        }
      }
      const seen = ranked('visible')[0];
      if (seen) {
        const slide = seen.closest('.galerie-enigme__slide');
        const imageId = slide?.getAttribute('data-gallery-image-id') || '';
        const index = slide
          ? [...slide.querySelectorAll('[data-webtoon-band]')].indexOf(seen)
          : -1;
        rememberFocus(imageId, index);
      }
      list.forEach((image) => {
        markFrame(image, zones.get(image) || 'unmeasured');
      });
      const pageRoot = gallery.closest('.page-enigme') || gallery;
      pageRoot.querySelectorAll('img').forEach(promoteLazyImage);
    };

    const trackScroll = () => {
      if (stopped || !gallery.isConnected) {
        tracking = false;
        return;
      }
      const top = readScrollTop();
      if (top !== lastScrollTop) {
        lastScrollTop = top;
        sync();
        window.requestAnimationFrame(trackScroll);
        return;
      }
      tracking = false;
      sync();
    };

    const onScroll = () => {
      if (stopped) {
        return;
      }
      rememberScroll();
      sync();
      if (!tracking) {
        tracking = true;
        lastScrollTop = readScrollTop();
        window.requestAnimationFrame(trackScroll);
      }
    };
    const onPageHide = () => {
      if (!stopped) {
        rememberScroll();
      }
    };
    const onResize = () => {
      if (!stopped) {
        sync();
      }
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    document.addEventListener('scroll', onScroll, { capture: true, passive: true });
    window.addEventListener('scrollend', onScroll, { passive: true });
    window.addEventListener('resize', onResize);
    window.addEventListener('pagehide', onPageHide);
    window.visualViewport?.addEventListener('scroll', onScroll, { passive: true });
    window.visualViewport?.addEventListener('resize', onResize);
    restoreScroll();
    sync();
    window.requestAnimationFrame(() => {
      if (!stopped) {
        sync();
      }
    });

    return {
      sync,
      stop: () => {
        stopped = true;
        tracking = false;
        timers.forEach((id) => window.clearTimeout(id));
        timers.clear();
        window.removeEventListener('scroll', onScroll);
        document.removeEventListener('scroll', onScroll, { capture: true });
        window.removeEventListener('scrollend', onScroll);
        window.removeEventListener('resize', onResize);
        window.removeEventListener('pagehide', onPageHide);
        window.visualViewport?.removeEventListener('scroll', onScroll);
        window.visualViewport?.removeEventListener('resize', onResize);
      },
    };
  };

  let bandPrepareQueue = Promise.resolve();
  let prepareEpoch = 0;
  const prepareWaiters = new Set();
  const PREPARE_ATTEMPTS = 4;

  const wait = (delay) => new Promise((resolve) => {
    let settled = false;
    let id = 0;
    const finish = () => {
      if (settled) {
        return;
      }
      settled = true;
      window.clearTimeout(id);
      prepareWaiters.delete(finish);
      resolve();
    };
    id = window.setTimeout(finish, delay);
    prepareWaiters.add(finish);
  });

  const releasePreparedBands = (gallery, readyIds) => {
    gallery.querySelectorAll('.galerie-enigme__slide').forEach((slide) => {
      const id = slide.getAttribute('data-gallery-image-id') || '';
      if (!readyIds.has(id)) {
        return;
      }
      slide.querySelectorAll('[data-band-pending]').forEach((image) => {
        image.removeAttribute('data-band-pending');
      });
    });
    gallery.__webtoonBandSync?.();
  };

  const releaseReadyIndexes = (gallery, indexes) => {
    if (!indexes || typeof indexes !== 'object') {
      return;
    }
    Object.keys(indexes).forEach((id) => {
      if (!/^\d+$/.test(id)) {
        return;
      }
      const list = indexes[id];
      if (!Array.isArray(list)) {
        return;
      }
      const slide = gallery.querySelector(`[data-gallery-image-id="${id}"]`);
      if (!slide) {
        return;
      }
      const bands = slide.querySelectorAll('[data-webtoon-band]');
      list.forEach((index) => {
        const image = bands[Number(index)];
        if (image) {
          image.removeAttribute('data-band-pending');
        }
      });
    });
  };

  const releaseReadyPrefix = (gallery, counts) => {
    if (!counts || typeof counts !== 'object') {
      return;
    }
    gallery.querySelectorAll('.galerie-enigme__slide').forEach((slide) => {
      const id = slide.getAttribute('data-gallery-image-id') || '';
      const count = Number(counts[id]);
      if (!Number.isFinite(count) || count <= 0) {
        return;
      }
      const bands = slide.querySelectorAll('[data-webtoon-band]');
      for (let index = 0; index < bands.length && index < count; index += 1) {
        bands[index].removeAttribute('data-band-pending');
      }
    });
  };

  // La découpe tient dans une réponse courte. Les tranches déjà écrites
  // s’affichent tout de suite. Une réponse coupée par le proxy est redemandée :
  // au rechargement, ces fichiers étaient déjà là et semblaient instantanés.
  const requestBandPreparation = (gallery, config, attempt = 0) => {
    const epoch = prepareEpoch;
    const abandoned = () => epoch !== prepareEpoch || !gallery.isConnected;
    if (
      abandoned()
      || !config.bandPrepareUrl
      || !config.bandPrepareNonce
      || typeof fetch !== 'function'
    ) {
      return Promise.resolve();
    }
    const slides = [...gallery.querySelectorAll('.galerie-enigme__slide')]
      .filter((slide) => slide.querySelector('[data-band-pending]'))
      .sort((left, right) => focusOf(left).score - focusOf(right).score);
    const ids = slides
      .map((slide) => slide.getAttribute('data-gallery-image-id') || '')
      .filter((id) => id !== '' && id !== '0');
    if (!ids.length) {
      return Promise.resolve();
    }
    const body = new URLSearchParams();
    body.set('action', config.bandPrepareAction || 'cta_prepare_riddle_bands');
    body.set('nonce', config.bandPrepareNonce);
    slides.forEach((slide) => {
      const id = slide.getAttribute('data-gallery-image-id') || '';
      if (id === '' || id === '0') {
        return;
      }
      body.append('image_ids[]', id);
      const focus = focusOf(slide);
      if (focus.index >= 0) {
        body.append(`band_focus[${id}]`, String(focus.index));
      }
    });

    const again = (nextAttempt) => {
      if (abandoned()) {
        return undefined;
      }
      return requestBandPreparation(gallery, config, nextAttempt);
    };
    const retryLater = () => {
      if (attempt >= PREPARE_ATTEMPTS || abandoned()) {
        return undefined;
      }
      return wait(400 * (attempt + 1)).then(() => again(attempt + 1));
    };

    return fetch(config.bandPrepareUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString(),
    })
      .then((response) => {
        if (abandoned()) {
          return undefined;
        }
        if (!response || response.ok === false) {
          throw new Error('band prepare failed');
        }
        return response.json();
      })
      .then((payload) => {
        if (payload === undefined || abandoned()) {
          return undefined;
        }
        if (!payload || payload.success !== true || !payload.data) {
          return retryLater();
        }
        const before = gallery.querySelectorAll('[data-band-pending]').length;
        releaseReadyPrefix(gallery, payload.data.ready_counts);
        releaseReadyIndexes(gallery, payload.data.ready_indexes);
        const ready = payload.data.image_ids || [];
        if (ready.length) {
          releasePreparedBands(gallery, new Set(ready.map(String)));
        }
        const after = gallery.querySelectorAll('[data-band-pending]').length;
        if (after !== before && !ready.length) {
          gallery.__webtoonBandSync?.();
        }
        if (after === 0) {
          return undefined;
        }
        if (after < before) {
          return again(0);
        }
        return retryLater();
      })
      .catch(() => retryLater());
  };

  const scheduleBandPreparation = (gallery) => {
    if (!(gallery instanceof Element)) {
      return;
    }
    const config = window.EnigmeImageViewer || {};
    bandPrepareQueue = bandPrepareQueue
      .then(() => requestBandPreparation(gallery, config))
      .catch(() => {});
  };

  const ensureWebtoonBandScheduler = (gallery) => {
    if (!(gallery instanceof Element)) {
      return;
    }
    if (!gallery.__webtoonBandSync) {
      const scheduler = createWebtoonBandScheduler(gallery);
      gallery.__webtoonBandSync = scheduler.sync;
      gallery.__webtoonBandStop = scheduler.stop;
      return;
    }
    gallery.__webtoonBandSync();
  };

  const appendSlideVisual = (zoom, page, alt) => {
    const bands = Array.isArray(page.bands) ? page.bands : [];
    if (bands.length > 1) {
      const stack = document.createElement('span');
      stack.className = 'webtoon-bands';
      bands.forEach((band, index) => {
        const image = document.createElement('img');
        image.className = 'webtoon-band enigme-image--limited';
        image.dataset.webtoonBand = '';
        image.dataset.bandSrc = band.url || band.src || '';
        if (band.srcset) {
          image.dataset.bandSrcset = band.srcset;
        }
        if (band.ready === false) {
          image.dataset.bandPending = '1';
        }
        if (Number.isFinite(Number(band.top))) {
          image.dataset.bandTop = String(band.top);
        }
        if (Number(band.stripWidth) > 0 && Number(band.stripHeight) > 0) {
          image.dataset.stripWidth = String(band.stripWidth);
          image.dataset.stripHeight = String(band.stripHeight);
        }
        image.alt = index === 0 ? alt : '';
        image.decoding = 'auto';
        image.draggable = false;
        image.referrerPolicy = 'no-referrer';
        if (page.sizes) {
          image.sizes = page.sizes;
        }
        const width = Number(band.width || 0);
        const height = Number(band.height || 0);
        if (width > 0) {
          image.width = width;
        }
        if (height > 0) {
          image.height = height;
        }
        const frame = document.createElement('span');
        frame.className = 'webtoon-band-frame is-waiting';
        frame.setAttribute('aria-busy', 'true');
        if (width > 0 && height > 0) {
          frame.style.aspectRatio = `${width} / ${height}`;
        }
        frame.appendChild(image);
        stack.appendChild(frame);
      });
      zoom.appendChild(stack);
      return;
    }

    const img = document.createElement('img');
    img.className = 'enigme-image--limited';
    img.src = page.previewUrl;
    img.alt = alt;
    img.loading = 'lazy';
    img.decoding = 'auto';
    img.draggable = false;
    img.referrerPolicy = 'no-referrer';
    if (page.srcset) {
      img.srcset = page.srcset;
    }
    if (page.sizes) {
      img.sizes = page.sizes;
    }
    if (page.width) {
      img.width = Number(page.width);
    }
    if (page.height) {
      img.height = Number(page.height);
    }

    const picture = document.createElement('picture');
    if (page.webpSrcset) {
      const source = document.createElement('source');
      source.type = 'image/webp';
      source.srcset = page.webpSrcset;
      if (page.sizes) {
        source.sizes = page.sizes;
      }
      picture.appendChild(source);
    }
    picture.appendChild(img);
    zoom.appendChild(picture);
  };

  const appendGalleryPage = (page) => {
    const gallery = document.querySelector('[data-enigme-gallery]');
    if (!gallery || !page || !page.previewUrl || !page.fullUrl) {
      return -1;
    }

    const stepId = page.stepId ? String(page.stepId).replace(/[^\d]/g, '') : '';
    const imageId = page.imageId ? String(page.imageId).replace(/[^\d]/g, '') : '';
    const selectPage = page.select !== false;
    if (imageId) {
      const existing = gallery.querySelector(
        `.galerie-enigme__slide[data-gallery-image-id="${imageId}"]`
      );
      if (existing) {
        const index = [...gallery.querySelectorAll('.galerie-enigme__slide')].indexOf(existing);
        if (!selectPage) {
          return index;
        }
        return index >= 0 ? selectGallerySlide(gallery, index) : -1;
      }
    }

    const stage = gallery.querySelector('.galerie-enigme__stage');
    const thumbs = gallery.querySelector('.galerie-enigme__thumbs');
    const nextNav = gallery.querySelector('.galerie-enigme__nav--next');
    const homeLink = stage?.querySelector('.galerie-enigme__home') || null;
    const index = gallery.querySelectorAll('.galerie-enigme__slide').length;
    const galleryId = gallery.id || 'galerie-enigme';
    const slideId = `${galleryId}-slide-${index}`;
    const alt = page.alt || '';

    const figure = document.createElement('figure');
    figure.className =
      'image-principale galerie-enigme__slide galerie-enigme__slide--step';
    figure.id = slideId;
    figure.dataset.galleryIndex = String(index);
    figure.dataset.galleryImageId = imageId;
    if (stepId) {
      figure.dataset.galleryStepId = stepId;
    }

    const zoom = document.createElement('button');
    zoom.type = 'button';
    zoom.className = 'enigme-media-zoom';
    zoom.dataset.enigmeLightboxSrc = page.fullUrl;
    zoom.dataset.enigmeLightboxAlt = alt;
    zoom.setAttribute('aria-label', nativeSizeLabel);
    appendSlideVisual(zoom, page, alt);

    const hint = document.createElement('span');
    hint.className = 'enigme-media-zoom__hint';
    hint.setAttribute('aria-hidden', 'true');
    hint.textContent =
      (window.EnigmeImageViewer && window.EnigmeImageViewer.zoomHint) || 'Agrandir';

    zoom.appendChild(hint);
    figure.appendChild(zoom);
    if (nextNav) {
      stage.insertBefore(figure, nextNav);
    } else if (homeLink) {
      stage.insertBefore(figure, homeLink);
    } else if (stage) {
      stage.appendChild(figure);
    }

    if (thumbs) {
      const thumb = document.createElement('button');
      thumb.type = 'button';
      thumb.className = 'galerie-enigme__thumb galerie-enigme__thumb--step';
      thumb.setAttribute('role', 'tab');
      thumb.setAttribute('aria-selected', 'false');
      thumb.setAttribute('aria-controls', slideId);
      thumb.dataset.galleryGoto = String(index);
      if (stepId) {
        thumb.dataset.galleryStepId = stepId;
      }
      thumb.setAttribute('aria-label', formatShowPageLabel(index + 1));
      if (page.thumbUrl) {
        const thumbImg = document.createElement('img');
        thumbImg.src = page.thumbUrl;
        thumbImg.alt = '';
        thumbImg.loading = 'lazy';
        thumbImg.decoding = 'async';
        thumbImg.referrerPolicy = 'no-referrer';
        thumbImg.width = 72;
        thumbImg.height = 72;
        thumb.appendChild(thumbImg);
      }
      thumbs.appendChild(thumb);
    }

    if (gallery.hasAttribute('data-webtoon') || gallery.dataset.webtoonReady === '1') {
      ensureWebtoonBandScheduler(gallery);
    }
    scheduleBandPreparation(gallery);

    if (!selectPage) {
      return index;
    }
    return selectGallerySlide(gallery, index);
  };

  // Demande tout de suite le haut d’une planche, sans attendre le défilement jusqu’à elle.
  const preloadGalleryPage = (gallery, index) => {
    const slide = gallery?.querySelectorAll('.galerie-enigme__slide')[index];
    if (!slide) {
      return;
    }
    [...slide.querySelectorAll('img:not(.planche-effect)')].slice(0, 3).forEach((image) => {
      image.dataset.bandKeep = '1';
      if (!image.hasAttribute('data-webtoon-band')) {
        image.loading = 'eager';
        image.setAttribute('loading', 'eager');
      }
    });
    gallery.__webtoonBandSync?.();
  };

  const initWebtoonReader = (gallery) => {
    if (!(gallery instanceof Element) || gallery.dataset.webtoonReady === '1') {
      return;
    }
    gallery.dataset.webtoonReady = '1';
    window.__comicReaderTeardown?.();

    const stage = gallery.querySelector('.galerie-enigme__stage');
    if (!stage) {
      return;
    }

    gallery.querySelectorAll('.galerie-enigme__slide').forEach((slide) => {
      slide.hidden = false;
    });

    const HOME_INSET = 12;
    const ensureHomeLink = () => {
      let link = gallery.querySelector('.galerie-enigme__home');
      if (!(link instanceof HTMLAnchorElement)) {
        link = document.createElement('a');
        link.className = 'galerie-enigme__home';
        link.href = homeUrl;
        const icon = document.createElement('span');
        icon.className = 'galerie-enigme__home-icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = '\u2190';
        const label = document.createElement('span');
        label.className = 'galerie-enigme__home-label';
        label.textContent = homeLabel;
        link.append(icon, label);
        stage.appendChild(link);
      }
      return link;
    };

    const homeLink = ensureHomeLink();

    const topEdgeOffset = () => {
      if (!document.body.classList.contains('admin-bar')) {
        return 0;
      }
      return window.matchMedia?.('(max-width: 782px)')?.matches ? 46 : 32;
    };

    const placeHomeLink = () => {
      const top = topEdgeOffset() + HOME_INSET;
      homeLink.style.setProperty('--galerie-home-top', `${top}px`);
      homeLink.style.setProperty('--galerie-home-right', `${HOME_INSET}px`);
      const edit = document.querySelector('.enigme-edit-toggle--desktop');
      if (edit instanceof HTMLElement) {
        edit.style.setProperty('--galerie-home-top', `${top}px`);
      }
    };

    placeHomeLink();

    let pinchBase = 0;
    let pinchOpened = false;
    let pinchZoom = null;
    const pointers = new Map();

    const openFromEvent = (event, middle) => {
      const zoom = event.target?.closest?.('[data-enigme-lightbox-src]');
      if (!zoom || !stage.contains(zoom)) {
        return null;
      }
      return openLightbox(
        [...zoom.querySelectorAll('img:not(.planche-effect)')],
        zoom.getAttribute('data-enigme-lightbox-alt') || '',
        zoom,
        middle
      );
    };

    const onPointerDown = (event) => {
      if (event.pointerType === 'mouse') {
        return;
      }
      pointers.set(event.pointerId, {
        x: event.clientX,
        y: event.clientY,
      });
      if (pointers.size === 2) {
        const [first, second] = [...pointers.values()];
        pinchBase = Math.hypot(first.x - second.x, first.y - second.y) || 1;
        pinchOpened = false;
      }
    };

    const onPointerMove = (event) => {
      const point = pointers.get(event.pointerId);
      if (!point) {
        return;
      }
      point.x = event.clientX;
      point.y = event.clientY;
      if (pointers.size < 2 || pinchBase <= 0) {
        return;
      }
      const [first, second] = [...pointers.values()];
      const spread = Math.hypot(first.x - second.x, first.y - second.y) / pinchBase;
      if (pinchOpened) {
        pinchZoom?.(spread / PINCH_WIDE);
        return;
      }
      if (spread >= 1.18) {
        pinchOpened = true;
        pinchZoom = openFromEvent(event, {
          x: (first.x + second.x) / 2,
          y: (first.y + second.y) / 2,
        });
      }
    };

    const onPointerUp = (event) => {
      if (event.pointerType === 'mouse') {
        return;
      }
      const wasPinch = pointers.size >= 2 || pinchOpened;
      pointers.delete(event.pointerId);
      if (wasPinch) {
        skipDetailGesture = true;
        cancelDetailTap();
        if (pointers.size === 0) {
          pinchBase = 0;
          pinchOpened = false;
          pinchZoom = null;
        }
        return;
      }
    };

    const onResize = () => placeHomeLink();
    stage.addEventListener('pointerdown', onPointerDown);
    stage.addEventListener('pointermove', onPointerMove);
    stage.addEventListener('pointerup', onPointerUp);
    stage.addEventListener('pointercancel', onPointerUp);
    window.addEventListener('resize', onResize);
    ensureWebtoonBandScheduler(gallery);
    scheduleBandPreparation(gallery);

    window.__comicReaderTeardown = () => {
      gallery.__webtoonBandStop?.();
      delete gallery.__webtoonBandSync;
      delete gallery.__webtoonBandStop;
      stage.removeEventListener('pointerdown', onPointerDown);
      stage.removeEventListener('pointermove', onPointerMove);
      stage.removeEventListener('pointerup', onPointerUp);
      stage.removeEventListener('pointercancel', onPointerUp);
      window.removeEventListener('resize', onResize);
      homeLink.style.removeProperty('--galerie-home-top');
      homeLink.style.removeProperty('--galerie-home-right');
      document.querySelector('.enigme-edit-toggle--desktop')
        ?.style.removeProperty('--galerie-home-top');
      delete gallery.dataset.webtoonReady;
      document.body.classList.remove('comic-reader', 'is-hud-visible', 'is-hud-quiet');
    };
  };

  window.EnigmeGallery = {
    selectSlide: (gallery, index, options) => selectGallerySlide(gallery, index, options),
    appendPage: appendGalleryPage,
    preloadPage: (index) => preloadGalleryPage(document.querySelector('[data-enigme-gallery]'), index),
    getGallery: () => document.querySelector('[data-enigme-gallery]'),
    initReader: initWebtoonReader,
  };

  const closeLightbox = () => {
    const overlay = document.querySelector('.enigme-lightbox-overlay');
    if (!overlay) {
      return;
    }
    const triggerId = overlay.dataset.triggerId;
    overlay.remove();
    document.body.classList.remove('no-scroll');
    if (triggerId) {
      document.getElementById(triggerId)?.focus();
    }
  };

  // Au pincement, la planche s’ouvre agrandie sous les doigts : une ligne de texte tient
  // encore dans l’écran. Écarter davantage va jusqu’à la taille d’origine.
  const PINCH_ZOOM = 2.2;
  const PINCH_WIDE = 4;

  const openLightbox = (pictures, alt, trigger, point) => {
    const frames = pictures.map((picture) => picture.getBoundingClientRect());
    const sources = pictures.map((picture) =>
      (picture.dataset.bandPending === '1' ? '' : zoomSource(picture, trigger)));
    if (!sources.some(Boolean)) {
      return null;
    }

    closeLightbox();

    const triggerId =
      trigger?.id ||
      `enigme-lightbox-trigger-${Date.now()}-${Math.floor(Math.random() * 1000)}`;
    if (trigger && !trigger.id) {
      trigger.id = triggerId;
    }

    const overlay = document.createElement('div');
    overlay.className = 'enigme-lightbox-overlay';
    overlay.dataset.triggerId = triggerId;

    const dialog = document.createElement('div');
    dialog.className = 'enigme-lightbox';
    dialog.setAttribute('role', 'dialog');
    dialog.setAttribute('aria-modal', 'true');
    dialog.setAttribute('aria-label', nativeSizeLabel);

    const closeButton = document.createElement('button');
    closeButton.type = 'button';
    closeButton.className = 'enigme-lightbox__close';
    closeButton.setAttribute('aria-label', CLOSE_LABEL);
    closeButton.textContent = '×';

    dialog.appendChild(closeButton);
    pictures.forEach((picture, index) => {
      const image = document.createElement('img');
      const frame = frames[index];
      image.className = 'enigme-lightbox__image';
      image.alt = index === 0 ? alt || '' : '';
      image.decoding = 'async';
      image.referrerPolicy = 'no-referrer';
      if (frame.width > 0 && frame.height > 0) {
        image.style.aspectRatio = `${frame.width} / ${frame.height}`;
      }
      // L’image déjà à l’écran tient la place du fichier complet pendant qu’il arrive.
      if (picture.naturalWidth > 0 && picture.currentSrc) {
        image.style.backgroundImage = `url("${encodeURI(decodeURI(picture.currentSrc))}")`;
      }
      const near = frame.bottom > -window.innerHeight && frame.top < window.innerHeight * 2;
      image.loading = near ? 'eager' : 'lazy';
      if (sources[index]) {
        image.src = sources[index];
      }
      dialog.appendChild(image);
    });
    overlay.appendChild(dialog);
    document.body.appendChild(overlay);
    document.body.classList.add('no-scroll');

    closeButton.focus({ preventScroll: true });
    closeButton.addEventListener('click', closeLightbox);
    overlay.addEventListener('click', (event) => {
      if (event.target === overlay) {
        closeLightbox();
      }
    });

    const top = frames[0].top;
    const width = frames[0].width;
    const height = frames[frames.length - 1].bottom - top;
    if (!(width > 0 && height > 0)) {
      return null;
    }
    const fx = (point.x - frames[0].left) / width;
    const fy = (point.y - top) / height;
    const original = Number(pictures[0].getAttribute('width')) || pictures[0].naturalWidth || 0;
    const largest = Math.max(PINCH_ZOOM, original / width);
    const zoomTo = (ratio) => {
      const zoom = Math.min(largest, PINCH_ZOOM * Math.max(1, ratio));
      dialog.style.width = `${Math.round(width * zoom)}px`;
      overlay.scrollLeft = dialog.offsetLeft + fx * dialog.offsetWidth - point.x;
      overlay.scrollTop = dialog.offsetTop + fy * dialog.offsetHeight - point.y;
    };
    zoomTo(1);
    return zoomTo;
  };

  const onViewerClick = (event) => {
    if (event.target.closest?.('.galerie-enigme__home')) {
      return;
    }

    const stepButton = event.target.closest('[data-gallery-step]');
    if (stepButton) {
      const gallery = galleryFor(stepButton);
      if (!gallery) {
        return;
      }
      event.preventDefault();
      const current = [...gallery.querySelectorAll('.galerie-enigme__slide')].findIndex(
        (slide) => slide.classList.contains('is-active')
      );
      const edgeNav = stepButton.classList.contains('galerie-enigme__nav');
      selectGallerySlide(gallery, current + Number(stepButton.dataset.galleryStep || 0), {
        source: edgeNav ? 'edge' : '',
      });
      return;
    }

    const thumb = event.target.closest('[data-gallery-goto]');
    if (thumb) {
      const gallery = galleryFor(thumb);
      if (!gallery) {
        return;
      }
      event.preventDefault();
      selectGallerySlide(gallery, Number(thumb.dataset.galleryGoto));
      return;
    }

    // Commandes posées sur une planche (molette du coffre).
    if (event.target.closest?.('.is-on-page')) {
      return;
    }

    const zoomTrigger = event.target.closest?.('[data-enigme-lightbox-src]');
    if (!mouseDriven()) {
      if (zoomTrigger || event.target.closest?.('.galerie-enigme__stage')) {
        event.preventDefault();
      }
      return;
    }
    if (!zoomTrigger) {
      if (event.target.closest?.('.galerie-enigme__stage')) {
        event.preventDefault();
        toggleLens(event);
      }
      return;
    }

    event.preventDefault();
    toggleLens(event);
  };
  const editionActive = () =>
    document.body.classList.contains('edition-active-enigme') ||
    document.body.classList.contains('edition-active');

  const finePointerQuery = () =>
    window.matchMedia?.('(hover: hover) and (pointer: fine)') || { matches: false };

  let lastPointerType = '';
  const mouseDriven = () =>
    lastPointerType === 'mouse' ||
    (lastPointerType !== 'touch' && finePointerQuery().matches);
  // Sur un smartphone, la loupe ne sert qu’aux énigmes qui la demandent.
  const loupeAllowed = () =>
    Math.min(window.screen?.width || 0, window.screen?.height || 0) >= 600 ||
    Boolean(document.querySelector('[data-enigme-gallery][data-loupe-smartphone]'));
  let toggleLens = () => {};
  let disarmLens = () => {};
  let showDetail = () => {};
  let cancelDetailTap = () => {};
  let skipDetailGesture = false;

  document.addEventListener('click', onViewerClick);

  const onViewerKeydown = (event) => {
    if (event.key === 'Escape') {
      if (document.querySelector('form.is-reply-widget.is-immersive-open')) {
        return;
      }
      if (document.querySelector('.enigme-lightbox-overlay')) {
        event.preventDefault();
        closeLightbox();
        return;
      }
      disarmLens();
      return;
    }

  };
  document.addEventListener('keydown', onViewerKeydown, true);

  document.querySelectorAll('[data-enigme-gallery]').forEach((gallery) => {
    gallery.querySelectorAll('.galerie-enigme__slide').forEach((slide) => {
      slide.hidden = false;
    });
    const active = [...gallery.querySelectorAll('.galerie-enigme__slide')].findIndex(
      (slide) => slide.classList.contains('is-active')
    );
    updateGalleryChrome(gallery, active >= 0 ? active : 0);
    initWebtoonReader(gallery);
  });

  const noticeConfig = window.EnigmeImageViewer || {};
  let noticeTimer = null;

  const appendNoticeMessage = (container, text, allowLinks) => {
    if (!allowLinks) {
      container.textContent = text;
      return;
    }

    const pattern = /\bhttps?:\/\/[^\s<>"']+/gi;
    let lastIndex = 0;
    let match;
    while ((match = pattern.exec(text)) !== null) {
      if (match.index > lastIndex) {
        container.appendChild(document.createTextNode(text.slice(lastIndex, match.index)));
      }

      const raw = match[0];
      const href = raw.replace(/[),.;:!?]+$/u, '');
      const trailing = raw.slice(href.length);
      let linked = false;
      try {
        const url = new URL(href);
        if (url.protocol === 'http:' || url.protocol === 'https:') {
          const link = document.createElement('a');
          link.href = url.href;
          link.target = '_blank';
          link.rel = 'noopener noreferrer';
          link.textContent = href;
          container.appendChild(link);
          linked = true;
        }
      } catch (error) {
        linked = false;
      }

      if (!linked) {
        container.appendChild(document.createTextNode(raw));
      } else if (trailing) {
        container.appendChild(document.createTextNode(trailing));
      }

      lastIndex = match.index + raw.length;
    }

    if (lastIndex < text.length) {
      container.appendChild(document.createTextNode(text.slice(lastIndex)));
    }
  };

  const resolveNoticeHost = (anchor) => {
    if (anchor) {
      return null;
    }
    return (
      document.querySelector('.riddle-player-step.is-current') ||
      document.querySelector('.participation .zone-reponse') ||
      document.querySelector('.participation') ||
      document.body
    );
  };

  const mountNotice = (notice, anchor) => {
    if (anchor) {
      if (anchor.classList?.contains('reponse-feedback')) {
        anchor.style.display = 'block';
      }
      const existingWrong = anchor.querySelector('.riddle-ephemeral-notice--wrong');
      if (notice.classList.contains('riddle-ephemeral-notice--hint') && existingWrong) {
        anchor.insertBefore(notice, existingWrong);
      } else {
        anchor.appendChild(notice);
      }
      return;
    }

    resolveNoticeHost(null).appendChild(notice);
  };

  window.buildRiddleHintStorageKey = (form) => {
    if (!(form instanceof Element)) {
      return '';
    }
    const enigmeId = form.querySelector('input[name="enigme_id"]')?.value || '';
    if (!enigmeId) {
      return '';
    }
    const etapeId = form.querySelector('input[name="etape_id"]')?.value || '';
    return etapeId
      ? `riddle-hint:${enigmeId}:step:${etapeId}`
      : `riddle-hint:${enigmeId}:final`;
  };

  window.clearRiddleSessionHint = (storageKey) => {
    if (!storageKey) {
      return;
    }
    try {
      window.sessionStorage.removeItem(storageKey);
    } catch (error) {
      // Ignore quota / private-mode failures.
    }
    document.querySelectorAll('.riddle-ephemeral-notice--hint').forEach((node) => {
      if (node.dataset.storageKey !== storageKey) {
        return;
      }
      const host = node.parentElement;
      node.remove();
      if (
        host?.classList?.contains('reponse-feedback') &&
        !host.querySelector('.riddle-ephemeral-notice')
      ) {
        host.style.display = 'none';
      }
    });
  };

  window.restoreRiddleSessionHint = (storageKey, anchor) => {
    if (!storageKey || !(anchor instanceof Element)) {
      return;
    }
    let message = '';
    try {
      message = window.sessionStorage.getItem(storageKey) || '';
    } catch (error) {
      message = '';
    }
    if (!message) {
      return;
    }
    window.showRiddleEphemeralNotice(message, {
      tone: 'hint',
      persistent: true,
      storageKey,
      anchor,
    });
  };

  window.showRiddleEphemeralNotice = (message, options = {}) => {
    const text = String(message || '').trim();
    if (!text) {
      return;
    }

    const tone = options.tone === 'hint' ? 'hint' : 'wrong';
    const persistent = tone === 'hint' ? options.persistent !== false : false;
    const duration = Number(options.duration) > 0 ? Number(options.duration) : 3800;
    const anchor = options.anchor instanceof Element ? options.anchor : null;
    const storageKey = typeof options.storageKey === 'string' ? options.storageKey : '';

    if (persistent) {
      document.querySelectorAll('.riddle-ephemeral-notice--hint').forEach((node) => {
        const sameKey = storageKey && node.dataset.storageKey === storageKey;
        const sameAnchor = anchor && anchor.contains(node);
        if (sameKey || sameAnchor || (!storageKey && !anchor)) {
          node.remove();
        }
      });
    } else {
      document.querySelectorAll('.riddle-ephemeral-notice--wrong').forEach((node) => node.remove());
      if (noticeTimer) {
        window.clearTimeout(noticeTimer);
        noticeTimer = null;
      }
    }

    const notice = document.createElement('div');
    notice.className = `riddle-ephemeral-notice riddle-ephemeral-notice--${tone}`;
    if (persistent) {
      notice.classList.add('riddle-session-hint');
      notice.setAttribute('role', 'status');
      notice.setAttribute('aria-live', 'polite');
    } else {
      notice.setAttribute('role', 'alert');
      notice.setAttribute('aria-live', 'assertive');
    }
    if (storageKey) {
      notice.dataset.storageKey = storageKey;
    }

    const eyebrow = document.createElement('span');
    eyebrow.className = 'riddle-ephemeral-notice__eyebrow';
    eyebrow.textContent =
      tone === 'hint'
        ? noticeConfig.hintEyebrow || 'Indice'
        : noticeConfig.wrongEyebrow || 'Accès refusé';

    const body = document.createElement('span');
    body.className = 'riddle-ephemeral-notice__message';
    appendNoticeMessage(body, text, persistent);

    notice.appendChild(eyebrow);
    notice.appendChild(body);
    mountNotice(notice, anchor);

    if (persistent && storageKey) {
      try {
        window.sessionStorage.setItem(storageKey, text);
      } catch (error) {
        // Ignore quota / private-mode failures.
      }
    }

    if (!persistent) {
      noticeTimer = window.setTimeout(() => {
        notice.classList.add('is-leaving');
        window.setTimeout(() => {
          const host = notice.parentElement;
          notice.remove();
          if (
            host?.classList?.contains('reponse-feedback') &&
            !host.querySelector('.riddle-ephemeral-notice')
          ) {
            host.style.display = 'none';
          }
        }, 280);
        noticeTimer = null;
      }, duration);
    }
  };

  const LOUPE_SIZE = 240;
  const LOUPE_DRAG_PX = 12;
  const DETAIL_TAP_MS = 320;

  const axisFraction = (token) => {
    const value = token || '50%';
    if (value.endsWith('%')) {
      const fraction = parseFloat(value) / 100;
      return Number.isFinite(fraction) ? Math.min(1, Math.max(0, fraction)) : 0.5;
    }
    if (value === 'left' || value === 'top') {
      return 0;
    }
    if (value === 'right' || value === 'bottom') {
      return 1;
    }
    return 0.5;
  };

  const contentRect = (img) => {
    const bounds = img.getBoundingClientRect();
    const frame = {
      left: bounds.left,
      top: bounds.top,
      width: bounds.width,
      height: bounds.height,
    };
    if (!frame.width || !frame.height) {
      return null;
    }
    const style = window.getComputedStyle(img);
    const fit = style.objectFit;
    const naturalW = img.naturalWidth;
    const naturalH = img.naturalHeight;
    if ((fit !== 'contain' && fit !== 'cover') || !naturalW || !naturalH) {
      return frame;
    }
    const parts = (style.objectPosition || '50% 50%').trim().split(/\s+/);
    const fractionX = axisFraction(parts[0]);
    const fractionY = axisFraction(parts[1]);
    const elementRatio = frame.width / frame.height;
    const imageRatio = naturalW / naturalH;
    const wider = imageRatio > elementRatio;
    let width = frame.width;
    let height = frame.height;
    if (fit === 'contain') {
      if (wider) {
        height = frame.width / imageRatio;
      } else {
        width = frame.height * imageRatio;
      }
    } else if (wider) {
      width = frame.height * imageRatio;
    } else {
      height = frame.width / imageRatio;
    }
    return {
      left: frame.left + (frame.width - width) * fractionX,
      top: frame.top + (frame.height - height) * fractionY,
      width,
      height,
    };
  };

  const containsPoint = (rect, x, y) =>
    x >= rect.left &&
    y >= rect.top &&
    x <= rect.left + rect.width &&
    y <= rect.top + rect.height;

  const sameResource = (left, right) => {
    if (!left || !right) {
      return false;
    }
    if (left === right) {
      return true;
    }
    try {
      const base = window.location?.href || 'http://localhost/';
      return new URL(left, base).href === new URL(right, base).href;
    } catch {
      return false;
    }
  };

  // Largeur déclarée dans un srcset (`url 1380w`) pour l’URL peinte.
  // Pixels du fichier d’origine. L’attribut width d’une bande est ce fichier.
  // naturalWidth du candidat srcset (souvent 720) ne décrit pas ce fichier,
  // et celui d’une vignette non plus quand l’URL peinte n’est pas la source.
  const filePoint = (picture, trigger, rect, clientX, clientY) => {
    const loaded = picture.currentSrc || picture.getAttribute('src') || '';
    const sourceUrl = picture.getAttribute('data-band-src')
      || trigger?.getAttribute('data-enigme-lightbox-src')
      || loaded;
    const attrW = Number(picture.getAttribute('width')) || 0;
    const attrH = Number(picture.getAttribute('height')) || 0;
    const naturalW = picture.naturalWidth || 0;
    const naturalH = picture.naturalHeight || 0;
    let localW = rect.width;
    let localH = rect.height;
    if (attrW > 0 && attrH > 0) {
      localW = attrW;
      localH = attrH;
    } else if (naturalW > 0 && naturalH > 0 && sameResource(loaded, sourceUrl)) {
      localW = naturalW;
      localH = naturalH;
    }
    const bandTop = Number(picture.dataset.bandTop);
    const originY = Number.isFinite(bandTop) ? bandTop : 0;
    const fx = rect.width ? (clientX - rect.left) / rect.width : 0;
    const fy = rect.height ? (clientY - rect.top) / rect.height : 0;
    return {
      fx,
      fy,
      x: Math.round(fx * localW),
      y: Math.round(originY + fy * localH),
    };
  };

  const imageIdOf = (picture) => {
    const id = picture?.closest?.('[data-gallery-image-id]')?.getAttribute('data-gallery-image-id') || '';
    return id !== '' && id !== '0' ? id : '';
  };

  const initPointerLens = () => {
    const lens = document.createElement('div');
    lens.className = 'enigme-loupe';
    lens.hidden = true;
    lens.setAttribute('aria-hidden', 'true');

    const detail = document.createElement('img');
    detail.className = 'enigme-loupe__image';
    detail.alt = '';
    detail.hidden = true;
    detail.draggable = false;
    detail.decoding = 'async';
    detail.referrerPolicy = 'no-referrer';
    detail.style.objectFit = 'fill';
    detail.style.imageRendering = 'auto';

    const cross = document.createElement('span');
    cross.className = 'enigme-loupe__cross';
    cross.setAttribute('aria-hidden', 'true');

    lens.append(detail, cross);
    document.body.appendChild(lens);

    let activeTrigger = null;
    let press = null;
    let armed = false;
    let dragClick = false;
    let pressedZoom = null;
    let pressedImage = null;
    let pointerX = null;
    let pointerY = null;
    let pin = null;
    let requestId = 0;
    let detailTimer = 0;
    let closeScrollAt = 0;
    let lastDetailTapAt = 0;
    let lastDetailTapX = 0;
    let lastDetailTapY = 0;
    let cropAbort = null;

    const clientPoint = (event) => {
      let x = event.clientX;
      let y = event.clientY;
      if (event.type === 'click' && x === 0 && y === 0 && pointerX !== null) {
        x = pointerX;
        y = pointerY;
      }
      if (event.type !== 'scroll' && Number.isFinite(x) && Number.isFinite(y)) {
        pointerX = x;
        pointerY = y;
      }
      return { clientX: x, clientY: y };
    };

    const withPoint = (event) => {
      const point = clientPoint(event);
      if (point.clientX === event.clientX && point.clientY === event.clientY) {
        return event;
      }
      return {
        type: event.type,
        pointerType: event.pointerType,
        target: event.target,
        clientX: point.clientX,
        clientY: point.clientY,
      };
    };

    const zoomTriggerFrom = (event) => {
      const direct = eventElement(event)?.closest?.('[data-enigme-lightbox-src]') || null;
      if (direct) {
        return direct;
      }
      if (event.type === 'click' && pressedZoom) {
        return pressedZoom;
      }
      const node = document.elementFromPoint?.(event.clientX, event.clientY);
      const fromPoint = node instanceof Element ? node.closest('[data-enigme-lightbox-src]') : null;
      if (fromPoint) {
        return fromPoint;
      }
      const triggers = document.querySelectorAll('[data-enigme-lightbox-src]');
      for (const trigger of triggers) {
        if (imageUnderPointer(event, trigger, null)) {
          return trigger;
        }
      }
      return null;
    };

    const clearTarget = () => {
      activeTrigger?.classList.remove('is-loupe-target');
      activeTrigger = null;
    };

    const conceal = () => {
      lens.hidden = true;
      clearTarget();
    };

    // Avant la réponse, le cadre remplit la lentille. Une tuile est plus
    // grande : on la décale pour que la fenêtre de 60 px occupe les 240 px.
    const resetDetailFrame = () => {
      detail.style.width = '100%';
      detail.style.height = '100%';
      detail.style.left = '0';
      detail.style.top = '0';
    };

    const placeDetail = (payload) => {
      const url = payload?.url || '';
      if (!url) {
        return;
      }
      const tileW = Number(payload.tileWidth) || 0;
      const tileH = Number(payload.tileHeight) || 0;
      const winW = Number(payload.width) || 0;
      const winH = Number(payload.height) || 0;
      const tileX = Number(payload.tileX);
      const tileY = Number(payload.tileY);
      const winX = Number(payload.x);
      const winY = Number(payload.y);
      if (
        tileW > 0
        && tileH > 0
        && winW > 0
        && winH > 0
        && Number.isFinite(tileX)
        && Number.isFinite(tileY)
        && Number.isFinite(winX)
        && Number.isFinite(winY)
      ) {
        const scale = LOUPE_SIZE / winW;
        detail.style.width = `${Math.round(tileW * scale)}px`;
        detail.style.height = `${Math.round(tileH * scale)}px`;
        detail.style.left = `${Math.round((tileX - winX) * scale)}px`;
        detail.style.top = `${Math.round((tileY - winY) * scale)}px`;
      } else {
        resetDetailFrame();
      }
      detail.src = url;
      detail.hidden = false;
      detail.style.imageRendering = 'auto';
    };

    const disarm = () => {
      armed = false;
      pin = null;
      requestId += 1;
      cropAbort?.abort?.();
      cropAbort = null;
      detail.hidden = true;
      detail.removeAttribute('src');
      resetDetailFrame();
      delete lens.dataset.detailX;
      delete lens.dataset.detailY;
      delete lens.dataset.detailImageId;
      conceal();
    };

    const eventElement = (event) => {
      if (event.target instanceof Element) {
        return event.target;
      }
      return event.target?.parentElement || null;
    };

    const mouseEvent = (event) =>
      event.pointerType === 'mouse' ||
      (event.pointerType !== 'touch' && mouseDriven());

    // The reader clips the body on the horizontal axis. In that case a
    // fixed box is positioned against the document, not the viewport, and
    // client coordinates land scrollY pixels too high.
    const anchorLens = (x, y) => {
      const left = x - LOUPE_SIZE / 2;
      const top = y - LOUPE_SIZE / 2;
      lens.style.left = `${left}px`;
      lens.style.top = `${top}px`;
      const box = lens.getBoundingClientRect();
      if (!box.width || !box.height) {
        return;
      }
      const shiftX = left - box.left;
      const shiftY = top - box.top;
      if (Math.abs(shiftX) > 0.5 || Math.abs(shiftY) > 0.5) {
        lens.style.left = `${left + shiftX}px`;
        lens.style.top = `${top + shiftY}px`;
      }
    };

    const showPinned = () => {
      if (!armed || !pin) {
        return;
      }
      if (editionActive()) {
        disarm();
        return;
      }
      if (!pin.picture.isConnected) {
        disarm();
        return;
      }
      const rect = contentRect(pin.picture);
      if (!rect) {
        lens.hidden = true;
        return;
      }
      const x = rect.left + pin.fx * rect.width;
      const y = rect.top + pin.fy * rect.height;
      const viewW = window.innerWidth || 0;
      const viewH = window.innerHeight || 0;
      if (viewW > 0 && viewH > 0 && (x < 0 || y < 0 || x > viewW || y > viewH)) {
        lens.hidden = true;
        return;
      }
      lens.hidden = false;
      anchorLens(x, y);
    };

    const requestCrop = (imageId, x, y) => {
      const config = window.EnigmeImageViewer || {};
      if (
        !imageId
        || !config.detailCropUrl
        || !config.detailCropNonce
        || typeof fetch !== 'function'
      ) {
        return;
      }
      const token = requestId;
      cropAbort?.abort?.();
      cropAbort = typeof AbortController === 'function' ? new AbortController() : null;
      const body = new URLSearchParams();
      body.set('action', config.detailCropAction || 'cta_riddle_detail_crop');
      body.set('nonce', config.detailCropNonce);
      body.set('image_id', imageId);
      body.set('x', String(x));
      body.set('y', String(y));
      fetch(config.detailCropUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body,
        signal: cropAbort ? cropAbort.signal : undefined,
      })
        .then((response) => response.json())
        .then((payload) => {
          if (token !== requestId || !armed) {
            return;
          }
          placeDetail(payload?.data);
        })
        .catch(() => {});
    };

    const pinDetail = (event, fromTouch) => {
      if (!lens.isConnected || !loupeAllowed()) {
        return;
      }
      const point = withPoint(event);
      if (dragClick) {
        dragClick = false;
        return;
      }
      if (editionActive() || (!fromTouch && !mouseEvent(point))) {
        return;
      }
      const trigger = zoomTriggerFrom(point);
      if (!trigger) {
        pressedZoom = null;
        pressedImage = null;
        return;
      }
      if (armed && !fromTouch) {
        pressedZoom = null;
        pressedImage = null;
        disarm();
        return;
      }
      const picture = imageUnderPointer(point, trigger, pressedImage);
      const rect = picture ? contentRect(picture) : null;
      if (!rect || !containsPoint(rect, point.clientX, point.clientY)) {
        pressedZoom = null;
        pressedImage = null;
        return;
      }
      const file = filePoint(picture, trigger, rect, point.clientX, point.clientY);
      const imageId = imageIdOf(picture);
      pin = { picture, fx: file.fx, fy: file.fy };
      lens.dataset.detailX = String(file.x);
      lens.dataset.detailY = String(file.y);
      lens.dataset.detailImageId = imageId;
      armed = true;
      detail.hidden = true;
      detail.removeAttribute('src');
      resetDetailFrame();
      if (activeTrigger !== trigger) {
        clearTarget();
        activeTrigger = trigger;
        trigger.classList.add('is-loupe-target');
      }
      showPinned();
      requestCrop(imageId, file.x, file.y);
      pressedZoom = null;
      pressedImage = null;
    };

    toggleLens = (event) => pinDetail(event, false);
    showDetail = (event) => pinDetail(event, true);
    disarmLens = disarm;

    const ignoredTap = (event) => {
      const node = eventElement(event);
      if (!node) {
        return false;
      }
      const control = node.closest('a, button, input, textarea, select');
      return Boolean(control && !control.closest('[data-enigme-lightbox-src]'));
    };

    cancelDetailTap = () => {
      if (detailTimer) {
        window.clearTimeout(detailTimer);
        detailTimer = 0;
      }
    };

    // Un second tap arrive souvent avec des coordonnées 0,0. On garde
    // le premier contact, sinon le carré part du coin haut gauche.
    const touchPoint = (event) => {
      const rawX = Number(event.clientX);
      const rawY = Number(event.clientY);
      const x = Number.isFinite(rawX) ? rawX : 0;
      const y = Number.isFinite(rawY) ? rawY : 0;
      const lost = x === 0 && y === 0;
      if (lost && (lastDetailTapX !== 0 || lastDetailTapY !== 0)) {
        return { clientX: lastDetailTapX, clientY: lastDetailTapY };
      }
      if (lost && pointerX !== null && (pointerX !== 0 || pointerY !== 0)) {
        return { clientX: pointerX, clientY: pointerY };
      }
      return { clientX: x, clientY: y };
    };

    const detailSnapshot = (event, point) => ({
      type: 'pointerup',
      pointerType: 'touch',
      target: event.target,
      clientX: point.clientX,
      clientY: point.clientY,
    });

    const scheduleDetail = (event) => {
      if (ignoredTap(event)) {
        return;
      }
      const now = Date.now();
      const point = touchPoint(event);
      const near = Math.hypot(point.clientX - lastDetailTapX, point.clientY - lastDetailTapY) < 28;
      const rawX = Number(event.clientX);
      const rawY = Number(event.clientY);
      const lost = (!Number.isFinite(rawX) || rawX === 0) && (!Number.isFinite(rawY) || rawY === 0);
      if (lastDetailTapAt && now - lastDetailTapAt < DETAIL_TAP_MS && (near || lost)) {
        lastDetailTapAt = 0;
        cancelDetailTap();
        showDetail(detailSnapshot(event, point));
        return;
      }
      lastDetailTapAt = now;
      lastDetailTapX = point.clientX;
      lastDetailTapY = point.clientY;
      cancelDetailTap();
      if (!armed) {
        return;
      }
      closeScrollAt = readScrollTop();
      detailTimer = window.setTimeout(() => {
        detailTimer = 0;
        disarmLens();
      }, DETAIL_TAP_MS);
    };

    const onPointerDown = (event) => {
      lastPointerType = event.pointerType || lastPointerType;
      if (Number.isFinite(event.clientX) && Number.isFinite(event.clientY)) {
        pointerX = event.clientX;
        pointerY = event.clientY;
      }
      dragClick = false;
      const pointerNode = eventElement(event);
      const pointerTrigger = pointerNode?.closest?.('[data-enigme-lightbox-src]') || null;
      const pointerImage = pointerNode?.closest?.('img');
      pressedZoom = event.pointerType === 'mouse' ? pointerTrigger : null;
      pressedImage = event.pointerType === 'mouse'
        && pointerImage instanceof HTMLImageElement
        && pointerTrigger?.contains(pointerImage)
        ? pointerImage
        : null;
      if (event.pointerType === 'mouse' && event.button !== 0) {
        return;
      }
      press = {
        id: event.pointerId,
        x: event.clientX,
        y: event.clientY,
        dragged: false,
      };
    };

    const onPointerMove = (event) => {
      if (!press || press.id !== event.pointerId) {
        return;
      }
      const distance = Math.hypot(event.clientX - press.x, event.clientY - press.y);
      if (distance > LOUPE_DRAG_PX) {
        press.dragged = true;
      }
    };

    const onPointerUp = (event) => {
      lastPointerType = event.pointerType || lastPointerType;
      if (event.pointerType && event.pointerType !== 'mouse') {
        const rawX = Number(event.clientX);
        const rawY = Number(event.clientY);
        const lost = (!Number.isFinite(rawX) || rawX === 0) && (!Number.isFinite(rawY) || rawY === 0);
        const moved = !lost && press && press.id === event.pointerId
          ? Math.hypot(rawX - press.x, rawY - press.y)
          : 0;
        const wasDrag = Boolean(
          press && press.id === event.pointerId && (press.dragged || moved > LOUPE_DRAG_PX)
        );
        const cancelled = event.type === 'pointercancel';
        if (press && press.id === event.pointerId) {
          press = null;
        }
        if (skipDetailGesture) {
          skipDetailGesture = false;
          return;
        }
        // Le navigateur annule le pointeur quand il prend le défilement.
        if (wasDrag || cancelled) {
          lastDetailTapAt = 0;
          cancelDetailTap();
          return;
        }
        scheduleDetail(event);
        return;
      }
      if (!press || press.id !== event.pointerId) {
        return;
      }
      dragClick = press.dragged;
      press = null;
    };

    const onPointerLeave = (event) => {
      if (!event.relatedTarget) {
        press = null;
      }
    };

    const onScroll = () => {
      showPinned();
      if (detailTimer && Math.abs(readScrollTop() - closeScrollAt) > LOUPE_DRAG_PX) {
        lastDetailTapAt = 0;
        cancelDetailTap();
      }
    };

    const onDragStart = (event) => {
      if (event.target?.closest?.('[data-enigme-lightbox-src]')) {
        event.preventDefault();
      }
    };

    const onEditionChange = () => {
      if (editionActive()) {
        press = null;
        disarm();
      }
    };

    const editionObserver = new MutationObserver(onEditionChange);
    editionObserver.observe(document.body, { attributes: true, attributeFilter: ['class'] });

    document.addEventListener('pointerdown', onPointerDown);
    document.addEventListener('pointermove', onPointerMove);
    document.addEventListener('pointerup', onPointerUp);
    document.addEventListener('pointercancel', onPointerUp);
    document.addEventListener('pointerleave', onPointerLeave);
    document.addEventListener('dragstart', onDragStart);
    window.addEventListener('scroll', onScroll, { passive: true });

    return () => {
      cancelDetailTap();
      document.removeEventListener('pointerdown', onPointerDown);
      document.removeEventListener('pointermove', onPointerMove);
      document.removeEventListener('pointerup', onPointerUp);
      document.removeEventListener('pointercancel', onPointerUp);
      document.removeEventListener('pointerleave', onPointerLeave);
      document.removeEventListener('dragstart', onDragStart);
      window.removeEventListener('scroll', onScroll);
      editionObserver.disconnect();
      disarm();
      lens.remove();
    };
  };

  const teardownLens = initPointerLens();

  window.__enigmeViewerDispose = () => {
    prepareEpoch += 1;
    prepareWaiters.forEach((finish) => finish());
    document.removeEventListener('click', onViewerClick);
    document.removeEventListener('keydown', onViewerKeydown, true);
    teardownLens();
    window.__comicReaderTeardown?.();
    if (noticeTimer) {
      window.clearTimeout(noticeTimer);
      noticeTimer = null;
    }
  };
})();
