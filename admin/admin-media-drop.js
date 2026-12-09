(() => {
  const fileInputs = [...document.querySelectorAll('input[type="file"]')];

  const targetFor = input =>
    input.closest('[data-media-card]')?.querySelector('[data-media-preview], [data-drop-zone]') ||
    input.closest('.media-slot') ||
    input.closest('.client-card') ||
    input.closest('.field') ||
    input.parentElement;

  const accepts = (input, file) => {
    const accept = (input.getAttribute('accept') || '').toLowerCase();
    if (!accept) return true;
    if (accept.includes('image/*') && file.type.startsWith('image/')) return true;
    if (accept.includes('video/') && file.type.startsWith('video/')) return true;
    const ext = '.' + (file.name.split('.').pop() || '').toLowerCase();
    return accept.split(',').map(v => v.trim()).some(v => v === ext || v === file.type.toLowerCase());
  };

  fileInputs.forEach(input => {
    const zone = targetFor(input);
    if (!zone || zone.dataset.globalDropReady === '1') return;
    zone.dataset.globalDropReady = '1';
    zone.classList.add('admin-file-drop');

    ['dragenter','dragover'].forEach(type => zone.addEventListener(type, e => {
      e.preventDefault(); e.stopPropagation();
      zone.classList.add('is-drag-over');
      if (e.dataTransfer) e.dataTransfer.dropEffect = 'copy';
    }));
    ['dragleave','dragend'].forEach(type => zone.addEventListener(type, e => {
      e.preventDefault(); e.stopPropagation();
      zone.classList.remove('is-drag-over');
    }));
    zone.addEventListener('drop', e => {
      e.preventDefault(); e.stopPropagation();
      zone.classList.remove('is-drag-over');
      const file = [...(e.dataTransfer?.files || [])].find(f => accepts(input, f));
      if (!file) return;
      const dt = new DataTransfer(); dt.items.add(file); input.files = dt.files;
      input.dispatchEvent(new Event('change', {bubbles:true}));
    });
  });
})();
