(() => {
  const list = document.querySelector("#servicesSortList");
  const csrf = document.querySelector("#serviceReorderCsrf");
  const status = document.querySelector("#serviceSortStatus");
  if (!list || !csrf) return;

  let dragging = null;
  let saving = false;

  const items = () => [...list.querySelectorAll("[data-service-sort-item]")];

  function updatePositions() {
    items().forEach((item, index) => {
      const position = item.querySelector("[data-service-position]");
      if (position) position.textContent = String(index + 1).padStart(2, "0");
    });
  }

  function setStatus(text, type = "") {
    if (!status) return;
    status.textContent = text;
    status.className = `service-sort-status${type ? ` is-${type}` : ""}`;
  }

  async function saveOrder() {
    if (saving) return;
    saving = true;
    setStatus("Se salvează ordinea…");

    const body = new URLSearchParams();
    body.set("csrf_token", csrf.value);
    body.set("ids", JSON.stringify(items().map(item => Number(item.dataset.serviceId))));

    try {
      const response = await fetch("../reorder-services.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8" },
        body: body.toString(),
        cache: "no-store"
      });
      const payload = await response.json();
      if (!response.ok || !payload.ok) throw new Error(payload.message || "Ordinea nu a putut fi salvată.");

      updatePositions();
      // Actualizează și valorile ascunse folosite la editare.
      items().forEach((item, index) => {
        const input = item.querySelector('input[name="sort_order"]');
        if (input) input.value = String((index + 1) * 10);
      });
      setStatus("Ordinea a fost salvată automat.", "success");
      window.setTimeout(() => setStatus(""), 1800);
    } catch (error) {
      setStatus(error.message || "Ordinea nu a putut fi salvată.", "error");
    } finally {
      saving = false;
    }
  }

  list.addEventListener("pointerdown", event => {
    const handle = event.target.closest("[data-service-drag-handle]");
    if (!handle) return;

    const item = handle.closest("[data-service-sort-item]");
    if (!item) return;

    event.preventDefault();
    dragging = item;
    item.classList.add("is-dragging");
    handle.setPointerCapture?.(event.pointerId);
  });

  list.addEventListener("pointermove", event => {
    if (!dragging) return;

    const over = document.elementFromPoint(event.clientX, event.clientY)?.closest("[data-service-sort-item]");
    items().forEach(item => item.classList.toggle("is-drag-over", item === over && item !== dragging));
    if (!over || over === dragging || over.parentElement !== list) return;

    const rect = over.getBoundingClientRect();
    const after = event.clientY > rect.top + rect.height / 2;
    list.insertBefore(dragging, after ? over.nextSibling : over);
    updatePositions();
  });

  async function finishDrag() {
    if (!dragging) return;
    dragging.classList.remove("is-dragging");
    items().forEach(item => item.classList.remove("is-drag-over"));
    dragging = null;
    await saveOrder();
  }

  list.addEventListener("pointerup", finishDrag);
  list.addEventListener("pointercancel", finishDrag);

  // Împiedică deschiderea cardului atunci când se apasă pe mânerul de mutare.
  list.addEventListener("click", event => {
    if (event.target.closest("[data-service-drag-handle]")) event.preventDefault();
  });
})();
