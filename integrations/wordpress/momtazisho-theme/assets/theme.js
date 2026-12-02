/* ممتازی‌شو theme: sticky header, drawer, reveal on scroll, voice player, table of contents. */
(function () {
  'use strict';
  var d = document;

  var header = d.querySelector('[data-header]');
  if (header) {
    var onScroll = function () { header.classList.toggle('is-stuck', window.scrollY > 8); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  // Drawer menu with focus return and Escape.
  var drawer = d.querySelector('[data-drawer]');
  var opener = d.querySelector('[data-drawer-open]');
  function setDrawer(open) {
    if (!drawer) return;
    drawer.classList.toggle('is-open', open);
    drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
    if (opener) opener.setAttribute('aria-expanded', open ? 'true' : 'false');
    d.documentElement.style.overflow = open ? 'hidden' : '';
    if (open) { var f = drawer.querySelector('a, button'); if (f) f.focus(); } else if (opener) { opener.focus(); }
  }
  if (opener) opener.addEventListener('click', function () { setDrawer(true); });
  d.querySelectorAll('[data-drawer-close]').forEach(function (b) { b.addEventListener('click', function () { setDrawer(false); }); });
  if (drawer) drawer.querySelectorAll('a').forEach(function (a) { a.addEventListener('click', function () { setDrawer(false); }); });
  d.addEventListener('keydown', function (e) { if (e.key === 'Escape' && drawer && drawer.classList.contains('is-open')) setDrawer(false); });

  // Reveal on scroll.
  var items = d.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -8% 0px' });
    items.forEach(function (el) { io.observe(el); });
  } else {
    items.forEach(function (el) { el.classList.add('is-in'); });
  }

  // Voice players: one plays at a time.
  var FA = '۰۱۲۳۴۵۶۷۸۹';
  function fa(n) { return String(n).replace(/\d/g, function (x) { return FA[x]; }); }
  function mmss(s) { s = Math.max(0, Math.floor(s || 0)); return fa(Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2)); }
  var playing = null;
  var PLAY = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5.5v13l11-6.5-11-6.5Z" fill="currentColor"/></svg>';
  var PAUSE = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5h3v14H8zM13 5h3v14h-3z" fill="currentColor"/></svg>';
  d.querySelectorAll('[data-player]').forEach(function (p) {
    var a = p.querySelector('audio'), btn = p.querySelector('button'), bar = p.querySelector('.bar'), fill = bar.querySelector('i'), t = p.querySelector('time');
    btn.addEventListener('click', function () {
      if (a.paused) { if (playing && playing !== a) playing.pause(); a.play(); playing = a; } else { a.pause(); }
    });
    a.addEventListener('play', function () { btn.innerHTML = PAUSE; });
    a.addEventListener('pause', function () { btn.innerHTML = PLAY; });
    a.addEventListener('loadedmetadata', function () { t.textContent = mmss(a.duration); });
    a.addEventListener('timeupdate', function () {
      var pct = a.duration ? (a.currentTime / a.duration) * 100 : 0;
      fill.style.width = pct + '%';
      bar.setAttribute('aria-valuenow', Math.round(pct));
      t.textContent = mmss(a.currentTime);
    });
    a.addEventListener('ended', function () { fill.style.width = '0%'; t.textContent = mmss(a.duration); });
    bar.addEventListener('click', function (e) {
      if (!a.duration) return;
      var r = bar.getBoundingClientRect();
      a.currentTime = ((r.right - e.clientX) / r.width) * a.duration; // RTL: progress grows from the right
    });
  });

  // Table of contents from the article's h2/h3.
  var toc = d.querySelector('[data-toc]'), src = d.querySelector('[data-toc-source]');
  if (toc && src) {
    var hs = src.querySelectorAll('h2, h3');
    if (hs.length < 2) { toc.closest('.card').hidden = true; }
    hs.forEach(function (h, i) {
      if (!h.id) h.id = 'part-' + (i + 1);
      var a = d.createElement('a');
      a.href = '#' + h.id; a.textContent = h.textContent;
      if (h.tagName === 'H3') a.style.paddingRight = '14px';
      toc.appendChild(a);
    });
  }

  // Lead-gated files (e.g. a top student's PDF) unlock after the form on the page is sent.
  var unlock = d.querySelector('[data-unlock]');
  if (unlock && 'MutationObserver' in window) {
    new MutationObserver(function () {
      if (d.querySelector('.mzcrm-form.is-done')) unlock.hidden = false;
    }).observe(d.body, { subtree: true, attributes: true, attributeFilter: ['class'] });
  }

  // ?who=parent preselects «والد دانش‌آموزم» on consultation forms.
  if (/[?&]who=parent/.test(location.search)) {
    d.querySelectorAll('.mzcrm-form input[name=audience][value=PARENT]').forEach(function (r) { r.checked = true; });
  }
})();
