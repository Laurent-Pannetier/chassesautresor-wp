const waitForImage = image => {
  if (image.complete) return image.decode?.().catch(() => {}) || Promise.resolve();

  return new Promise(resolve => {
    const timeout = window.setTimeout(resolve, 3000);
    const finish = () => {
      window.clearTimeout(timeout);
      resolve();
    };
    image.addEventListener('load', finish, { once: true });
    image.addEventListener('error', finish, { once: true });
  });
};

const setWidgetSequenceLabel = (output, values = []) => {
  if (!output) return;
  const value = values.length ? values.join(', ') : RiddleStepPlayer.emptySequenceLabel;
  output.setAttribute('aria-label', `${RiddleStepPlayer.sequenceLabel}: ${value}`);
};

/* Chaque case prend la couleur choisie ; son dessin reste visible par-dessus. */
const paintSlots = form => {
  const chosen = (form.querySelector('input[name="reponse"]')?.value || '').split(',').filter(Boolean);
  form.querySelectorAll('.riddle-slot').forEach((slot, index) => {
    slot.className = `riddle-slot${chosen[index] ? ` is-filled riddle-color--${chosen[index]}` : ''}`;
  });
};

const pianoFrequencies = {
  C1: 261.63, 'C#1': 277.18, D1: 293.66, 'D#1': 311.13, E1: 329.63, F1: 349.23,
  'F#1': 369.99, G1: 392, 'G#1': 415.3, A1: 440, 'A#1': 466.16, B1: 493.88,
  C2: 523.25, 'C#2': 554.37, D2: 587.33, 'D#2': 622.25, E2: 659.25, F2: 698.46,
  'F#2': 739.99, G2: 783.99, 'G#2': 830.61, A2: 880, 'A#2': 932.33, B2: 987.77
};

let pianoAudioContext;
const playPianoNote = (note, delay = 0, key = null) => {
  const AudioContext = window.AudioContext || window.webkitAudioContext;
  if (!AudioContext || !pianoFrequencies[note]) return;
  pianoAudioContext ||= new AudioContext();
  if (pianoAudioContext.state === 'suspended') {
    pianoAudioContext.resume().catch(() => {});
  }
  const start = pianoAudioContext.currentTime + delay;
  const oscillator = pianoAudioContext.createOscillator();
  const gain = pianoAudioContext.createGain();
  oscillator.type = 'triangle';
  oscillator.frequency.value = pianoFrequencies[note];
  gain.gain.setValueAtTime(0.0001, start);
  gain.gain.exponentialRampToValueAtTime(0.35, start + 0.015);
  gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.55);
  oscillator.connect(gain).connect(pianoAudioContext.destination);
  oscillator.start(start);
  oscillator.stop(start + 0.56);
  if (!key) return;
  const highlightDelay = Math.max(0, delay * 1000);
  window.setTimeout(() => {
    key.classList.add('is-playing');
    window.setTimeout(() => key.classList.remove('is-playing'), 280);
  }, highlightDelay);
};

const initializeGpsWidgets = root => {
  if (typeof window.L === 'undefined' || !root) return;
  const forms = [];
  if (root.matches?.('.riddle-step-gps-form:not([data-map-ready])')) {
    forms.push(root);
  }
  root.querySelectorAll?.('.riddle-step-gps-form:not([data-map-ready])').forEach(form => {
    forms.push(form);
  });
  forms.forEach(form => {
    const container = form.querySelector('.riddle-gps__map');
    const latitude = form.querySelector('.riddle-gps__latitude');
    const longitude = form.querySelector('.riddle-gps__longitude');
    const answer = form.querySelector('input[name="reponse"]');
    const submit = form.querySelector('button[type="submit"]');
    const map = window.L.map(container, { center: [20, 0], zoom: 2 });
    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
      maxZoom: 19
    }).addTo(map);
    let marker;

    const setCoordinates = (lat, lng, typing = false) => {
      if (!Number.isFinite(lat) || !Number.isFinite(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) {
        // Saisie incomplète : ne pas laisser partir les coordonnées précédentes.
        answer.value = '';
        submit.disabled = true;
        return;
      }
      const point = window.L.latLng(lat, lng);
      if (!marker) {
        marker = window.L.marker(point, { draggable: true }).addTo(map);
        marker.on('dragend', () => setCoordinates(marker.getLatLng().lat, marker.getLatLng().lng));
      } else {
        marker.setLatLng(point);
      }
      // Pendant la frappe, ne jamais réécrire le champ : « 100.46 » deviendrait « 1.000002 ».
      if (!typing) {
        latitude.value = point.lat.toFixed(6);
        longitude.value = point.lng.toFixed(6);
      }
      answer.value = `${point.lat.toFixed(6)} ${point.lng.toFixed(6)}`;
      // Pendant le délai entre deux essais, les champs sont bloqués : le bouton le reste aussi.
      submit.disabled = latitude.disabled;
      if (typing) map.setView(point, Math.max(map.getZoom(), 12));
    };

    map.on('click', event => setCoordinates(event.latlng.lat, event.latlng.lng));
    [latitude, longitude].forEach(input => input.addEventListener('input', () => {
      setCoordinates(Number.parseFloat(latitude.value), Number.parseFloat(longitude.value), true);
    }));
    form.querySelector('.riddle-gps-reset').addEventListener('click', () => {
      if (marker) marker.remove();
      marker = undefined;
      latitude.value = '';
      longitude.value = '';
      answer.value = '';
      submit.disabled = true;
      map.setView([20, 0], 2);
      latitude.focus();
    });
    // Un form.reset() vide les champs visibles : on les réaligne sur le repère encore posé.
    form.addEventListener('reset', () => window.setTimeout(() => {
      if (marker) setCoordinates(marker.getLatLng().lat, marker.getLatLng().lng);
    }, 0));
    form.dataset.mapReady = '1';
    window.setTimeout(() => map.invalidateSize(), 0);
  });
};

