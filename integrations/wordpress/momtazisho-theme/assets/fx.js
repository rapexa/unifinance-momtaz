/* ممتازی‌شو theme 2.x: calm motion only. Headings and card groups fade in once, numbers count up. */
(function () {
  'use strict';
  var d = document;
  var FA = '۰۱۲۳۴۵۶۷۸۹';
  function fa(n) { return String(n).replace(/\d/g, function (x) { return FA[x]; }); }
  var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function count(el) {
    var to = parseInt(el.getAttribute('data-count'), 10) || 0;
    if (still || to < 2) { el.textContent = fa(to); return; }
    var t0 = null;
    function step(t) {
      if (!t0) t0 = t;
      var p = Math.min(1, (t - t0) / 900);
      el.textContent = fa(Math.round(to * (1 - Math.pow(1 - p, 3))));
      if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }
  function show(el) {
    if (el.classList.contains('is-in')) return;
    el.classList.add('is-in');
    if (el.hasAttribute('data-count')) count(el);
  }

  var watch = d.querySelectorAll('.split, .stagger, [data-count]');
  if ('IntersectionObserver' in window && !still) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { show(en.target); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -6% 0px' });
    watch.forEach(function (el) { io.observe(el); });
    // Anything still hidden a moment after load is shown anyway.
    window.addEventListener('load', function () { setTimeout(function () { d.querySelectorAll('.split:not(.is-in), .stagger:not(.is-in)').forEach(function (el) { if (el.getBoundingClientRect().top < innerHeight) show(el); }); }, 600); });
  } else {
    watch.forEach(show);
  }
})();
