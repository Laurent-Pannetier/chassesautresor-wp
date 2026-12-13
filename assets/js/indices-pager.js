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

  document.addEventListener('dragstart', function (event) {
    var handle = event.target.closest('.indice-reorder-handle');
    if (!handle) return;
    var row = handle.closest('tr[data-indice-id]');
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
    var row = event.target.closest('tr[data-indice-id]');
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
    var table = row.closest('.indices-table');
    var wrapper = row.closest('.liste-indices');
    row.classList.remove('is-dragging');
    draggedRow = null;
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
        if (!res.success) return;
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
})();
