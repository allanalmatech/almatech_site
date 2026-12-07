/* assets/js/main.js
   Theme switch, accessibility panel, scroll effects and reveal-on-scroll.
   No dependencies (Bootstrap's bundle is only used if present).
   Choices are stored in localStorage: "at-theme" and "at-a11y". The inline
   script in includes/header.php applies them before first paint. */
(function () {
  'use strict';

  var root = document.documentElement;
  var THEME_KEY = 'at-theme';
  var A11Y_KEY = 'at-a11y';
  var TOGGLES = ['contrast', 'readable', 'links', 'spacing', 'no-motion'];
  var mqReduce = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };

  function store(key, value) { try { localStorage.setItem(key, value); } catch (e) {} }
  function read(key) { try { return localStorage.getItem(key); } catch (e) { return null; } }
  function motionOff() { return mqReduce.matches || root.classList.contains('a11y-no-motion'); }
  function announce(msg) {
    var el = document.getElementById('a11yStatus');
    if (el) { el.textContent = ''; setTimeout(function () { el.textContent = msg; }, 30); }
  }

  /* ---------- Theme ---------- */
  function currentTheme() { return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light'; }

  function applyTheme(theme, save) {
    root.setAttribute('data-theme', theme);
    root.setAttribute('data-bs-theme', theme);
    if (save) store(THEME_KEY, theme);
    var next = theme === 'dark' ? 'light' : 'dark';
    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
      btn.setAttribute('aria-label', 'Switch to ' + next + ' theme');
      btn.setAttribute('title', 'Switch to ' + next + ' theme');
    });
    document.querySelectorAll('[data-a11y-theme]').forEach(function (btn) {
      btn.setAttribute('aria-pressed', String(btn.getAttribute('data-a11y-theme') === theme));
    });
  }

  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-theme-toggle]');
    if (t) {
      applyTheme(currentTheme() === 'dark' ? 'light' : 'dark', true);
      announce(currentTheme() === 'dark' ? 'Dark theme on' : 'Light theme on');
    }
    var p = e.target.closest('[data-a11y-theme]');
    if (p) { applyTheme(p.getAttribute('data-a11y-theme'), true); announce(currentTheme() + ' theme on'); }
  });

  // Follow the OS setting until the visitor picks a theme themselves
  if (window.matchMedia) {
    var mqDark = window.matchMedia('(prefers-color-scheme: dark)');
    var onScheme = function (ev) { if (!read(THEME_KEY)) applyTheme(ev.matches ? 'dark' : 'light', false); };
    if (mqDark.addEventListener) mqDark.addEventListener('change', onScheme);
  }
  applyTheme(currentTheme(), false);

  /* ---------- Accessibility settings ---------- */
  function getA11y() {
    try { return JSON.parse(read(A11Y_KEY) || '{}') || {}; } catch (e) { return {}; }
  }

  function applyA11y(s) {
    root.classList.remove('a11y-text-1', 'a11y-text-2');
    if (s.text === 1 || s.text === 2) root.classList.add('a11y-text-' + s.text);
    TOGGLES.forEach(function (k) { root.classList.toggle('a11y-' + k, !!s[k]); });

    document.querySelectorAll('[data-a11y-text]').forEach(function (btn) {
      btn.setAttribute('aria-pressed', String(Number(btn.getAttribute('data-a11y-text')) === (s.text || 0)));
    });
    document.querySelectorAll('[data-a11y-toggle]').forEach(function (btn) {
      btn.setAttribute('aria-pressed', String(!!s[btn.getAttribute('data-a11y-toggle')]));
    });
    syncCarousel();
  }

  var a11y = getA11y();
  applyA11y(a11y);

  document.addEventListener('click', function (e) {
    var size = e.target.closest('[data-a11y-text]');
    if (size) {
      a11y.text = Number(size.getAttribute('data-a11y-text')) || 0;
      store(A11Y_KEY, JSON.stringify(a11y)); applyA11y(a11y);
      announce(['Default text size', 'Larger text', 'Largest text'][a11y.text]);
      return;
    }
    var tog = e.target.closest('[data-a11y-toggle]');
    if (tog) {
      var k = tog.getAttribute('data-a11y-toggle');
      a11y[k] = !a11y[k];
      store(A11Y_KEY, JSON.stringify(a11y)); applyA11y(a11y);
      announce(tog.querySelector('strong').textContent + (a11y[k] ? ' on' : ' off'));
      return;
    }
    if (e.target.closest('[data-a11y-reset]')) {
      a11y = {};
      store(A11Y_KEY, '{}');
      try { localStorage.removeItem(THEME_KEY); } catch (err) {}
      applyA11y(a11y);
      applyTheme(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light', false);
      announce('All accessibility settings reset');
    }
  });

  /* ---------- Carousel: stop auto-play when motion is off ---------- */
  function syncCarousel() {
    var el = document.getElementById('homeSlider');
    if (!el || !window.bootstrap || !window.bootstrap.Carousel) return;
    var c = window.bootstrap.Carousel.getOrCreateInstance(el);
    var btn = document.querySelector('[data-slider-pause]');
    if (motionOff()) {
      c.pause();
      el.setAttribute('data-paused', 'true');
    }
    if (btn) {
      var paused = el.getAttribute('data-paused') === 'true';
      btn.setAttribute('aria-pressed', String(paused));
      btn.setAttribute('aria-label', paused ? 'Play slideshow' : 'Pause slideshow');
      btn.innerHTML = paused ? '<i class="bi bi-play-fill" aria-hidden="true"></i>' : '<i class="bi bi-pause-fill" aria-hidden="true"></i>';
    }
  }
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-slider-pause]');
    if (!btn || !window.bootstrap) return;
    var el = document.getElementById('homeSlider');
    var c = window.bootstrap.Carousel.getOrCreateInstance(el);
    if (el.getAttribute('data-paused') === 'true') { el.setAttribute('data-paused', 'false'); c.cycle(); }
    else { el.setAttribute('data-paused', 'true'); c.pause(); }
    syncCarousel();
  });
  window.addEventListener('load', syncCarousel);

  /* ---------- Scroll effects ---------- */
  var nav = document.querySelector('.site-nav');
  var bar = document.querySelector('.scroll-progress');
  var toTop = document.querySelector('.to-top');
  var heroes = document.querySelectorAll('.hero-scroll-blur');
  var ticking = false;

  function onScroll() {
    var y = window.scrollY || window.pageYOffset || 0;
    var h = document.documentElement.scrollHeight - window.innerHeight;
    if (nav) nav.classList.toggle('is-scrolled', y > 8);
    if (bar) bar.style.transform = 'scaleX(' + (h > 0 ? Math.min(1, y / h) : 0) + ')';
    if (toTop) toTop.classList.toggle('is-visible', y > 700);
    if (heroes.length && !motionOff()) {
      var blur = (Math.min(y / 320, 1) * 6).toFixed(2) + 'px';
      heroes.forEach(function (el) { el.style.setProperty('--hero-scroll-blur', blur); });
    }
    ticking = false;
  }
  window.addEventListener('scroll', function () {
    if (!ticking) { ticking = true; window.requestAnimationFrame(onScroll); }
  }, { passive: true });
  onScroll();

  if (toTop) {
    toTop.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: motionOff() ? 'auto' : 'smooth' });
      var main = document.getElementById('main');
      if (main) main.focus({ preventScroll: true });
    });
  }

  // Close the mobile menu after picking a link
  document.querySelectorAll('#navMain .nav-link').forEach(function (a) {
    a.addEventListener('click', function () {
      var menu = document.getElementById('navMain');
      if (menu && menu.classList.contains('show') && window.bootstrap) {
        window.bootstrap.Collapse.getOrCreateInstance(menu).hide();
      }
    });
  });

  /* ---------- Reveal on scroll ---------- */
  var revealSelector = [
    '.section-head', '.section h2.h3', '.service-card', '.project-card', '.blog-card',
    '.featured-card', '.stat-card', '.cta', '.panel', '.related-link', '.map-embed', '[data-reveal]'
  ].join(',');

  function setupReveal() {
    if (!('IntersectionObserver' in window)) return;
    var items = Array.prototype.slice.call(document.querySelectorAll(revealSelector)).filter(function (el) {
      return !el.closest('.hero, .slider-row, .modal, .offcanvas, .carousel');
    });
    if (!items.length) return;

    // Stagger siblings inside the same grid row
    items.forEach(function (el) {
      var col = el.closest('[class*="col-"]');
      var row = col && col.parentElement;
      if (row) {
        var idx = Array.prototype.indexOf.call(row.children, col);
        el.style.setProperty('--reveal-delay', (Math.min(idx, 5) * 0.08) + 's');
      }
      el.classList.add('reveal');
    });

    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) { entry.target.classList.add('is-in'); io.unobserve(entry.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
    items.forEach(function (el) { io.observe(el); });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', setupReveal);
  else setupReveal();
})();
