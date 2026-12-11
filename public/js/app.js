document.addEventListener('DOMContentLoaded', function () {
  // Show / hide password
  document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.dataset.togglePassword);
      if (!input) return;
      input.type = input.type === 'password' ? 'text' : 'password';
      btn.classList.toggle('on', input.type === 'text');
    });
  });

  // Button spinner on submit
  document.querySelectorAll('form[data-loading]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var b = form.querySelector('button[type=submit]');
      if (b) { setTimeout(function () { b.classList.add('loading'); }, 0); }
    });
  });

  // Confirm dialogs
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!window.confirm(form.dataset.confirm)) { e.preventDefault(); }
    });
  });

  // Tabs (project page)
  var tabs = document.querySelectorAll('[data-tab]');
  function showTab(name) {
    tabs.forEach(function (t) { t.classList.toggle('active', t.dataset.tab === name); });
    document.querySelectorAll('.tab-panel').forEach(function (p) { p.hidden = p.id !== 'tab-' + name; });
  }
  if (tabs.length) {
    tabs.forEach(function (t) { t.addEventListener('click', function () { showTab(t.dataset.tab); history.replaceState(null, '', '#' + t.dataset.tab); }); });
    var start = location.hash.replace('#', '');
    showTab(document.getElementById('tab-' + start) ? start : tabs[0].dataset.tab);
  }

  // Mobile sidebar
  var menu = document.getElementById('menu-btn');
  if (menu) {
    menu.addEventListener('click', function () { document.body.classList.toggle('nav-open'); });
    document.addEventListener('click', function (e) {
      if (document.body.classList.contains('nav-open') && !e.target.closest('.sidebar') && !e.target.closest('#menu-btn')) document.body.classList.remove('nav-open');
    });
  }
});

/* ---- Motion helpers ---- */
document.addEventListener('DOMContentLoaded', function () {
  var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (calm) return;

  // Count-up for dashboard numbers (e.g. 12, 68%)
  document.querySelectorAll('.stat .num').forEach(function (el) {
    var m = el.textContent.trim().match(/^(\d+)(%?)$/);
    if (!m) return;
    var target = parseInt(m[1], 10), suffix = m[2], start = null, dur = 900;
    if (target === 0) return;
    el.textContent = '0' + suffix;
    function tick(ts) {
      if (start === null) start = ts;
      var p = Math.min((ts - start) / dur, 1), eased = 1 - Math.pow(1 - p, 3);
      el.textContent = Math.round(target * eased) + suffix;
      if (p < 1) requestAnimationFrame(tick);
    }
    setTimeout(function () { requestAnimationFrame(tick); }, 200);
  });

  // Fade out before navigating to another page of the app
  document.querySelectorAll('a[href]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      var href = a.getAttribute('href');
      if (!href || href.charAt(0) === '#' || a.target === '_blank' || e.metaKey || e.ctrlKey || e.shiftKey) return;
      if (a.host !== window.location.host || a.hasAttribute('download') || /\/download$/.test(a.pathname)) return;
      document.body.classList.add('leaving');
    });
  });
  window.addEventListener('pageshow', function () { document.body.classList.remove('leaving'); });
});

/* Background: soft color glows (no bubbles). */
document.addEventListener('DOMContentLoaded', function () {
  ['a', 'b', 'c'].forEach(function (k) {
    var g = document.createElement('div'); g.className = 'glow ' + k; g.setAttribute('aria-hidden', 'true'); document.body.prepend(g);
  });
});

/* Register page: sample ID buttons and role auto-pick from the ID prefix */
document.addEventListener('DOMContentLoaded', function () {
  var idInput = document.getElementById('id_number'), role = document.getElementById('role');
  if (!idInput) return;
  function pick() {
    if (!role) return;
    var v = idInput.value.toUpperCase();
    if (v.indexOf('TE-') === 0) role.value = 'instructor';
    else if (v.indexOf('AD-') === 0) role.value = 'adviser';
    else if (v.indexOf('CO-') === 0) role.value = 'coordinator';
    else if (v.indexOf('ST-') === 0 && ['instructor', 'adviser', 'coordinator'].indexOf(role.value) !== -1) role.value = 'student';
  }
  idInput.addEventListener('input', pick);
});

