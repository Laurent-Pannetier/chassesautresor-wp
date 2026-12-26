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

  document.querySelectorAll('[data-hunt-review-refuse]').forEach(function (button) {
    button.addEventListener('click', function () {
      var formEl = button.closest('[data-hunt-review-moderate]');
      if (!formEl) {
        return;
      }
      var reason = formEl.querySelector('[data-hunt-review-reason]');
      var confirm = formEl.querySelector('[data-hunt-review-refuse-confirm]');
      if (reason) {
        reason.hidden = false;
      }
      if (confirm) {
        confirm.hidden = false;
      }
      var cancel = formEl.querySelector('[data-hunt-review-refuse-cancel]');
      if (cancel) {
        cancel.hidden = false;
      }
      button.hidden = true;
    });
  });

  document.querySelectorAll('[data-hunt-review-refuse-cancel]').forEach(function (button) {
    button.addEventListener('click', function () {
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
    });
  });

  document.querySelectorAll('[data-hunt-review-remove-open]').forEach(function (button) {
    button.addEventListener('click', function () {
      var item = button.closest('.hunt-review-moderation__item');
      var formEl = item && item.querySelector('[data-hunt-review-remove]');
      if (formEl) {
        formEl.hidden = false;
      }
      button.hidden = true;
    });
  });

  document.querySelectorAll('[data-hunt-review-remove-cancel]').forEach(function (button) {
    button.addEventListener('click', function () {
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
    });
  });

  document.querySelectorAll('[data-hunt-review-moderate]').forEach(function (formEl) {
    formEl.addEventListener('submit', function (event) {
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
          window.location.reload();
        })
        .catch(function () {
          reviewStatus('La décision n’a pas pu être enregistrée. Vérifiez la connexion.', formEl);
          setBusy(submitter, false);
        });
    });
  });

  document.querySelectorAll('[data-hunt-review-remove]').forEach(function (formEl) {
    formEl.addEventListener('submit', function (event) {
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
            window.location.reload();
            return;
          }
          reviewStatus('Le retrait n’a pas pu être enregistré.', formEl);
          setBusy(submitter, false);
        })
        .catch(function () {
          reviewStatus('Le retrait n’a pas pu être enregistré. Vérifiez la connexion.', formEl);
          setBusy(submitter, false);
        });
    });
  });

  document.querySelectorAll('[data-hunt-review-feature]').forEach(function (button) {
    button.addEventListener('click', function () {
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
            window.location.reload();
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
    });
  });

  if (window.ctaHuntReviews && window.ctaHuntReviews.open) {
    openDialog();
  }
})();
