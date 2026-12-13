<script>
  (function () {
    const saved = localStorage.getItem('mrz-theme');
    const mode = saved === 'light' || saved === 'dark' ? saved : 'dark';
    document.documentElement.dataset.theme = mode;
    document.documentElement.classList.toggle('dark', mode === 'dark');
  })();
</script>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
<style>
  :root,
  html[data-theme="dark"] {
    --bg-base: #131722;
    --bg-grad-a: rgba(99, 102, 241, 0.14);
    --bg-grad-b: rgba(52, 211, 153, 0.10);
    --nav-bg: rgba(11, 15, 25, 0.94);
    --nav-border: rgba(99, 102, 241, 0.28);
    --nav-shadow: 0 10px 28px rgba(4, 7, 15, 0.45);
    --surface: rgba(24, 29, 43, 0.86);
    --surface-solid: #181D2B;
    --surface-soft: rgba(31, 38, 56, 0.78);
    --input-bg: #111520;
    --border: rgba(148, 163, 184, 0.18);
    --text: #E6EBF5;
    --text-muted: #A3B1C6;
    --primary: #6366F1;
    --primary-soft: rgba(99, 102, 241, 0.16);
    --primary-text: #C7D2FE;
    --mint: #34D399;
    --mint-soft: rgba(52, 211, 153, 0.15);
    --mint-ink: #062E22;
    --gold: #FBBF24;
    --danger: #FDA4AF;
    --danger-soft: rgba(244, 63, 94, 0.14);
  }

  html[data-theme="light"] {
    --bg-base: #F1F4FA;
    --bg-grad-a: rgba(99, 102, 241, 0.12);
    --bg-grad-b: rgba(16, 185, 129, 0.10);
    --nav-bg: rgba(226, 232, 244, 0.95);
    --nav-border: rgba(79, 70, 229, 0.22);
    --nav-shadow: 0 8px 24px rgba(30, 41, 59, 0.10);
    --surface: rgba(255, 255, 255, 0.88);
    --surface-solid: #FFFFFF;
    --surface-soft: rgba(241, 245, 252, 0.92);
    --input-bg: #F8FAFD;
    --border: rgba(71, 85, 105, 0.16);
    --text: #1E293B;
    --text-muted: #52627A;
    --primary: #4F46E5;
    --primary-soft: rgba(79, 70, 229, 0.11);
    --primary-text: #3730A3;
    --mint: #059669;
    --mint-soft: rgba(5, 150, 105, 0.12);
    --mint-ink: #FFFFFF;
    --gold: #B45309;
    --danger: #BE123C;
    --danger-soft: rgba(225, 29, 72, 0.09);
  }

  *, *::before, *::after {
    box-sizing: border-box;
  }

  html {
    scroll-behavior: smooth;
  }

  html,
  body.mrz-body {
    width: 100%;
    max-width: 100%;
    overflow-x: clip;
  }

  body.mrz-body {
    font-family: 'Geist', sans-serif;
    color: var(--text);
    background-color: var(--bg-base);
    background-image:
      radial-gradient(900px 500px at 10% -5%, var(--bg-grad-a), transparent 65%),
      radial-gradient(780px 480px at 92% 8%, var(--bg-grad-b), transparent 65%),
      radial-gradient(640px 420px at 50% 100%, var(--bg-grad-a), transparent 70%);
    background-attachment: scroll;
    transition: background-color 0.28s ease, color 0.28s ease;
    animation: mrzPageEnter 0.32s cubic-bezier(0.22, 1, 0.36, 1) backwards;
  }

  @keyframes mrzPageEnter {
    from { opacity: 0; transform: translateY(6px); }
    to { opacity: 1; transform: none; }
  }

  section[id],
  div[id] {
    scroll-margin-top: 84px;
  }

  /* Navbar dibedakan tegas dari latar halaman */
  header.mrz-card,
  header {
    background: var(--nav-bg) !important;
    border-bottom: 1px solid var(--nav-border) !important;
    box-shadow: var(--nav-shadow);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    transition: background-color 0.28s ease, border-color 0.28s ease, box-shadow 0.28s ease;
  }

  header a,
  header button,
  a,
  button {
    transition:
      background-color 0.22s ease,
      color 0.22s ease,
      border-color 0.22s ease,
      transform 0.22s cubic-bezier(0.22, 1, 0.36, 1),
      opacity 0.22s ease;
  }

  header nav a:hover {
    transform: translateY(-1px);
  }

  /* Animasi smooth drawer navbar HP */
  header nav[id$="MobileNav"] {
    display: grid !important;
    overflow: hidden;
    max-height: 0;
    opacity: 0;
    padding-top: 0 !important;
    padding-bottom: 0 !important;
    border-top-width: 0 !important;
    transform: translateY(-6px);
    pointer-events: none;
    transition:
      max-height 0.34s cubic-bezier(0.22, 1, 0.36, 1),
      opacity 0.24s ease,
      padding 0.28s ease,
      transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
  }
  header nav[id$="MobileNav"].is-open {
    max-height: 260px;
    opacity: 1;
    padding-top: 0.75rem !important;
    padding-bottom: 0.75rem !important;
    border-top-width: 1px !important;
    transform: translateY(0);
    pointer-events: auto;
  }
  @media (min-width: 768px) {
    header nav[id$="MobileNav"] {
      display: none !important;
    }
  }

  [data-menu-toggle] .material-symbols-outlined {
    transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
  }
  [data-menu-toggle][aria-expanded="true"] .material-symbols-outlined {
    transform: rotate(90deg);
  }

  main, section, article, header, footer, form,
  .grid > *, .flex > * {
    min-width: 0;
  }
  img, video, canvas, svg {
    max-width: 100%;
  }
  p, h1, h2, h3, a, span, div {
    overflow-wrap: break-word;
  }
  table {
    display: block;
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
  }

  @media (max-width: 640px) {
    input, select, textarea {
      font-size: 16px !important;
    }
  }

  .font-headline { font-family: 'Space Grotesk', sans-serif; }
  .font-mono-code { font-family: 'Space Mono', monospace; }

  .mrz-card {
    background: var(--surface);
    border: 1px solid var(--border);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
  }
  .mrz-soft {
    background: var(--surface-soft);
    border: 1px solid var(--border);
  }
  .mrz-input {
    background: var(--input-bg) !important;
    border: 1px solid var(--border) !important;
    color: var(--text) !important;
  }
  .mrz-input::placeholder {
    color: var(--text-muted);
    opacity: 0.72;
  }
  .mrz-input:focus {
    border-color: var(--primary) !important;
    box-shadow: 0 0 0 2px var(--primary-soft) !important;
    outline: none;
  }
  .mrz-muted { color: var(--text-muted); }
  .mrz-border { border-color: var(--border); }
  .mrz-btn-primary {
    background: var(--primary);
    color: #F8FAFC;
  }
  .mrz-btn-mint {
    background: var(--mint);
    color: var(--mint-ink);
  }

  .mrz-logo {
    display: inline-block;
    object-fit: contain;
    filter: none;
    transition: filter 0.2s ease;
}

