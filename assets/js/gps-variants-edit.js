/**
 * Variantes GPS : une fiche par zone au lieu d'un texte à écrire.
 * Le champ « gps_variants » (caché) reste la seule valeur enregistrée :
 * coordonnées | rayon | [délai |] message, une variante par ligne.
 */
document.addEventListener('DOMContentLoaded', () => {
  const texts = {
    center: 'Centre (latitude longitude)',
    radius: 'Rayon en mètres',
    message: 'Message affiché au joueur',
    delay: 'Relancer le délai entre deux essais, comme une mauvaise réponse',
    add: 'Ajouter une variante',
    remove: 'Retirer la variante',
    ...(window.GpsVariantsEdit?.texts || {})
  };

  const parseLine = line => {
    const [center = '', radius = '', ...rest] = line.split('|');
    const delay = rest.length > 1 && /^d[ée]lai$/i.test(rest[0].trim());
    return {
      center: center.trim(),
      radius: radius.trim(),
      delay,
      message: (delay ? rest.slice(1) : rest).join('|').trim()
    };
  };

  document.querySelectorAll('textarea[name="gps_variants"]').forEach(source => {
    const form = source.closest('form');
    const editor = document.createElement('div');
    editor.className = 'gps-variants';
    const list = document.createElement('div');
    list.className = 'gps-variants__list';
    const addButton = document.createElement('button');
    addButton.type = 'button';
    addButton.className = 'gps-variants__add';
    addButton.innerHTML = '<i class="fa-solid fa-plus" aria-hidden="true"></i> ';
    addButton.append(texts.add);
    addButton.disabled = source.disabled;
    editor.append(list, addButton);
    source.hidden = true;
    source.after(editor);
    if (source.id) form?.querySelector(`label[for="${source.id}"]`)?.removeAttribute('for');

    // Sans « name » : seul le champ caché part à l'enregistrement.
    const store = () => {
      source.value = [...list.children].map(card => {
        const read = field => card.querySelector(`[data-field="${field}"]`).value.trim();
        const [center, radius, message] = ['center', 'radius', 'message'].map(read);
        const delay = card.querySelector('[data-field="delay"]').checked;
        if (radius === '' && message === '') return '';
        return [center, radius, ...(delay ? ['délai'] : []), message].join(' | ');
      }).filter(Boolean).join('\n');
      source.dispatchEvent(new Event('input', { bubbles: true }));
    };

    const addCard = variant => {
      const card = document.createElement('div');
      card.className = 'gps-variants__card';
      const field = (name, type, value) => {
        const label = document.createElement('label');
        label.className = `gps-variants__field gps-variants__field--${name}`;
        const input = document.createElement('input');
        input.type = type;
        input.dataset.field = name;
        input.disabled = source.disabled;
        if (type === 'checkbox') input.checked = value;
        else input.value = value;
        if (type === 'number') {
          input.min = '1';
          input.max = '100000';
        }
        const caption = document.createElement('span');
        caption.textContent = texts[name];
        label.append(...(type === 'checkbox' ? [input, caption] : [caption, input]));
        input.addEventListener(type === 'checkbox' ? 'change' : 'input', event => {
          event.stopPropagation();
          store();
        });
        return label;
      };
      const removeButton = document.createElement('button');
      removeButton.type = 'button';
      removeButton.className = 'gps-variants__remove';
      removeButton.textContent = '×';
      removeButton.title = texts.remove;
      removeButton.setAttribute('aria-label', texts.remove);
      removeButton.disabled = source.disabled;
      removeButton.addEventListener('click', () => {
        card.remove();
        store();
        addButton.focus();
      });
      card.append(
        field('center', 'text', variant.center),
        field('radius', 'number', variant.radius),
        field('message', 'text', variant.message),
        field('delay', 'checkbox', variant.delay),
        removeButton
      );
      list.append(card);
      return card;
    };

    const render = () => {
      list.replaceChildren();
      source.value.split(/\r?\n/).filter(line => line.trim() !== '')
        .forEach(line => addCard(parseLine(line)));
    };

    addButton.addEventListener('click', () => {
      // Le plus souvent, la zone entoure la bonne réponse : son centre est proposé.
      const center = form?.querySelector('[name="gps_coordinates"]')?.value.trim() || '';
      const card = addCard({ center, radius: '', message: '', delay: false });
      card.querySelector(`[data-field="${center ? 'radius' : 'center'}"]`).focus();
    });

    // Les deux éditeurs remplissent le champ par script : ils préviennent par cet événement.
    source.addEventListener('gps-variants:loaded', render);
    form?.addEventListener('reset', () => window.setTimeout(render, 0));
    render();
  });
});
