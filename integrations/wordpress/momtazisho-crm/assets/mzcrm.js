/* Momtazisho CRM: first-touch tracking, form submit, popup. No dependencies. */
(function () {
  'use strict';
  var C = window.MZCRM || {};
  var TOUCH = 'mzcrm_touch';
  var DONE = 'mzcrm_done';
  var LATER = 'mzcrm_later';

  function store(k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } }
  function cookie(k, v, days) {
    if (v === undefined) {
      var m = document.cookie.match(new RegExp('(?:^|; )' + k + '=([^;]*)'));
      return m ? decodeURIComponent(m[1]) : null;
    }
    document.cookie = k + '=' + encodeURIComponent(v) + '; path=/; max-age=' + Math.round(days * 86400) + '; SameSite=Lax';
  }

  // Remember where the visitor first came from (utm_source / src / referrer) for 30 days.
  (function track() {
    var q = new URLSearchParams(location.search);
    var src = q.get('utm_source') || q.get('src') || q.get('source') || '';
    var camp = q.get('utm_campaign') || q.get('campaign') || '';
    var lk = (q.get('lk') || '').replace(/[^A-Za-z0-9_-]/g, '').slice(0, 40);
    var ref = document.referrer && document.referrer.indexOf(location.host) === -1 ? document.referrer : '';
    var old = null;
    try { old = JSON.parse(store(TOUCH) || 'null'); } catch (e) { old = null; }
    var fresh = old && Date.now() - old.t < 30 * 86400000;
    if (src || camp || lk || !fresh) {
      if (!src && ref) src = ref.replace(/^https?:\/\//, '').split('/')[0];
      if (src || camp || lk || !fresh) {
        store(TOUCH, JSON.stringify({ s: src || (fresh ? old.s : ''), c: camp || (fresh ? old.c : ''), k: lk || (fresh ? old.k || '' : ''), u: location.href.slice(0, 250), r: ref.slice(0, 250), t: Date.now() }));
      }
    }
  })();

  function touch() { try { return JSON.parse(store(TOUCH) || '{}') || {}; } catch (e) { return {}; } }

  var FA = '۰۱۲۳۴۵۶۷۸۹', AR = '٠١٢٣٤٥٦٧٨٩';
  function digits(s) { return String(s || '').replace(/[۰-۹٠-٩]/g, function (d) { var i = FA.indexOf(d); return String(i >= 0 ? i : AR.indexOf(d)); }); }
  function mobile(s) {
    var d = digits(s).replace(/[^\d+]/g, '');
    if (d.indexOf('+98') === 0) d = '0' + d.slice(3);
    else if (d.indexOf('0098') === 0) d = '0' + d.slice(4);
    else if (d.indexOf('98') === 0 && d.length === 12) d = '0' + d.slice(2);
    else if (d.charAt(0) === '9' && d.length === 10) d = '0' + d;
    return /^09\d{9}$/.test(d) ? d : '';
  }

  function submit(form) {
    var msg = form.querySelector('.mzcrm-msg');
    var btn = form.querySelector('button[type=submit]');
    var phoneInput = form.querySelector('[name=phone]');
    var phone = mobile(phoneInput.value);
    if (!phone) {
      msg.className = 'mzcrm-msg is-err';
      msg.textContent = 'شماره موبایل درست نیست؛ مثل ۰۹۱۲۱۲۳۴۵۶۷ بنویس.';
      phoneInput.setAttribute('aria-invalid', 'true');
      phoneInput.focus();
      return;
    }
    phoneInput.removeAttribute('aria-invalid');
    var t = touch();
    var data = { phone: phone, form: form.getAttribute('data-form') || '', source: t.s || '', campaign: t.c || '', landing_url: t.u || location.href, referrer: t.r || '', link: t.k || '' };
    Array.prototype.forEach.call(form.elements, function (el) {
      if (!el.name || el.name === 'phone') return;
      if ((el.type === 'radio' || el.type === 'checkbox') && !el.checked) return;
      data[el.name] = el.type === 'checkbox' ? true : el.value;
    });
    btn.disabled = true;
    msg.className = 'mzcrm-msg';
    msg.textContent = 'در حال ثبت…';
    fetch(C.endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data), credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) {
        if (!res.ok) throw new Error((res.j && (res.j.error || res.j.message)) || 'ثبت نشد؛ دوباره امتحان کن.');
        cookie(DONE, '1', 365);
        form.classList.add('is-done');
        msg.className = 'mzcrm-msg is-ok';
        msg.textContent = (res.j && res.j.message) || C.thanks || 'ثبت شد.';
        if (window.dataLayer) window.dataLayer.push({ event: 'mzcrm_lead', form: data.form });
      })
      .catch(function (e) {
        msg.className = 'mzcrm-msg is-err';
        msg.textContent = e && e.message && e.message !== 'Failed to fetch' ? e.message : 'اتصال برقرار نشد؛ دوباره امتحان کن.';
        btn.disabled = false;
      });
  }

  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f && f.classList && f.classList.contains('mzcrm-form')) { e.preventDefault(); submit(f); }
  });

  // Popup: after the configured delay, unless already submitted or dismissed recently.
  var pop = document.getElementById('mzcrm-pop');
  if (!pop || cookie(DONE) || cookie(LATER)) return;
  var lastFocus = null;
  function close() {
    pop.hidden = true;
    document.documentElement.classList.remove('mzcrm-lock');
    if (!cookie(DONE)) cookie(LATER, '1', C.popupDays || 3);
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }
  function open() {
    if (cookie(DONE) || cookie(LATER) || document.querySelector('.mzcrm-form.is-done')) return;
    lastFocus = document.activeElement;
    pop.hidden = false;
    document.documentElement.classList.add('mzcrm-lock');
    var i = pop.querySelector('input[name=phone]');
    if (i) setTimeout(function () { i.focus(); }, 50);
  }
  pop.addEventListener('click', function (e) {
    if (e.target === pop || (e.target.closest && e.target.closest('[data-mzcrm-close]'))) close();
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !pop.hidden) close(); });
  setTimeout(open, (C.popupDelay || 0) * 1000);
})();
