document.addEventListener("DOMContentLoaded", async () => {
  let works = [];
  let services = [];

  // Se încarcă datele necesare din API.
  async function load(url, key) {
    try {
      const sep = url.includes("?") ? "&" : "?";
      const response = await fetch(url, { cache: "default" });
      const payload = await response.json();
      if (!response.ok || !payload.ok || !Array.isArray(payload[key])) {
        throw new Error(payload.message || `HTTP ${response.status}`);
      }
      return payload[key];
    } catch (error) {
      console.error(`${url}:`, error);
      return [];
    }
  }

  [works, services] = await Promise.all([
    load("api/projects.php", "projects"),
    load("api/services.php", "services")
  ]);

  const $ = (selector) => document.querySelector(selector);
  const $$ = (selector) => document.querySelectorAll(selector);

  const navbar = $("#navbarTop");
  const scrollProgress = $("#scrollProgress");
  const navMenu = $("#navMenu");
  const navLinksWrap = $("#navLinksWrap");

  function showToast(text, type = "success") {
    const toast = $("#siteToast");
    if (!toast) return;

    toast.textContent = text;
    toast.className = `site-toast show ${type}`;

    setTimeout(() => {
      toast.className = "site-toast";
    }, 2500);
  }

  function handleScroll() {
    const top = window.scrollY;
    const height = document.documentElement.scrollHeight - window.innerHeight;
    const percent = height > 0 ? (top / height) * 100 : 0;

    if (navbar) navbar.classList.toggle("nav-scrolled", top > 40);
    if (scrollProgress) scrollProgress.style.setProperty("--scroll-progress", percent + "%");

    let current = "";

    $$("section[id]").forEach((section) => {
      const sectionTop = section.offsetTop - 130;

      if (top >= sectionTop && top < sectionTop + section.offsetHeight) {
        current = section.id;
      }
    });

    $$(".nav-link").forEach((link) => {
      const href = link.getAttribute("href");

      if (href && href.startsWith("#")) {
        link.classList.toggle("active", href === `#${current}`);
      }
    });
  }

  window.addEventListener("scroll", handleScroll);
  handleScroll();

  if (navMenu && navLinksWrap) {
    navMenu.addEventListener("click", () => {
      const open = navLinksWrap.classList.toggle("active");
      navMenu.setAttribute("aria-expanded", String(open));
    });
  }

  $$('a[href^="#"]').forEach((link) => {
    link.addEventListener("click", (event) => {
      const target = $(link.getAttribute("href"));
      if (!target) return;

      event.preventDefault();

      window.scrollTo({
        top: target.offsetTop - 78,
        behavior: "smooth"
      });

      if (navLinksWrap) navLinksWrap.classList.remove("active");
      if (navMenu) navMenu.setAttribute("aria-expanded", "false");
    });
  });


  async function copyText(value) {
    if (!value) return;

    try {
      await navigator.clipboard.writeText(value);
      showToast("Textul a fost copiat.", "success");
    } catch {
      showToast("Nu s-a putut copia textul.", "error");
    }
  }

  document.addEventListener("click", (event) => {
    const copyButton = event.target.closest(".copy-text");
    if (!copyButton) return;

    copyText(copyButton.dataset.copy);
  });

  function selectService(serviceName) {
    const select = $('select[name="serviciu"]');
    if (!select || !serviceName) return;

    [...select.options].forEach((option) => {
      option.selected = option.value === serviceName;
    });
  }

  const serviceFromUrl = new URLSearchParams(window.location.search).get("service");
  const storedOfferService = sessionStorage.getItem("artlifeOfferService") || "";
  const requestedOfferService = serviceFromUrl || storedOfferService;

  if (requestedOfferService) {
    selectService(requestedOfferService);
  }

  document.addEventListener("click", (event) => {
    const button = event.target.closest("[data-order-service]");
    if (!button) return;

    // Rândurile serviciilor deschid detaliile, nu formularul.
    if (button.closest("[data-service-card]")) return;

    event.preventDefault();

    const service = button.dataset.orderService || "";
    const contact = $("#contact");
    const modal = $("#galleryModal");

    if (modal && modal.classList.contains("active")) {
      closeGallery();
    }

    if (contact) {
      selectService(service);
      contact.scrollIntoView({ behavior: "smooth", block: "start" });
    } else {
      sessionStorage.setItem("artlifeOfferService", service);
      window.location.assign(`index.html?service=${encodeURIComponent(service)}#contact`);
    }
  });

  function escapeHTML(value = "") {
    return String(value)
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;")
      .replaceAll("'", "&#039;");
  }

  // Se pregătesc separat ajustările pentru card și modal.
  function projectMediaStyle(media = {}, mode = "detail") {
    const card = mode === "card";
    const x = Number(card ? (media.cardCropX ?? media.cropX ?? 50) : (media.cropX ?? 50));
    const y = Number(card ? (media.cardCropY ?? media.cropY ?? 50) : (media.cropY ?? 50));
    const zoom = Number(card ? (media.cardZoom ?? media.zoom ?? 1) : (media.zoom ?? 1));
    const fit = card ? (media.cardFit ?? media.fit ?? "contain") : (media.fit ?? "contain");
    const rotation = Number(card ? (media.cardRotation ?? media.rotation ?? 0) : (media.rotation ?? 0));

    return [
      `object-fit:${fit === "cover" ? "cover" : "contain"}!important`,
      `object-position:center!important`,
      `transform:translate(calc(50% - ${x}%),calc(50% - ${y}%)) rotate(${rotation}deg) scale(${zoom})!important`,
      `transform-origin:center!important`
    ].join(";");
  }

  // Se aplică ajustarea direct pe element, peste regulile vechi din CSS.
  function applyProjectMediaStyle(element, media, mode = "detail") {
    if (!element) return;

    const card = mode === "card";
    const x = Number(card ? (media.cardCropX ?? media.cropX ?? 50) : (media.cropX ?? 50));
    const y = Number(card ? (media.cardCropY ?? media.cropY ?? 50) : (media.cropY ?? 50));
    const zoom = Number(card ? (media.cardZoom ?? media.zoom ?? 1) : (media.zoom ?? 1));
    const fit = card ? (media.cardFit ?? media.fit ?? "contain") : (media.fit ?? "contain");
    const rotation = Number(card ? (media.cardRotation ?? media.rotation ?? 0) : (media.rotation ?? 0));

    element.style.setProperty("object-fit", fit === "cover" ? "cover" : "contain", "important");
    element.style.setProperty("object-position", "center", "important");
    element.style.setProperty(
      "transform",
      `translate(calc(50% - ${x}%),calc(50% - ${y}%)) rotate(${rotation}deg) scale(${zoom})`,
      "important"
    );
    element.style.setProperty("transform-origin", "center", "important");
  }

  function cardMediaHTML(work) {
    const media = work.media?.[0];

    if (!media?.src) {
      return `<div class="public-media-placeholder">Fără media</div>`;
    }

    const style = projectMediaStyle(media, "card");
    const src = escapeHTML(media.src);
    const title = escapeHTML(work.title);

    if (media.type === "video") {
      return `<video src="${src}" muted loop autoplay playsinline preload="metadata"
        style="${style}" aria-label="${title}"></video>`;
    }

    return `<img src="${src}" alt="${title}" loading="lazy" decoding="async"
      style="${style}">`;
  }

  function workCard(work, isHome = false, workIndex = -1) {
    const orderHref = isHome
      ? "#contact"
      : `index.html?service=${encodeURIComponent(work.service)}#contact`;

    const examplesHref =
      work.category === "laser"
        ? "lucrari.html?search=plotter&from=works"
        : `lucrari.html?filter=${encodeURIComponent(work.category)}&from=works`;

    const encodedMedia = encodeURIComponent(
      JSON.stringify(work.media || [])
    );

    const safeTitle = escapeHTML(work.title);
    const safeService = escapeHTML(work.service);
    const safeCategory = escapeHTML(work.category);
    const safeSearch = escapeHTML(work.search);
    const safeDesc = escapeHTML(work.desc);
    const safeTags = escapeHTML(work.tags);
    const mediaHTML = cardMediaHTML(work);

    const shortService = escapeHTML(
      String(work.service || "").replace(
        "Litere în volum & Standuri",
        "Litere & Standuri"
      )
    );

    const commonData = `
      data-category="${safeCategory}"
      data-media="${encodedMedia}"
      data-title="${safeTitle}"
      data-service="${safeService}"
      data-desc="${safeDesc}"
      data-tags="${safeTags}"
      data-work-index="${workIndex}"
    `;

    if (isHome) {
      return `
        <article
          class="work-card reveal"
          data-category="${safeCategory}"
          data-search="${safeSearch}"
        >
          <button
            class="work-img gallery-item"
            type="button"
            ${commonData}
            aria-label="Deschide proiectul ${safeTitle}"
          >
            ${mediaHTML}

            ${(() => {
              const settings = window.__artlifeHomepageSettings || {};
              const badgeText = String(settings.works_badge_text ?? "NOU").trim();
              const badgeVisible = settings.works_badge_visible !== false && badgeText !== "";
              return `<span class="work-new-badge"${badgeVisible ? "" : " hidden"}><span class="ald-new-word">${escapeHTML(badgeText)}</span></span>`;
            })()}

            <div class="media-overlay" aria-hidden="true">
              <i class="bi bi-arrows-fullscreen"></i>
              <small>Vezi proiectul</small>
            </div>
          </button>

          <div class="work-info">
            <small>${safeService}</small>
            <h3>${safeTitle}</h3>

            <div class="work-actions work-actions-double">
              <a
                href="${orderHref}"
                class="work-order-btn work-order-primary"
                data-order-service="${safeService}"
              >
                Cere ofertă
                <i class="bi bi-arrow-up-right"></i>
              </a>

              <a
                href="${examplesHref}"
                class="work-order-btn work-order-secondary"
              >
                Vezi exemple
                <i class="bi bi-arrow-up-right"></i>
              </a>
            </div>
          </div>
        </article>
      `;
    }

    return `
      <article
        class="portfolio-card reveal"
        data-category="${safeCategory}"
        data-search="${safeSearch}"
      >
        <button
          class="portfolio-media gallery-item"
          type="button"
          ${commonData}
          aria-label="Deschide proiectul ${safeTitle}"
        >
          ${mediaHTML}
          <span class="card-hover-project" aria-hidden="true">
            <strong>Vezi proiectul</strong>
            <i class="bi bi-arrow-up-right"></i>
          </span>

        </button>

        <div class="portfolio-content">
          <small>${safeService}</small>
          <h3>${safeTitle}</h3>

          <div class="portfolio-card-actions">
            <a
              href="${orderHref}"
              class="portfolio-action portfolio-action-primary"
              data-order-service="${safeService}"
            >
              Cere ofertă
              <i class="bi bi-arrow-up-right"></i>
            </a>

            <button
              type="button"
              class="portfolio-action portfolio-action-secondary"
              data-open-card-work
            >
              Vezi proiectul
              <i class="bi bi-arrow-right"></i>
            </button>
          </div>
        </div>
      </article>
    `;
  }

  const homeGrid = $("#homeWorksGrid");
  const portfolioGrid = $("#portfolioGrid");

  if (homeGrid) {
    homeGrid.innerHTML = works.slice(0, 4).map((work, index) => workCard(work, true, index)).join("");
  }


  function initMobileWorksCarousel() {
    const grid = $("#homeWorksGrid");
    if (!grid) return;

    const mq = window.matchMedia("(max-width: 760px)");

    let rafId = null;
    let resumeTimer = null;
    let paused = false;
    let cycleWidth = 0;
    let lastTime = 0;

    function originalCards() {
      return [
        ...grid.querySelectorAll(
          ".work-card:not([data-carousel-clone])"
        )
      ];
    }

    function cloneCards() {
      return [
        ...grid.querySelectorAll("[data-carousel-clone]")
      ];
    }

    function removeClones() {
      cloneCards().forEach((clone) => clone.remove());
    }

    function measureCycle() {
      const firstOriginal = originalCards()[0];
      const firstClone = cloneCards()[0];

      if (!firstOriginal || !firstClone) {
        cycleWidth = 0;
        return;
      }

      cycleWidth =
        firstClone.getBoundingClientRect().left -
        firstOriginal.getBoundingClientRect().left;
    }

    function buildLoop() {
      removeClones();

      const cards = originalCards();
      if (cards.length < 2) return;

      cards.forEach((card, index) => {
        const clone = card.cloneNode(true);

        clone.dataset.carouselClone = "true";
        clone.dataset.carouselSourceIndex = String(index);
        clone.setAttribute("aria-hidden", "true");

        grid.appendChild(clone);
      });

      requestAnimationFrame(measureCycle);
    }

    function stopAnimation() {
      if (rafId) {
        cancelAnimationFrame(rafId);
        rafId = null;
      }
    }

    function frame(time) {
      if (!mq.matches) {
        rafId = null;
        return;
      }

      if (!lastTime) lastTime = time;

      const delta = Math.min(32, time - lastTime);
      lastTime = time;

      if (!paused && cycleWidth > 0) {
        grid.scrollLeft += delta * 0.032;

        if (grid.scrollLeft >= cycleWidth) {
          grid.scrollLeft -= cycleWidth;
        }
      }

      rafId = requestAnimationFrame(frame);
    }

    function startAnimation() {
      stopAnimation();
      lastTime = 0;

      if (!mq.matches || document.hidden) return;

      rafId = requestAnimationFrame(frame);
    }

    function pauseTemporarily() {
      if (!mq.matches) return;

      paused = true;

      if (resumeTimer) {
        clearTimeout(resumeTimer);
      }

      resumeTimer = setTimeout(() => {
        paused = false;
      }, 2200);
    }

    function syncMode() {
      stopAnimation();

      if (mq.matches) {
        grid.classList.add("mobile-two-card-carousel");

        buildLoop();

        requestAnimationFrame(() => {
          grid.scrollLeft = 0;
          measureCycle();
          startAnimation();
        });
      } else {
        grid.classList.remove("mobile-two-card-carousel");

        removeClones();

        grid.scrollLeft = 0;
        cycleWidth = 0;
      }
    }

    grid.addEventListener(
      "touchstart",
      pauseTemporarily,
      { passive: true }
    );

    grid.addEventListener(
      "pointerdown",
      pauseTemporarily,
      { passive: true }
    );

    grid.addEventListener(
      "wheel",
      pauseTemporarily,
      { passive: true }
    );

    grid.addEventListener(
      "scroll",
      () => {
        if (
          mq.matches &&
          cycleWidth > 0 &&
          grid.scrollLeft >= cycleWidth
        ) {
          grid.scrollLeft -= cycleWidth;
        }
      },
      { passive: true }
    );

    document.addEventListener(
      "visibilitychange",
      () => {
        if (document.hidden) {
          stopAnimation();
        } else {
          startAnimation();
        }
      }
    );

    window.addEventListener("resize", () => {
      if (!mq.matches) return;

      requestAnimationFrame(measureCycle);
    });

    if (mq.addEventListener) {
      mq.addEventListener("change", syncMode);
    } else {
      mq.addListener(syncMode);
    }

    syncMode();
  }

  initMobileWorksCarousel();


  function revealOnScroll() {
    const items = $$(".reveal");

    if (!("IntersectionObserver" in window)) {
      items.forEach((item) => item.classList.add("visible"));
      return;
    }

    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;

        entry.target.classList.add("visible");
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.15 });

    items.forEach((item) => observer.observe(item));
  }

  function serviceMediaStyle(media = {}) {
    return [
      `--crop-x:${Number(media.cropX ?? 50)}%`,
      `--crop-y:${Number(media.cropY ?? 50)}%`,
      `--crop-zoom:${Number(media.zoom ?? 1)}`,
      `--crop-fit:${media.fit === "contain" ? "contain" : "cover"}`,
      `--crop-rotation:${Number(media.rotation ?? 0)}deg`
    ].join(";");
  }

  // Se generează serviciile din BD.
  function renderDynamicServices() {
    if (!services.length) return;

    const serviceTabs = $(".services-tabs");
    const serviceList = $(".services-list");
    const detailWrap = $("#serviceDetailsWrap");
    const portfolioFilters = $(".portfolio-filters");
    const contactSelect = $('select[name="serviciu"]');

    if (serviceTabs) {
      serviceTabs.innerHTML =
        `<button class="service-filter active" type="button" data-service="all">Toate</button>` +
        services.map(s =>
          `<button class="service-filter" type="button" data-service="${escapeHTML(s.slug)}">${escapeHTML(s.name)}</button>`
        ).join("");
    }

    if (serviceList) {
      serviceList.innerHTML = services.map((s,i) => `
        <article
          class="service-card-row reveal"
          data-service-card="${escapeHTML(s.slug)}"
          data-open-service="${escapeHTML(s.slug)}"
          data-search-service="${escapeHTML(`${s.name} ${s.cardTitle} ${s.cardText}`)}"
          role="button"
          tabindex="0"
        >
          <span class="service-index">${String(i+1).padStart(2,"0")}</span>

          <a href="#serviceDetailsWrap" class="service-copy service-open-detail" data-open-service="${escapeHTML(s.slug)}">
            <small>${escapeHTML(s.name)}</small>
            <h3>${escapeHTML(s.cardTitle)}</h3>
            <p>${escapeHTML(s.cardText)}</p>
          </a>

          <a href="lucrari.html?filter=${encodeURIComponent(s.slug)}&from=services" class="service-example">
            Vezi lucrările <i class="bi bi-arrow-up-right"></i>
          </a>
        </article>
      `).join("");
    }

    if (detailWrap) {
      detailWrap.innerHTML = services.map(s => {
        const examples = (s.examples || [])
          .filter(v => String(v).trim())
          .map(v => `<li>${escapeHTML(v)}</li>`)
          .join("");

        const images = (s.images || [])
          .filter(m => m?.src)
          .map(m => `
            <figure>
              <img
                src="${escapeHTML(m.src)}"
                alt="${escapeHTML(s.name)}"
                loading="lazy"
                style="${serviceMediaStyle(m)}"
              >
            </figure>
          `).join("");

        // Exemplele se iau direct din BD.
        return `
          <article class="service-detail-panel" data-service-detail="${escapeHTML(s.slug)}">
            <div class="service-detail-copy">
              <span class="section-label">${escapeHTML(s.name)}</span>
              <h3>${escapeHTML(s.detailTitle)}</h3>
              <p>${escapeHTML(s.detailText)}</p>

              <ul class="service-detail-examples">${examples}</ul>

              <div class="service-detail-actions">
                <a href="lucrari.html?filter=${encodeURIComponent(s.slug)}&from=services" class="btn-ghost btn-arrow">
                  ${escapeHTML(s.btnExamples)} <i class="bi bi-arrow-right"></i>
                </a>

                <a href="#contact" class="btn-main btn-arrow service-to-form" data-order-service="${escapeHTML(s.name)}">
                  ${escapeHTML(s.btnQuote)} <i class="bi bi-arrow-right"></i>
                </a>
              </div>
            </div>

            <div class="service-detail-gallery">${images}</div>
          </article>
        `;
      }).join("");
    }

    if (portfolioFilters) {
      portfolioFilters.innerHTML =
        `<button class="filter-btn active" type="button" data-filter="all">Toate</button>` +
        services.map(s =>
          `<button class="filter-btn" type="button" data-filter="${escapeHTML(s.slug)}">${escapeHTML(s.name)}</button>`
        ).join("");
    }

    if (contactSelect) {
      contactSelect.innerHTML =
        `<option value="">Alege o opțiune</option>` +
        `<option value="Consultare">Consultare</option>` +
        services.map(s =>
          `<option value="${escapeHTML(s.name)}">${escapeHTML(s.name)}</option>`
        ).join("");
    }

    if (contactSelect && requestedOfferService) {
      selectService(requestedOfferService);
      sessionStorage.removeItem("artlifeOfferService");

      // Venire din pagina Lucrări: după încărcarea serviciilor, păstrăm
      // serviciul selectat și poziționăm pagina la ÎNCEPUTUL secțiunii Contact
      // (titlul „Ai un proiect în plan?” rămâne vizibil deasupra formularului).
      const contactSection = $("#contact");
      if (contactSection && (location.hash === "#contact" || serviceFromUrl)) {
        requestAnimationFrame(() => {
          window.scrollTo({
            top: Math.max(0, contactSection.offsetTop - 70),
            behavior: "auto"
          });
        });
      }
    }
  }

  renderDynamicServices();

  // Dacă utilizatorul vine de pe pagina Lucrări prin butonul „Cere ofertă”,
  // serviciile sunt deja încărcate în select, deci îl putem selecta corect aici.
  if (serviceFromUrl) {
    selectService(serviceFromUrl);
  }

  revealOnScroll();

  function filterServices() {
    const search = $("#serviceSearch");
    const cards = $$("[data-service-card]");
    const buttons = $$(".service-filter");
    const servicesList = $(".services-list");
    const detailPanels = $$("[data-service-detail]");
    const detailsWrap = $("#serviceDetailsWrap");

    let active = "all";

    function setActiveButton(serviceKey) {
      buttons.forEach((button) => {
        button.classList.toggle(
          "active",
          (button.dataset.service || "all") === serviceKey
        );
      });
    }

    function render({ focusDetail = false } = {}) {
      const query = search ? search.value.toLowerCase().trim() : "";
      const detailMode = active !== "all";

      if (servicesList) {
        servicesList.classList.toggle("is-detail-mode", detailMode);
        servicesList.style.display = detailMode ? "none" : "";
      }

      cards.forEach((card) => {
        const text = `${card.dataset.searchService || ""} ${card.textContent}`.toLowerCase();

        const visible =
          active === "all" &&
          (!query || text.includes(query));

        card.classList.toggle("hidden", !visible);
        card.style.display = visible ? "" : "none";
        card.classList.toggle(
          "is-selected",
          detailMode && card.dataset.serviceCard === active
        );
      });

      let activePanel = null;

      detailPanels.forEach((panel) => {
        const visible =
          detailMode &&
          panel.dataset.serviceDetail === active;

        panel.classList.toggle("active", visible);
        panel.setAttribute("aria-hidden", visible ? "false" : "true");

        if (visible) activePanel = panel;
      });

      if (focusDetail && activePanel) {
        requestAnimationFrame(() => {
          activePanel.scrollIntoView({
            behavior: "smooth",
            block: "start"
          });
        });
      }
    }

    function openService(serviceKey, { focusDetail = true } = {}) {
      if (!serviceKey) return;

      active = serviceKey;
      setActiveButton(active);
      render({ focusDetail });
    }

    buttons.forEach((button) => {
      button.addEventListener("click", () => {
        active = button.dataset.service || "all";
        setActiveButton(active);
        render({ focusDetail: active !== "all" });
      });
    });

    cards.forEach((card) => {
      card.addEventListener("click", (event) => {
        // Linkul "Vezi lucrările" trebuie să rămână link normal.
        if (event.target.closest(".service-example")) return;

        event.preventDefault();
        openService(card.dataset.serviceCard || card.dataset.openService);
      });

      card.addEventListener("keydown", (event) => {
        if (event.key !== "Enter" && event.key !== " ") return;
        if (event.target.closest(".service-example")) return;

        event.preventDefault();
        openService(card.dataset.serviceCard || card.dataset.openService);
      });
    });

    // Se poate deschide serviciul și din titlu.
    $$("[data-open-service]").forEach((trigger) => {
      if (trigger.matches("[data-service-card]")) return;

      trigger.addEventListener("click", (event) => {
        event.preventDefault();
        openService(trigger.dataset.openService);
      });
    });

    if (search) {
      search.addEventListener("input", () => {
        active = "all";
        setActiveButton(active);
        render();
      });
    }

    // Se deschide direct serviciul cerut în URL.
    const params = new URLSearchParams(window.location.search);
    const serviceDetailFromUrl = params.get("serviceDetail");

    if (
      serviceDetailFromUrl &&
      [...detailPanels].some(
        (panel) => panel.dataset.serviceDetail === serviceDetailFromUrl
      )
    ) {
      openService(serviceDetailFromUrl, { focusDetail: false });
    } else {
      setActiveButton(active);
      render();
    }
  }

  filterServices();

  // Lista proiectelor prin care navighează modalul pe pagina Lucrări.
  // Se sincronizează cu filtrul/căutarea curentă, dar NU cu limita vizuală de 12 carduri.
  let portfolioGalleryWorks = works;

  function filterPortfolio() {
    if (!portfolioGrid) return;

    const search = $("#workSearch");
    const buttons = $$(".filter-btn");
    const noResults = $("#noResults");
    const moreButton = $("#loadMoreWorks");

    const PAGE_SIZE = 12;
    let active = "all";
    let shown = PAGE_SIZE;

    // Căutarea ignoră diacriticele și filtrează cardurile imediat, fără listă separată.
    function normalizeSearch(value = "") {
      return String(value)
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .toLowerCase()
        .replace(/\s+/g, " ")
        .trim();
    }

    function matches() {
      const query = normalizeSearch(search?.value || "");

      return works.filter((work) => {
        const categoryOk = active === "all" || work.category === active;
        const text = normalizeSearch(
          `${work.search || ""} ${work.title || ""} ` +
          `${work.service || ""} ${work.desc || ""} ${work.tags || ""}`
        );

        return categoryOk && (!query || text.includes(query));
      });
    }

    function render(reset = false) {
      if (reset) shown = PAGE_SIZE;

      const list = matches();

      // Modalul urmează exact ordinea rezultatelor filtrate/căutate.
      // Chiar dacă în grilă sunt afișate doar primele 12, în modal se poate
      // continua prin toate rezultatele din această listă.
      portfolioGalleryWorks = list;

      const hasSearch = Boolean(normalizeSearch(search?.value || ""));
      // La căutare afișăm direct toate cardurile relevante.
      const visible = hasSearch ? list : list.slice(0, shown);

      portfolioGrid.innerHTML =
        visible.map((work) => workCard(work, false, works.indexOf(work))).join("");

      if (noResults) {
        noResults.style.display = list.length ? "none" : "block";
      }

      if (moreButton) {
        moreButton.hidden = hasSearch || shown >= list.length;
      }

      revealOnScroll();
    }

    buttons.forEach((button) => {
      button.addEventListener("click", () => {
        active = button.dataset.filter || "all";

        buttons.forEach((btn) =>
          btn.classList.toggle("active", btn === button)
        );

        render(true);
      });
    });

    search?.addEventListener("input", () => render(true));

    moreButton?.addEventListener("click", () => {
      shown += PAGE_SIZE;
      render();
    });

    const params = new URLSearchParams(location.search);
    const filter = params.get("filter");
    const query = params.get("search");

    if (search && query) search.value = query;

    const selected = filter
      ? $(`.filter-btn[data-filter="${filter}"]`)
      : null;

    if (selected && !selected.hidden) {
      selected.click();
    } else {
      render(true);
    }
  }

  filterPortfolio();

  function carousel(trackSelector, speed = 0.45) {
    const track = $(trackSelector);
    if (!track) return;

    const parent = track.parentElement;
    let offset = 0;
    let paused = false;

    function gap() {
      return parseFloat(getComputedStyle(track).gap) || 0;
    }

    function firstWidth() {
      const first = track.children[0];
      return first ? first.getBoundingClientRect().width + gap() : 0;
    }

    function move() {
      if (!paused) {
        offset -= speed;

        if (Math.abs(offset) >= firstWidth()) {
          offset += firstWidth();
          track.appendChild(track.firstElementChild);
        }

        track.style.transform = `translateX(${offset}px)`;
      }

      requestAnimationFrame(move);
    }

    if (parent) {
      parent.addEventListener("mouseenter", () => paused = true);
      parent.addEventListener("mouseleave", () => paused = false);
      parent.addEventListener("focusin", () => paused = true);
      parent.addEventListener("focusout", () => paused = false);
    }

    move();
  }


  let galleryItems = [];
  let galleryIndex = 0;
  let projectMedia = [];
  let projectMediaIndex = 0;

  const modal = $("#galleryModal");
  const modalImg = $("#galleryModalImage");
  const modalVideo = $("#galleryModalVideo");
  const modalTitle = $("#galleryModalTitle");
  const modalService = $("#galleryModalService");
  const modalDesc = $("#galleryModalDesc");
  const modalTags = $("#galleryModalTags");
  const modalThumbs = $("#galleryThumbs");
  const galleryOrderBtn = $("#galleryOrderBtn");

  function makeGalleryItemFromWork(work, index) {
    const item = document.createElement("button");
    item.className = "gallery-item gallery-virtual-item";
    item.dataset.workIndex = String(index);
    item.dataset.category = work.category || "";
    item.dataset.title = work.title || "";
    item.dataset.service = work.service || "";
    item.dataset.desc = work.desc || "";
    item.dataset.tags = work.tags || "";
    item.dataset.media = encodeURIComponent(JSON.stringify(work.media || []));
    return item;
  }

  function updateGalleryItems() {
    /*
      Pe pagina Lucrări, galeria modală conține TOATE proiectele din API,
      inclusiv cele care nu sunt încă afișate în grila de 12 carduri.
      Astfel, săgețile și swipe-ul pot continua prin întreg portofoliul,
      fără apăsarea butonului „Mai mult”.
    */
    if (portfolioGrid) {
      galleryItems = portfolioGalleryWorks.map((work) => {
        const originalIndex = works.indexOf(work);
        return makeGalleryItemFromWork(work, originalIndex);
      });
      return;
    }

    galleryItems = [...$$(".gallery-item")].filter((item) => {
      if (item.closest("[data-carousel-clone]")) return false;

      const card = item.closest(".portfolio-card, .work-card");
      if (!card) return true;

      const computed = window.getComputedStyle(card);
      return (
        computed.display !== "none" &&
        computed.visibility !== "hidden" &&
        !card.classList.contains("hidden")
      );
    });
  }

  function getProjectMedia(item) {
    if (!item) return [];

    try {
      const decoded = decodeURIComponent(
        item.dataset.media || ""
      );

      const parsed = JSON.parse(decoded);

      if (Array.isArray(parsed)) {
        return parsed.slice(0, 4);
      }
    } catch (error) {
      console.warn("Media proiect invalidă:", error);
    }

    return [];
  }

  function stopModalVideo() {
    if (!modalVideo) return;

    modalVideo.pause();
    modalVideo.removeAttribute("src");
    modalVideo.load();
  }

  function renderProjectMedia() {
    const media = projectMedia[projectMediaIndex];
    if (!media) return;

    if (modalImg) {
      modalImg.hidden = true;
      modalImg.removeAttribute("src");
      modalImg.removeAttribute("style");
    }

    if (modalVideo) {
      modalVideo.pause();
      modalVideo.hidden = true;
      modalVideo.removeAttribute("src");
      modalVideo.removeAttribute("style");
      modalVideo.load();
    }

    if (media.type === "video" && modalVideo) {
      modalVideo.src = media.src;
      modalVideo.hidden = false;
      modalVideo.muted = true;
      modalVideo.autoplay = true;
      modalVideo.loop = true;
      modalVideo.controls = true;
      modalVideo.playsInline = true;
      applyProjectMediaStyle(modalVideo, media, "detail");
      modalVideo.load();
      modalVideo.play()?.catch(() => {});
    } else if (modalImg) {
      modalImg.src = media.src;
      modalImg.alt = `${modalTitle?.textContent || "Proiect ArtLife Design"} — imaginea ${projectMediaIndex + 1}`;
      modalImg.hidden = false;
      applyProjectMediaStyle(modalImg, media, "detail");
    }

    renderThumbnails();
  }

  function renderThumbnails() {
    if (!modalThumbs) return;

    modalThumbs.innerHTML = "";

    if (projectMedia.length <= 1) {
      modalThumbs.hidden = true;
      return;
    }

    modalThumbs.hidden = false;

    projectMedia.forEach((media, index) => {
      const button = document.createElement("button");

      button.type = "button";
      button.className = "gallery-thumb";
      button.classList.toggle(
        "active",
        index === projectMediaIndex
      );

      button.setAttribute(
        "aria-label",
        `Afișează fișierul ${index + 1} din proiect`
      );

      let preview;

      if (media.type === "video") {
        preview = document.createElement("video");
        preview.src = media.src;
        preview.muted = true;
        preview.loop = true;
        preview.autoplay = true;
        preview.preload = "metadata";
        preview.playsInline = true;
      } else {
        preview = document.createElement("img");
        preview.src = media.src;
        preview.alt = "";
        preview.loading = "lazy";
      }

      applyProjectMediaStyle(preview, media, "detail");
      button.appendChild(preview);

      button.addEventListener("click", () => {
        projectMediaIndex = index;
        renderProjectMedia();
      });

      modalThumbs.appendChild(button);
    });
  }

  function previousPhoto() {
    if (projectMedia.length <= 1) return;

    projectMediaIndex =
      (projectMediaIndex - 1 + projectMedia.length) %
      projectMedia.length;

    renderProjectMedia();
  }

  function nextPhoto() {
    if (projectMedia.length <= 1) return;

    projectMediaIndex =
      (projectMediaIndex + 1) % projectMedia.length;

    renderProjectMedia();
  }

  function renderGallery(index) {
    const item = galleryItems[index];

    if (!item) return;

    if (modalTitle) {
      modalTitle.textContent = item.dataset.title || "";
    }

    if (modalService) {
      modalService.textContent = item.dataset.service || "";
    }

    if (modalDesc) {
      modalDesc.textContent = item.dataset.desc || "";
    }

    if (modalTags) {
      modalTags.innerHTML = "";

      (item.dataset.tags || "")
        .split(",")
        .map((tag) => tag.trim())
        .filter(Boolean)
        .forEach((tag) => {
          const span = document.createElement("span");
          span.textContent = tag;
          modalTags.appendChild(span);
        });
    }

    if (galleryOrderBtn) {
      const service = item.dataset.service || "";

      galleryOrderBtn.dataset.orderService = service;

      galleryOrderBtn.href = $("#contact")
        ? "#contact"
        : `index.html?service=${encodeURIComponent(service)}#contact`;
    }

    projectMedia = getProjectMedia(item);
    projectMediaIndex = 0;

    renderProjectMedia();
  }

  function openGalleryFromItem(item) {
    if (!modal || !item) return;

    updateGalleryItems();

    let sourceItem = item;

    const cloneCard = item.closest(
      "[data-carousel-clone]"
    );

    if (cloneCard) {
      const sourceIndex = Number(
        cloneCard.dataset.carouselSourceIndex
      );

      const originalCards = [
        ...document.querySelectorAll(
          "#homeWorksGrid .work-card:not([data-carousel-clone])"
        )
      ];

      sourceItem =
        originalCards[sourceIndex]
          ?.querySelector(".gallery-item") ||
        item;
    }

    let index = -1;

    if (portfolioGrid) {
      const workIndex = Number(sourceItem.dataset.workIndex);
      if (Number.isInteger(workIndex) && workIndex >= 0) {
        // După căutare/filtrare, poziția din modal nu mai coincide cu
        // indexul original din `works`; găsim proiectul în lista curentă.
        index = galleryItems.findIndex(
          (galleryItem) => Number(galleryItem.dataset.workIndex) === workIndex
        );
      }
    } else {
      index = galleryItems.indexOf(sourceItem);
    }

    if (index < 0) return;

    galleryIndex = index;
    renderGallery(galleryIndex);

    modal.classList.add("active");
    document.body.classList.add("gallery-open");
  }

  function closeGallery() {
    if (!modal) return;

    modal.classList.remove("active");
    document.body.classList.remove("gallery-open");

    if (modalImg) {
      modalImg.removeAttribute("src");
    }

    stopModalVideo();
  }

  function nextProject() {
    updateGalleryItems();

    if (!galleryItems.length) return;

    galleryIndex =
      (galleryIndex + 1) % galleryItems.length;

    renderGallery(galleryIndex);
  }

  function previousProject() {
    updateGalleryItems();

    if (!galleryItems.length) return;

    galleryIndex =
      (galleryIndex - 1 + galleryItems.length) %
      galleryItems.length;

    renderGallery(galleryIndex);
  }

  document.addEventListener("click", (event) => {
    const item = event.target.closest(".gallery-item");

    if (item) {
      event.preventDefault();
      openGalleryFromItem(item);
      return;
    }

    const openButton = event.target.closest(
      "[data-open-card-work]"
    );

    if (openButton) {
      event.preventDefault();

      const media = openButton
        .closest(".portfolio-card")
        ?.querySelector(".gallery-item");

      if (media) {
        openGalleryFromItem(media);
      }

      return;
    }

    const card = event.target.closest(
      ".work-card, .portfolio-card"
    );

    if (
      card &&
      !event.target.closest("a") &&
      !event.target.closest("button")
    ) {
      const media = card.querySelector(".gallery-item");

      if (media) {
        event.preventDefault();
        openGalleryFromItem(media);
      }
    }
  });

  $("#galleryModalClose")
    ?.addEventListener("click", closeGallery);

  $("#galleryPrev")
    ?.addEventListener("click", previousProject);

  $("#galleryNext")
    ?.addEventListener("click", nextProject);

  if (modal) {
    modal.addEventListener("click", (event) => {
      if (event.target === modal) {
        closeGallery();
      }
    });
  }

  document.addEventListener("keydown", (event) => {
    if (
      !modal ||
      !modal.classList.contains("active")
    ) {
      return;
    }

    if (event.key === "Escape") {
      closeGallery();
    }

    if (event.key === "ArrowLeft") {
      previousProject();
    }

    if (event.key === "ArrowRight") {
      nextProject();
    }
  });

  const imageWrap = $(".gallery-image-stage");

  if (imageWrap) {
    let touchStartX = 0;
    let touchStartY = 0;

    imageWrap.addEventListener(
      "touchstart",
      (event) => {
        const touch = event.changedTouches[0];

        touchStartX = touch.clientX;
        touchStartY = touch.clientY;
      },
      { passive: true }
    );

    imageWrap.addEventListener(
      "touchend",
      (event) => {
        const touch = event.changedTouches[0];

        const deltaX =
          touch.clientX - touchStartX;

        const deltaY =
          touch.clientY - touchStartY;

        if (
          Math.abs(deltaX) < 50 ||
          Math.abs(deltaX) <= Math.abs(deltaY)
        ) {
          return;
        }

        /* Swipe stânga/dreapta schimbă proiectul, nu doar fotografia.
           Fotografiile aceluiași proiect rămân accesibile din miniaturi. */
        deltaX < 0
          ? nextProject()
          : previousProject();
      },
      { passive: true }
    );
  }

  function clearErrors(form) {
    form.querySelectorAll(".field-error").forEach((error) => error.remove());
    form.querySelectorAll(".field-invalid").forEach((field) => {
      field.classList.remove("field-invalid");
    });
  }

  function showFieldError(field, text) {
    if (!field) return;

    field.classList.add("field-invalid");

    const error = document.createElement("span");
    error.className = "field-error";
    error.textContent = text;

    field.insertAdjacentElement("afterend", error);
    field.focus();
  }

  function validateForm(form) {
    clearErrors(form);

    const fields = [
      {
        el: form.querySelector('input[name="nume"]'),
        message: "Scrie numele tău."
      },
      {
        el: form.querySelector('input[name="prenume"]'),
        message: "Scrie prenumele tău."
      },
      {
        el: form.querySelector('input[name="telefon"]'),
        message: "Scrie numărul tău de telefon."
      },
      {
        el: form.querySelector('input[name="email"]'),
        message: "Scrie adresa ta de email."
      },
      {
        el: form.querySelector('select[name="serviciu"]'),
        message: "Alege o opțiune sau consultare."
      },
      {
        el: form.querySelector('textarea[name="mesaj"]'),
        message: "Scrie mesajul tău."
      }
    ];

    for (const field of fields) {
      if (!field.el || !field.el.value.trim()) {
        showFieldError(field.el, field.message);
        return false;
      }
    }

    const email = form.querySelector('input[name="email"]');

    if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
      showFieldError(email, "Scrie o adresă de email validă.");
      return false;
    }

    return true;
  }


  function getChisinauWorkStatus() {
    const parts = new Intl.DateTimeFormat("en-GB", {
      timeZone: "Europe/Chisinau",
      weekday: "short",
      hour: "2-digit",
      minute: "2-digit",
      hour12: false
    }).formatToParts(new Date());

    const map = Object.fromEntries(parts.map((part) => [part.type, part.value]));
    const minutes = Number(map.hour) * 60 + Number(map.minute);
    const workingDay = ["Mon", "Tue", "Wed", "Thu", "Fri"].includes(map.weekday);
    const workingHours = minutes >= 9 * 60 && minutes < 18 * 60;

    return workingDay && workingHours;
  }

  const workStatus = $("#workStatus");
  const updateWorkStatus = () => {
    if (!workStatus) return;
    const open = getChisinauWorkStatus();
    const openText = workStatus.dataset.openText || "Deschis acum";
    const closedText = workStatus.dataset.closedText || "Închis acum";
    workStatus.textContent = `· ${open ? openText : closedText}`;
    workStatus.classList.toggle("is-open", open);
  };
  updateWorkStatus();
  window.addEventListener("artlife:contact-status-labels", updateWorkStatus);

  $$(".ajax-form").forEach((form) => {
    form.setAttribute("novalidate", "novalidate");

    form.addEventListener("input", () => clearErrors(form));

    form.addEventListener("submit", async (event) => {
      event.preventDefault();

      const messageBox = form.querySelector(".form-message");
      const button = form.querySelector('button[type="submit"]');

      if (!validateForm(form)) return;

      if (messageBox) {
        messageBox.textContent = "Se trimite mesajul...";
        messageBox.className = "form-message";
      }

      if (button) {
        button.disabled = true;
        button.style.opacity = "0.7";
      }

      try {
        const response = await fetch(form.action, {
          method: "POST",
          body: JSON.stringify(Object.fromEntries(new FormData(form))),
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json"
          }
        });

        const result = await response.json();
        if (!response.ok || !(result.success === true || result.success === "true")) {
          console.warn("FormSubmit:", response.status, result.message);
          throw new Error("FormSubmit did not accept the submission");
        }

        form.reset();

        const inProgram = getChisinauWorkStatus();

        if (messageBox) {
          messageBox.textContent = inProgram
            ? "Mesaj trimis cu succes. Vom reveni cu un răspuns cât mai curând."
            : "Mesaj trimis cu succes. Vom răspunde în timpul programului de lucru.";
          messageBox.className = "form-message success";
        }

        showToast(
          inProgram ? "Mesaj trimis cu succes." : "Mesaj trimis. Răspundem în timpul programului.",
          "success"
        );
      } catch {
        if (messageBox) {
          messageBox.textContent = "Mesajul nu a fost confirmat de serviciul de expediere. Încearcă din nou sau contactează-ne direct prin telefon ori email.";
          messageBox.className = "form-message error";
        }

        showToast("Mesajul nu a fost trimis.", "error");
      }

      if (button) {
        button.disabled = false;
        button.style.opacity = "";
      }
    });
  });

  // Se aplică o mișcare discretă imaginii din Despre noi.
  const aboutVisual = document.querySelector("#aboutVisual img");
  if (aboutVisual && !window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
    window.addEventListener("scroll", () => {
      const box = aboutVisual.parentElement.getBoundingClientRect();
      if (box.bottom > 0 && box.top < window.innerHeight) {
        const progress = (window.innerHeight - box.top) / (window.innerHeight + box.height);
        const shift = (progress - 0.5) * 14;
        aboutVisual.style.transform = `scale(1.045) translateY(${shift}px)`;
      }
    }, { passive: true });
  }

  // Pe telefon se încearcă aplicația Gmail, apoi varianta web.
  document.querySelectorAll(".gmail-launch").forEach((link) => {
    link.addEventListener("click", (event) => {
      const email = link.dataset.email;
      if (!email) return;

      const isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
      if (!isMobile) return; // Pe desktop se folosește linkul Gmail din href.

      event.preventDefault();
      const fallback = link.href;
      const appUrl = `googlegmail:///co?to=${encodeURIComponent(email)}`;

      let pageHidden = false;
      const onVisibility = () => {
        if (document.hidden) pageHidden = true;
      };
      document.addEventListener("visibilitychange", onVisibility, { once: true });

      window.location.href = appUrl;

      window.setTimeout(() => {
        if (!pageHidden) window.location.href = fallback;
      }, 900);
    });
  });


});

