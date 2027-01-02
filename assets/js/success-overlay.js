(function () {
  var timers = [];
  var frame = 0;
  var embers = [];
  var previous = null;
  var onClose = null;
  var root = null;

  function reduced() {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  }

  function later(fn, ms) {
    timers.push(window.setTimeout(fn, ms));
  }

  function stopMotion() {
    timers.forEach(window.clearTimeout);
    timers = [];
    embers = [];
    if (frame) {
      window.cancelAnimationFrame(frame);
      frame = 0;
    }
    var canvas = root && root.querySelector('canvas');
    if (canvas) {
      try {
        var context = canvas.getContext('2d');
        if (context) {
          context.clearRect(0, 0, canvas.width, canvas.height);
        }
      } catch (error) {
        // jsdom and some browsers expose canvas without a 2d context.
      }
    }
  }

  function busy() {
    var review = document.getElementById('hunt-review-dialog');
    return Boolean((root && !root.hidden) || (review && !review.hidden));
  }

  window.ctaSuccessOverlayBusy = busy;

  function ensure() {
    if (root) {
      return root;
    }
    root = document.createElement('div');
    root.className = 'cta-success-overlay';
    root.hidden = true;
    root.innerHTML = '<canvas aria-hidden="true"></canvas>'
      + '<div class="cta-success-overlay__scene" role="dialog" aria-modal="true"'
      + ' aria-labelledby="cta-success-title">'
      + '<div class="cta-success-overlay__wave" aria-hidden="true"></div>'
      + '<div class="cta-success-overlay__medal" hidden><img alt=""></div>'
      + '<p class="cta-success-overlay__title" id="cta-success-title"></p>'
      + '<p class="cta-success-overlay__name" hidden></p>'
      + '<div class="cta-success-overlay__frame" hidden>'
      + '<div class="cta-success-overlay__value"></div></div>'
      + '<p class="cta-success-overlay__message" hidden></p>'
      + '<p class="cta-success-overlay__live" aria-live="polite"></p>'
      + '<div class="cta-success-overlay__actions">'
      + '<button type="button" class="cta-success-overlay__continue"></button>'
      + '<button type="button" class="cta-success-overlay__review" hidden></button>'
      + '</div></div>';
    document.body.appendChild(root);
    root.querySelector('.cta-success-overlay__continue').addEventListener('click', function () {
      close();
    });
    root.querySelector('.cta-success-overlay__review').addEventListener('click', function () {
      var opener = document.querySelector('[data-hunt-review-open]');
      close(false);
      if (opener) {
        opener.click();
        return;
      }
      var dialog = document.getElementById('hunt-review-dialog');
      if (dialog) {
        dialog.hidden = false;
      }
    });
    root.addEventListener('keydown', function (event) {
      if (root.hidden) {
        return;
      }
      if (event.key === 'Escape') {
        close();
        return;
      }
      if (event.key !== 'Tab') {
        return;
      }
      var focusable = Array.prototype.filter.call(
        root.querySelectorAll('button'),
        function (node) { return !node.hidden && !node.disabled; }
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
    return root;
  }

  function paintValue(frameBox, answer) {
    var box = frameBox.querySelector('.cta-success-overlay__value');
    box.replaceChildren();
    box.removeAttribute('aria-label');
    box.classList.remove('is-closed-up');
    frameBox.style.minHeight = '';
    if (!answer || answer.widget === 'click' || (!answer.text && !(answer.parts && answer.parts.length))) {
      frameBox.hidden = true;
      return 0;
    }
    frameBox.hidden = false;
    var count = 0;
    if (answer.widget === 'colors' && answer.parts && answer.parts.length) {
      answer.parts.forEach(function (color) {
        var dot = document.createElement('span');
        dot.className = 'cta-success-overlay__dot riddle-color--' + color;
        dot.style.setProperty('--i', String(count));
        box.appendChild(dot);
        count += 1;
      });
      box.setAttribute('role', 'img');
      box.setAttribute('aria-label', answer.label || answer.parts.join(', '));
      return count;
    }
    if (answer.widget === 'calculator' && window.riddleSevenSegments) {
      // The screen stays as it was: it can be turned upside down.
      var screen = document.createElement('span');
      screen.className = 'riddle-calc__screen cta-success-overlay__screen';
      screen.innerHTML = window.riddleSevenSegments(answer.text, String(answer.text).length);
      box.appendChild(screen);
      return 0;
    }
    var text = String(answer.text || '');
    // A no-break space keeps its two sides on one line: the safe arrow and its number.
    var words = text.split(/[^\S\u00a0]+/);
    words.forEach(function (word) {
      if (!word) {
        return;
      }
      var wrap = document.createElement('span');
      wrap.className = 'cta-success-overlay__word';
      Array.from(word).forEach(function (letter) {
        var span = document.createElement('span');
        span.className = 'cta-success-overlay__letter';
        span.style.setProperty('--i', String(count));
        span.textContent = letter;
        wrap.appendChild(span);
        count += 1;
      });
      box.appendChild(wrap);
    });
    box.setAttribute('role', 'img');
    box.setAttribute('aria-label', text);
    var longest = Math.max.apply(null, words.map(function (word) {
      return word.length;
    }).concat([1]));
    var wide = Math.min(window.innerWidth - 80, 620);
    box.style.setProperty('--corps', Math.max(20, Math.min(count > 24 ? 38 : 64, wide / (longest * 0.82))) + 'px');
    return count;
  }

  // The digits leave their places and close up into one number, then the sign comes below.
  function closeUp(frameBox, sign) {
    var box = frameBox.querySelector('.cta-success-overlay__value');
    var letters = Array.prototype.slice.call(box.querySelectorAll('.cta-success-overlay__letter'));
    var digits = letters.filter(function (node) { return /\d/.test(node.textContent); });
    if (!digits.length) {
      return;
    }
    var before = digits.map(function (node) { return node.getBoundingClientRect(); });
    frameBox.style.minHeight = frameBox.offsetHeight + 'px';
    var wide = Math.min(window.innerWidth - 60, 620);
    box.style.setProperty('--corps', Math.max(18, Math.min(64, wide / (digits.length * 0.64))) + 'px');
    box.classList.add('is-closed-up');
    letters.forEach(function (node) { node.hidden = digits.indexOf(node) < 0; });
    var mark = document.createElement('span');
    mark.className = 'cta-success-overlay__sign';
    mark.textContent = sign;
    box.appendChild(mark);
    box.setAttribute('aria-label', digits.map(function (node) { return node.textContent; }).join('') + ', ' + sign);
    if (reduced()) {
      return;
    }
    digits.forEach(function (node, index) {
      var after = node.getBoundingClientRect();
      if (!node.animate || !after.width) {
        return;
      }
      var from = before[index];
      node.animate([
        {
          transform: 'translate(' + (from.left + from.width / 2 - after.left - after.width / 2) + 'px,'
            + (from.top + from.height / 2 - after.top - after.height / 2) + 'px) scale('
            + from.height / after.height + ')'
        },
        { transform: 'none' }
      ], { duration: 1600, easing: 'cubic-bezier(0.45, 0, 0.3, 1)' });
    });
  }

  function sow(canvas, x, y, amount, force) {
    if (reduced()) {
      return;
    }
    var context = null;
    try {
      context = canvas.getContext('2d');
    } catch (error) {
      return;
    }
    if (!context) {
      return;
    }
    for (var i = 0; i < amount; i += 1) {
      var angle = force > 5 ? Math.random() * Math.PI * 2 : -Math.PI / 2 + (Math.random() - 0.5) * 1.5;
      var speed = force * (0.35 + Math.random());
      embers.push({
        x: x,
        y: y,
        vx: Math.cos(angle) * speed,
        vy: Math.sin(angle) * speed,
        r: 1 + Math.random() * 2.6,
        life: 1,
        decay: 0.008 + Math.random() * 0.014
      });
    }
    if (!frame) {
      var draw = function () {
        var ratio = Math.min(window.devicePixelRatio || 1, 2);
        if (canvas.width !== window.innerWidth * ratio || canvas.height !== window.innerHeight * ratio) {
          canvas.width = window.innerWidth * ratio;
          canvas.height = window.innerHeight * ratio;
        }
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        context.clearRect(0, 0, window.innerWidth, window.innerHeight);
        context.globalCompositeOperation = 'lighter';
        embers = embers.filter(function (ember) {
          ember.life -= ember.decay;
          if (ember.life <= 0) {
            return false;
          }
          ember.vx = ember.vx * 0.975 + (Math.random() - 0.5) * 0.22;
          ember.vy = ember.vy * 0.975 - 0.035;
          ember.x += ember.vx;
          ember.y += ember.vy;
          context.globalAlpha = ember.life;
          context.fillStyle = ember.life > 0.7 ? '#fff0b0' : ember.life > 0.35 ? '#ffb02e' : '#ff5a14';
          context.beginPath();
          context.arc(ember.x, ember.y, ember.r * (0.4 + ember.life), 0, 7);
          context.fill();
          return true;
        });
        frame = embers.length ? window.requestAnimationFrame(draw) : 0;
      };
      frame = window.requestAnimationFrame(draw);
    }
  }

  function close(restore) {
    if (!root || root.hidden) {
      return;
    }
    stopMotion();
    root.hidden = true;
    root.className = 'cta-success-overlay';
    var done = onClose;
    onClose = null;
    if (restore !== false && previous && previous.focus) {
      previous.focus();
    }
    previous = null;
    document.dispatchEvent(new CustomEvent('cta:success-overlay-closed'));
    if (typeof done === 'function') {
      done();
    }
  }

  function open(options) {
    options = options || {};
    try {
      var overlay = ensure();
      var config = window.ctaSuccessOverlay || {};
      stopMotion();
      previous = document.activeElement;
      onClose = typeof options.onClose === 'function' ? options.onClose : null;
      var kind = options.kind || 'step';
      overlay.hidden = false;
      overlay.className = 'cta-success-overlay is-open is-' + kind;
      var title = overlay.querySelector('.cta-success-overlay__title');
      var name = overlay.querySelector('.cta-success-overlay__name');
      var message = overlay.querySelector('.cta-success-overlay__message');
      var medal = overlay.querySelector('.cta-success-overlay__medal');
      var image = medal.querySelector('img');
      var frameBox = overlay.querySelector('.cta-success-overlay__frame');
      var proceed = overlay.querySelector('.cta-success-overlay__continue');
      var review = overlay.querySelector('.cta-success-overlay__review');
      var live = overlay.querySelector('.cta-success-overlay__live');
      proceed.textContent = options.continueLabel || config.continueLabel || 'Continuer';
      review.textContent = config.reviewLabel || 'Donner mon avis sur la chasse';
      review.hidden = !(kind === 'riddle' && options.reviewOffer);
      // Words in place of the answer: they are the event, so no heading nor medal goes before them.
      var reveal = kind === 'step' || kind === 'riddle' ? String(options.reveal || '') : '';
      overlay.classList.toggle('has-reveal', reveal !== '');
      title.hidden = reveal !== '';
      name.hidden = true;
      name.classList.toggle('is-big', Boolean(options.bigSubtitle && options.subtitle));
      message.hidden = true;
      medal.hidden = true;
      frameBox.hidden = true;
      var letters = 0;
      if (kind === 'variant') {
        title.textContent = config.variantTitle || 'Presque';
        message.hidden = false;
        message.textContent = options.message || '';
      } else if (kind === 'dedale') {
        title.textContent = config.dedaleTitle || 'Le Dédale est franchi';
      } else if (reveal) {
        title.textContent = kind === 'riddle'
          ? config.riddleTitle || 'Énigme résolue'
          : config.stepTitle || 'Bien vu !';
        name.hidden = !options.subtitle;
        name.textContent = options.subtitle || '';
        message.hidden = !options.note;
        message.textContent = options.note || '';
        letters = paintValue(frameBox, { widget: 'text', text: reveal });
      } else if (kind === 'riddle') {
        title.textContent = config.riddleTitle || 'Énigme résolue';
        name.hidden = false;
        name.textContent = options.title || config.riddleName || '';
        if (config.icon) {
          image.src = config.icon;
          medal.hidden = false;
        }
        letters = paintValue(frameBox, options.answer);
      } else {
        title.textContent = config.stepTitle || 'Bien vu !';
        name.hidden = !options.subtitle;
        name.textContent = options.subtitle || '';
        letters = paintValue(frameBox, options.answer);
      }
      live.textContent = title.textContent;
      var step = letters ? Math.min(90, 700 / letters) : 90;
      var start = (kind === 'riddle' && !reveal) || kind === 'dedale' ? 850 : 180;
      if (options.sign && letters) {
        later(function () { closeUp(frameBox, options.sign); }, reduced() ? 0 : start + letters * step + 1500);
      }
      overlay.style.setProperty('--pas', step + 'ms');
      overlay.style.setProperty('--deb', start + 'ms');
      overlay.style.setProperty('--fin', (start + letters * step + 350) + 'ms');
      if (!reduced() && kind !== 'variant') {
        var canvas = overlay.querySelector('canvas');
        if ((kind === 'riddle' || kind === 'dedale') && !medal.hidden) {
          later(function () {
            var rect = medal.getBoundingClientRect();
            sow(canvas, rect.left + rect.width / 2, rect.top + rect.height / 2, 190, 9);
          }, 550);
        }
        overlay.querySelectorAll('.cta-success-overlay__letter, .cta-success-overlay__dot')
          .forEach(function (node, index) {
            later(function () {
              var rect = node.getBoundingClientRect();
              sow(
                canvas,
                rect.left + rect.width / 2,
                rect.top + rect.height * 0.6,
                letters > 24 ? 3 : 9,
                2.2
              );
            }, start + 60 + index * step);
          });
      }
      proceed.focus();
    } catch (error) {
      if (root) {
        root.hidden = true;
      }
      if (typeof options.onClose === 'function') {
        options.onClose();
      }
    }
  }

  function sequenceText(raw) {
    return String(raw || '').split(',').filter(Boolean).join(' ');
  }

  window.ctaCaptureAnswer = function (form) {
    if (!form || form.classList.contains('riddle-step-click-form')) {
      return { widget: 'click', text: '' };
    }
    var input = form.querySelector('input[name="reponse"], textarea[name="reponse"]');
    var raw = input ? String(input.value || '') : '';
    if (form.classList.contains('riddle-step-keys-form') || form.querySelector('.riddle-keys')) {
      try {
        var keys = JSON.parse(raw || '[]');
        raw = Array.isArray(keys) ? keys.join(' ') : raw;
      } catch (error) {
        raw = Array.prototype.map.call(form.querySelectorAll('.riddle-keys__input'), function (field) {
          return field.value;
        }).join(' ');
      }
      return { widget: 'keys', text: raw };
    }
    if (form.querySelector('.riddle-colors')) {
      var colors = raw ? raw.split(',') : [];
      var labels = colors.map(function (color) {
        var button = form.querySelector('[data-color="' + color + '"]');
        return button ? (button.dataset.label || color) : color;
      });
      return { widget: 'colors', parts: colors, text: labels.join(', '), label: labels.join(', ') };
    }
    if (form.querySelector('.riddle-directions__sequence')) {
      var symbols = { NW: '↖', N: '↑', NE: '↗', W: '←', E: '→', SW: '↙', S: '↓', SE: '↘' };
      var arrows = (raw ? raw.split(',') : []).map(function (direction) {
        return symbols[direction] || direction;
      });
      return { widget: 'directions', text: arrows.join(' ') };
    }
    if (form.querySelector('.riddle-gps__latitude')) {
      var latitude = form.querySelector('.riddle-gps__latitude');
      var longitude = form.querySelector('.riddle-gps__longitude');
      var coords = raw || ((latitude && longitude) ? latitude.value + ' ' + longitude.value : '');
      return { widget: 'gps', text: coords };
    }
    if (form.classList.contains('riddle-step-piano-form') || form.querySelector('.riddle-piano')) {
      return { widget: 'piano', text: sequenceText(raw) };
    }
    if (form.querySelector('.riddle-safe')) {
      return {
        widget: 'safe',
        text: raw.split(',').filter(Boolean)
          .map(item => `${item.startsWith('H') ? '↻' : '↺'}\u00a0${item.slice(1)}`).join('   ')
      };
    }
    if (form.querySelector('.riddle-calc')) {
      return { widget: 'calculator', text: raw };
    }
    if (form.querySelector('.riddle-numbers')) {
      return { widget: 'numbers', text: raw };
    }
    return { widget: 'text', text: raw };
  };

  window.ctaOpenSuccessOverlay = open;
  window.ctaCloseSuccessOverlay = close;
})();