const hasMeaningfulStepContent = article => {
  // Les images d’étapes sont des pages de la galerie BD, pas du contenu
  // affiché dans le bloc d’étape une fois celui-ci terminé.
  const content = article.querySelector('.riddle-player-step__content');
  if (!content) return false;
  if (content.querySelector('img, picture, video, audio, iframe, canvas, svg')) return true;
  return content.textContent.replace(/\u00a0/g, ' ').trim() !== '';
};

const comicPageFromNode = node => {
  const page = {
    imageId: node.dataset.stepPageImageId || '',
    stepId: node.closest('[data-revealed-step-id]')?.dataset.revealedStepId || '',
    previewUrl: node.dataset.stepPagePreview,
    fullUrl: node.dataset.stepPageFull,
    thumbUrl: node.dataset.stepPageThumb || node.dataset.stepPagePreview,
    alt: node.dataset.stepPageAlt || '',
    srcset: node.dataset.stepPageSrcset || '',
    webpSrcset: node.dataset.stepPageSrcsetWebp || '',
    sizes: node.dataset.stepPageSizes || '',
    width: node.dataset.stepPageWidth || '',
    height: node.dataset.stepPageHeight || '',
    select: false
  };
  try {
    const parsed = JSON.parse(node.dataset.stepPageBands || '[]');
    if (Array.isArray(parsed) && parsed.length > 1) {
      page.bands = parsed;
    }
  } catch (error) {
    return page;
  }
  return page;
};

const revealSolvedStepPages = (parsed, stepId) => {
  const safeStepId = String(stepId || '').replace(/[^\d]/g, '');
  if (!safeStepId || typeof window.EnigmeGallery?.appendPage !== 'function') {
    return -1;
  }
  const host = parsed.querySelector(`[data-revealed-step-id="${safeStepId}"]`);
  if (!host) return -1;
  let firstIndex = -1;
  host.querySelectorAll('[data-step-page-preview]').forEach(node => {
    if (!node.dataset.stepPagePreview || !node.dataset.stepPageFull) return;
    const index = window.EnigmeGallery.appendPage(comicPageFromNode(node));
    if (firstIndex < 0 && index >= 0) firstIndex = index;
  });
  if (firstIndex >= 0) window.EnigmeGallery.preloadPage?.(firstIndex);
  return firstIndex;
};

const positionRiddleStepTarget = async target => {
  const element = target === 'final'
    ? document.querySelector('.formulaire-reponse-auto, .formulaire-reponse-manuelle') ||
      [...document.querySelectorAll('.riddle-player-step')].pop()
    : document.querySelector(`[data-player-step-id="${target}"]`);
  if (!element) return;

  const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
  const position = behavior => element.scrollIntoView({ behavior, block: 'start' });
  position(reducedMotion ? 'auto' : 'smooth');

  const precedingImages = [...document.querySelectorAll('.riddle-steps-player img')]
    .filter(image => image.compareDocumentPosition(element) & Node.DOCUMENT_POSITION_FOLLOWING);
  await Promise.allSettled(precedingImages.map(waitForImage));
  await Promise.race([
    document.fonts?.ready || Promise.resolve(),
    new Promise(resolve => window.setTimeout(resolve, 3000))
  ]);
  window.requestAnimationFrame(() => window.requestAnimationFrame(() => position('auto')));
};

let immersiveIgnoreUntil = 0;
const replyHomes = new WeakMap();

const closeImmersiveWidget = form => {
  if (!form?.classList.contains('is-reply-widget')) return;
  form.hidden = true;
  form.setAttribute('hidden', '');
  form.classList.remove('is-immersive-open');
  document.body.classList.remove('riddle-widget-immersive-open');
  document.querySelector('.riddle-widget-immersive-backdrop')?.remove();
  const home = replyHomes.get(form);
  if (home?.parent?.isConnected) {
    home.parent.insertBefore(form, home.nextSibling);
  }
  replyHomes.delete(form);
};

window.closeImmersiveReplyWidget = closeImmersiveWidget;

const openImmersiveWidget = form => {
  if (!form?.classList.contains('is-reply-widget')) return;
  if (form.classList.contains('is-immersive-open')) return;

  if (!replyHomes.has(form)) {
    replyHomes.set(form, {
      parent: form.parentElement,
      nextSibling: form.nextSibling
    });
  }
  document.body.appendChild(form);

  let backdrop = document.querySelector('.riddle-widget-immersive-backdrop');
  if (!backdrop) {
    backdrop = document.createElement('div');
    backdrop.className = 'riddle-widget-immersive-backdrop';
    document.body.appendChild(backdrop);
    // Ignore the opening click (and its bubble) so the modal does not instantly close.
    immersiveIgnoreUntil = Date.now() + 400;
    window.setTimeout(() => {
      backdrop.addEventListener('click', event => {
        if (Date.now() < immersiveIgnoreUntil) return;
        if (event.target === backdrop) closeImmersiveWidget(form);
      });
    }, 0);
  }

  form.hidden = false;
  form.removeAttribute('hidden');
  form.classList.add('is-immersive-open');
  document.body.classList.add('riddle-widget-immersive-open');
  initializeGpsWidgets(form);
  // Focus the shell, not the first keypad key (avoids a pre-selected "1" / NW).
  if (!form.hasAttribute('tabindex')) form.setAttribute('tabindex', '-1');
  form.focus({ preventScroll: true });
};

const findReplyWidgetForm = key => {
  const replyKey = String(key || '');
  if (!replyKey) return null;
  return document.querySelector(`form.is-reply-widget[data-riddle-reply-key="${replyKey}"]`);
};

const resolveStepArticleForForm = form => {
  const nested = form.closest('.riddle-player-step');
  if (nested) return nested;

  const home = replyHomes.get(form);
  if (home?.parent?.closest) {
    const fromHome = home.parent.closest('.riddle-player-step');
    if (fromHome) return fromHome;
  }

  const stepId = form.querySelector('input[name="etape_id"]')?.value || '';
  if (!stepId) return null;
  return document.querySelector(`.riddle-player-step[data-player-step-id="${stepId}"]`);
};