html.dark .mrz-logo,
[data-theme="dark"] .mrz-logo {
    filter: brightness(0) invert(1);
}

  .material-symbols-outlined {
    display: inline-block; width: 1em; height: 1em; line-height: 1 !important;
    box-sizing: content-box; overflow: hidden; white-space: nowrap; direction: ltr; vertical-align: middle;
  }
  [hidden] { display: none !important; }

  /* Full-viewport loading overlay (selalu di tengah layar, bukan tengah page) */
  #mrzLoader {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    width: 100vw;
    height: 100vh;
    height: 100dvh;
    margin: 0;
    z-index: 99999;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
    color: var(--text);
    font-family: 'Geist', sans-serif;
    background: rgba(11, 15, 25, 0.62);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    transition: opacity 0.2s ease, visibility 0.2s ease;
  }
  html[data-theme="light"] #mrzLoader {
    background: rgba(241, 244, 250, 0.72);
  }
  #mrzLoader.is-active {
    opacity: 1;
    visibility: visible;
    pointer-events: all;
  }
  .mrz-spinner {
    width: 34px;
    height: 34px;
    border-radius: 9999px;
    border: 3px solid var(--border);
    border-top-color: var(--mint);
    border-right-color: var(--primary);
    animation: mrzSpin 0.72s linear infinite;
  }
  @keyframes mrzSpin {
    to { transform: rotate(360deg); }
  }
  body.mrz-busy {
    overflow: hidden;
    cursor: wait;
  }
