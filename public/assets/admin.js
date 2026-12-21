// Baselayer admin: four custom elements around forms that work without them.
// The script starts no request and writes text through textContent only.

class SortList extends HTMLElement {
  connectedCallback() {
    const list = this.querySelector('ul');
    const form = this.querySelector(':scope > form');
    if (!list || !form || list.children.length < 2) return;
    let row = null;
    let before = [];
    const end = () => {
      row.classList.remove('dragging');
      row = null;
    };
    this.addEventListener('pointerdown', (event) => {
      const grip = event.target.closest('.grip');
      if (!grip || event.button !== 0 || row) return;
      event.preventDefault();
      row = grip.closest('li');
      before = [...list.children];
      row.classList.add('dragging');
      // The capture sits on this element: one on the row is lost when the row moves.
      this.setPointerCapture(event.pointerId);
    });
    this.addEventListener('pointermove', (event) => {
      if (!row) return;
      const next = [...list.children].find((other) => {
        const box = other.getBoundingClientRect();
        return other !== row && event.clientY < box.top + box.height / 2;
      }) ?? null;
      if (next !== row.nextElementSibling) list.insertBefore(row, next);
      // The page follows a row dragged to its edge.
      row.scrollIntoView({ block: 'nearest' });
    });
    this.addEventListener('pointerup', () => {
      if (!row) return;
      end();
      // The hidden id of each row belongs to the form, so the form posts the rows as they stand.
      if ([...list.children].some((item, index) => item !== before[index])) form.requestSubmit();
    });
    this.addEventListener('pointercancel', () => {
      if (!row) return;
      end();
      list.append(...before);
    });
  }
}

class ImagePreview extends HTMLElement {
  connectedCallback() {
    const input = this.querySelector('input[type=file]');
    if (!input) return;
    let img = this.querySelector('img.preview');
    const stored = img?.src ?? '';
    let chosen = '';
    // This listener sits below the form, so it runs before the one of entry-preview.
    this.addEventListener('change', () => {
      const file = input.files[0];
      URL.revokeObjectURL(chosen);
      chosen = file?.type.startsWith('image/') ? URL.createObjectURL(file) : '';
      if (!img) {
        img = document.createElement('img');
        img.className = 'preview';
        img.alt = '';
        input.before(img);
      }
      img.hidden = chosen === '' && stored === '';
      if (!img.hidden) img.src = chosen || stored;
      if (file) this.shrink(input, file);
    });
  }

  // A phone photo over the host's upload limit is redrawn smaller. Save never waits for it:
  // until the redrawn file is in the input, the form sends the original.
  shrink(input, file) {
    if (file.type !== 'image/jpeg' || file.size <= 2 * 1024 * 1024) return;
    createImageBitmap(file, { imageOrientation: 'from-image' }).then((bitmap) => {
      const scale = Math.min(1, 2560 / Math.max(bitmap.width, bitmap.height));
      const canvas = document.createElement('canvas');
      canvas.width = Math.round(bitmap.width * scale);
      canvas.height = Math.round(bitmap.height * scale);
      canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
      canvas.toBlob((blob) => {
        if (!blob || blob.size >= file.size || input.files[0] !== file) return;
        const data = new DataTransfer();
        data.items.add(new File([blob], file.name, { type: 'image/jpeg', lastModified: file.lastModified }));
        input.files = data.files;
      }, 'image/jpeg', 0.9);
      bitmap.close();
    }).catch(() => {});
  }
}

// The name of the linked website, as the public card prints it; the typed address when it does not parse.
function linkHost(link) {
  const direct = /^(mailto|tel):(.*)$/i.exec(link);
  if (direct) return direct[2];
  // As safe_url() reads it: without a scheme, an @ and no slash make an e-mail address.
  if (!/^[a-z][a-z0-9+.-]*:/i.test(link) && link.includes('@') && !link.includes('/')) return link;
  try {
    return new URL(/^[a-z][a-z0-9+.-]*:/i.test(link) ? link : 'https://' + link).hostname.replace(/^www\./, '') || link;
  } catch {
    return link;
  }
}

class EntryPreview extends HTMLElement {
  connectedCallback() {
    const form = this.closest('form');
    const card = this.querySelector('.card');
    if (!form || !card) return;
    const img = document.createElement('img');
    img.alt = '';
    card.prepend(img);
    const line = this.querySelector('[data-link]');
    const value = (name) => form.elements[name]?.value.trim() ?? '';
    const update = () => {
      for (const part of this.querySelectorAll('[data-show]')) {
        part.textContent = value(part.dataset.show);
        part.hidden = part.textContent === '';
      }
      if (line) {
        // The public card prints the line only for an entry without a page.
        const link = value('link');
        line.hidden = link === '' || !(value('click') === 'link' || value('text') === '');
        line.textContent = (value('label') || linkHost(link)) + ' →';
      }
      const source = form.querySelector('image-preview img:not([hidden])');
      // A new upload wins over the tick, as it does on the server.
      const removed = form.elements.removeImage?.checked && !source?.src.startsWith('blob:');
      img.hidden = !source || removed;
      if (!img.hidden) img.src = source.src;
    };
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
  }
}

class DesignPreview extends HTMLElement {
  connectedCallback() {
    const mini = this.querySelector('.mini');
    const hint = this.querySelector('[data-contrast]');
    if (!mini || !hint) return;
    const checked = (name) => this.querySelector(`[name=${name}]:checked`);
    const luminance = (hex) => [1, 3, 5].reduce((sum, at, index) => {
      const c = parseInt(hex.slice(at, at + 2), 16) / 255;
      return sum + [0.2126, 0.7152, 0.0722][index] * (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4);
    }, 0);
    const update = () => {
      const look = checked('theme')?.dataset ?? {};
      const own = checked('colors')?.value === 'own';
      const color = (name) => (own ? this.querySelector(`[name=${name}]`).value : look[name]) ?? '';
      for (const name of ['bg', 'fg', 'accent']) mini.style.setProperty('--p-' + name, color(name));
      mini.style.setProperty('--p-text', checked('font')?.dataset.stack ?? look.text ?? '');
      this.querySelector('[data-as-theme]')?.setAttribute('font-family', look.text ?? '');
      hint.hidden = !own;
      if (!own) return;
      const [light, dark] = [luminance(color('bg')), luminance(color('fg'))].sort((a, b) => b - a);
      const low = (light + 0.05) / (dark + 0.05) < 4.5;
      hint.textContent = low ? hint.dataset.low : hint.dataset.ok;
      hint.classList.toggle('error', low);
    };
    this.addEventListener('input', update);
    this.addEventListener('change', (event) => {
      // Own colours start from the theme just picked; stored own colours stay.
      if (event.target.name === 'theme' && checked('colors')?.value !== 'own') {
        for (const name of ['bg', 'fg', 'accent']) this.querySelector(`[name=${name}]`).value = event.target.dataset[name];
      }
      update();
    });
    update();
  }
}

customElements.define('sort-list', SortList);
customElements.define('image-preview', ImagePreview);
customElements.define('entry-preview', EntryPreview);
customElements.define('design-preview', DesignPreview);
