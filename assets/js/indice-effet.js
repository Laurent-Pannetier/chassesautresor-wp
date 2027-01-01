/**
 * Bloc « Effet sur la planche » d’un indice ou d’une étape : image, place, animation, aperçu.
 */
(function () {
  function create(host, options) {
    const { texts, ajaxUrl, nonce } = options;
    const field = options.field || 'indice_effet';
    const stored = options.effect || null;
    let riddleId = options.riddleId || '';
    let image = stored;
    let pages = [];
    let request = 0;

    host.innerHTML = `
      <legend>${options.title || texts.effect}</legend>
      <p class="indice-acces-help">${options.help || texts.effectHelp}</p>
      <p class="indice-effet-actions">
        <button type="button" class="select-image indice-effet-choisir">${texts.effectChoose}</button>
        <button type="button" class="indice-effet-retirer" hidden>${texts.effectRemove}</button>
        <input type="file" class="indice-effet-source" accept="image/png,image/webp" hidden>
      </p>
      <p class="indice-effet-message" role="status"></p>
      <input type="hidden" name="${field}[file]" value="">
      <input type="hidden" name="${field}[duration]" value="">
      <div class="indice-effet-reglages" hidden>
        <label>${texts.effectPage}<br><select name="${field}[page]"></select></label>
        <label>${texts.effectTop}<br><input type="number" name="${field}[top]" min="0" max="50000" step="1"></label>
        <label>${texts.effectAnimation}<br><select name="${field}[animation]">
          <option value="apparition">${texts.effectFade}</option>
          <option value="allumage">${texts.effectSweep}</option>
          <option value="eclat">${texts.effectFlash}</option>
          ${stored?.parts ? `<option value="suite">${texts.effectParts}</option>` : ''}
        </select></label>
        <label>${texts.effectDuration}<br><input type="number" class="indice-effet-duree" min="0.5" max="10" step="0.5"></label>
        <div class="indice-effet-apercu" tabindex="0"><div class="indice-effet-planche"></div></div>
        <button type="button" class="indice-effet-voir">${texts.effectPlay}</button>
      </div>`;

    const find = (selector) => host.querySelector(selector);
    const source = find('.indice-effet-source');
    const message = find('.indice-effet-message');
    const settings = find('.indice-effet-reglages');
    const fileInput = find(`[name="${field}[file]"]`);
    const pageInput = find(`[name="${field}[page]"]`);
    const topInput = find(`[name="${field}[top]"]`);
    const animationInput = find(`[name="${field}[animation]"]`);
    const secondsInput = find('.indice-effet-duree');
    const durationInput = find(`[name="${field}[duration]"]`);
    const preview = find('.indice-effet-apercu');
    const sheet = find('.indice-effet-planche');

    const post = (action, fields) => {
      const body = new FormData();
      body.append('action', action);
      body.append('nonce', nonce);
      body.append('enigme_id', riddleId);
      Object.entries(fields || {}).forEach(([name, value]) => body.append(name, value));
      return fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body }).then((r) => r.json());
    };
    const currentPage = () => pages[Number(pageInput.value) || 0] || null;
    const currentEffect = () => ({
      id: 'apercu',
      url: image.url,
      width: image.width,
      height: image.height,
      top: Number(topInput.value) || 0,
      animation: animationInput.value,
      duration: Number(durationInput.value) || 3000,
      parts: image === stored ? stored.parts : undefined,
    });

    function syncDuration() {
      const seconds = Math.min(10, Math.max(0.5, Number(secondsInput.value) || 3));
      durationInput.value = String(Math.round(seconds * 1000));
    }

    function drawSheet() {
      const page = currentPage();
      sheet.textContent = '';
      if (!page) {
        return;
      }
      sheet.style.aspectRatio = `${page.width} / ${page.height}`;
      page.bands.forEach((band) => {
        const part = document.createElement('img');
        part.alt = '';
        part.loading = 'lazy';
        part.width = band.width;
        part.height = band.height;
        part.src = band.url;
        sheet.appendChild(part);
      });
    }

    function showEffect(animate) {
      const page = currentPage();
      if (!image || !page) {
        return;
      }
      const effect = currentEffect();
      const layer = window.PlancheEffects.mount(sheet, effect, page.width, page.height);
      if (animate) {
        window.PlancheEffects.play(layer, effect, preview);
        return;
      }
      layer.classList.add('is-shown');
      const box = layer.offsetHeight;
      preview.scrollTop = Math.max(0, layer.offsetTop - Math.max(0, (preview.clientHeight - box) / 2));
    }

    function refresh() {
      fileInput.value = image ? image.file : '';
      find('.indice-effet-choisir').disabled = !riddleId;
      find('.indice-effet-retirer').hidden = !image;
      settings.hidden = !image || !pages.length;
      if (image && !pages.length) {
        message.textContent = texts.effectNoPage;
      }
      if (!settings.hidden) {
        drawSheet();
        showEffect(false);
      }
    }

    function loadPages(id) {
      const turn = ++request;
      if (id !== riddleId) {
        // Le fichier envoyé appartient à l’énigme précédente.
        image = null;
      }
      riddleId = id;
      pages = [];
      if (!riddleId) {
        refresh();
        return Promise.resolve();
      }
      return post('indice_effet_planches').then((res) => {
        if (turn !== request) {
          return;
        }
        pages = res.success ? res.data.pages : [];
        const wanted = pageInput.value || String(stored ? stored.page : 0);
        if (!pages.length) {
          message.textContent = image ? texts.effectNoPage : '';
          settings.hidden = true;
          return;
        }
        pageInput.textContent = '';
        pages.forEach((page, index) => {
          const option = document.createElement('option');
          option.value = String(index);
          option.textContent = `${texts.effectPage} ${index + 1}`;
          pageInput.appendChild(option);
        });
        pageInput.value = pages[Number(wanted)] ? wanted : '0';
        refresh();
      });
    }

    // Tant que les planches ne sont pas chargées, enregistrer garde l’effet tel quel.
    fileInput.value = stored ? stored.file : '';
    if (stored) {
      pageInput.add(new Option(`${texts.effectPage} ${stored.page + 1}`, String(stored.page)));
    }
    topInput.value = String(stored ? stored.top : 0);
    animationInput.value = stored ? stored.animation : 'apparition';
    secondsInput.value = String(stored ? stored.duration / 1000 : 3);
    syncDuration();

    find('.indice-effet-choisir').addEventListener('click', () => source.click());
    find('.indice-effet-retirer').addEventListener('click', () => {
      image = null;
      message.textContent = '';
      refresh();
      host.dispatchEvent(new Event('input', { bubbles: true }));
    });
    source.addEventListener('change', () => {
      const file = source.files[0];
      source.value = '';
      if (!file) {
        return;
      }
      message.textContent = texts.loading;
      post('indice_effet_televerser', { image: file })
        .then((res) => {
          if (!res.success) {
            message.textContent = texts.effectErrors[res.data] || texts.effectErrors.autre;
            return;
          }
          message.textContent = '';
          image = res.data;
          const page = currentPage();
          const height = page ? (page.height * 1380) / page.width : 0;
          if (Math.abs(height - image.source_height) < 3) {
            topInput.value = String(image.offset);
          }
          refresh();
          host.dispatchEvent(new Event('input', { bubbles: true }));
        })
        .catch(() => {
          message.textContent = texts.effectErrors.autre;
        });
    });
    pageInput.addEventListener('change', refresh);
    topInput.addEventListener('input', () => showEffect(false));
    secondsInput.addEventListener('input', syncDuration);
    find('.indice-effet-voir').addEventListener('click', () => showEffect(true));

    find('.indice-effet-choisir').disabled = !riddleId;
    const ready = loadPages(riddleId);
    return { loadPages, ready };
  }

  window.IndiceEffet = { create };
})();
