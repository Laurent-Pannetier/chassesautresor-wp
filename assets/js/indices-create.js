(function () {
  function openModal(btn, defaultEnigme) {
    var overlay = document.createElement('div');
    overlay.className = 'indice-modal-overlay';
    var titre = indicesCreate.texts.indiceTitre.replace('%d', btn.dataset.indiceRang || '');
    var needRiddle = btn.dataset.objetType === 'enigme' && !btn.dataset.indiceId;
    var showStep = (btn.dataset.indiceCible || btn.dataset.objetType) === 'enigme';
    var objetTypeLabel =
      btn.dataset.objetType === 'chasse'
        ? indicesCreate.texts.laChasse
        : indicesCreate.texts.lenigme;
    var riddleField = needRiddle
      ? `<p><label>${indicesCreate.texts.enigmeLabel}<br><select name="indice_enigme_linked"><option value="">${indicesCreate.texts.loading}</option></select></label></p>`
      : '';
    overlay.innerHTML = `
      <div class="indice-modal">
        <div class="indice-modal-header">
          <h2>${titre}</h2>
          <p>${indicesCreate.texts.lieeA} ${objetTypeLabel} - <span class="objet-titre">${btn.dataset.objetTitre || ''}</span></p>
        </div>
        <button type="button" class="indice-modal-close" aria-label="${indicesCreate.texts.close}">×</button>
        <form class="indice-modal-form">
          <input type="hidden" name="action" value="creer_indice_modal" />
          <input type="hidden" name="objet_type" value="${btn.dataset.objetType}" />
          ${riddleField}
          ${showStep ? `<p class="indice-etape-field"><label>${indicesCreate.texts.stepLabel}<br><select name="indice_etape_linked"><option value="0">${indicesCreate.texts.stepWhole}</option></select></label></p><p class="indice-acces-help indice-etape-lock" hidden></p>` : ''}
          <input type="hidden" name="objet_id" value="${btn.dataset.objetId || ''}" />
          <input type="hidden" name="indice_image" value="" />
          <p class="image-field"><button type="button" class="select-image">${indicesCreate.texts.image}</button><span class="image-preview"></span></p>
          <p><label>${indicesCreate.texts.contenu}<br><textarea name="indice_contenu"></textarea></label></p>
          <p><label><input type="radio" name="indice_disponibilite" value="immediate" checked /> ${indicesCreate.texts.immediate}</label>
             <label><input type="radio" name="indice_disponibilite" value="differe" /> ${indicesCreate.texts.differe}</label></p>
          <p class="date-wrapper" style="display:none;"><input type="datetime-local" name="indice_date_disponibilite" /></p>
          <fieldset class="indice-acces">
            <legend>${indicesCreate.texts.playerAccess}</legend>
            <p class="indice-acces-help">${indicesCreate.texts.playerAccessHelp}</p>
            <div class="indice-prerequis">
              <p>${indicesCreate.texts.prerequisites}</p>
              <p class="indice-acces-help">${indicesCreate.texts.prerequisitesHelp}</p>
              <div class="indice-prerequis-list"></div>
            </div>
            <p><label>${indicesCreate.texts.delay}
              <input type="number" class="indice-delai-minutes" name="indice_delai_minutes" min="0" max="10080" step="1" value="0" />
              ${indicesCreate.texts.minutes}
            </label></p>
            <p class="indice-acces-help">${indicesCreate.texts.delayHelp}</p>
            <div class="indice-delai-ancrage" hidden>
              <label><input type="radio" name="indice_delai_ancrage" value="engagement" checked /> <span class="indice-delai-engagement-label"></span></label>
              <label><input type="radio" name="indice_delai_ancrage" value="prerequis" /> ${indicesCreate.texts.delayAfterPrerequisite}</label>
              <p class="indice-acces-help">${indicesCreate.texts.delayAfterPrerequisiteHelp}</p>
              ${showStep ? `<label><input type="radio" name="indice_delai_ancrage" value="etape" /> ${indicesCreate.texts.delayAfterStep || ''}</label>` : ''}
            </div>
          </fieldset>
          ${showStep ? '<fieldset class="indice-acces indice-effet"></fieldset>' : ''}
          <div class="indice-modal-footer"><span class="indice-state-message"></span><button type="submit" class="indice-modal-validate bouton-cta">${indicesCreate.texts.valider}</button></div>
        </form>
      </div>`;
    document.body.appendChild(overlay);

    var titleEl = overlay.querySelector('.indice-modal-header h2');
    var dateInput = overlay.querySelector('input[name="indice_date_disponibilite"]');
    var validateBtn = overlay.querySelector('.indice-modal-validate');
    var stateMessage = overlay.querySelector('.indice-state-message');
    var selectBtn = overlay.querySelector('.select-image');
    var defaultDate = (function () {
      var d = new Date();
      d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
      return d.toISOString().slice(0, 16);
    })();

    var delayInput = overlay.querySelector('input[name="indice_delai_minutes"]');
    var selectedPrereq = (btn.dataset.indicePrerequis || '').split(',').filter(Boolean);
    var engagementLabel = overlay.querySelector('.indice-delai-engagement-label');
    engagementLabel.textContent =
      btn.dataset.objetType === 'chasse'
        ? indicesCreate.texts.delayAfterHunt
        : indicesCreate.texts.delayAfterRiddle;

    var isEdit = !!btn.dataset.indiceId;
    if (isEdit) {
      overlay.querySelector('input[name="action"]').value = 'modifier_indice_modal';
      var idInput = document.createElement('input');
      idInput.type = 'hidden';
      idInput.name = 'indice_id';
      idInput.value = btn.dataset.indiceId;
      overlay.querySelector('.indice-modal-form').appendChild(idInput);
      if (btn.dataset.indiceImage) {
        overlay.querySelector('input[name="indice_image"]').value = btn.dataset.indiceImage;
        if (btn.dataset.indiceImageUrl) {
          renderPreview(btn.dataset.indiceImageUrl);
        }
      }
      if (btn.dataset.indiceContenu) {
        overlay.querySelector('textarea[name="indice_contenu"]').value = btn.dataset.indiceContenu;
      }
      var dispo = btn.dataset.indiceDisponibilite || 'immediate';
      overlay.querySelectorAll('input[name="indice_disponibilite"]').forEach(function (radio) {
        radio.checked = radio.value === dispo;
      });
      if (dispo === 'differe') {
        dateInput.value = btn.dataset.indiceDate || defaultDate;
        overlay.querySelector('.date-wrapper').style.display = '';
      }
      delayInput.value = btn.dataset.indiceDelai || '0';
      var storedAnchor = btn.dataset.indiceDelaiAncrage || 'engagement';
      overlay.querySelectorAll('input[name="indice_delai_ancrage"]').forEach(function (radio) {
        radio.checked = radio.value === storedAnchor;
      });
    } else {
      dateInput.value = defaultDate;
    }
    var effectHost = overlay.querySelector('.indice-effet');
    var effectBlock = effectHost && window.IndiceEffet
      ? window.IndiceEffet.create(effectHost, {
        texts: indicesCreate.texts,
        ajaxUrl: indicesCreate.ajaxUrl,
        nonce: indicesCreate.nonce || '',
        riddleId: needRiddle ? '' : scopeId(),
        effect: btn.dataset.indiceEffet ? JSON.parse(btn.dataset.indiceEffet) : null
      })
      : null;
    var lastDateValue = dateInput.value;
    var prereqRequest = 0;
    var anchorRestored = false;
    syncAnchor();
    if (showStep) {
      loadSteps(scopeId());
    } else {
      loadPrerequisites(scopeType(), scopeId(), btn.dataset.indiceId || '');
    }

    function scopeType() {
      return btn.dataset.indiceCible || btn.dataset.objetType || '';
    }

    function scopeId() {
      if (scopeType() === 'enigme' && btn.dataset.enigmeId) {
        return btn.dataset.enigmeId;
      }
      var riddleSelect = overlay.querySelector('select[name="indice_enigme_linked"]');
      if (riddleSelect && riddleSelect.value) {
        return riddleSelect.value;
      }
      return btn.dataset.objetId || '';
    }

    function loadSteps(riddleId) {
      var select = overlay.querySelector('select[name="indice_etape_linked"]');
      if (!select) {
        loadPrerequisites(scopeType(), scopeId(), btn.dataset.indiceId || '');
        return;
      }
      var lockNote = overlay.querySelector('.indice-etape-lock');
      select.disabled = true;
      var fd = new FormData();
      fd.append('action', 'indice_lister_etapes');
      fd.append('nonce', indicesCreate.nonce || '');
      fd.append('objet_type', 'enigme');
      fd.append('objet_id', riddleId || '');
      fetch(indicesCreate.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          var steps = res.success && res.data && res.data.steps ? res.data.steps : [];
          var locked = !!(res.success && res.data && res.data.locked);
          var selected = btn.dataset.indiceEtape || '0';
          select.innerHTML = '';
          var whole = document.createElement('option');
          whole.value = '0';
          whole.textContent = indicesCreate.texts.stepWhole;
          select.appendChild(whole);
          steps.forEach(function (step) {
            var opt = document.createElement('option');
            opt.value = String(step.id);
            opt.textContent = (indicesCreate.texts.stepOption || 'Étape %1$d — %2$s')
              .replace('%1$d', String(step.rank || ''))
              .replace('%2$s', step.title || '');
            select.appendChild(opt);
          });
          select.value = select.querySelector('option[value="' + selected + '"]') ? selected : '0';
          var freezeStep = locked && isEdit;
          select.disabled = freezeStep;
          if (lockNote) {
            lockNote.hidden = !freezeStep;
            lockNote.textContent = indicesCreate.texts.stepLocked || '';
          }
          loadPrerequisites(scopeType(), riddleId || scopeId(), btn.dataset.indiceId || '');
        })
        .catch(function () {
          if (lockNote) {
            lockNote.hidden = false;
            lockNote.textContent = indicesCreate.texts.ajaxError;
          }
        });
    }

    var stepSelect = overlay.querySelector('select[name="indice_etape_linked"]');
    if (stepSelect) {
      stepSelect.addEventListener('change', function () {
        selectedPrereq = [];
        btn.dataset.indiceEtape = stepSelect.value || '0';
        loadPrerequisites('enigme', scopeId(), btn.dataset.indiceId || '');
      });
    }

    function selectedPrerequisiteIds() {
      return Array.prototype.map.call(
        overlay.querySelectorAll('input[name="indice_acces_pre_requis[]"]:checked'),
        function (box) {
          return box.value;
        }
      );
    }

    function syncAnchor() {
      var minutes = parseInt(delayInput.value, 10) || 0;
      var anchorWrap = overlay.querySelector('.indice-delai-ancrage');
      anchorWrap.hidden = minutes <= 0;
      var any = selectedPrerequisiteIds().length > 0;
      var prereqRadio = overlay.querySelector('input[name="indice_delai_ancrage"][value="prerequis"]');
      var engagementRadio = overlay.querySelector('input[name="indice_delai_ancrage"][value="engagement"]');
      if (!anchorRestored && any && btn.dataset.indiceDelaiAncrage === 'prerequis') {
        prereqRadio.checked = true;
        anchorRestored = true;
      }
      prereqRadio.disabled = !any;
      if (!any && prereqRadio.checked) {
        engagementRadio.checked = true;
      }
    }

    function loadPrerequisites(objetType, objetId, indiceId) {
      var requestId = ++prereqRequest;
      var list = overlay.querySelector('.indice-prerequis-list');
      list.textContent = indicesCreate.texts.loading;
      if (!objetId) {
        list.textContent = indicesCreate.texts.noPrereq;
        syncAnchor();
        return;
      }
      var fd = new FormData();
      fd.append('action', 'indice_lister_prerequis');
      fd.append('nonce', indicesCreate.nonce || '');
      fd.append('objet_type', objetType || '');
      fd.append('objet_id', objetId || '');
      if (indiceId) {
        fd.append('indice_id', indiceId);
      }
      var stepSelect = overlay.querySelector('select[name="indice_etape_linked"]');
      if (stepSelect) {
        fd.append('indice_etape_linked', stepSelect.value || '0');
      }
      fetch(indicesCreate.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (requestId !== prereqRequest) {
            return;
          }
          list.textContent = '';
          var indices = res.success && res.data && res.data.indices ? res.data.indices : [];
          if (!indices.length) {
            list.textContent = indicesCreate.texts.noPrereq;
            syncAnchor();
            return;
          }
          indices.forEach(function (indice) {
            var label = document.createElement('label');
            label.className = 'indice-prerequis-item';
            var input = document.createElement('input');
            input.type = 'checkbox';
            input.name = 'indice_acces_pre_requis[]';
            input.value = String(indice.id);
            input.checked = selectedPrereq.indexOf(String(indice.id)) !== -1;
            input.addEventListener('change', function () {
              syncAnchor();
              refreshState();
            });
            var span = document.createElement('span');
            span.textContent = indice.title || '';
            label.appendChild(input);
            label.appendChild(span);
            list.appendChild(label);
          });
          syncAnchor();
          refreshState();
        })
        .catch(function () {
          list.textContent = indicesCreate.texts.ajaxError;
        });
    }

    function close() {
      overlay.remove();
    }
    overlay.querySelector('.indice-modal-close').addEventListener('click', close);

    overlay.addEventListener('click', function (e) {
      if (e.target === overlay) close();
    });

    function renderPreview(url) {
      var preview = overlay.querySelector('.image-preview');
      if (!url) {
        preview.innerHTML = '';
        if (selectBtn) selectBtn.disabled = false;
        refreshState();
        return;
      }
      if (selectBtn) selectBtn.disabled = false;
      preview.innerHTML = '<img src="' + url + '" alt="" />' +
        '<span class="image-actions">' +
        '<button type="button" class="image-edit" aria-label="' + indicesCreate.texts.edit + '"><span class="dashicons dashicons-edit"></span></button>' +
        '<button type="button" class="image-remove" aria-label="' + indicesCreate.texts.remove + '"><span class="dashicons dashicons-no"></span></button>' +
        '</span>';
      preview.querySelector('.image-edit').addEventListener('click', function (e) {
        e.preventDefault();
        openMedia();
      });
      preview.querySelector('.image-remove').addEventListener('click', function (e) {
        e.preventDefault();
        overlay.querySelector('input[name="indice_image"]').value = '';
        renderPreview('');
      });
      refreshState();
    }

    function openMedia() {
      if (!window.wp || !window.wp.media) return;

      var prevId = window.wp.media.model.settings.post.id;
      window.wp.media.model.settings.post.id = 0;

      var frame = window.wp.media({ title: indicesCreate.texts.mediaTitle, multiple: false });
      frame.on('select', function () {
        var attachment = frame.state().get('selection').first().toJSON();
        overlay.querySelector('input[name="indice_image"]').value = attachment.id;
        var url = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
        renderPreview(url);
      });
      frame.on('close', function () {
        window.wp.media.model.settings.post.id = prevId;
      });
      frame.open();
    }

    overlay.querySelectorAll('input[name="indice_disponibilite"]').forEach(function (radio) {
      radio.addEventListener('change', function () {
        var dateWrap = overlay.querySelector('.date-wrapper');
        if (radio.value === 'differe' && radio.checked) {
          dateWrap.style.display = '';
        } else {
          dateWrap.style.display = 'none';
        }
        refreshState();
      });
    });

    selectBtn.addEventListener('click', function (e) {
      e.preventDefault();
      openMedia();
    });

    overlay.querySelector('textarea[name="indice_contenu"]').addEventListener('input', refreshState);

    dateInput.addEventListener('input', function (e) {
      if (e.target.value) {
        lastDateValue = e.target.value;
      }
      refreshState();
    });

    dateInput.addEventListener('blur', function (e) {
      if (!e.target.value) {
        e.target.value = lastDateValue || defaultDate;
      }
      refreshState();
    });

    function refreshState() {
      var content = overlay.querySelector('textarea[name="indice_contenu"]').value.trim();
      var image = overlay.querySelector('input[name="indice_image"]').value.trim();
      var dispo = overlay.querySelector('input[name="indice_disponibilite"]:checked').value;
      var select = overlay.querySelector('select[name="indice_enigme_linked"]');
      var riddleSelected = !select || select.value !== '';
      var minutes = parseInt(delayInput.value, 10);
      var anchor = overlay.querySelector('input[name="indice_delai_ancrage"]:checked');
      var state = 'desactive';
      var message = '';
      var complete = content !== '' || image !== '';

      if (!riddleSelected) {
        message = indicesCreate.texts.needEnigme;
      } else if (!complete) {
        message = indicesCreate.texts.needContent;
      } else {
        state = 'accessible';
        if (dispo === 'differe') {
          var dateVal = dateInput.value;
          if (!dateVal) {
            state = 'desactive';
            message = indicesCreate.texts.needDate;
          } else {
            var ts = Date.parse(dateVal);
            if (isNaN(ts)) {
              state = 'desactive';
              message = indicesCreate.texts.invalidDate;
            } else if (ts > Date.now()) {
              state = 'programme';
            }
          }
        }
      }

      if (state !== 'desactive' && minutes > 0 && anchor && anchor.value === 'prerequis' && !selectedPrerequisiteIds().length) {
        state = 'desactive';
        message = indicesCreate.texts.needPrereq;
      }

      validateBtn.disabled = !(state === 'accessible' || state === 'programme');
      stateMessage.textContent = message;
    }

    overlay.querySelector('.indice-modal-form').addEventListener('submit', function (e) {
      e.preventDefault();
      var form = e.target;
      var data = new FormData(form);
      var stepSelect = form.querySelector('select[name="indice_etape_linked"]');
      if (stepSelect && stepSelect.disabled) {
        data.set('indice_etape_linked', stepSelect.value || '0');
      }
      data.append('nonce', indicesCreate.nonce || '');
      validateBtn.disabled = true;
      stateMessage.textContent = '';
      fetch(indicesCreate.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (!res.success) {
            var code = typeof res.data === 'string' ? res.data : '';
            stateMessage.textContent = code === 'cycle_prerequis'
              ? indicesCreate.texts.cycle
              : code === 'missing_prerequisites'
                ? indicesCreate.texts.needPrereq
                : code === 'etape_invalide'
                  ? indicesCreate.texts.stepInvalid
                  : code === 'parcours_fige'
                    ? indicesCreate.texts.stepFrozen
                    : indicesCreate.texts.ajaxError;
            validateBtn.disabled = false;
            return;
          }
          close();
          var selector =
            '.liste-indices[data-objet-type="' +
            btn.dataset.objetType +
            '"][data-objet-id="' +
            btn.dataset.objetId +
            '"]';
          var wrapper = document.querySelector(selector);
          if (!wrapper && btn.dataset.chasseId) {
            selector =
              '.liste-indices[data-objet-type="chasse"][data-objet-id="' +
              btn.dataset.chasseId +
              '"]';
            wrapper = document.querySelector(selector);
          }
          if (wrapper && window.reloadIndicesTable) {
            wrapper.dataset.page = '1';
            window.reloadIndicesTable(wrapper);
          }
          if (!btn.dataset.indiceId && btn.dataset.indiceRang) {
            btn.dataset.indiceRang = parseInt(btn.dataset.indiceRang, 10) + 1;
          }
          if (!btn.dataset.indiceId && btn.dataset.chasseId) {
            var chasseBtn = document.querySelector(
              '.cta-indice-chasse[data-objet-id="' + btn.dataset.chasseId + '"]'
            );
            if (chasseBtn && chasseBtn.dataset.indiceRang) {
              chasseBtn.dataset.indiceRang =
                parseInt(chasseBtn.dataset.indiceRang, 10) + 1;
            }
          }
          window.dispatchEvent(new Event('indice-created'));
        })
        .catch(function () {
          stateMessage.textContent = indicesCreate.texts.ajaxError;
          validateBtn.disabled = false;
        });
    });

    if (needRiddle) {
      var select = overlay.querySelector('select[name="indice_enigme_linked"]');
      var hidden = overlay.querySelector('input[name="objet_id"]');
      var titleSpan = overlay.querySelector('.objet-titre');
      var fd = new FormData();
      fd.append('action', 'chasse_lister_enigmes');
      fd.append('nonce', indicesCreate.nonce || '');
      fd.append('chasse_id', btn.dataset.chasseId || '');
      fetch(indicesCreate.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          select.innerHTML = '';
          if (!res.success || !res.data.enigmes.length) {
            var opt = document.createElement('option');
            opt.value = '';
            opt.textContent = indicesCreate.texts.enigmePlaceholder;
            select.appendChild(opt);
            btn.dataset.objetId = '';
            hidden.value = '';
            btn.dataset.indiceRang = '';
            titleEl.textContent = indicesCreate.texts.indiceTitre.replace('%d', '');
            refreshState();
            return;
          }
          res.data.enigmes.forEach(function (enigme) {
            var opt = document.createElement('option');
            opt.value = enigme.id;
            opt.textContent = enigme.title;
            if (enigme.indice_rang !== undefined) {
              opt.dataset.indiceRang = enigme.indice_rang;
            }
            select.appendChild(opt);
          });
      var def = defaultEnigme || btn.dataset.defaultEnigme || btn.dataset.objetId;
          if (def) select.value = def;
          if (!select.value) select.value = select.options[0].value;
          var selected = select.options[select.selectedIndex];
          btn.dataset.objetId = select.value;
          hidden.value = select.value;
          btn.dataset.indiceRang = selected && selected.dataset.indiceRang ? selected.dataset.indiceRang : '';
          titleSpan.textContent = selected ? selected.text : '';
          titleEl.textContent = indicesCreate.texts.indiceTitre.replace('%d', btn.dataset.indiceRang || '');
          selectedPrereq = [];
          btn.dataset.indiceEtape = '0';
          loadSteps(select.value);
          if (effectBlock) effectBlock.loadPages(select.value);
          refreshState();
        });
      select.addEventListener('change', function () {
        var opt = select.options[select.selectedIndex];
        btn.dataset.objetId = select.value;
        hidden.value = select.value;
        btn.dataset.indiceRang = opt && opt.dataset.indiceRang ? opt.dataset.indiceRang : '';
        titleSpan.textContent = opt ? opt.text : '';
        titleEl.textContent = indicesCreate.texts.indiceTitre.replace('%d', btn.dataset.indiceRang || '');
        selectedPrereq = [];
        btn.dataset.indiceEtape = '0';
        loadSteps(select.value);
        if (effectBlock) effectBlock.loadPages(select.value);
        refreshState();
      });
    }

    delayInput.addEventListener('input', function () {
      syncAnchor();
      refreshState();
    });

    refreshState();
  }

  function handleClick(e) {
    var target = e.target;
    if (target && target.nodeType !== 1) {
      target = target.parentElement;
    }
    var enigmeBtn = target && target.closest ? target.closest('.cta-indice-enigme') : null;
    if (enigmeBtn) {
      e.preventDefault();
      if (!enigmeBtn.dataset.objetType) {
        enigmeBtn.dataset.objetType = 'enigme';
      }
      enigmeBtn.dataset.indiceRang = '';
      var def = enigmeBtn.dataset.objetId || enigmeBtn.dataset.defaultEnigme || '';
      openModal(enigmeBtn, def);
      return;
    }
    var btn = target && target.closest ? target.closest('.cta-creer-indice, .badge-action.edit') : null;
    if (!btn) return;
    if (btn.classList.contains('badge-action') && !btn.closest('.liste-indices')) {
      return;
    }
    e.preventDefault();
    openModal(btn);
  }

  window.addEventListener('DOMContentLoaded', function () {
    document.body.addEventListener('click', handleClick, true);
  });

  window.openIndiceModal = openModal;
})();
