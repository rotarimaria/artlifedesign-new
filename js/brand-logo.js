(() => {
  async function init() {
    try {
      const res = await fetch("api/homepage.php", {cache:"no-cache"});
      if (!res.ok) return;
      const data = await res.json();
      const c = data.content || {};
      for (const [selector,key] of [[".logo-svg","header_logo"],[".footer-logo","footer_logo"]]) {
        const el = document.querySelector(selector);
        if (el && c[key]) el.src = c[key] === "images/ald-logo.png" ? c[key] + "?v=117" : c[key];
      }
    } catch (_) { /* Keep HTML fallback. */ }
  }
  document.readyState === "loading" ? document.addEventListener("DOMContentLoaded",init,{once:true}) : init();
})();