</style>
<script>
  window.mrzShowLoader = function (text) {
    const el = document.getElementById('mrzLoader');
    const label = document.getElementById('mrzLoaderText');
    if (label && text) label.textContent = text;
    if (el) el.classList.add('is-active');
    document.body.classList.add('mrz-busy');
  };

  window.mrzHideLoader = function () {
    const el = document.getElementById('mrzLoader');
    if (el) el.classList.remove('is-active');
    document.body.classList.remove('mrz-busy');
  };

  window.mrzToggleTheme = function () {
    const next = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
    document.documentElement.dataset.theme = next;
    document.documentElement.classList.toggle('dark', next === 'dark');
    localStorage.setItem('mrz-theme', next);
    document.querySelectorAll('[data-theme-icon]').forEach((el) => {
      el.textContent = next === 'light' ? 'dark_mode' : 'light_mode';
    });
    document.querySelectorAll('[data-theme-label]').forEach((el) => {
      el.textContent = next === 'light' ? 'Gelap' : 'Terang';
    });
  };

  document.addEventListener('DOMContentLoaded', () => {
    if (!document.getElementById('mrzLoader')) {
      const overlay = document.createElement('div');
      overlay.id = 'mrzLoader';
      overlay.setAttribute('role', 'status');
      overlay.setAttribute('aria-live', 'polite');
      overlay.innerHTML =
        '<div class="mrz-card rounded-xl px-6 py-5 flex items-center gap-3.5 shadow-xl">' +
        '  <span class="mrz-spinner shrink-0"></span>' +
        '  <div class="space-y-0.5">' +
        '    <div class="font-headline text-sm font-bold">MRZ Store</div>' +
        '    <div id="mrzLoaderText" class="text-xs mrz-muted">Memuat halaman...</div>' +
        '  </div>' +
        '</div>';
      document.documentElement.appendChild(overlay);
    }

    const cur = document.documentElement.dataset.theme || 'dark';
    document.querySelectorAll('[data-theme-icon]').forEach((el) => {
      el.textContent = cur === 'light' ? 'dark_mode' : 'light_mode';
    });
    document.querySelectorAll('[data-theme-label]').forEach((el) => {
      el.textContent = cur === 'light' ? 'Gelap' : 'Terang';
    });

    // Smooth drawer menu HP + rotasi ikon menu <-> close
    document.querySelectorAll('[data-menu-toggle]').forEach((btn) => {
      const target = document.getElementById(btn.getAttribute('data-menu-toggle'));
      if (!target) return;
      target.hidden = false;
      btn.setAttribute('aria-expanded', 'false');

      const setOpen = (open) => {
        target.classList.toggle('is-open', open);
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        const icon = btn.querySelector('.material-symbols-outlined');
        if (icon) icon.textContent = open ? 'close' : 'menu';
      };

      btn.addEventListener('click', () => {
        setOpen(!target.classList.contains('is-open'));
      });

      target.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => setOpen(false));
      });
    });

    // Smooth scroll untuk link section (#...) di halaman yang sama
    document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
      anchor.addEventListener('click', (e) => {
        const hash = anchor.getAttribute('href');
        if (!hash || hash === '#') return;
        const dest = document.querySelector(hash);
        if (!dest) return;
        e.preventDefault();
        dest.scrollIntoView({ behavior: 'smooth', block: 'start' });
        history.replaceState(null, '', hash);
      });
    });

    // Kunci layar dengan loading screen saat pindah halaman lewat link internal
    document.addEventListener('click', (e) => {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      const link = e.target.closest('a[href]');
      if (!link) return;
      const rawHref = link.getAttribute('href') || '';
      if (
        !rawHref ||
        rawHref.startsWith('#') ||
        rawHref.startsWith('javascript:') ||
        rawHref.startsWith('mailto:') ||
        rawHref.startsWith('tel:') ||
        link.hasAttribute('download') ||
        (link.target && link.target !== '_self')
      ) {
        return;
      }
      const nextUrl = new URL(link.href, window.location.href);
      if (nextUrl.origin !== window.location.origin) return;
      if (nextUrl.pathname === window.location.pathname && nextUrl.search === window.location.search && nextUrl.hash) {
        return;
      }
      window.mrzShowLoader('Memuat halaman...');
    });

    // Kunci layar + cegah double-submit saat form dikirim
    document.addEventListener('submit', (e) => {
      const form = e.target;
      if (!(form instanceof HTMLFormElement) || e.defaultPrevented) return;
      if (form.dataset.submitting === '1') {
        e.preventDefault();
        return;
      }
      form.dataset.submitting = '1';
      form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
        btn.disabled = true;
      });
      window.mrzShowLoader('Memproses permintaan...');
    });
  });

  window.addEventListener('pageshow', () => {
    window.mrzHideLoader();
    document.querySelectorAll('form[data-submitting="1"]').forEach((form) => {
      delete form.dataset.submitting;
      form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
        btn.disabled = false;
      });
    });
  });
</script>