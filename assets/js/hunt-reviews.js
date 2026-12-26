(function () {
  var dialog = document.getElementById('hunt-review-dialog');
  var form = document.getElementById('hunt-review-form');
  var text = document.getElementById('hunt-review-text');
  var count = document.getElementById('hunt-review-count');
  var status = document.getElementById('hunt-review-status');
  var send = document.getElementById('hunt-review-send');
  var previous = null;
  var openedNote = '';
  var openedText = '';
  var MIN = 50;
  var MAX = 1000;

  function usefulLength(value) {
    return value.trim().replace(/\s+/g, ' ').replace(/(.)\1{3,}/g, '$1$1$1').length;
  }

  function refreshCount() {
    if (!text || !count || !send) {
      return;
    }
    var useful = usefulLength(text.value);
    var noted = form && form.querySelector('input[name="note"]:checked');
    count.classList.toggle('is-over', useful > MAX);
    if (useful < MIN) {
      count.textContent = 'Encore ' + (MIN - useful) + ' caractères';
    } else if (useful > MAX) {
      count.textContent = (useful - MAX) + ' caractères en trop';
    } else {
      count.textContent = useful + ' / ' + MAX;
    }
    send.disabled = useful < MIN || useful > MAX || !noted;
  }

  function currentNote() {
    var noted = form && form.querySelector('input[name="note"]:checked');
    return noted ? noted.value : '';
  }

  function snapshot() {
    openedNote = currentNote();
    openedText = text ? text.value : '';
  }

  function isDirty() {
    return currentNote() !== openedNote || (text ? text.value : '') !== openedText;
  }

  function openDialog() {
    if (!dialog) {
      return;
    }
    previous = document.activeElement;
    dialog.hidden = false;
    snapshot();
    refreshCount();
    var first = dialog.querySelector('input, textarea, button');
    if (first) {
      first.focus();
    }
  }

  function closeDialog() {
    if (!dialog) {
      return;
    }
    dialog.hidden = true;
    if (previous && previous.focus) {
      previous.focus();
    }
    document.dispatchEvent(new CustomEvent('cta:hunt-review-closed'));
  }

  function requestClose() {
    if (isDirty() && !window.confirm('Fermer sans envoyer cet avis ?')) {
      return;
    }
    closeDialog();
  }

  function markReviewPending(label) {
    var textLabel = label || 'Modifier mon avis';
    document.querySelectorAll('[data-hunt-review-open]').forEach(function (opener) {
      var span = opener.querySelector('.app-nav__label');
      if (span) {
        span.textContent = textLabel;
      } else if (!opener.hidden) {
        opener.textContent = textLabel;
      }
      var icon = opener.querySelector('.app-nav__icon');
      var template = document.getElementById('hunt-review-revision-icon');
      if (icon && template) {
        icon.className = 'app-nav__icon app-nav__icon--review-edit';
        icon.innerHTML = template.innerHTML;
      }
    });
    var successReview = document.querySelector('.cta-success-overlay__review');
    if (successReview) {
      successReview.textContent = textLabel;
    }
    var sent = document.getElementById('hunt-review-sent');
    var link = document.querySelector('.app-nav__link[data-hunt-review-open]');
    if (sent) {
      if (link) {
        link.insertAdjacentElement('afterend', sent);
      }
      sent.hidden = false;
      sent.textContent = 'Merci ! Votre avis sera relu avant d’être publié.';
    }
  }

  document.addEventListener('click', function (event) {
    var opener = event.target.closest('[data-hunt-review-open]');
    if (!opener) {
      return;
    }
    if (!dialog) {
      return;
    }
    event.preventDefault();
    openDialog();
  });

  document.querySelectorAll('[data-hunt-review-close]').forEach(function (button) {
    button.addEventListener('click', requestClose);
  });

  document.addEventListener('keydown', function (event) {
    if (!dialog || dialog.hidden) {
      return;
    }
    if (event.key === 'Escape') {
      requestClose();
      return;
    }
    if (event.key !== 'Tab') {
      return;
    }
    var focusable = Array.prototype.filter.call(
      dialog.querySelectorAll('button, textarea, input'),
      function (node) {
        return !node.disabled;
      }
    );
    if (!focusable.length) {
      return;
    }
    var first = focusable[0];
    var last = focusable[focusable.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  });

  if (form && text) {
    form.addEventListener('input', refreshCount);
    form.addEventListener('change', refreshCount);
    refreshCount();
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      if (!window.ctaHuntReviews) {
        return;
      }
      var noted = form.querySelector('input[name="note"]:checked');
      var body = new FormData();
      body.append('action', 'cat_hunt_review_save');
      body.append('nonce', window.ctaHuntReviews.nonce);
      body.append('chasse_id', form.getAttribute('data-hunt-id') || '');
      body.append('note', noted ? noted.value : '');
      body.append('texte', text.value);
      fetch(window.ctaHuntReviews.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
        .then(function (response) { return response.json(); })
        .then(function (payload) {
          if (!payload || !payload.success) {
            status.textContent = 'L’avis n’a pas pu être envoyé.';
            return;
          }
          snapshot();
          markReviewPending(payload.data && payload.data.label ? payload.data.label : '');
          closeDialog();
        })
        .catch(function () {
          status.textContent = 'L’avis n’a pas pu être envoyé.';
        });
    });
  }

  document.querySelectorAll('[data-hunt-review-withdraw]').forEach(function (button) {
    button.addEventListener('click', function () {
      if (!window.confirm('Retirer votre avis ? Ce retrait est définitif.')) {
        return;
      }
      var body = new FormData();
      body.append('action', 'cat_hunt_review_withdraw');
      body.append('nonce', window.ctaHuntReviews.nonce);
      body.append('chasse_id', button.getAttribute('data-hunt-id') || '');
      fetch(window.ctaHuntReviews.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
        .then(function (response) { return response.json(); })
        .then(function (payload) {
          if (payload && payload.success) {
            window.location.reload();
          }
        });
    });
  });

  function reviewStatus(message, source) {
    var item = source && source.closest
      ? source.closest('.hunt-review-moderation__item')
      : null;
    var node = item ? item.querySelector('[data-hunt-review-status]') : null;
    if (!node && item) {
      node = document.createElement('p');
      node.className = 'hunt-review-moderation__status';
      node.setAttribute('data-hunt-review-status', '');
      node.setAttribute('role', 'status');
      item.appendChild(node);
    }
    if (node) {
      node.textContent = message;
    }
  }

  function setBusy(button, busy) {
    if (button) {
      button.disabled = !!busy;
    }
  }

  function openRefusal(button) {
    var formEl = button.closest('[data-hunt-review-moderate]');
    if (!formEl) {
      return;
    }
    var reason = formEl.querySelector('[data-hunt-review-reason]');
    var confirm = formEl.querySelector('[data-hunt-review-refuse-confirm]');
    var cancel = formEl.querySelector('[data-hunt-review-refuse-cancel]');
    if (reason) {
      reason.hidden = false;
    }
    if (confirm) {
      confirm.hidden = false;
    }
    if (cancel) {
      cancel.hidden = false;
    }
    button.hidden = true;
  }

  function cancelRefusal(button) {
    var formEl = button.closest('[data-hunt-review-moderate]');
    if (!formEl) {
      return;
    }
    var reason = formEl.querySelector('[data-hunt-review-reason]');
    var confirm = formEl.querySelector('[data-hunt-review-refuse-confirm]');
    var refuse = formEl.querySelector('[data-hunt-review-refuse]');
    var motif = formEl.querySelector('[name="motif"]');
    if (reason) {
      reason.hidden = true;
    }
    if (confirm) {
      confirm.hidden = true;
    }
    button.hidden = true;
    if (refuse) {
      refuse.hidden = false;
    }
    if (motif) {
      motif.value = '';
    }
  }

  function openRemoval(button) {
    var item = button.closest('.hunt-review-moderation__item');
    var formEl = item && item.querySelector('[data-hunt-review-remove]');
    if (formEl) {
      formEl.hidden = false;
    }
    button.hidden = true;
  }

  function cancelRemoval(button) {
    var item = button.closest('.hunt-review-moderation__item');
    var formEl = item && item.querySelector('[data-hunt-review-remove]');
    var open = item && item.querySelector('[data-hunt-review-remove-open]');
    var motif = formEl && formEl.querySelector('[name="motif"]');
    if (formEl) {
      formEl.hidden = true;
    }
    if (open) {
      open.hidden = false;
    }
    if (motif) {
      motif.value = '';
    }
  }

  function submitModeration(formEl, event) {
    event.preventDefault();
    var submitter = event.submitter;
    var decision = submitter ? submitter.value : '';
    if (decision === 'refuse') {
      var motif = formEl.querySelector('[name="motif"]');
      if (!motif || !motif.value) {
        reviewStatus('Choisissez un motif de refus.', formEl);
        return;
      }
    }
    var body = new FormData(formEl);
    body.append('action', 'cat_hunt_review_moderate');
    body.append('nonce', window.ctaHuntReviews.nonce);
    body.append('decision', decision);
    setBusy(submitter, true);
    fetch(window.ctaHuntReviews.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
      .then(function (response) { return response.json(); })
      .then(function (payload) {
        if (!payload || !payload.success) {
          var message = payload && payload.data && payload.data.message
            ? payload.data.message
            : 'La décision n’a pas pu être enregistrée.';
          reviewStatus(message, formEl);
          setBusy(submitter, false);
          return;
        }
        refreshModeration(
          decision === 'refuse' ? 'Avis refusé.' : 'Avis publié.',
          formEl
        );
      })
      .catch(function () {
        reviewStatus('La décision n’a pas pu être enregistrée. Vérifiez la connexion.', formEl);
        setBusy(submitter, false);
      });
  }

  function submitRemoval(formEl, event) {
    event.preventDefault();
    var motif = formEl.querySelector('[name="motif"]');
    var submitter = event.submitter || formEl.querySelector('button[type="submit"]');
    if (!motif || !motif.value) {
      reviewStatus('Choisissez un motif de retrait.', formEl);
      return;
    }
    if (!window.confirm('Retirer cet avis ? Le joueur sera prévenu et l’avis ne pourra plus être republié.')) {
      return;
    }
    var body = new FormData(formEl);
    body.append('action', 'cat_hunt_review_remove');
    body.append('nonce', window.ctaHuntReviews.nonce);
    setBusy(submitter, true);
    fetch(window.ctaHuntReviews.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
      .then(function (response) { return response.json(); })
      .then(function (payload) {
        if (payload && payload.success) {
          refreshModeration('Avis retiré.', formEl);
          return;
        }
        reviewStatus('Le retrait n’a pas pu être enregistré.', formEl);
        setBusy(submitter, false);
      })
      .catch(function () {
        reviewStatus('Le retrait n’a pas pu être enregistré. Vérifiez la connexion.', formEl);
        setBusy(submitter, false);
      });
  }

  function toggleFeature(button) {
    var body = new FormData();
    body.append('action', 'cat_hunt_review_feature');
    body.append('nonce', window.ctaHuntReviews.nonce);
    body.append('avis_id', button.getAttribute('data-review-id') || '');
    body.append('accueil', button.getAttribute('data-accueil') || '');
    setBusy(button, true);
    fetch(window.ctaHuntReviews.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
      .then(function (response) { return response.json(); })
      .then(function (payload) {
        if (payload && payload.success) {
          var featured = button.getAttribute('data-accueil') === '1';
          refreshModeration(
            featured ? 'Avis mis sur l’accueil.' : 'Avis retiré de l’accueil.',
            button
          );
          return;
        }
        var message = payload && payload.data && payload.data.message
          ? payload.data.message
          : 'Ce choix n’a pas pu être enregistré.';
        reviewStatus(message, button);
        setBusy(button, false);
      })
      .catch(function () {
        reviewStatus('Ce choix n’a pas pu être enregistré. Vérifiez la connexion.', button);
        setBusy(button, false);
      });
  }

  var moderationRoot = document.querySelector('.edition-animation') || document;
  if (window.ctaHuntReviewModerationRoot && window.ctaHuntReviewModerationClick) {
    window.ctaHuntReviewModerationRoot.removeEventListener('click', window.ctaHuntReviewModerationClick);
    window.ctaHuntReviewModerationRoot.removeEventListener('submit', window.ctaHuntReviewModerationSubmit);
  }
  window.ctaHuntReviewModerationRoot = moderationRoot;
  window.ctaHuntReviewModerationClick = function (event) {
    var target = event.target;
    if (!target || !target.closest) {
      return;
    }
    var refuse = target.closest('[data-hunt-review-refuse]');
    if (refuse) {
      openRefusal(refuse);
      return;
    }
    var refuseCancel = target.closest('[data-hunt-review-refuse-cancel]');
    if (refuseCancel) {
      cancelRefusal(refuseCancel);
      return;
    }
    var removeOpen = target.closest('[data-hunt-review-remove-open]');
    if (removeOpen) {
      openRemoval(removeOpen);
      return;
    }
    var removeCancel = target.closest('[data-hunt-review-remove-cancel]');
    if (removeCancel) {
      cancelRemoval(removeCancel);
      return;
    }
    var feature = target.closest('[data-hunt-review-feature]');
    if (feature) {
      toggleFeature(feature);
    }
  };
  window.ctaHuntReviewModerationSubmit = function (event) {
    var formEl = event.target;
    if (!formEl || !formEl.matches) {
      return;
    }
    if (formEl.matches('[data-hunt-review-moderate]')) {
      submitModeration(formEl, event);
      return;
    }
    if (formEl.matches('[data-hunt-review-remove]')) {
      submitRemoval(formEl, event);
    }
  };
  moderationRoot.addEventListener('click', window.ctaHuntReviewModerationClick);
  moderationRoot.addEventListener('submit', window.ctaHuntReviewModerationSubmit);

  var publishedHtml = '';
  var publishedRequest = 0;

  function publishedList() {
    return document.querySelector('[data-hunt-review-published-list]');
  }

  function moderationHuntId() {
    var slot = document.querySelector('[data-hunt-review-treated-slot], [data-hunt-review-published-list]');
    return slot ? slot.getAttribute('data-hunt-id') || '' : '';
  }

  function showModerationNotice(message) {
    document.querySelectorAll('[data-hunt-review-notice]').forEach(function (node) {
      node.textContent = message;
    });
  }

  function updateAnimationTabCount(count) {
    var tab = document.querySelector('.edition-tab[data-target="chasse-tab-animation"]');
    if (!tab) {
      return;
    }
    var badge = tab.querySelector('.hunt-review-tab-count');
    if (count > 0) {
      if (!badge) {
        badge = document.createElement('span');
        badge.className = 'hunt-review-tab-count';
        tab.appendChild(document.createTextNode(' '));
        tab.appendChild(badge);
      }
      badge.textContent = String(count);
      return;
    }
    if (badge) {
      var previous = badge.previousSibling;
      badge.remove();
      if (previous && previous.nodeType === 3 && previous.textContent === ' ') {
        previous.remove();
      }
    }
  }

  function refreshModeration(message, source) {
    var list = publishedList();
    var page = list ? list.getAttribute('data-page') || '1' : '1';
    var huntId = moderationHuntId();
    if (!window.ctaHuntReviews || !huntId) {
      reviewStatus('La liste des avis n’a pas pu être mise à jour.', source);
      return;
    }
    var body = new FormData();
    body.append('action', 'cat_hunt_review_moderation_state');
    body.append('nonce', window.ctaHuntReviews.nonce);
    body.append('chasse_id', huntId);
    body.append('page', String(page));
    fetch(window.ctaHuntReviews.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
      .then(function (response) { return response.json(); })
      .then(function (payload) {
        if (!payload || !payload.success || !payload.data) {
          reviewStatus('La liste des avis n’a pas pu être mise à jour.', source);
          return;
        }
        var pending = document.querySelector('[data-hunt-review-pending-slot]');
        if (pending && typeof payload.data.pendingHtml === 'string') {
          var pendingNotice = pending.querySelector('[data-hunt-review-notice]');
          pending.innerHTML = payload.data.pendingHtml;
          if (pendingNotice) {
            pending.insertBefore(pendingNotice, pending.firstChild);
          } else {
            pendingNotice = document.createElement('p');
            pendingNotice.className = 'hunt-review-moderation__notice';
            pendingNotice.setAttribute('data-hunt-review-notice', '');
            pendingNotice.setAttribute('role', 'status');
            pending.insertBefore(pendingNotice, pending.firstChild);
          }
        }
        if (list && typeof payload.data.publishedHtml === 'string') {
          list.innerHTML = payload.data.publishedHtml;
          list.setAttribute('data-page', String(payload.data.page));
          list.setAttribute('data-pages', String(payload.data.pages));
          rememberPublishedHtml();
          rememberPublishedPage(payload.data.page);
        }
        var closed = document.querySelector('[data-hunt-review-closed]');
        if (closed && typeof payload.data.closedHtml === 'string') {
          closed.innerHTML = payload.data.closedHtml;
        }
        var home = document.querySelector('.hunt-review-moderation__home-count');
        if (home && typeof payload.data.homeStatus === 'string') {
          home.textContent = payload.data.homeStatus;
        }
        updateAnimationTabCount(parseInt(payload.data.pendingCount, 10) || 0);
        showModerationNotice(message);
      })
      .catch(function () {
        reviewStatus('La liste des avis n’a pas pu être mise à jour. Vérifiez la connexion.', source);
      });
  }

  function rememberPublishedHtml() {
    var list = publishedList();
    if (list) {
      publishedHtml = list.innerHTML;
    }
  }

  function isPinned(node) {
    if (!node) {
      return false;
    }
    var position = window.getComputedStyle(node).position;
    return position === 'sticky' || position === 'fixed';
  }

  function stickyOffset() {
    var gap = 8;
    var chrome = document.querySelector('.edition-panel-chrome');
    var tabs = document.querySelector('.edition-tabs');
    var pinned = null;
    if (isPinned(chrome)) {
      pinned = chrome;
    } else if (isPinned(tabs)) {
      pinned = tabs;
    }
    if (!pinned) {
      return gap;
    }
    return Math.max(gap, pinned.getBoundingClientRect().bottom + gap);
  }

  function focusPublishedTitle() {
    var title = document.getElementById('hunt-review-treated-title');
    if (!title) {
      return;
    }
    title.setAttribute('tabindex', '-1');
    var offset = stickyOffset();
    title.style.scrollMarginTop = offset + 'px';
    if (title.focus) {
      title.focus({ preventScroll: true });
    }
    var rect = title.getBoundingClientRect();
    var visible = rect.top >= offset && rect.bottom > offset && rect.top < window.innerHeight;
    if (!visible) {
      var top = window.pageYOffset + rect.top - offset;
      window.scrollTo(0, Math.max(0, top));
    }
  }

  function rememberPublishedPage(page) {
    if (!window.history || !window.history.replaceState || !window.URL) {
      return;
    }
    var url = new URL(window.location.href);
    url.searchParams.set('avis_page', String(page));
    window.history.replaceState(window.history.state, '', url.toString());
  }

  function showPublishedPageError(list) {
    list.innerHTML = publishedHtml;
    var error = list.querySelector('[data-hunt-review-page-error]');
    if (!error) {
      error = document.createElement('p');
      error.className = 'hunt-review-moderation__page-error';
      error.setAttribute('data-hunt-review-page-error', '');
      error.setAttribute('role', 'status');
      list.appendChild(error);
    }
    error.textContent = 'Les avis n’ont pas pu être chargés.';
    list.querySelectorAll('.pager button, .pager select').forEach(function (control) {
      control.disabled = false;
    });
  }

  function loadPublishedPage(page) {
    var list = publishedList();
    if (!list || !window.ctaHuntReviews) {
      return;
    }
    var requestId = publishedRequest + 1;
    publishedRequest = requestId;
    list.setAttribute('aria-busy', 'true');
    var body = new FormData();
    body.append('action', 'cat_hunt_review_published_page');
    body.append('nonce', window.ctaHuntReviews.nonce);
    body.append('chasse_id', list.getAttribute('data-hunt-id') || '');
    body.append('page', String(page));
    fetch(window.ctaHuntReviews.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
      .then(function (response) { return response.json(); })
      .then(function (payload) {
        if (requestId !== publishedRequest) {
          return;
        }
        list.removeAttribute('aria-busy');
        if (!payload || !payload.success || !payload.data || typeof payload.data.html !== 'string') {
          showPublishedPageError(list);
          return;
        }
        list.innerHTML = payload.data.html;
        list.setAttribute('data-page', String(payload.data.page));
        list.setAttribute('data-pages', String(payload.data.pages));
        rememberPublishedHtml();
        rememberPublishedPage(payload.data.page);
        var announce = list.querySelector('[data-hunt-review-page-announce]');
        if (announce) {
          announce.textContent = 'Page ' + payload.data.page + ' sur ' + payload.data.pages;
        }
        focusPublishedTitle();
      })
      .catch(function () {
        if (requestId !== publishedRequest) {
          return;
        }
        list.removeAttribute('aria-busy');
        showPublishedPageError(list);
      });
  }

  if (window.ctaHuntReviewPagerChange) {
    document.removeEventListener('pager:change', window.ctaHuntReviewPagerChange);
  }
  window.ctaHuntReviewPagerChange = function (event) {
    var pager = event.target && event.target.closest
      ? event.target.closest('.hunt-review-moderation__pager')
      : null;
    if (!pager || !event.detail) {
      return;
    }
    loadPublishedPage(event.detail.page || 1);
  };
  document.addEventListener('pager:change', window.ctaHuntReviewPagerChange);

  rememberPublishedHtml();

  if (window.ctaHuntReviews && window.ctaHuntReviews.open) {
    openDialog();
  }
})();
