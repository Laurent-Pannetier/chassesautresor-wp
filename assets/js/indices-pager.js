(function () {
  function reloadTable(wrapper) {
    var page = wrapper.dataset.page || '1';
    var formData = new FormData();
    formData.append('action', 'indices_lister_table');
    formData.append('nonce', (window.indicesCreate && indicesCreate.nonce) || '');
    formData.append('objet_id', wrapper.dataset.objetId);
    formData.append('objet_type', wrapper.dataset.objetType);
    formData.append('page', page);
    if (wrapper.dataset.chasseId) {
      formData.append('chasse_id', wrapper.dataset.chasseId);
    }
    if (wrapper.dataset.enigmeId) {
      formData.append('enigme_id', wrapper.dataset.enigmeId);
    }

    fetch(wrapper.dataset.ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      body: formData
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.success) return;
        wrapper.innerHTML = res.data.html;
        wrapper.dataset.page = String(res.data.page);
        wrapper.dataset.pages = String(res.data.pages);
        syncMoveButtons(wrapper);
        restoreMovedFocus(wrapper);
        var counted = wrapper.querySelector('[data-count-total]');
        var heading = document.querySelector('[data-indices-count]');
        if (counted && heading) {
          heading.textContent = heading.textContent.replace(/\(\d+\)\s*$/, '(' + counted.getAttribute('data-count-total') + ')');
        }
      })
      .catch(function () {
        var txt =
          window.indicesCreate &&
          indicesCreate.texts &&
          indicesCreate.texts.ajaxError
            ? indicesCreate.texts.ajaxError
            : wp.i18n.__('Erreur réseau', 'chassesautresor-com');
        wrapper.innerHTML = '<p class="error">' + txt + '</p>';
      });
  }

  window.reloadIndicesTable = reloadTable;

  var draggedRow = null;

  function hintRow(node) {
    return node && node.closest ? node.closest('tr[data-indice-id]') : null;
  }

  function saveHintOrder(row) {
    var table = row.closest('.indices-table');
    var wrapper = row.closest('.liste-indices');
    if (!table || !wrapper) return;

    var all = (table.dataset.orderIds || '').split(',').filter(Boolean);
    var visible = Array.prototype.map.call(
      table.querySelectorAll('tbody tr[data-indice-id]'),
      function (item) { return item.dataset.indiceId; }
    );
    var seen = {};
    visible.forEach(function (id) { seen[id] = true; });
    var cursor = 0;
    var next = all.map(function (id) {
      if (!seen[id]) return id;
      var replacement = visible[cursor];
      cursor += 1;
      return replacement || id;
    });
    if (next.join(',') === all.join(',')) return;

    var formData = new FormData();
    formData.append('action', 'reordonner_indices');
    formData.append('nonce', (window.indicesCreate && indicesCreate.nonce) || '');
    formData.append('objet_id', wrapper.dataset.objetId || '');
    formData.append('objet_type', wrapper.dataset.objetType || '');
    next.forEach(function (id) { formData.append('indice_ids[]', id); });

    fetch(wrapper.dataset.ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      body: formData
    })
      .then(function (response) { return response.json(); })
      .then(function (res) {
        if (!res.success) {
          window.location.reload();
          return;
        }
        reloadTable(wrapper);
      })
      .catch(function () {
        window.location.reload();
      });
  }

  function groupRows(row) {
    return Array.prototype.filter.call(
      row.parentElement.querySelectorAll('tr[data-indice-id]'),
      function (item) { return item.dataset.orderGroup === row.dataset.orderGroup; }
    );
  }

  function syncMoveButtons(root) {
    var scope = root || document;
    Array.prototype.forEach.call(scope.querySelectorAll('tr[data-indice-id]'), function (row) {
      var rows = groupRows(row);
      var index = rows.indexOf(row);
      var up = row.querySelector('.indice-move-up');
      var down = row.querySelector('.indice-move-down');
      if (up) up.disabled = index <= 0;
      if (down) down.disabled = index === rows.length - 1;
    });
  }

  function restoreMovedFocus(wrapper) {
    var id = wrapper.dataset.focusIndice || '';
    var which = wrapper.dataset.focusMove || '';
    if (!id) return;
    var row = wrapper.querySelector('tr[data-indice-id="' + id + '"]');
    var button = row && row.querySelector(which === 'down' ? '.indice-move-down' : '.indice-move-up');
    if (button && !button.disabled) {
      button.focus();
    } else if (row) {
      var fallback = row.querySelector('.indice-move-up, .indice-move-down, .badge-action');
      if (fallback) fallback.focus();
    }
    var status = wrapper.querySelector('.indice-order-status');
    if (status && wrapper.dataset.focusMessage) {
      status.textContent = wrapper.dataset.focusMessage;
    }
    delete wrapper.dataset.focusIndice;
    delete wrapper.dataset.focusMove;
    delete wrapper.dataset.focusMessage;
  }

  function moveHint(row, direction) {
    var sibling = direction < 0 ? row.previousElementSibling : row.nextElementSibling;
    while (sibling && !sibling.matches('tr[data-indice-id]')) {
      sibling = direction < 0 ? sibling.previousElementSibling : sibling.nextElementSibling;
    }
    if (!sibling || sibling.dataset.orderGroup !== row.dataset.orderGroup) return;
    if (direction < 0) {
      row.parentElement.insertBefore(row, sibling);
    } else {
      row.parentElement.insertBefore(sibling, row);
    }
    var wrapper = row.closest('.liste-indices');
    if (wrapper) {
      wrapper.dataset.focusIndice = row.dataset.indiceId || '';
      wrapper.dataset.focusMove = direction < 0 ? 'up' : 'down';
      wrapper.dataset.focusMessage = direction < 0 ? 'Indice monté.' : 'Indice descendu.';
    }
    saveHintOrder(row);
  }

  document.addEventListener('dragstart', function (event) {
    var handle = event.target.closest('.indice-reorder-handle');
    if (!handle) return;
    var row = hintRow(handle);
    if (!row) return;
    draggedRow = row;
    row.classList.add('is-dragging');
    if (event.dataTransfer) {
      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setData('text/plain', row.dataset.indiceId || '');
      if (event.dataTransfer.setDragImage) {
        event.dataTransfer.setDragImage(row, 24, 16);
      }
    }
  });

  document.addEventListener('dragover', function (event) {
    if (!draggedRow) return;
    var row = hintRow(event.target);
    if (!row || row === draggedRow || row.dataset.orderGroup !== draggedRow.dataset.orderGroup) {
      return;
    }
    event.preventDefault();
    var bounds = row.getBoundingClientRect();
    row.parentElement.insertBefore(
      draggedRow,
      event.clientY < bounds.top + bounds.height / 2 ? row : row.nextSibling
    );
  });

  document.addEventListener('dragend', function () {
    if (!draggedRow) return;
    var row = draggedRow;
    row.classList.remove('is-dragging');
    draggedRow = null;
    saveHintOrder(row);
  });

  document.addEventListener('click', function (event) {
    var up = event.target.closest('.indice-move-up');
    var down = event.target.closest('.indice-move-down');
    var button = up || down;
    if (!button || button.disabled) return;
    var row = hintRow(button);
    if (!row) return;
    event.preventDefault();
    moveHint(row, up ? -1 : 1);
  });

  document.addEventListener('pager:change', function (e) {
    var pager = e.target;
    if (!pager.classList.contains('indices-pager')) {
      return;
    }
    var wrapper = pager.closest('.liste-indices');
    if (!wrapper) {
      return;
    }
    wrapper.dataset.page = String(e.detail.page || 1);
    reloadTable(wrapper);
  });

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.badge-action.delete');
    if (!btn) return;
    var wrapper = btn.closest('.liste-indices');
    if (!wrapper) return;
    var confirmText = btn.getAttribute('data-confirm');
    if (confirmText && !window.confirm(confirmText)) return;

    var formData = new FormData();
    formData.append('action', 'supprimer_indice');
    formData.append('indice_id', btn.dataset.indiceId);
    formData.append('nonce', window.indicesCreate?.nonce || '');

    fetch(wrapper.dataset.ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      body: formData
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.success) {
          var code = res && res.data && res.data.message
            ? res.data.message
            : (typeof res.data === 'string' ? res.data : '');
          var refusals = {
            acces_refuse: 'Vous n’avez pas le droit de supprimer cet indice.',
            id_invalide: 'Cet indice est introuvable.',
            non_connecte: 'Vous devez être connecté pour supprimer cet indice.',
            echec_suppression: 'La suppression de l’indice a échoué.'
          };
          var message = refusals[code] || code || 'La suppression de l’indice a été refusée.';
          var status = wrapper.querySelector('.indice-order-status');
          if (!status) {
            status = document.createElement('p');
            status.className = 'indice-order-status';
            status.setAttribute('role', 'status');
            wrapper.appendChild(status);
          }
          status.textContent = message;
          return;
        }
        reloadTable(wrapper);
        window.dispatchEvent(new Event('indice-created'));
      })
      .catch(function () {
        var txt =
          window.indicesCreate &&
          indicesCreate.texts &&
          indicesCreate.texts.ajaxError
            ? indicesCreate.texts.ajaxError
            : wp.i18n.__('Erreur réseau', 'chassesautresor-com');
        wrapper.innerHTML = '<p class="error">' + txt + '</p>';
      });
  });
  syncMoveButtons(document);
})();
