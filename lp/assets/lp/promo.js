/* H View site offers (r100): blog slide-in, interactive celebration card, page offer, in-article poster banner.
   One pop-up per visit at most; snoozed 2 days after closing, 30 days after sending details. Tracks to /lp/api/ev. */
(function () {
  'use strict';
  var C = window.HVP; if (!C || !C.svcs) return;
  var d = document, W = window, L = location, path = L.pathname;
  var RM = W.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  function hex(n) { var a = new Uint8Array(n), s = ''; try { crypto.getRandomValues(a); } catch (e) { for (var i = 0; i < n; i++) a[i] = Math.random() * 256; } for (var j = 0; j < n; j++) s += ('0' + a[j].toString(16)).slice(-2); return s; }
  function ls(k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } }
  function ss(k, v) { try { if (v === undefined) return sessionStorage.getItem(k); sessionStorage.setItem(k, v); } catch (e) { return null; } }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  var vid = ls('lp_vid'); if (!/^[a-f0-9]{16}$/.test(vid || '')) { vid = hex(8); ls('lp_vid', vid); }
  var sid = ss('lp_sid'), last = +(ss('lp_last') || 0); if (!/^[a-f0-9]{16}$/.test(sid || '') || Date.now() - last > 1800000) { sid = hex(8); ss('lp_sid', sid); } ss('lp_last', Date.now());

  /* ---------- what kind of page is this */
  var og = d.querySelector('meta[property="og:type"]');
  var kind = /^\/interactive(\/|$)/.test(path) ? 'ix' : (og && og.content === 'article' ? 'blog' : 'page');
  function send(svc, e, x) {
    try { var f = new FormData(); f.append('svc', svc); f.append('e', e); f.append('x', x || kind); f.append('sid', sid); f.append('vid', vid); f.append('src', 'hview-site'); f.append('med', x || kind); f.append('cmp', 'popup'); f.append('ref', L.href.slice(0, 200));
      if (!(navigator.sendBeacon && navigator.sendBeacon('/lp/api/ev', f))) fetch('/lp/api/ev', { method: 'POST', body: f, keepalive: true }); } catch (er) {}
    try { if (W.gtag) W.gtag('event', 'hv_offer_' + e, { service: svc, placement: x || kind }); } catch (er) {}
  }
  function link(k, place) { return C.svcs[k].url + '?utm_source=hview-site&utm_medium=' + place + '&utm_campaign=' + (place === 'inart' ? 'banner' : 'popup'); }
  /* topic match for articles */
  function topic() {
    var t = ((d.title || '') + ' ' + ((d.querySelector('meta[name=keywords]') || {}).content || '') + ' ' + ((d.querySelector('meta[property="article:section"]') || {}).content || '') + ' ' + ((d.querySelector('h1') || {}).textContent || '')).toLowerCase();
    if (/\bgst\b|invoice|billing|accounting|tally|inventory|stock|\berp\b|tax|payroll|bookkeep|retail|wholesale|distribut|pharma|restaurant/.test(t)) return 'erp';
    if (/\bcrm\b|\bsales\b|\bleads?\b|customer|follow.?up|client|marketing|real estate|clinic|coaching|institute|insurance|agency/.test(t)) return 'crm';
    return 'web';
  }
  var css = false; function loadCss(cb) { if (css) return cb(); css = true; var l = d.createElement('link'); l.rel = 'stylesheet'; l.href = C.css; l.onload = function () { cb(); }; l.onerror = function () { cb(); }; d.head.appendChild(l); }
  function art(k) { /* small animated illustration per service (decorative) */
    if (k === 'erp') return '<div class="hvp-art hvp-art-erp" aria-hidden="true"><div class="hvp-inv"><b></b><i></i><i></i><i></i><em>GST ✓</em></div><div class="hvp-stk"><i style="--w:82%"></i><i style="--w:56%"></i><i class="lo" style="--w:18%"></i></div></div>';
    if (k === 'crm') return '<div class="hvp-art hvp-art-crm" aria-hidden="true"><div class="hvp-col"><i></i><i class="mv"></i></div><div class="hvp-col"><i></i></div><div class="hvp-col won"><i></i></div></div>';
    return '<div class="hvp-art hvp-art-web" aria-hidden="true"><div class="hvp-win"><span></span><b></b><i></i><i></i><em>Enquire</em></div><div class="hvp-ping">📩</div></div>';
  }
  function form(k, place, waOk) {
    return '<form class="hvp-form" novalidate data-k="' + k + '"><div class="hvp-f2"><label><span>Your name</span><input name="name" autocomplete="name" required maxlength="80"></label><label><span>Mobile number</span><input name="phone" type="tel" inputmode="numeric" autocomplete="tel" required maxlength="14" placeholder="10-digit"></label></div>'
      + '<input class="hvp-hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true"><button class="hvp-btn" type="submit"><span>Get my free quote</span> →</button><p class="hvp-msg" role="status"></p>'
      + '<p class="hvp-fine">Paid service by H View · free consultation · we call ' + esc(C.hours) + '</p></form>';
  }

  /* ---------- show / close */
  var hid = [], shown = false, box = null, back = null, lastFocus = null, tok = null, tokAt = 0;
  function snoozed() { var u = +(ls('hvp_snooze') || 0); return Date.now() < u || ss('hvp_shown') === '1'; }
  function seen(m) { if (m.closest('.hvp') || m.hidden) return false; var r = m.getBoundingClientRect(), cs = getComputedStyle(m); return r.width > 40 && r.height > 40 && r.right > 0 && r.left < innerWidth && r.bottom > 0 && r.top < innerHeight && cs.visibility !== 'hidden' && cs.display !== 'none' && +cs.opacity > .1; }
  function busy() { if ([].some.call(d.querySelectorAll('[aria-modal="true"],dialog[open]'), seen)) return true; if (/^hidden/.test(getComputedStyle(d.body).overflowY) || /^hidden/.test(getComputedStyle(d.documentElement).overflowY)) return true; var a = d.activeElement; return !!(a && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName) && !a.closest('.hvp')); }
  function getTok() { tokAt = Date.now(); return fetch('/lp/api/tok', { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (j) { tok = j; return j; }).catch(function () { return null; }); }
  function close(why) {
    if (!box) return; send(box.getAttribute('data-k'), 'pop_close', kind); if (why !== 'lead') ls('hvp_snooze', Date.now() + 2 * 864e5);
    box.classList.remove('is-in'); if (back) back.classList.remove('is-in'); var b = box, bk = back; box = null; back = null;
    setTimeout(function () { b.remove(); if (bk) bk.remove(); }, RM ? 0 : 320); hid.forEach(function (n) { n.style.visibility = ''; }); hid = []; d.removeEventListener('keydown', onKey); if (lastFocus && lastFocus.focus) try { lastFocus.focus(); } catch (e) {}
  }
  function onKey(e) { if (e.key === 'Escape') close('esc'); if (e.key === 'Tab' && box && box.getAttribute('aria-modal') === 'true') { var f = [].slice.call(box.querySelectorAll('a[href],button,input:not([tabindex="-1"]),select')).filter(function (x) { return x.offsetParent !== null; }); if (!f.length) return; var a = f[0], z = f[f.length - 1]; if (e.shiftKey && d.activeElement === a) { e.preventDefault(); z.focus(); } else if (!e.shiftKey && d.activeElement === z) { e.preventDefault(); a.focus(); } } }
  function wire(k0) {
    box.addEventListener('click', function (e) {
      var t = e.target;
      if (t.closest('[data-x]')) { e.preventDefault(); close('x'); return; }
      var go = t.closest('[data-go]'); if (go) { send(box.getAttribute('data-k'), 'pop_click', kind); return; }
      var pick = t.closest('[data-pick]'); if (pick) { var k = pick.getAttribute('data-pick'); box.setAttribute('data-k', k); [].forEach.call(box.querySelectorAll('[data-pick]'), function (b) { var on = b === pick; b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); }); fill(k); }
    });
    if (back) back.addEventListener('click', function () { close('backdrop'); });
    box.addEventListener('submit', submit); d.addEventListener('keydown', onKey);
    box.addEventListener('focusin', function once() { if (!tok) getTok(); box.removeEventListener('focusin', once); });
  }
  function fill(k) { var s = C.svcs[k]; var set = function (sel, h) { var el = box.querySelector(sel); if (el) el.innerHTML = h; };
    set('[data-h]', esc(s.h)); set('[data-p]', esc(s.p)); set('[data-price]', 'From <b>' + esc(s.price) + '</b>'); set('[data-pts]', s.pts.map(function (p) { return '<li>' + esc(p) + '</li>'; }).join('')); set('[data-art]', art(k));
    var g = box.querySelector('[data-go]'); if (g) g.href = link(k, kind); }
  function submit(e) {
    e.preventDefault(); var f = e.target; if (!f.classList.contains('hvp-form')) return;
    var k = box.getAttribute('data-k'), msg = f.querySelector('.hvp-msg'), btn = f.querySelector('button'), el = f.elements;
    var ph = el.phone.value.replace(/\D/g, '').replace(/^91(?=\d{10}$)/, '').replace(/^0(?=\d{10}$)/, ''), bad = null;
    [el.name, el.phone].forEach(function (x) { x.classList.remove('is-bad'); });
    if (el.name.value.trim().length < 2) bad = [el.name, 'Please enter your name.']; else if (!/^[6-9]\d{9}$/.test(ph)) bad = [el.phone, 'Please enter a valid 10-digit mobile number.'];
    if (bad) { bad[0].classList.add('is-bad'); bad[0].focus(); msg.className = 'hvp-msg err'; msg.textContent = bad[1]; return; }
    btn.disabled = true; msg.className = 'hvp-msg'; msg.textContent = 'Sending…';
    (tok ? Promise.resolve(tok) : getTok()).then(function (j) {
      if (!j || !j.csrf) throw new Error('Could not connect. Please try again.');
      var t = j.now - Math.max(3, Math.round((Date.now() - tokAt) / 1000)) - 1;
      return fetch('/lp/api/lead', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ svc: k, csrf: j.csrf, t: t, sid: sid, name: el.name.value, phone: ph, website: el.website.value, via: 'popup', src: 'hview-site', med: kind, cmp: 'popup',
        need: 'Pop-up on ' + (kind === 'blog' ? 'article' : kind === 'ix' ? 'interactive page' : 'site page'), message: 'Page: ' + (d.title || '').slice(0, 140) + ' (' + path.slice(0, 120) + ')' }) })
        .then(function (r) { return r.json().catch(function () { return { error: 'Unexpected response (' + r.status + ')' }; }).then(function (x) { if (!r.ok || x.error) throw new Error(x.error || 'Could not send'); return x; }); });
    }).then(function (x) {
      send(k, 'pop_lead', kind); ls('hvp_snooze', Date.now() + 30 * 864e5);
      var first = esc(el.name.value.trim().split(' ')[0]);
      f.outerHTML = '<div class="hvp-done"><div class="hvp-tick">✓</div><b>Thank you, ' + first + '!</b><p>Our team will call you on ' + ph.slice(0, 5) + ' ' + ph.slice(5) + ' (' + esc(C.hours) + '). Ref #L' + (+x.id) + '.</p>'
        + (kind !== 'ix' && x.wa ? '<a class="hvp-wa" href="' + esc(x.wa) + '" target="_blank" rel="noopener">Continue on WhatsApp</a>' : '') + '</div>';
    }).catch(function (er) { btn.disabled = false; msg.className = 'hvp-msg err'; msg.textContent = er.message; });
  }
  function head(k) { var s = C.svcs[k]; return '<div class="hvp-kick"><span class="hvp-dot"></span>H View Digital Solutions</div><h3 data-h>' + esc(s.h) + '</h3><p class="hvp-p" data-p>' + esc(s.p) + '</p>'; }
  function picks(k) { var h = '<div class="hvp-picks" role="group" aria-label="Choose a service">'; for (var x in C.svcs) h += '<button type="button" class="hvp-pick' + (x === k ? ' is-on' : '') + '" data-pick="' + x + '" aria-pressed="' + (x === k) + '"><b>' + esc(C.svcs[x].short) + '</b><small>from ' + esc(C.svcs[x].price) + '</small></button>'; return h + '</div>'; }
  function confetti() { if (RM) return ''; var h = '<div class="hvp-confetti" aria-hidden="true">'; for (var i = 0; i < 18; i++) h += '<i style="--x:' + (Math.random() * 100).toFixed(1) + '%;--d:' + (Math.random() * .6).toFixed(2) + 's;--r:' + Math.round(Math.random() * 360) + 'deg;--c:' + ['#1E4CFF', '#D81B76', '#6553D9', '#7C9BFF', '#F28AB9'][i % 5] + '"></i>'; return h + '</div>'; }

  function show() {
    if (shown || snoozed()) return; if (busy()) { setTimeout(show, 15000); return; }
    shown = true; ss('hvp_shown', '1');
    var k = kind === 'blog' ? topic() : 'web';
    loadCss(function () {
      lastFocus = d.activeElement; box = d.createElement('div'); box.setAttribute('data-k', k); box.setAttribute('role', 'dialog');
      var x = '<button class="hvp-x" type="button" data-x aria-label="Close">×</button>';
      if (kind === 'blog') {
        box.className = 'hvp hvp-blog'; box.setAttribute('aria-label', 'Offer from H View'); box.setAttribute('aria-modal', 'false');
        box.innerHTML = x + '<div class="hvp-top"><i class="hvp-b1"></i><i class="hvp-b2"></i><div data-art>' + art(k) + '</div><span class="hvp-price" data-price>From <b>' + esc(C.svcs[k].price) + '</b></span></div><div class="hvp-body">' + head(k) + form(k, kind) + '<a class="hvp-more" data-go href="' + link(k, kind) + '">See plans &amp; examples →</a></div>';
      } else if (kind === 'ix') {
        box.className = 'hvp hvp-ix'; box.setAttribute('aria-label', 'H View paid services'); box.setAttribute('aria-modal', 'false');
        box.innerHTML = x + confetti() + '<div class="hvp-body"><span class="hvp-paid">Paid service</span><div class="hvp-kick"><span class="hvp-dot"></span>Loved making it for free? 🎉</div><h3>Now make your business shine too</h3><p class="hvp-p">The team behind these wishes builds websites, CRMs and billing software for small businesses.</p>' + picks(k) + '<p class="hvp-p hvp-p2" data-p>' + esc(C.svcs[k].p) + '</p>' + form(k, kind) + '<a class="hvp-more" data-go href="' + link(k, kind) + '">See plans &amp; examples →</a></div>';
      } else {
        box.className = 'hvp hvp-page'; box.setAttribute('aria-label', 'Offer from H View'); box.setAttribute('aria-modal', 'true');
        back = d.createElement('div'); back.className = 'hvp-back';
        box.innerHTML = x + '<div class="hvp-side" aria-hidden="true"><i class="hvp-b1"></i><i class="hvp-b2"></i><span class="hvp-ring r1"></span><span class="hvp-ring r2"></span><div data-art>' + art(k) + '</div><ul class="hvp-chips"><li>⚡ Fast delivery</li><li>🧾 Written quote</li><li>🤝 Real support</li></ul></div>'
          + '<div class="hvp-body"><div class="hvp-kick"><span class="hvp-dot"></span>H View Digital Solutions</div><h3>Grow your business with our best prices</h3><p class="hvp-p">Pick what you need. We call you with a free consultation and a clear quote.</p>' + picks(k)
          + '<ul class="hvp-pts" data-pts>' + C.svcs[k].pts.map(function (p) { return '<li>' + esc(p) + '</li>'; }).join('') + '</ul>' + form(k, kind) + '<a class="hvp-more" data-go href="' + link(k, kind) + '">See full details →</a></div>';
        d.body.appendChild(back);
      }
      hid = [].filter.call(d.querySelectorAll('.hva-nudge.is-on'), seen); hid.forEach(function (n) { n.style.visibility = 'hidden'; });
      d.body.appendChild(box); wire(k); send(k, 'pop_view', kind);
      requestAnimationFrame(function () { requestAnimationFrame(function () { box.classList.add('is-in'); if (back) back.classList.add('is-in'); if (kind === 'page') { var i = box.querySelector('input[name=name]'); if (i && W.innerWidth > 720) i.focus({ preventScroll: true }); } }); });
    });
  }

  /* ---------- triggers */
  var on = C.on || {}, t0 = Date.now(), acted = false;
  function scrolled() { var h = d.documentElement; return (h.scrollTop + innerHeight) / Math.max(1, h.scrollHeight); }
  if (on[kind] && !snoozed()) {
    var need = kind === 'blog' ? .5 : kind === 'ix' ? .6 : .45, minT = kind === 'ix' ? 30000 : kind === 'blog' ? 12000 : 10000, maxT = kind === 'ix' ? 45000 : kind === 'blog' ? 40000 : 35000;
    d.addEventListener('pointerdown', function () { acted = true; }, { once: true, passive: true });
    W.addEventListener('scroll', function () { if (!shown && Date.now() - t0 > minT && scrolled() >= need) show(); }, { passive: true });
    setTimeout(function () { if (!shown && !d.hidden && (kind !== 'ix' || acted)) show(); }, maxT);
    if (kind === 'page' && W.matchMedia('(hover:hover)').matches) d.addEventListener('mouseout', function (e) { if (!shown && !e.relatedTarget && e.clientY <= 0 && Date.now() - t0 > 8000) show(); });
  }

  /* ---------- poster banner inside articles */
  if (kind === 'blog' && on.inart) (function () {
    var best = d.querySelector('.hva-body'), n = 0, cnt = new Map();
    [].forEach.call(d.querySelectorAll('p'), function (p) { if (p.textContent.trim().length > 40 && !p.closest('.hvp,header,footer,nav,aside')) { var k = p.parentElement; cnt.set(k, (cnt.get(k) || 0) + 1); } });
    if (best && cnt.get(best)) n = cnt.get(best); else cnt.forEach(function (v, k) { if (v > n) { n = v; best = k; } });
    if (!best || n < 6) return;
    var ps = [].filter.call(best.children, function (x) { return x.tagName === 'P' && x.textContent.trim().length > 40; }), at = ps[3];
    var k = topic(), s = C.svcs[k];
    loadCss(function () {
      var a = d.createElement('aside'); a.className = 'hvp-ad hvp-ad-' + k; a.setAttribute('aria-label', 'From H View');
      a.innerHTML = '<a class="hvp-ad-in" href="' + link(k, 'inart') + '"><span class="hvp-ad-glow" aria-hidden="true"></span><span class="hvp-ad-copy"><small>From H View · Digital Solutions</small><b>' + esc(s.h) + '</b><span>' + esc(s.p) + '</span><em>From ' + esc(s.price) + ' <span class="hvp-ad-cta">See plans →</span></em></span>' + art(k) + '</a>';
      at.parentNode.insertBefore(a, at.nextSibling);
      a.querySelector('a').addEventListener('click', function () { send(k, 'ad_click', 'inart'); });
      if ('IntersectionObserver' in W) { var io = new IntersectionObserver(function (es) { if (es[0].isIntersecting) { a.classList.add('is-in'); send(k, 'ad_view', 'inart'); io.disconnect(); } }, { threshold: .5 }); io.observe(a); } else a.classList.add('is-in');
    });
  })();
})();