const closeLightboxIfOpen = () => {
  document.querySelector('.enigme-lightbox-overlay')?.remove();
  document.body.classList.remove('no-scroll');
};

const unlockRiddleStepContent = (form, data) => {
  if (!data.response_html) return null;
  const parsed = new DOMParser().parseFromString(data.response_html, 'text/html');
  const currentArticle = resolveStepArticleForForm(form);
  const solvedStepId = form.querySelector('input[name="etape_id"]')?.value
    || currentArticle?.dataset.playerStepId
    || '';
  const revealedIndex = revealSolvedStepPages(parsed, solvedStepId);
  const finish = target => (target ? { target, revealedIndex } : null);
  const player = currentArticle?.closest('.riddle-steps-player')
    || document.querySelector('.riddle-steps-player');

  closeImmersiveWidget(form);
  closeLightboxIfOpen();
  document.querySelector('.planche-dial')?.remove();
  if (form.isConnected) form.remove();

  const hintZone = parsed.querySelector('.zone-indices[data-hint-scope="enigme"]');
  const dock = document.querySelector('.participation-dock');
  if (hintZone && dock && !dock.querySelector('.zone-indices[data-hint-scope="enigme"]')) {
    dock.append(hintZone);
  }

  if (currentArticle?.isConnected) {
    currentArticle.classList.remove('is-current');
    currentArticle.classList.add('is-completed');
    // Les indices d’une étape réussie passeraient pour ceux de la suivante.
    // Le serveur ne les renvoie que pour la relecture d’une énigme terminée.
    const reviewHints = solvedStepId
      ? parsed.querySelector(`[data-player-step-id="${solvedStepId}"] > .zone-indices`)
      : null;
    currentArticle.querySelectorAll('.zone-indices').forEach(zone => zone.remove());
    if (reviewHints) currentArticle.append(reviewHints);
    if (!hasMeaningfulStepContent(currentArticle) && !currentArticle.querySelector('.zone-indices')) {
      currentArticle.remove();
    }
  }

  if (!player) return null;

  if (data.current_step_id) {
    const selector = `[data-player-step-id="${data.current_step_id}"]`;
    const existingNext = player.querySelector(selector);
    if (existingNext) return finish(existingNext);
    const nextArticle = parsed.querySelector(selector);
    if (!nextArticle) return null;
    player.append(nextArticle);
    initializeGpsWidgets(nextArticle);
    mountPageDials(nextArticle);
    mountCalculators();
    return finish(nextArticle);
  }

  const solvedMessage = parsed.querySelector('.message-joueur-statut');
  if (solvedMessage && !player.parentElement?.querySelector('.message-joueur-statut')) {
    player.insertAdjacentElement('beforebegin', solvedMessage);
  }
  // End of the free prologue: its words come with the last page, without waiting for a new visit.
  if (!document.querySelector('.riddle-demo-next')) {
    const ending = [...parsed.querySelectorAll('.riddle-demo-next, .riddle-demo-end')];
    ending.forEach(part => { part.hidden = true; });
    player.after(...ending);
  }
  const existingFinal = document.querySelector('.formulaire-reponse-auto, .formulaire-reponse-manuelle');
  if (existingFinal) {
    document.dispatchEvent(new CustomEvent('riddle-step-content-updated'));
    return finish(existingFinal);
  }
  const finalForm = parsed.querySelector('.formulaire-reponse-auto, .formulaire-reponse-manuelle');
  if (!finalForm) return finish(player);
  const payload = finalForm.closest('.reponse-launcher') || finalForm;
  player.insertAdjacentElement('afterend', payload);
  initializeGpsWidgets(payload);
  document.dispatchEvent(new CustomEvent('riddle-step-content-updated'));
  return finish(finalForm);
};

/* La page raccourcit quand les indices s’en vont : sans cette place gardée en bas, l’image glisserait. */
const holdScroll = top => {
  const missing = top + window.innerHeight - document.documentElement.scrollHeight;
  const player = document.querySelector('.riddle-steps-player');
  if (!player) return;
  if (missing > 0) player.style.paddingBottom = `${Math.ceil(missing)}px`;
  if (Math.abs(window.scrollY - top) > 1) window.scrollTo({ top, behavior: 'instant' });
};