/* Light beams that run along the grid lines (grid cell = 46px) */
document.addEventListener('DOMContentLoaded', function () {
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var CELL = 46, wrap = document.createElement('div');
  wrap.className = 'beams'; wrap.setAttribute('aria-hidden', 'true');
  var small = window.innerWidth < 860, rows = Math.floor(window.innerHeight * 0.75 / CELL), cols = Math.floor(window.innerWidth / CELL);

  function add(cls, pos, dur, delay) {
    var b = document.createElement('div');
    b.className = 'beam ' + cls;
    if (cls === 'h') b.style.top = pos + 'px'; else b.style.left = pos + 'px';
    b.style.animationDuration = dur + 's';
    b.style.animationDelay = delay + 's';
    wrap.appendChild(b);
  }
  function rnd(a, b) { return a + Math.random() * (b - a); }

  var h = small ? 4 : 8, v = small ? 3 : 7;
  for (var i = 0; i < h; i++) add('h', (1 + Math.floor(Math.random() * Math.max(rows, 2))) * CELL, rnd(8, 16), -rnd(0, 14));
  for (var j = 0; j < v; j++) add('v', (1 + Math.floor(Math.random() * Math.max(cols, 2))) * CELL, rnd(9, 18), -rnd(0, 16));
  document.body.prepend(wrap);
});

/* Window tiles (each one glows on its own) and tiny drifting dots */
document.addEventListener('DOMContentLoaded', function () {
  var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  function rnd(a, b) { return a + Math.random() * (b - a); }

  function buildTiles() {
    var box = document.querySelector('.tiles');
    if (!box || getComputedStyle(box).display === 'none') return;
    box.innerHTML = '';
    var r = box.getBoundingClientRect();
    var cols = Math.max(1, Math.floor(r.width / 72)), rows = Math.max(1, Math.floor(r.height / 66));
    for (var i = 0; i < cols * rows; i++) {
      var t = document.createElement('div');
      t.className = 'tile';
      var faint = Math.random() < 0.18;
      var lo = faint ? rnd(0.03, 0.07) : rnd(0.08, 0.2), hi = faint ? rnd(0.1, 0.2) : rnd(0.35, 0.8);
      t.style.setProperty('--lo', lo.toFixed(2));
      t.style.setProperty('--hi', hi.toFixed(2));
      t.style.setProperty('--d', rnd(3.5, 8).toFixed(1) + 's');
      t.style.setProperty('--delay', (-rnd(0, 8)).toFixed(1) + 's');
      if (calm) t.style.opacity = ((lo + hi) / 2).toFixed(2);
      box.appendChild(t);
    }
  }
  buildTiles();
  var timer;
  window.addEventListener('resize', function () { clearTimeout(timer); timer = setTimeout(buildTiles, 250); });

  if (calm) return;
  var n = window.innerWidth < 860 ? 6 : 14;
  for (var d = 0; d < n; d++) {
    var dot = document.createElement('div'), size = rnd(2, 4.5);
    dot.className = 'dot'; dot.setAttribute('aria-hidden', 'true');
    dot.style.width = dot.style.height = size + 'px';
    dot.style.left = rnd(2, 98) + 'vw'; dot.style.top = rnd(4, 96) + 'vh';
    dot.style.setProperty('--dx', rnd(-60, 60).toFixed(0) + 'px');
    dot.style.setProperty('--dy', rnd(-60, 60).toFixed(0) + 'px');
    dot.style.setProperty('--d', rnd(12, 24).toFixed(1) + 's');
    dot.style.setProperty('--t', rnd(3, 6).toFixed(1) + 's');
    document.body.prepend(dot);
  }
});

document.addEventListener('DOMContentLoaded', function () {
  var preview = document.querySelector('[data-docx-preview]');
  if (!preview) return;

  function showError() {
    preview.textContent = 'The document preview could not be loaded. You can still download the original file.';
  }

  if (!window.mammoth || !window.DOMPurify) {
    showError();
    return;
  }

  fetch(preview.dataset.docxUrl, { credentials: 'same-origin' })
    .then(function (response) {
      if (!response.ok) throw new Error('The document request failed.');
      return response.arrayBuffer();
    })
    .then(function (arrayBuffer) {
      return window.mammoth.convertToHtml({ arrayBuffer: arrayBuffer });
    })
    .then(function (result) {
      var safeHtml = window.DOMPurify.sanitize(result.value, {
        ALLOWED_TAGS: ['a', 'blockquote', 'br', 'caption', 'div', 'em', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'img', 'li', 'ol', 'p', 'span', 'strong', 'sub', 'sup', 'table', 'tbody', 'td', 'tfoot', 'th', 'thead', 'tr', 'u', 'ul'],
        ALLOWED_ATTR: ['alt', 'colspan', 'href', 'rowspan', 'src', 'title']
      });

      if (!safeHtml.trim()) {
        showError();
        return;
      }

      preview.innerHTML = safeHtml;
    })
    .catch(function (error) {
      console.error('DOCX preview failed.', error);
      showError();
    });
});