/* Chat Botpress: launcher, notificare și păstrarea conversației. */

(() => {
  "use strict";
    const editorPreview = (()=>{try{return window.parent!==window && window.parent.location.origin===location.origin && new URLSearchParams(location.search).get("ald_editor")==="1";}catch{return false;}})();
    if (!editorPreview && !window.ALDConsent?.allowed("chat")) return;
    document.documentElement.classList.add("ald-native-chat");
    let chatFrame=null, chatReady=false, pendingOpen=false, chatFailed=false, chatShell=null, localClose=null, openingTimer=null, viewTimer=null, panelSeen=false, panelMissing=0;
    const vendor=()=>{try{return chatFrame?.contentWindow?.botpress || null;}catch{return null;}};
    function nativePanelVisible(){
      try {
        const doc=chatFrame?.contentDocument;
        if(!doc)return false;
        return [...doc.querySelectorAll("iframe,.bpWebchat")].some(el=>{
          const r=el.getBoundingClientRect();
          if(r.width<160||r.height<180)return false;
          for(let node=el;node&&node.nodeType===1;node=node.parentElement){
            const css=doc.defaultView.getComputedStyle(node);
            if(css.display==="none"||css.visibility==="hidden"||Number(css.opacity)===0)return false;
          }
          return true;
        });
      } catch {return false;}
    }
    function markChatVisible(){
      if(!webchatOpen||!chatShell)return;
      chatShell.classList.add("ald-chat-connected");
      clearTimeout(openingTimer);
      const loading=chatShell.querySelector(".ald-chat-loading");
      if(loading)loading.hidden=true;
    }
    function closeChat(fromVendor=false){
      const wasOpen=webchatOpen;
      pendingOpen=false;webchatOpen=false;
      clearTimeout(openingTimer);clearInterval(viewTimer);
      showChatFrame(false);
      window.__aldSyncNativeFab?.();
      if(wasOpen){
        window.__artlifeHideChatTeaser?.();
        try{sessionStorage.setItem("artlife_chat_teaser_seen","1");}catch{}
        document.getElementById("ald-native-chat-skin")?.focus({preventScroll:true});
      }
      if(fromVendor!==true && wasOpen){
        try{vendor()?.close?.();}catch{}
      }
    }
    function nativeLauncherOnly(){
      try{
        const doc=chatFrame?.contentDocument;
        if(!doc)return false;
        const visible=el=>{
          const r=el.getBoundingClientRect();
          if(r.width<20||r.height<20)return false;
          for(let n=el;n&&n.nodeType===1;n=n.parentElement){
            const c=doc.defaultView.getComputedStyle(n);
            if(c.display==="none"||c.visibility==="hidden"||Number(c.opacity)===0)return false;
          }
          return true;
        };
        return !nativePanelVisible() && [...doc.querySelectorAll("iframe,.bpFab,.bpFabWrapper,.bpFabContainer")].some(el=>{
          const r=el.getBoundingClientRect();
          return visible(el)&&r.width<=140&&r.height<=140;
        });
      }catch{return false;}
    }
    function watchChatPanel(){
      clearInterval(viewTimer);
      viewTimer=setInterval(()=>{
        if(!webchatOpen){clearInterval(viewTimer);return;}
        if(panelSeen&&nativeLauncherOnly()){closeChat(true);return;}
        if(nativePanelVisible()){
          panelSeen=true;panelMissing=0;markChatVisible();
        }else if(panelSeen&&++panelMissing>=5){
          closeChat();
        }
      },300);
    }
    function createChatFrame(){
      if(chatFrame)return chatFrame;
      chatFrame=document.createElement("iframe");
      chatFrame.id="ald-chat-frame";
      chatFrame.title="Conversație cu asistentul virtual Art Life Design";
      chatFrame.src="chat-frame.html?v=116";
      chatFrame.setAttribute("allow","microphone");
      chatFrame.setAttribute("aria-hidden","true");
      chatFrame.inert=true;
      chatShell=document.createElement("section");
      chatShell.id="ald-chat-shell";chatShell.hidden=true;chatShell.setAttribute("aria-label","Asistent virtual");
      chatShell.innerHTML='<div class="ald-chat-shell-head"><span>Art Life Design</span><button type="button" aria-label="Închide chatul">×</button></div><div class="ald-chat-loading" role="status">Se conectează…</div>';
      chatShell.querySelector("button").onclick=()=>closeChat();
      const closeButton=document.createElement("button");
      closeButton.type="button";
      closeButton.className="ald-chat-close-connected";
      closeButton.setAttribute("aria-label","Închide conversația");
      closeButton.innerHTML='<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>';
      closeButton.addEventListener("click",event=>{
        event.preventDefault();
        event.stopPropagation();
        closeChat();
      });
      localClose=closeButton;
      closeButton.id="ald-chat-close-local";
      closeButton.hidden=true;
      chatShell.append(chatFrame);document.body.append(chatShell);
      showChatFrame(false);
      chatShell.append(closeButton);
      return chatFrame;
    }
    function showChatFrame(open){
      if(!chatFrame)return;
      if(!open){clearInterval(viewTimer);clearTimeout(openingTimer);panelSeen=false;panelMissing=0;chatShell.classList.remove("ald-chat-connected");}
      chatShell.hidden=!open;
      chatShell.style.setProperty("display",open?"flex":"none","important");
      chatShell.style.setProperty("visibility",open?"visible":"hidden","important");
      chatShell.style.setProperty("pointer-events",open?"auto":"none","important");
      chatFrame.style.setProperty("display",open?"block":"none","important");
      if(localClose){
        localClose.hidden=!open;
        localClose.style.setProperty("display",open?"grid":"none","important");

      }
      chatFrame.classList.toggle("ald-chat-open",open);
      chatFrame.inert=!open;
      chatFrame.setAttribute("aria-hidden",String(!open));
    }
    function chatStatus(text){
      const btn=document.getElementById("ald-native-chat-skin");
      if(btn){btn.title=text;btn.setAttribute("aria-label",text);}
      let live=document.getElementById("ald-chat-status");
      if(!live){live=document.createElement("span");live.id="ald-chat-status";live.className="ald-chat-status";live.setAttribute("role","status");document.body.append(live);}
      live.textContent=text;
      const loading=chatShell?.querySelector(".ald-chat-loading");if(loading&&!chatShell.classList.contains("ald-chat-connected")){loading.hidden=false;loading.textContent=text;}
    }
    function requestChatOpen(){
      if(editorPreview)return;
      try{sessionStorage.setItem("artlife_chat_teaser_seen","1");}catch{}
      webchatOpen=true;showChatFrame(true);window.__aldSyncNativeFab?.();watchChatPanel();
      window.__artlifeHideChatTeaser?.();
      if(chatFailed){chatStatus("Chatul nu este disponibil. Reîncarcă pagina pentru a reîncerca.");return;}
      if(!chatReady){pendingOpen=true;chatStatus("Se conectează asistentul virtual…");return;}
      pendingOpen=false;
      chatStatus("Se conectează…");
      try{
        vendor().open();
        clearTimeout(openingTimer);
        openingTimer=setTimeout(()=>{if(nativePanelVisible()){markChatVisible();return;}if(webchatOpen&&!chatShell?.classList.contains("ald-chat-connected"))chatStatus("Conectarea durează mai mult. Poți închide și reîncerca.");},18000);
      }catch(error){chatStatus("Chatul nu este disponibil momentan. Încearcă din nou.");console.warn(error);}
    }
  const CLIENT_ID = "5f16efb4-a4db-46f0-a01b-df2f36f2f4a7";
  const BOT_ID = "133db566-e14b-4bfb-bf62-c19460ad72d7";
  const TEASER_DELAY = 3200;

  let botpressInitialized = false;
  let webchatOpen = false;
  let currentConversationId = "";
  let transcript = [];
  let transcriptSyncTimer = null;

  function getNavigationType() {
    const entry = performance.getEntriesByType("navigation")[0];
    return entry ? entry.type : "navigate";
  }

  function isInternalNavigation() {
    if (!document.referrer) return false;

    try {
      return new URL(document.referrer).origin === window.location.origin;
    } catch {
      return false;
    }
  }

  function prepareSession() {
    const navigationType = getNavigationType();
    const internal = isInternalNavigation();

    const freshVisit =
      navigationType === "reload" ||
      !internal;

    if (!freshVisit) return;

    try {
      sessionStorage.removeItem("artlife_chat_transcript_json");
      sessionStorage.removeItem("artlife_chat_transcript");
      sessionStorage.removeItem("artlife_chat_conversation");
      sessionStorage.removeItem("artlife_chat_teaser_seen");
    } catch (error) {
      console.warn(
        "Art Life Design: sesiunea locală nu a putut fi resetată.",
        error
      );
    }
  }

  function loadTranscript() {
    try {
      const saved =
        sessionStorage.getItem("artlife_chat_transcript_json");

      transcript = saved ? JSON.parse(saved) : [];

      if (!Array.isArray(transcript)) {
        transcript = [];
      }
    } catch {
      transcript = [];
    }
  }

  function extractMessageText(message) {
    if (!message) return "";

    const payload = message.payload || {};

    if (typeof payload.text === "string") {
      return payload.text.trim();
    }

    if (typeof payload.title === "string") {
      return payload.title.trim();
    }

    if (typeof payload.message === "string") {
      return payload.message.trim();
    }

    if (Array.isArray(payload.options)) {
      return payload.options
        .map((option) => {
          if (typeof option === "string") {
            return option;
          }

          return option?.label || option?.value || "";
        })
        .filter(Boolean)
        .join(" / ");
    }

    return "";
  }

  function transcriptAsText() {
    return transcript
      .map((entry) => `${entry.speaker}: ${entry.text}`)
      .join("\n");
  }

  function persistTranscript() {
    try {
      sessionStorage.setItem(
        "artlife_chat_transcript_json",
        JSON.stringify(transcript)
      );

      sessionStorage.setItem(
        "artlife_chat_transcript",
        transcriptAsText()
      );

      if (currentConversationId) {
        sessionStorage.setItem(
          "artlife_chat_conversation",
          currentConversationId
        );
      }
    } catch (error) {
      console.warn(
        "Art Life Design: transcriptul nu a putut fi salvat.",
        error
      );
    }

    if (
      vendor() &&
      typeof vendor().updateUser === "function"
    ) {
      window.clearTimeout(transcriptSyncTimer);

      transcriptSyncTimer = window.setTimeout(() => {
        const api=vendor(); if(!api||typeof api.updateUser!=="function")return;
        Promise.resolve(api.updateUser({
            data: {
              artlifeTranscript: transcriptAsText(),
              artlifeConversationId: currentConversationId || ""
            }
          }))
          .catch((error) => {
            console.warn(
              "Art Life Design: transcriptul nu a putut fi sincronizat cu Botpress.",
              error
            );
          });
      }, 220);
    }
  }

  function addTranscriptEntry(message) {
    const text = extractMessageText(message);
    if (!text) return;

    const speaker =
      message?.direction === "outgoing"
        ? "Art Life Design"
        : "Client";

    const id = message?.id || "";

    if (
      id &&
      transcript.some((entry) => entry.id === id)
    ) {
      return;
    }

    const last = transcript[transcript.length - 1];

    if (
      !id &&
      last &&
      last.speaker === speaker &&
      last.text === text
    ) {
      return;
    }

    transcript.push({
      id,
      speaker,
      text
    });

    persistTranscript();
  }

  function createTeaser() {
    let teaser =
      document.getElementById("artlifeChatTeaser");

    if (teaser) {
      return teaser;
    }

    teaser = document.createElement("div");
    teaser.id = "artlifeChatTeaser";
    teaser.className = "artlife-chat-teaser";
    teaser.setAttribute("role", "button");
    teaser.setAttribute("tabindex", "0");
    teaser.setAttribute(
      "aria-label",
      "Deschide asistentul virtual Art Life Design"
    );

    teaser.innerHTML = `
      <div class="artlife-chat-teaser-avatar" aria-hidden="true">
        <i class="bi bi-robot"></i>
        <span class="artlife-chat-online-dot"></span>
      </div>

      <div class="artlife-chat-teaser-copy">
        <strong>Bună! Cu ce vă putem ajuta?</strong>
        <span>Deschideți conversația cu asistentul nostru virtual.</span>
      </div>

      <button
        type="button"
        class="artlife-chat-teaser-close"
        aria-label="Închide notificarea"
      >
        ×
      </button>
    `;

    document.body.appendChild(teaser);

    const closeButton = teaser.querySelector(
      ".artlife-chat-teaser-close"
    );

    const hide = () => {
      teaser.classList.remove("show");

      window.setTimeout(() => {
        if (!teaser.classList.contains("show")) {
          teaser.style.display = "none";
        }
      }, 300);
    };

    const show = () => {
      if (webchatOpen) {
        return;
      }
      if(!editorPreview){
        try{if(sessionStorage.getItem("artlife_chat_teaser_seen")==="1")return;}catch{}
      }

      teaser.style.display = "grid";

      requestAnimationFrame(() => {
        teaser.classList.add("show");
      });
    };

    const open = () => {
      hide();

      try {
        sessionStorage.setItem(
          "artlife_chat_teaser_seen",
          "1"
        );
      } catch {}

      requestChatOpen();
    };

    teaser.addEventListener("click", (event) => {
      if (
        event.target.closest(
          ".artlife-chat-teaser-close"
        )
      ) {
        return;
      }

      open();
    });

    teaser.addEventListener("keydown", (event) => {
      if (
        event.key === "Enter" ||
        event.key === " "
      ) {
        event.preventDefault();
        open();
      }
    });

    closeButton?.addEventListener(
      "click",
      (event) => {
        event.preventDefault();
        event.stopPropagation();

        try {
          sessionStorage.setItem(
            "artlife_chat_teaser_seen",
            "1"
          );
        } catch {}

        hide();
      }
    );

    window.__artlifeShowChatTeaser = show;
    window.__artlifeHideChatTeaser = hide;

    return teaser;
  }


  // Butonul chatului.
  function installNativeLauncherSkin() {
    if (document.getElementById("ald-native-chat-skin")) return;
    const skin=document.createElement("button");
    skin.type="button";
    skin.id="ald-native-chat-skin";
    skin.setAttribute("aria-label","Deschide asistentul virtual Art Life Design");
    skin.title="Asistent virtual";
    skin.hidden=false;
    skin.innerHTML=`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a9 9 0 0 1-9 9 10 10 0 0 1-4-.9L3 21l1.4-4.9a9 9 0 1 1 16.6-4.6Z"/><path d="M8 12h.01M12 12h.01M16 12h.01" stroke-width="2.7"/></svg>`;
    document.body.append(skin);
    skin.addEventListener("click",requestChatOpen);
    document.addEventListener("keydown",e=>{if(e.key==="Escape"&&webchatOpen)closeChat();});
    function sync(){
      skin.hidden=webchatOpen;
      showChatFrame(webchatOpen);
      document.documentElement.classList.toggle("ald-fab-styled",!webchatOpen);
    }
    window.__aldSyncNativeFab=sync;
    window.__aldNativeReady=()=>{
      if(chatReady)return;
      chatReady=true;chatFailed=false;
      skin.title="Asistent virtual";skin.setAttribute("aria-label","Deschide asistentul virtual Art Life Design");
      sync();
      if(pendingOpen)requestChatOpen();
    };
    sync();
  }

  function initBotpress() {
    if(editorPreview){
      createTeaser();
      installNativeLauncherSkin();
      window.__artlifeShowChatTeaser?.();
      return;
    }
    prepareSession();
    loadTranscript();
    createTeaser();
    installNativeLauncherSkin();
    createChatFrame();

    const startedAt = Date.now();
    window.setTimeout(()=>{if(!chatReady){chatFailed=true;chatStatus("Asistentul nu a putut fi încărcat. Apasă pentru a reîncerca.");}},25000);

    const timer = window.setInterval(() => {
      if (
        vendor() &&
        typeof vendor().init === "function" &&
        !botpressInitialized
      ) {
        botpressInitialized = true;
        window.clearInterval(timer);

        // Se curăță sesiunea Botpress la o vizită nouă.
        try {
          Object.keys(localStorage).forEach((key) => {
            const lower = key.toLowerCase();

            if (
              lower.includes("botpress") ||
              lower.includes("webchat")
            ) {
              localStorage.removeItem(key);
            }
          });
        } catch (error) {
          console.warn(
            "Art Life Design: sesiunea Botpress nu a putut fi curățată.",
            error
          );
        }



        vendor().on(
          "webchat:initialized",
          () => {
            window.__aldNativeReady?.();
            window.__aldSyncNativeFab?.();


            persistTranscript();

            let teaserSeen = false;

            try {
              teaserSeen =
                sessionStorage.getItem(
                  "artlife_chat_teaser_seen"
                ) === "1";
            } catch {}

            if (!teaserSeen) {
              window.setTimeout(() => {
                window.__artlifeShowChatTeaser?.();
              }, TEASER_DELAY);
            }
          }
        );

        vendor().on("webchat:ready",()=>{window.__aldNativeReady?.();markChatVisible();});
        vendor().on(
          "webchat:opened",
          () => {
            if(!webchatOpen){
              try{vendor()?.close?.();}catch{}
              return;
            }
            clearTimeout(openingTimer);
            markChatVisible();
            window.__aldSyncNativeFab?.();


            window.__artlifeHideChatTeaser?.();

            try {
              sessionStorage.setItem(
                "artlife_chat_teaser_seen",
                "1"
              );
            } catch {}
          }
        );

        vendor().on(
          "webchat:closed",
          () => {
            closeChat(true);
            persistTranscript();
          }
        );

        vendor().on(
          "conversation",
          (conversationId) => {
            currentConversationId =
              typeof conversationId === "string"
                ? conversationId
                : "";

            persistTranscript();
          }
        );

        vendor().on(
          "message",
          addTranscriptEntry
        );

        vendor().on(
          "error",
          (error) => {
            console.warn(
              "Art Life Design / Botpress:",
              error
            );
          }
        );

        try { Promise.resolve(vendor().init({
          botId: BOT_ID,
          clientId: CLIENT_ID,

          configuration: {
            botName: "Art Life Design",
            botDescription:
              "Asistent virtual Art Life Design",
            website: {},
            email: {},
            phone: {},
            termsOfService: {},
            privacyPolicy: {},
            color: "#202020",
            variant: "solid",
            themeMode: "dark",
            fontFamily: "inter",
            radius: 2,
            composerPlaceholder:
              "Scrieți mesajul..."
          }
        })).catch(()=>{chatFailed=true;chatStatus("Chatul nu a putut fi inițializat.");}); } catch {chatFailed=true;chatStatus("Chatul nu a putut fi inițializat.");}
      }

      if (Date.now() - startedAt > 20000) {
        window.clearInterval(timer);
        if(!chatReady){chatFailed=true;chatStatus("Asistentul nu a putut fi încărcat. Apasă pentru a reîncerca.");}
      }
    }, 200);
  }

  if (document.readyState === "loading") {
    document.addEventListener(
      "DOMContentLoaded",
      initBotpress,
      { once: true }
    );
  } else {
    initBotpress();
  }
})();