/* Formulaire renversé : il arrive à l’endroit, puis bascule une fois sous les yeux du joueur. */
const FLIP_DELAY = 600;
const prepareFlip = target => {
  const flip = target?.querySelector?.('.riddle-flip');
  if (!flip || !window.IntersectionObserver
    || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return () => {};
  flip.classList.add('is-upright');
  return () => {
    const observer = new window.IntersectionObserver(entries => {
      if (!entries.some(entry => entry.isIntersecting)) return;
      observer.disconnect();
      window.setTimeout(() => flip.classList.remove('is-upright'), FLIP_DELAY);
    }, { threshold: 0.6 });
    observer.observe(flip);
  };
};

const focusUnlockedContent = target => {
  if (!target) return;
  if (!target.hasAttribute('tabindex')) target.setAttribute('tabindex', '-1');
  target.focus({ preventScroll: true });
};

document.addEventListener('DOMContentLoaded', async () => {
  initializeGpsWidgets(document);
  mountPageDials(document);
  mountCalculators();
  document.querySelectorAll('.riddle-step-click-form, .riddle-step-text-form').forEach((form) => {
    const feedback = form.querySelector('.riddle-step-click-form__feedback');
    const storageKey = window.buildRiddleHintStorageKey?.(form);
    if (feedback && storageKey) {
      window.restoreRiddleSessionHint?.(storageKey, feedback);
    }
  });
  const target = window.sessionStorage.getItem('riddleStepScrollTarget');
  if (!target) return;
  window.history.scrollRestoration = 'manual';
  window.sessionStorage.removeItem('riddleStepScrollTarget');
  await positionRiddleStepTarget(target);
});

document.addEventListener('click', event => {
  if (Date.now() < immersiveIgnoreUntil && event.target.closest('.riddle-widget-immersive-backdrop')) {
    event.preventDefault();
    event.stopPropagation();
    return;
  }

  const closeTrigger = event.target.closest('[data-riddle-close-widget]');
  if (closeTrigger) {
    event.preventDefault();
    const form = closeTrigger.closest('form.is-reply-widget');
    if (form) closeImmersiveWidget(form);
    return;
  }

  const openTrigger = event.target.closest('[data-riddle-open-widget]');
  if (!openTrigger) return;

  const form = findReplyWidgetForm(openTrigger.dataset.riddleReplyKey);
  if (!form) return;

  event.preventDefault();
  event.stopPropagation();
  openImmersiveWidget(form);
}, true);

document.addEventListener('keydown', event => {
  if (event.key !== 'Escape') return;
  const openForm = document.querySelector('form.is-reply-widget.is-immersive-open');
  if (openForm) {
    event.preventDefault();
    closeImmersiveWidget(openForm);
  }
});

document.addEventListener('submit', async event => {
  const form = event.target.closest('.riddle-step-click-form, .riddle-step-text-form');
  if (!form || typeof RiddleStepPlayer === 'undefined') return;
  event.preventDefault();
  // Guard against stacked listeners (tests) and double-submit.
  if (form.dataset.riddleSubmitLock === '1') return;
  form.dataset.riddleSubmitLock = '1';
  const button = form.querySelector('button[type="submit"]');
  const feedback = form.querySelector('.riddle-step-click-form__feedback');
  const hintStorageKey = window.buildRiddleHintStorageKey?.(form) || '';
  if (form.classList.contains('riddle-step-keys-form')) {
    const hiddenAnswer = form.querySelector('input[name="reponse"]');
    const keyValues = [...form.querySelectorAll('.riddle-keys__input')].map(input => input.value);
    if (hiddenAnswer) hiddenAnswer.value = JSON.stringify(keyValues);
  }
  const captured = typeof window.ctaCaptureAnswer === 'function'
    ? window.ctaCaptureAnswer(form)
    : { widget: 'text', text: (form.querySelector('[name="reponse"]') || {}).value || '' };
  const data = new FormData(form);
  data.append('action', form.dataset.widgetAction);
  form.setAttribute('aria-busy', 'true');
  feedback.setAttribute('role', 'status');
  feedback.querySelectorAll('.riddle-ephemeral-notice--wrong').forEach((node) => node.remove());
  button.disabled = true;
  const endChecking = window.RiddleRetryCountdown?.showChecking?.(button);
  let keepDisabled = false;
  try {
    let result;
    try {
      const response = await fetch(RiddleStepPlayer.ajaxUrl, { method: 'POST', body: data });
      result = await response.json();
    } catch (error) {
      throw new Error(RiddleStepPlayer.error);
    } finally {
      endChecking?.();
    }
    if (!result || typeof result !== 'object') throw new Error(RiddleStepPlayer.error);
    if (!result.success && result.data?.blocked) {
      window.RiddleRetryCountdown?.apply(form, result.data);
      keepDisabled = true;
    }
    if (!result.success) throw new Error(result.data?.message || RiddleStepPlayer.error);
    window.RiddleRetryCountdown?.apply(form, result.data.retry);
    if (result.data.resultat && result.data.resultat !== 'bon') {
      const isVariant = result.data.resultat === 'variante' && result.data.message;
      const message = isVariant ? result.data.message : RiddleStepPlayer.wrong;
      window.showRiddleEphemeralNotice?.(message, {
        tone: isVariant ? 'hint' : 'wrong',
        persistent: Boolean(isVariant),
        storageKey: isVariant ? hintStorageKey : '',
        duration: isVariant ? undefined : 3800,
        anchor: feedback
      });
      if (isVariant && typeof window.ctaOpenSuccessOverlay === 'function') {
        window.ctaOpenSuccessOverlay({ kind: 'variant', message });
      }
      // Zone « pas loin » : la carte, le zoom et le repère restent en place pour chercher autour.
      if (isVariant && form.classList.contains('riddle-step-gps-form')) return;
      const answerInput = form.querySelector('input[name="reponse"]');
      if (answerInput) answerInput.value = '';
      form.querySelectorAll('.riddle-keys__input').forEach(input => {
        input.value = '';
      });
      form.querySelector('.riddle-gps-reset')?.click();
      if (form.classList.contains('riddle-step-piano-form')) form.querySelector('.riddle-widget-reset')?.click();
      form.querySelector('.riddle-directions__sequence')?.replaceChildren();
      form.querySelector('.riddle-colors__sequence')?.replaceChildren();
      paintSlots(form);
      setWidgetSequenceLabel(form.querySelector('.riddle-slots'));
      form.querySelector('.riddle-numbers__sequence')?.replaceChildren();
      form.querySelector('.riddle-safe__sequence')?.replaceChildren();
      form.querySelector('.riddle-calc__key[data-key="C"]')?.click();
      form.querySelectorAll('[class$="__sequence"]').forEach(output => setWidgetSequenceLabel(output));
      const safeDial = form.querySelector('.riddle-safe');
      if (safeDial) {
        setSafeDialAngle(safeDial, 0);
        safeDial.querySelector('.riddle-safe__direction')?.replaceChildren('*');
        delete safeDial.dataset.direction;
        showSafeDialSequence(form, []);
      }
      return;
    }
    if (hintStorageKey) {
      window.clearRiddleSessionHint?.(hintStorageKey);
    }
    window.PlancheEffects?.putOut?.(result.data.hints_off);
    window.PlancheEffects?.addStepEffects?.(result.data.effects);
    if (result.data.won_color) {
      // Le formulaire réussi prend d’abord la couleur gagnée, que le suivant gardera.
      form.dataset.fond = result.data.won_color;
      form.classList.add('is-won');
      if (!window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
        await new Promise(resolve => window.setTimeout(resolve, 1100));
      }
    }
    const scrolled = window.scrollY;
    const unlocked = unlockRiddleStepContent(form, result.data);
    if (unlocked?.revealedIndex < 0) holdScroll(scrolled);
    const flipNext = prepareFlip(unlocked?.target);
    const reveal = () => {
      document.querySelectorAll('.riddle-demo-next, .riddle-demo-end').forEach(part => { part.hidden = false; });
      if (!unlocked?.target) {
        window.location.reload();
        return;
      }
      flipNext();
      const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
      const gallery = window.EnigmeGallery?.getGallery?.();
      const showRevealedPage = unlocked.revealedIndex >= 0 && gallery;
      if (showRevealedPage && typeof window.EnigmeGallery.selectSlide === 'function') {
        window.EnigmeGallery.selectSlide(gallery, unlocked.revealedIndex);
      }
      const revealedSlide = showRevealedPage
        ? gallery.querySelector(
            `.galerie-enigme__slide[data-gallery-index="${unlocked.revealedIndex}"]`
          )
        : null;
      // Sans nouvelle planche, l’image ne bouge pas : le formulaire a pris la place du précédent.
      const stays = !showRevealedPage && unlocked.target.offsetHeight < window.innerHeight;
      const scrollTarget = revealedSlide || (showRevealedPage ? gallery : unlocked.target);
      focusUnlockedContent(scrollTarget);
      scrollTarget.scrollIntoView({
        behavior: reducedMotion ? 'auto' : 'smooth',
        block: stays ? 'nearest' : 'start'
      });
    };
    const clickStep = form.classList.contains('riddle-step-click-form');
    const resolved = Boolean(result.data.riddle_resolved);
    const showOverlay = typeof window.ctaOpenSuccessOverlay === 'function'
      && (resolved || !clickStep);
    if (!showOverlay) {
      reveal();
      return;
    }
    if (typeof window.closeImmersiveReplyWidget === 'function') {
      window.closeImmersiveReplyWidget(form);
    }
    try {
      window.ctaOpenSuccessOverlay({
        kind: resolved ? 'riddle' : 'step',
        answer: clickStep ? { widget: 'click', text: '' } : captured,
        reveal: result.data.success_reveal || '',
        note: result.data.success_note || '',
        subtitle: result.data.success_text || '',
        bigSubtitle: Boolean(result.data.success_big),
        sign: result.data.success_sign || '',
        continueLabel: result.data.success_button || '',
        reviewOffer: Boolean(result.data.review_offer),
        onClose: reveal
      });
    } catch (overlayError) {
      reveal();
    }
  } catch (error) {
    const message = error instanceof Error && error.message
      ? error.message
      : RiddleStepPlayer.error;
    if (typeof window.showRiddleEphemeralNotice === 'function') {
      window.showRiddleEphemeralNotice(message, {
        tone: 'wrong',
        duration: 3800,
        anchor: feedback
      });
    } else {
      feedback.setAttribute('role', 'alert');
      feedback.textContent = message;
    }
  } finally {
    if (form.isConnected) {
      form.setAttribute('aria-busy', 'false');
      button.disabled = keepDisabled;
      delete form.dataset.riddleSubmitLock;
    }
  }
});

document.addEventListener('click', event => {
  const form = event.target.closest('.riddle-step-piano-form');
  if (!form) return;
  const input = form.querySelector('input[name="reponse"]');
  const output = form.querySelector('.riddle-piano__sequence');
  const playButton = form.querySelector('.riddle-piano__play');
  const submitButton = form.querySelector('button[type="submit"]');
  if (event.target.closest('.riddle-widget-reset')) {
    input.value = '';
    output.textContent = '';
    playButton.disabled = true;
    submitButton.disabled = true;
    setWidgetSequenceLabel(output);
    return;
  }
  if (event.target.closest('.riddle-piano__play')) {
    input.value.split(',').filter(Boolean).forEach((note, index) => {
      const key = form.querySelector(`.riddle-piano__key[data-note="${note}"]`);
      playPianoNote(note, index * 0.45, key);
    });
    return;
  }
  const key = event.target.closest('.riddle-piano__key');
  if (!key) return;
  const sequence = input.value ? input.value.split(',') : [];
  sequence.push(key.dataset.note);
  input.value = sequence.join(',');
  output.textContent = sequence.join(' ');
  playButton.disabled = false;
  submitButton.disabled = false;
  setWidgetSequenceLabel(output, sequence);
  playPianoNote(key.dataset.note, 0, key);
});

document.addEventListener('click', event => {
  const form = event.target.closest('.riddle-step-directions-form');
  if (!form) return;
  const input = form.querySelector('input[name="reponse"]');
  const output = form.querySelector('.riddle-directions__sequence');
  if (event.target.closest('.riddle-directions-reset')) {
    input.value = '';
    output.textContent = '';
    setWidgetSequenceLabel(output);
    return;
  }
  const button = event.target.closest('.riddle-direction');
  if (!button) return;
  const sequence = input.value ? input.value.split(',') : [];
  sequence.push(button.dataset.direction);
  input.value = sequence.join(',');
  const symbols = { NW: '↖', N: '↑', NE: '↗', W: '←', E: '→', SW: '↙', S: '↓', SE: '↘' };
  output.textContent = sequence.map(direction => symbols[direction]).join(' ');
  setWidgetSequenceLabel(output, sequence.map(direction => button.closest('form')
    .querySelector(`[data-direction="${direction}"]`)?.dataset.label || direction));
});

document.addEventListener('click', event => {
  const form = event.target.closest('.riddle-step-colors-form');
  if (!form) return;
  const input = form.querySelector('input[name="reponse"]');
  const slots = form.querySelector('.riddle-slots');
  const output = slots || form.querySelector('.riddle-colors__sequence');
  if (event.target.closest('.riddle-colors-reset')) {
    input.value = '';
    if (slots) paintSlots(form);
    else output.replaceChildren();
    setWidgetSequenceLabel(output);
    return;
  }
  const button = event.target.closest('.riddle-color');
  if (!button) return;
  const sequence = input.value ? input.value.split(',') : [];
  if (slots && sequence.length >= slots.querySelectorAll('.riddle-slot').length) return;
  sequence.push(button.dataset.color);
  input.value = sequence.join(',');
  if (slots) {
    paintSlots(form);
  } else {
    const dot = document.createElement('span');
    dot.className = `riddle-color-dot riddle-color--${button.dataset.color}`;
    dot.setAttribute('aria-hidden', 'true');
    output.append(dot);
  }
  setWidgetSequenceLabel(output, sequence.map(color => form
    .querySelector(`[data-color="${color}"]`)?.dataset.label || color));
});

document.addEventListener('click', event => {
  const form = event.target.closest('.riddle-step-numbers-form');
  if (!form) return;
  const input = form.querySelector('input[name="reponse"]');
  const output = form.querySelector('.riddle-numbers__sequence');
  if (event.target.closest('.riddle-widget-reset')) {
    input.value = '';
    output.textContent = '';
    setWidgetSequenceLabel(output);
    return;
  }
  const button = event.target.closest('.riddle-number');
  if (!button) return;
  input.value += button.dataset.number;
  const digit = document.createElement('span');
  digit.textContent = button.dataset.number;
  output.append(digit);
  setWidgetSequenceLabel(output, input.value.split(''));
});

/* Calculette : l’écran est la réponse. Ses chiffres à sept segments se lisent aussi la tête en bas. */
const SEGMENTS = {
  0: 'abcdef', 1: 'bc', 2: 'abged', 3: 'abgcd', 4: 'fgbc', 5: 'afgcd', 6: 'afgedc', 7: 'abc', 8: 'abcdefg', 9: 'abcdfg', '-': 'g'
};
const SEGMENT_PATHS = {
  a: 'M6 2h20l-5 6H11z', b: 'M29 4v24l-3 3-4-4V11z', c: 'M29 60V36l-3-3-4 4v16z', d: 'M6 62h20l-5-6H11z',
  e: 'M3 60V36l3-3 4 4v16z', f: 'M3 4v24l3 3 4-4V11z', g: 'M8 32l4-4h8l4 4-4 4h-8z'
};
window.riddleSevenSegments = (value, places = 10) => {
  let x = 0;
  const shapes = [...String(value).padStart(places)].map(sign => {
    if (sign === '.') return `<circle cx="${x - 2}" cy="61" r="4"/>`;
    const lit = SEGMENTS[sign] || '';
    const shape = `<g transform="translate(${x + 4})">${Object.entries(SEGMENT_PATHS)
      .map(([name, path]) => `<path d="${path}"${lit.includes(name) ? '' : ' class="is-off"'}/>`).join('')}</g>`;
    x += 40;
    return shape;
  }).join('');
  return `<svg viewBox="0 0 ${Math.max(x, 1)} 64" role="img" aria-label="${String(value).trim()}">${shapes}</svg>`;
};

const calculators = new WeakMap();
const calculatorOf = calc => {
  if (!calculators.has(calc)) calculators.set(calc, { shown: '0', memory: null, operator: null, fresh: true });
  return calculators.get(calc);
};
const showCalculator = calc => {
  const { shown } = calculatorOf(calc);
  calc.querySelector('.riddle-calc__screen').innerHTML = window.riddleSevenSegments(shown);
  const input = calc.closest('form')?.querySelector('input[name="reponse"]');
  if (input) input.value = shown === '0' ? '' : shown;
};
const pressCalculator = (state, key) => {
  const compute = () => {
    if (state.operator === null) return;
    const [left, right] = [state.memory, Number(state.shown)];
    const result = { '+': left + right, '−': left - right, '×': left * right, '÷': left / right }[state.operator];
    const text = Number.isFinite(result) ? String(Number(result.toPrecision(9))) : '0';
    state.shown = text.includes('e') || text.replace(/[.-]/g, '').length > 10 ? '0' : text;
    state.operator = null;
  };
  if (/^\d$/.test(key)) {
    if (state.fresh || state.shown === '0') state.shown = key;
    else if (state.shown.length < 10) state.shown += key;
    state.fresh = false;
  } else if (key === '.') {
    if (state.fresh) state.shown = '0';
    if (!state.shown.includes('.')) state.shown += '.';
    state.fresh = false;
  } else if (key === 'C') {
    Object.assign(state, { shown: '0', memory: null, operator: null, fresh: true });
  } else if (key === '⌫') {
    state.shown = state.shown.length > 1 ? state.shown.slice(0, -1) : '0';
  } else if (key === '=') {
    compute();
    state.fresh = true;
  } else {
    if (!state.fresh) compute();
    Object.assign(state, { memory: Number(state.shown), operator: key, fresh: true });
  }
};
document.addEventListener('click', event => {
  const key = event.target.closest('.riddle-calc__key');
  if (!key) return;
  const calc = key.closest('.riddle-calc');
  pressCalculator(calculatorOf(calc), key.dataset.key);
  showCalculator(calc);
});
const mountCalculators = () => document.querySelectorAll('.riddle-calc').forEach(calc => {
  if (!calc.querySelector('.riddle-calc__screen svg')) showCalculator(calc);
});

/* La molette dessinée dans la planche et celle du formulaire n’en font qu’une : tout l’état est dans le formulaire. */
const pageDialOf = node => {
  const key = node?.closest('form')?.dataset.riddleReplyKey;
  const pageDial = document.querySelector('.planche-dial');
  return pageDial && pageDial.dataset.replyKey === key ? pageDial : null;
};
const formDialOf = surface => (surface.classList.contains('planche-dial')
  ? [...document.querySelectorAll('form[data-molette]')]
    .find(form => form.dataset.riddleReplyKey === surface.dataset.replyKey)?.querySelector('.riddle-safe')
  : surface);
// Assez grande, la molette de la planche porte toutes les commandes ; sinon c’est celle du formulaire, et l’image suit.
const PAGE_DIAL_MIN = 200;

const mountPageDials = root => {
  root.querySelectorAll('form[data-molette]').forEach(form => {
    const dial = form.querySelector('.riddle-safe');
    if (!dial) return;
    let data;
    try {
      data = JSON.parse(form.dataset.molette);
    } catch (error) {
      return;
    }
    const layers = () => [['turn', data.turn], ['fixed', data.fixed]].map(([name, url]) => {
      const layer = document.createElement('span');
      layer.className = `molette-layer molette-layer--${name}`;
      layer.style.backgroundImage = `url("${url}")`;
      layer.setAttribute('aria-hidden', 'true');
      return layer;
    });
    dial.classList.add('riddle-safe--page');
    dial.prepend(...layers());

    document.querySelector('.planche-dial')?.remove();
    const slide = document.querySelectorAll('[data-enigme-gallery] .galerie-enigme__slide')[data.page];
    const strip = slide?.querySelector('[data-strip-height]');
    const height = Number(strip?.dataset.stripHeight || 0);
    if (!height) return;
    const pageDial = document.createElement('div');
    pageDial.className = 'planche-dial';
    pageDial.dataset.replyKey = form.dataset.riddleReplyKey;
    pageDial.setAttribute('aria-hidden', 'true');
    pageDial.style.left = `${((data.x - data.radius) / 1380) * 100}%`;
    pageDial.style.top = `${((data.y - data.radius) / height) * 100}%`;
    pageDial.style.width = `${((data.radius * 2) / 1380) * 100}%`;
    const sequence = document.createElement('span');
    sequence.className = 'planche-dial__sequence';
    pageDial.append(...layers(), sequence);

    const home = form.parentElement;
    form.style.setProperty('--dial-x', `${(data.x / 1380) * 100}%`);
    form.style.setProperty('--dial-y', `${((data.y + data.radius * 1.72) / height) * 100}%`);
    form.style.setProperty('--dial-width', `${((data.radius * 3.2) / 1380) * 100}%`);
    const placeForm = () => {
      if (!pageDial.isConnected) {
        window.removeEventListener('resize', placeForm);
        return;
      }
      if (form.classList.contains('is-immersive-open') || !pageDial.offsetWidth) return;
      const onPage = pageDial.offsetWidth >= PAGE_DIAL_MIN;
      pageDial.classList.toggle('is-mirror', !onPage);
      form.classList.toggle('is-on-page', onPage);
      const parent = onPage ? slide : home;
      if (form.parentElement !== parent) parent.append(form);
    };
    // La visionneuse agrandit la planche au clic : elle ne doit rien voir de ces gestes.
    pageDial.addEventListener('pointerdown', event => {
      event.stopPropagation();
      if (event.button === 0) startSafeDialPointer(event, pageDial);
    });
    pageDial.addEventListener('pointermove', event => {
      event.stopPropagation();
      moveSafeDialPointer(event, pageDial);
    });
    ['pointerup', 'pointercancel'].forEach(type => pageDial.addEventListener(type, event => {
      event.stopPropagation();
      finishSafeDialPointer(event, pageDial, type === 'pointerup');
    }));
    pageDial.addEventListener('click', event => {
      event.preventDefault();
      event.stopPropagation();
    });
    slide.classList.add('has-planche-dial');
    slide.append(pageDial);
    placeForm();
    // Pas de molette suspendue dans le vide pendant que la planche se charge.
    const showOnImage = () => {
      const box = pageDial.getBoundingClientRect();
      const middle = box.top + box.height / 2;
      const ready = [...slide.querySelectorAll('img:not(.planche-effect)')].some(image => {
        const bounds = image.getBoundingClientRect();
        return image.naturalHeight > 0 && bounds.top <= middle && bounds.bottom >= middle;
      });
      pageDial.classList.toggle('is-ready', ready);
    };
    slide.addEventListener('load', showOnImage, true);
    showOnImage();
    window.addEventListener('resize', placeForm);
  });
};

const safeDialAngle = (dial, event) => {
  const bounds = dial.getBoundingClientRect();
  const x = event.clientX - (bounds.left + bounds.width / 2);
  const y = event.clientY - (bounds.top + bounds.height / 2);
  return (Math.atan2(y, x) * 180 / Math.PI + 90 + 360) % 360;
};

const setSafeDialAngle = (dial, angle) => {
  const displayAngle = Math.round(angle * 10) / 10;
  const markerValue = Math.round(-displayAngle / 3.6);
  const normalized = ((markerValue % 100) + 100) % 100;
  dial.dataset.value = normalized;
  dial.dataset.angle = displayAngle;
  dial.style.setProperty('--safe-angle', `${displayAngle}deg`);
  dial.setAttribute('aria-valuenow', normalized);
  dial.setAttribute('aria-valuetext', `${RiddleStepPlayer.safeValueLabel}: ${normalized}`);
  dial.querySelector('.riddle-safe__value').textContent = normalized;
  pageDialOf(dial)?.style.setProperty('--safe-angle', `${displayAngle}deg`);
};

const setSafeDialDirection = (dial, direction = '') => {
  const directionOutput = dial.querySelector('.riddle-safe__direction');
  const symbol = direction === 'H' ? '↷' : direction === 'A' ? '↶' : '*';
  if (directionOutput) directionOutput.textContent = symbol;
  if (direction) {
    dial.dataset.direction = direction;
  } else {
    delete dial.dataset.direction;
  }
};

const showSafeDialSequence = (form, sequence) => {
  const input = form.querySelector('input[name="reponse"]');
  const output = form.querySelector('.riddle-safe__sequence');
  const undo = form.querySelector('.riddle-safe-undo');
  if (undo) undo.disabled = sequence.length === 0;
  input.value = sequence.join(',');
  output.textContent = sequence.map(item => `${item.startsWith('H') ? '↻' : '↺'}\u00a0${item.slice(1)}`).join('   ');
  setWidgetSequenceLabel(output, sequence.map(item => {
    const direction = item.startsWith('H')
      ? RiddleStepPlayer.clockwiseLabel
      : RiddleStepPlayer.counterclockwiseLabel;
    return `${direction} ${item.slice(1)}`;
  }));
  const copy = pageDialOf(form)?.querySelector('.planche-dial__sequence');
  copy?.replaceChildren(...sequence.map(item => {
    const movement = document.createElement('span');
    movement.textContent = `${item.startsWith('H') ? '↻' : '↺'} ${item.slice(1)}`;
    return movement;
  }));
};

const commitSafeDialMovement = (form, direction, value) => {
  if (!direction) return;
  const answer = form.querySelector('input[name="reponse"]').value;
  showSafeDialSequence(form, [...(answer ? answer.split(',') : []), `${direction}${value}`]);
};

// La molette revient où elle était avant le mouvement effacé.
document.addEventListener('click', event => {
  const form = event.target.closest('.riddle-safe-undo')?.closest('form');
  if (!form) return;
  const sequence = form.querySelector('input[name="reponse"]').value.split(',').filter(Boolean).slice(0, -1);
  const last = sequence[sequence.length - 1] || '';
  const dial = form.querySelector('.riddle-safe');
  showSafeDialSequence(form, sequence);
  setSafeDialAngle(dial, -Number(last.slice(1) || 0) * 3.6);
  setSafeDialDirection(dial, last.charAt(0));
});

const startSafeDialPointer = (event, surface) => {
  const dial = formDialOf(surface);
  if (!dial) return;
  event.preventDefault();
  surface.setPointerCapture(event.pointerId);
  dial.dataset.pointerId = event.pointerId;
  dial.dataset.previousAngle = safeDialAngle(surface, event);
  dial.dataset.rotation = '0';
  dial.dataset.startAngle = dial.dataset.angle || String(-Number(dial.dataset.value || 0) * 3.6);
  dial.dataset.startDirection = dial.dataset.direction || '';
};

const moveSafeDialPointer = (event, surface) => {
  const dial = formDialOf(surface);
  if (!dial || Number(dial.dataset.pointerId) !== event.pointerId) return;
  const angle = safeDialAngle(surface, event);
  const previous = Number(dial.dataset.previousAngle);
  let delta = angle - previous;
  if (delta > 180) delta -= 360;
  if (delta < -180) delta += 360;
  const rotation = Number(dial.dataset.rotation) + delta;
  dial.dataset.previousAngle = angle;
  dial.dataset.rotation = rotation;
  if (rotation !== 0) setSafeDialDirection(dial, rotation > 0 ? 'H' : 'A');
  const steps = Math.round(rotation / 3.6);
  setSafeDialAngle(dial, Number(dial.dataset.startAngle) + steps * 3.6);
};

const finishSafeDialPointer = (event, surface, shouldCommit) => {
  const dial = formDialOf(surface);
  if (!dial || Number(dial.dataset.pointerId) !== event.pointerId) return;
  const rotation = Number(dial.dataset.rotation);
  const startAngle = Number(dial.dataset.startAngle || 0);
  const startDirection = dial.dataset.startDirection || '';
  delete dial.dataset.pointerId;
  delete dial.dataset.previousAngle;
  delete dial.dataset.rotation;
  delete dial.dataset.startAngle;
  delete dial.dataset.startDirection;
  if (!shouldCommit) {
    setSafeDialAngle(dial, startAngle);
    setSafeDialDirection(dial, startDirection);
    return;
  }
  if (Math.abs(rotation) < 1.8) return;
  commitSafeDialMovement(
    dial.closest('.riddle-step-safe_dial-form'),
    rotation > 0 ? 'H' : 'A',
    Number(dial.dataset.value || 0)
  );
};

const onFormDial = callback => event => {
  const dial = event.target.closest?.('.riddle-safe');
  if (dial) callback(event, dial);
};
document.addEventListener('pointerdown', onFormDial(startSafeDialPointer));
document.addEventListener('pointermove', onFormDial(moveSafeDialPointer));
document.addEventListener('pointerup', onFormDial((event, dial) => finishSafeDialPointer(event, dial, true)));
document.addEventListener('pointercancel', onFormDial((event, dial) => finishSafeDialPointer(event, dial, false)));

document.addEventListener('keydown', event => {
  const dial = event.target.closest('.riddle-safe');
  if (!dial || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
  event.preventDefault();
  const direction = event.key === 'ArrowRight' ? 'H' : 'A';
  const increment = direction === 'H' ? 1 : -1;
  setSafeDialDirection(dial, direction);
  const currentAngle = Number(dial.dataset.angle ?? -Number(dial.dataset.value || 0) * 3.6);
  setSafeDialAngle(dial, currentAngle + increment * 3.6);
  dial.dataset.keyboardDirection = direction;
});

document.addEventListener('keyup', event => {
  const dial = event.target.closest('.riddle-safe');
  if (!dial || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
  commitSafeDialMovement(
    dial.closest('.riddle-step-safe_dial-form'),
    dial.dataset.keyboardDirection,
    Number(dial.dataset.value || 0)
  );
  delete dial.dataset.keyboardDirection;
});

document.addEventListener('click', event => {
  const form = event.target.closest('.riddle-step-safe_dial-form');
  if (!form || !event.target.closest('.riddle-widget-reset')) return;
  showSafeDialSequence(form, []);
  const dial = form.querySelector('.riddle-safe');
  setSafeDialAngle(dial, 0);
  setSafeDialDirection(dial);
});
