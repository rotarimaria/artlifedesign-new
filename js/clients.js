(() => {
  const rows = [...document.querySelectorAll('[data-clients-row]')];
  if (!rows.length) return;

  const escapeHtml = (value) => String(value ?? '').replace(/[&<>'"]/g, (char) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;'
  })[char]);

  const repeatToFill = (items, minimum = 18) => {
    if (!items.length) return [];
    const result = [];
    while (result.length < Math.max(minimum, items.length)) result.push(...items);
    return result;
  };

  const getLogoWidth = (img) => {
    const h = window.matchMedia("(max-width: 760px)").matches ? 62 : 82;
    const naturalW = img.naturalWidth || h * 2;
    const naturalH = img.naturalHeight || h;
    const ratio = naturalW / Math.max(1, naturalH);
    return Math.round(Math.max(110, Math.min(280, h * ratio)));
  };

  const applyNaturalWidths = (row) => {
    row.querySelectorAll('.client-logo').forEach((card) => {
      const img = card.querySelector('img');
      if (!img) return;
      const apply = () => card.style.setProperty('--logo-w', `${getLogoWidth(img)}px`);
      if (img.complete && img.naturalWidth) apply();
      else img.addEventListener('load', apply, { once: true });
    });
  };

  const renderRow = (row, items) => {
    if (!items.length) return;
    const repeated = repeatToFill(items);
    const html = repeated.map((item) => {
      const manual = item.fit === 'cover';
      const x = Number(item.x ?? 50);
      const y = Number(item.y ?? 50);
      const zoom = Number(item.zoom ?? 1);
      const rotation = Number(item.rotation ?? 0);

      return `
        <div class="client-logo">
          <div class="client-logo-inner">
            <img src="${escapeHtml(item.src)}" alt="${escapeHtml(item.alt || item.name)}" loading="lazy"
              style="${manual
                ? `object-fit:contain;object-position:${x}% ${y}%;transform:scale(${zoom}) rotate(${rotation}deg)`
                : 'object-fit:contain;object-position:center;transform:none'}">
          </div>
        </div>`;
    }).join('');

    const tracks = row.querySelectorAll('.clients-track');
    tracks.forEach((track, index) => {
      track.innerHTML = html;
      if (index > 0) track.setAttribute('aria-hidden', 'true');
    });
    applyNaturalWidths(row);
  };

  const setupMotion = (row) => {
    if (row.dataset.motionReady === '1') return;
    row.dataset.motionReady = '1';

    const direction = row.classList.contains('clients-row-right') ? 1 : -1;
    const speed = 34; // pixeli/secundă
    let offset = 0;
    let last = performance.now();
    let paused = false;
    let dragging = false;
    let pointerId = null;
    let startX = 0;
    let startOffset = 0;

    const trackWidth = () => row.querySelector('.clients-track')?.getBoundingClientRect().width || 1;
    const normalize = () => {
      const width = trackWidth();
      if (width <= 1) return;
      while (offset <= -width) offset += width;
      while (offset >= 0) offset -= width;
    };

    // Pornim din interiorul benzii, nu exact la punctul de îmbinare dintre copii.
    requestAnimationFrame(() => {
      const width = trackWidth();
      offset = direction > 0 ? -(width * 0.62) : -(width * 0.18);
      normalize();
      row.style.transform = `translate3d(${offset}px,0,0)`;
    });

    const frame = (now) => {
      const dt = Math.min(40, now - last) / 1000;
      last = now;
      if (!paused && !dragging) {
        offset += direction * speed * dt;
        normalize();
      }
      row.style.transform = `translate3d(${offset}px,0,0)`;
      requestAnimationFrame(frame);
    };
    requestAnimationFrame(frame);


    row.addEventListener('pointerdown', (event) => {
      if (event.pointerType === 'mouse' && event.button !== 0) return;
      dragging = true;
      paused = true;
      pointerId = event.pointerId;
      startX = event.clientX;
      startOffset = offset;
      row.classList.add('is-dragging');
      row.setPointerCapture?.(pointerId);
    });

    row.addEventListener('pointermove', (event) => {
      if (!dragging || event.pointerId !== pointerId) return;
      offset = startOffset + (event.clientX - startX);
      normalize();
    });

    const stopDrag = (event) => {
      if (!dragging || (event.pointerId != null && event.pointerId !== pointerId)) return;
      dragging = false;
      row.classList.remove('is-dragging');
      if (pointerId != null && row.hasPointerCapture?.(pointerId)) row.releasePointerCapture(pointerId);
      pointerId = null;
      paused = false;
    };

    row.addEventListener('pointerup', stopDrag);
    row.addEventListener('pointercancel', stopDrag);
  };

  const initialize = () => {
    rows.forEach((row) => {
      applyNaturalWidths(row);
      setupMotion(row);
    });
  };

  fetch('api/clients.php', { cache: 'default' })
    .then((response) => response.ok ? response.json() : Promise.reject())
    .then((data) => {
      if (data?.ok && Array.isArray(data.clients) && data.clients.length) {
        rows.forEach((row) => {
          const number = Number(row.dataset.clientsRow || 1);
          renderRow(row, data.clients.filter((client) => Number(client.row) === number));
        });
      }
      requestAnimationFrame(initialize);
    })
    .catch(() => requestAnimationFrame(initialize));
})();
