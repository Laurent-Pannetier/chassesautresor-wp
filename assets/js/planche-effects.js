/**
 * Effets posés sur une planche quand un indice est ouvert ou une étape réussie.
 *
 * L’effet est une image transparente, large comme la planche. Sa position est
 * comptée en pixels d’une planche de 1380 px, puis convertie en pourcentage :
 * elle suit donc la planche sur tous les écrans.
 */
(function () {
  const WIDTH = 1380;
  const MARGIN = 80;
  const reduced = () =>
    Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  const wait = (ms) => new Promise((resolve) => window.setTimeout(resolve, ms));

  /** Pose l’effet, éteint, dans un cadre qui a la taille de la planche. */
  function mount(frame, effect, pageWidth, pageHeight) {
    const key = String(effect.id || '0');
    // Rejoué, un effet garde sa place : il ne passe pas par-dessus ceux ouverts après lui.
    const olds = [...frame.querySelectorAll(`.planche-effect[data-effect-id="${key}"]`)];
    const next = olds.length ? olds[olds.length - 1].nextSibling : null;
    olds.forEach((old) => old.remove());
    const image = document.createElement('img');
    image.className = `planche-effect${effect.step ? ' planche-effect--step' : ''}`;
    image.dataset.effectId = key;
    image.alt = '';
    image.decoding = 'sync';
    image.fetchPriority = 'high';
    image.draggable = false;
    image.width = effect.width;
    image.height = effect.height;
    image.style.top = `${((effect.top * (pageWidth / WIDTH)) / pageHeight) * 100}%`;
    image.src = effect.url;
    frame.classList.add('has-planche-effect');
    frame.insertBefore(image, next);
    return image;
  }

  /** Amène l’effet à l’écran, et attend la fin du défilement. */
  async function bringIntoView(image, scroller) {
    const box = image.getBoundingClientRect();
    const view = scroller
      ? scroller.getBoundingClientRect()
      : { top: 0, height: window.innerHeight };
    const free = (view.height - box.height) / 2;
    const delta = box.top - view.top - Math.max(scroller ? 0 : Math.min(MARGIN, view.height / 8), free);
    if (Math.abs(delta) < 4) {
      return;
    }
    const target = scroller || window;
    target.scrollBy({ top: delta, behavior: reduced() ? 'auto' : 'smooth' });
    // On part dès que l’effet est à l’écran : attendre un défilement immobile se trompait
    // quand il démarrait tard, et retardait l’effet quand il finissait lentement.
    const wanted = Math.min(box.height, view.height) * 0.6;
    for (let turn = 0; turn < 60; turn += 1) {
      await wait(50);
      const now = image.getBoundingClientRect();
      const seenHeight = Math.min(now.bottom, view.top + view.height) - Math.max(now.top, view.top);
      if (seenHeight >= wanted) {
        return;
      }
    }
  }

  function loaded(image) {
    return image.complete ? Promise.resolve() : new Promise((resolve) => {
      image.addEventListener('load', resolve, { once: true });
      image.addEventListener('error', resolve, { once: true });
    });
  }

  /** Place d’un morceau à l’écran. Ses points sont en pixels de la planche. */
  function partBox(image, effect, outline) {
    const box = image.getBoundingClientRect();
    const scale = box.width / effect.width;
    const rows = outline.map((point) => point[1] - effect.top);
    return {
      top: box.top + Math.min(...rows) * scale,
      bottom: box.top + Math.max(...rows) * scale,
    };
  }

  /** Garde à l’écran le morceau qui s’allume : la planche peut être plus haute que la fenêtre. */
  function follow(image, effect, outline, scroller) {
    const view = scroller
      ? scroller.getBoundingClientRect()
      : { top: 0, bottom: window.innerHeight, height: window.innerHeight };
    const box = partBox(image, effect, outline);
    if (box.top >= view.top + 20 && box.bottom <= view.bottom - 20) {
      return false;
    }
    (scroller || window).scrollBy({
      top: (box.top + box.bottom) / 2 - (view.top + view.bottom) / 2,
      behavior: 'smooth',
    });
    return true;
  }

  /** Les morceaux s’allument l’un après l’autre, puis l’image entière les remplace. */
  async function playParts(image, effect, scroller, turn) {
    const step = effect.duration / effect.parts.length;
    await loaded(image);
    if (follow(image, effect, effect.parts[0], scroller)) {
      await wait(900);
    }
    const lit = [];
    for (const outline of effect.parts) {
      if (image.dataset.turn !== turn || !image.isConnected) {
        lit.forEach((part) => part.remove());
        return;
      }
      follow(image, effect, outline, scroller);
      const part = image.cloneNode();
      part.classList.add('planche-effect--part');
      part.style.clipPath = `polygon(${outline.map(([x, y]) =>
        `${((x / effect.width) * 100).toFixed(2)}% ${(((y - effect.top) / effect.height) * 100).toFixed(2)}%`
      ).join(',')})`;
      image.after(part);
      lit.push(part);
      await wait(step);
    }
    await wait(300);
    image.classList.add('is-shown');
    lit.forEach((part) => part.remove());
  }

  async function play(image, effect, scroller) {
    const turn = String(Number(image.dataset.turn || 0) + 1);
    image.dataset.turn = turn;
    image.classList.remove('is-shown', 'is-playing');
    image.dataset.animation = effect.animation;
    image.style.setProperty('--planche-effect-duration', `${effect.duration}ms`);
    if (effect.animation === 'suite' && effect.parts?.length && !reduced()) {
      await playParts(image, effect, scroller, turn);
      return;
    }
    await Promise.all([
      loaded(image),
      bringIntoView(image, scroller),
    ]);
    if (image.dataset.turn !== turn) {
      return;
    }
    if (reduced()) {
      image.classList.add('is-shown');
      return;
    }
    await wait(100);
    image.classList.add('is-shown', 'is-playing');
  }

  /** Les effets d’une étape attendent que le joueur remonte les voir, puis se jouent une fois. */
  function seen(key) {
    try {
      return window.localStorage.getItem(`planche-effet-${key}`) === '1';
    } catch (error) {
      return true;
    }
  }

  function playWhenSeen(image, effect) {
    if (!image) {
      return;
    }
    const start = async () => {
      try {
        window.localStorage.setItem(`planche-effet-${effect.id}`, '1');
      } catch (error) {
        // Sans stockage, l’effet reste simplement affiché au prochain passage.
      }
      image.dataset.animation = effect.animation;
      image.style.setProperty('--planche-effect-duration', `${effect.duration}ms`);
      if (!reduced()) {
        await wait(500 + (effect.delay || 0));
        image.classList.add('is-playing');
      }
      image.classList.add('is-shown');
    };
    if (!window.IntersectionObserver) {
      image.classList.add('is-shown');
      return;
    }
    const observer = new IntersectionObserver((entries) => {
      if (entries.some((entry) => entry.isIntersecting)) {
        observer.disconnect();
        start();
      }
    }, { threshold: 0.9 });
    observer.observe(image);
  }

  function addStepEffects(effects) {
    (effects || []).forEach((effect) => playWhenSeen(mountOnRiddle(effect), effect));
  }

  /** Éteint les indices d’une étape réussie, quand la suivante se sert de la même planche. */
  function putOut(hintIds) {
    (hintIds || []).forEach((id) => document
      .querySelectorAll(`.planche-effect[data-effect-id="${Number(id)}"]`)
      .forEach((image) => image.remove()));
  }

  function riddleFrame(effect) {
    const slide = document.querySelectorAll('[data-enigme-gallery] .galerie-enigme__slide')[effect.page];
    if (!slide) {
      return null;
    }
    const strip = slide.querySelector('[data-strip-height]');
    const plain = slide.querySelector('img');
    return {
      frame: slide.querySelector('.webtoon-bands') || slide.querySelector('picture') || slide,
      width: Number(strip?.dataset.stripWidth || plain?.getAttribute('width') || WIDTH),
      height: Number(strip?.dataset.stripHeight || plain?.getAttribute('height') || 0),
    };
  }

  function mountOnRiddle(effect) {
    const target = riddleFrame(effect);
    return target && target.height > 0
      ? mount(target.frame, effect, target.width, target.height)
      : null;
  }

  function playOnRiddle(effect) {
    const image = mountOnRiddle(effect);
    return image ? play(image, effect, null) : Promise.resolve();
  }

  /** Indices déjà ouverts : l’effet est là, sans se rejouer. */
  function restore() {
    const source = document.getElementById('planche-effects-opened');
    if (!source) {
      return;
    }
    let effects = [];
    try {
      effects = JSON.parse(source.textContent || '[]');
    } catch (error) {
      return;
    }
    effects.forEach((effect) => {
      if (effect.step && !seen(effect.id)) {
        addStepEffects([effect]);
      } else {
        mountOnRiddle(effect)?.classList.add('is-shown');
      }
    });
  }

  window.PlancheEffects = { mount, play, playOnRiddle, addStepEffects, putOut, restore };
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', restore);
  } else {
    restore();
  }
})();
