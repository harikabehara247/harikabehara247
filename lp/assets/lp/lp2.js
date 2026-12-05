/* H View · Website development page (r101): menu, carousel, process timeline, parallax, line-art drawing.
   Tracking, the lead form and the assistant come from lp.js. */
(function () {
  'use strict';
  var d = document, W = window, $ = function (s, r) { return (r || d).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || d).querySelectorAll(s)); };
  var RM = W.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* stagger reveals inside the same parent */
  $$('[data-r]').forEach(function (el) { var sib = $$(':scope > [data-r]', el.parentNode), i = sib.indexOf(el); if (i > 0) el.style.setProperty('--d', Math.min(i, 6)); });
  if (RM || !('IntersectionObserver' in W)) $$('[data-r]').forEach(function (el) { el.classList.add('is-in'); });

  /* ---------- menu */
  var nav = $('#w2-nav'), burger = $('.w2-burger');
  function menu(open) { if (!nav) return; nav.classList.toggle('is-open', open); burger.setAttribute('aria-expanded', open); burger.innerHTML = '<svg class="ic" aria-hidden="true"><use href="#i-' + (open ? 'close' : 'menu') + '"/></svg>'; d.body.style.overflow = open ? 'hidden' : ''; }
  if (burger) burger.addEventListener('click', function () { menu(!nav.classList.contains('is-open')); });
  if (nav) nav.addEventListener('click', function (e) { if (e.target.closest('a')) menu(false); });
  var dd = $('.w2-dd'), ddb = $('.w2-dd-btn');
  if (ddb) { ddb.addEventListener('click', function () { var o = !dd.classList.contains('is-open'); dd.classList.toggle('is-open', o); ddb.setAttribute('aria-expanded', o); });
    d.addEventListener('click', function (e) { if (!e.target.closest('.w2-dd')) { dd.classList.remove('is-open'); ddb.setAttribute('aria-expanded', 'false'); } }); }
  d.addEventListener('keydown', function (e) { if (e.key === 'Escape') { menu(false); if (dd) dd.classList.remove('is-open'); } });

  /* ---------- scroll: progress, header, active link, parallax, timeline */
  var pb = $('[data-w2-progress]'), top = $('.w2-top'), links = $$('.w2-nav > a[href^="#"]'), secs = links.map(function (a) { return $(a.getAttribute('href')); });
  var par = RM ? [] : $$('[data-parallax]'), steps = $('[data-steps]'), stepEls = steps ? $$('.w2-step', steps) : [];
  var ticking = false;
  function onScroll() {
    ticking = false; var h = d.documentElement, y = h.scrollTop || d.body.scrollTop, vh = innerHeight;
    if (pb) pb.style.setProperty('--p', Math.min(1, y / Math.max(1, h.scrollHeight - vh)));
    if (top) top.classList.toggle('is-solid', y > 10);
    var cur = -1; secs.forEach(function (s, i) { if (s && s.getBoundingClientRect().top < vh * .35) cur = i; }); links.forEach(function (a, i) { a.classList.toggle('is-on', i === cur); });
    par.forEach(function (el) { var r = el.getBoundingClientRect(); if (r.bottom < 0 || r.top > vh) return; var k = parseFloat(el.getAttribute('data-parallax')) || 0, off = (r.top + r.height / 2 - vh / 2) * k;
      var t = el.tagName === 'IMG' ? el : (el.querySelector('img') && !el.classList.contains('w2-phone') ? el.querySelector('img') : el); t.style.setProperty('--py', off.toFixed(1) + 'px'); });
    if (steps) { var r = steps.getBoundingClientRect(), f = Math.min(1, Math.max(0, (vh * .55 - r.top) / r.height)); steps.style.setProperty('--fill', f.toFixed(3));
      var act = -1; stepEls.forEach(function (s, i) { if (s.getBoundingClientRect().top < vh * .58) act = i; }); stepEls.forEach(function (s, i) { s.classList.toggle('is-active', i === act); }); }
  }
  W.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
  W.addEventListener('resize', onScroll); onScroll();

  /* ---------- line art: draw when visible */
  var arts = $$('.w2-art');
  arts.forEach(function (svg) { $$('path,circle', svg).forEach(function (p) { try { p.style.setProperty('--len', Math.ceil(p.getTotalLength()) + 2); } catch (e) {} }); });
  if (RM || !('IntersectionObserver' in W)) arts.forEach(function (a) { a.classList.add('is-drawn'); });
  else { var ao = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('is-drawn'); ao.unobserve(e.target); } }); }, { threshold: .2 }); arts.forEach(function (a) { ao.observe(a); }); }

  /* ---------- carousel */
  $$('[data-car]').forEach(function (car) {
    var sec = car.closest('section') || d, track = $('.w2-car-track', car), slides = $$('.w2-slide', track), prev = $('[data-car-prev]', sec), next = $('[data-car-next]', sec), dots = $('[data-car-dots]', sec);
    if (!slides.length) return;
    function step() { return slides.length > 1 ? slides[1].offsetLeft - slides[0].offsetLeft : car.clientWidth; }
    function idx() { return Math.round(car.scrollLeft / step()); }
    function maxIdx() { return Math.max(0, Math.ceil((car.scrollWidth - car.clientWidth) / step() - .05)); }
    function go(i) { car.scrollTo({ left: Math.max(0, Math.min(i, maxIdx())) * step(), behavior: RM ? 'auto' : 'smooth' }); }
    var dotEls = [];
    function build() { if (!dots) return; dots.innerHTML = ''; dotEls = []; for (var i = 0; i <= maxIdx(); i++) { var b = d.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', 'Show example ' + (i + 1)); (function (n) { b.addEventListener('click', function () { go(n); hold(); }); })(i); dots.appendChild(b); dotEls.push(b); } sync(); }
    function sync() { var i = idx(), m = maxIdx(); dotEls.forEach(function (b, n) { b.classList.toggle('is-on', n === Math.min(i, m)); }); if (prev) prev.disabled = car.scrollLeft < 4; if (next) next.disabled = car.scrollLeft > car.scrollWidth - car.clientWidth - 4; }
    car.addEventListener('scroll', function () { requestAnimationFrame(sync); }, { passive: true });
    if (prev) prev.addEventListener('click', function () { go(idx() - 1); hold(); });
    if (next) next.addEventListener('click', function () { go(idx() + 1); hold(); });
    car.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight') { go(idx() + 1); hold(); } if (e.key === 'ArrowLeft') { go(idx() - 1); hold(); } });
    /* drag with mouse (touch uses native scrolling) */
    var down = false, sx = 0, sl = 0, moved = false;
    car.addEventListener('pointerdown', function (e) { if (e.pointerType !== 'mouse') return; down = true; moved = false; sx = e.clientX; sl = car.scrollLeft; });
    W.addEventListener('pointermove', function (e) { if (!down) return; var dx = e.clientX - sx; if (Math.abs(dx) > 4) { moved = true; car.classList.add('is-drag'); } car.scrollLeft = sl - dx; });
    W.addEventListener('pointerup', function () { if (!down) return; down = false; car.classList.remove('is-drag'); if (moved) { go(idx()); hold(); } });
    /* autoplay while visible, paused on hover/focus/interaction */
    var timer = null, paused = false, vis = false, until = 0;
    function hold() { until = Date.now() + 9000; }
    function tick() { if (paused || !vis || d.hidden || Date.now() < until) return; go(idx() >= maxIdx() ? 0 : idx() + 1); }
    if (!RM) { timer = setInterval(tick, 3800);
      car.addEventListener('pointerenter', function () { paused = true; }); car.addEventListener('pointerleave', function () { paused = false; });
      car.addEventListener('focusin', function () { paused = true; }); car.addEventListener('focusout', function () { paused = false; });
      car.addEventListener('touchstart', hold, { passive: true });
      if ('IntersectionObserver' in W) new IntersectionObserver(function (es) { vis = es[0].isIntersecting; }, { threshold: .4 }).observe(car); else vis = true; }
    W.addEventListener('resize', build); build();
  });

  /* ---------- hero: soft tilt of the photo to the pointer */
  var art = $('.w2-hero-art');
  if (art && !RM && W.matchMedia('(hover:hover)').matches) {
    var hero = $('.w2-hero'); hero.addEventListener('pointermove', function (e) { var r = hero.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
      $$('.w2-float', art).forEach(function (f, i) { var k = (i + 1) * 6; f.style.translate = (x * k).toFixed(1) + 'px ' + (y * k).toFixed(1) + 'px'; }); });
  }

  /* FAQ: keep one open at a time */
  $$('.w2-faq').forEach(function (f) { f.addEventListener('toggle', function () { if (f.open) $$('.w2-faq').forEach(function (o) { if (o !== f) o.open = false; }); }); });
})();

/* r102: hero quick quote + demo switcher */
(function () {
  'use strict';
  var d = document, W = window, C = W.LP || {}, RM = W.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  function ss(k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } }
  function beacon(e, x) { try { var f = new FormData(); f.append('svc', C.svc || 'web'); f.append('e', e); f.append('x', x || ''); f.append('sid', ss('lp_sid') || ''); f.append('vid', (function () { try { return localStorage.getItem('lp_vid') || ''; } catch (er) { return ''; } })()); navigator.sendBeacon && navigator.sendBeacon('/lp/api/ev', f); } catch (er) {} }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  /* ---- quick quote in the hero (name + mobile) */
  var q = d.querySelector('[data-w2-quick]'), t0 = Math.floor(Date.now() / 1000), started = false;
  if (q) {
    q.addEventListener('input', function () { if (!started) { started = true; beacon('form_start', 'hero'); } });
    q.addEventListener('submit', function (e) {
      e.preventDefault(); var f = q.elements, msg = q.querySelector('.w2-quick-msg'), btn = q.querySelector('button');
      [f.name, f.phone].forEach(function (x) { x.classList.remove('is-bad'); });
      var ph = f.phone.value.replace(/\D/g, '').replace(/^91(?=\d{10}$)/, '').replace(/^0(?=\d{10}$)/, ''), bad = null;
      if (f.name.value.trim().length < 2) bad = [f.name, 'Please enter your name.']; else if (!/^[6-9]\d{9}$/.test(ph)) bad = [f.phone, 'Please enter a valid 10-digit mobile number.'];
      if (bad) { bad[0].classList.add('is-bad'); bad[0].focus(); msg.className = 'w2-quick-msg err'; msg.textContent = bad[1]; beacon('form_error', 'hero'); return; }
      var utm = {}; try { utm = JSON.parse(ss('lp_utm') || '{}'); } catch (er) {}
      btn.disabled = true; msg.className = 'w2-quick-msg'; msg.textContent = 'Sending…';
      fetch('/lp/api/lead', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ svc: C.svc || 'web', csrf: C.csrf, t: t0, sid: ss('lp_sid') || '', name: f.name.value, phone: ph, website: f.website.value, via: 'form', page: location.pathname.slice(0, 160), need: 'Quick quote (hero)', src: utm.src || (d.referrer ? '' : 'direct'), med: utm.med || '', cmp: utm.cmp || '' }) })
        .then(function (r) { return r.json().catch(function () { return { error: 'Unexpected response (' + r.status + ')' }; }).then(function (j) { if (!r.ok || j.error) throw new Error(j.error || 'Could not send'); return j; }); })
        .then(function (j) { beacon('lead', 'hero');
          q.classList.add('is-done');
          q.innerHTML = '<span class="w2-ic-box"><svg class="ic" aria-hidden="true"><use href="#i-check"/></svg></span><span><b>Thank you, ' + esc(f.name.value.trim().split(' ')[0]) + '!</b>We’ll call you on ' + ph.slice(0, 5) + ' ' + ph.slice(5) + ' (Mon–Sat, 10 am–7 pm). Ref #L' + (+j.id || '') + '. Want to add details? <a href="#quote">Fill the full form</a>.</span>'; })
        .catch(function (er) { btn.disabled = false; msg.className = 'w2-quick-msg err'; msg.textContent = er.message; });
    });
  }

  /* ---- demos: tabs, desktop/mobile view, autoplay with progress */
  var box = d.querySelector('[data-demos]'); if (!box) return;
  var tabs = [].slice.call(box.querySelectorAll('[data-demo]')), panels = [].slice.call(box.querySelectorAll('[data-demo-panel]')), bar = box.querySelector('[data-demo-bar]');
  var views = [].slice.call(d.querySelectorAll('[data-view]')), cur = 0, held = false, vis = false, t = 0, DUR = 7000, last = 0;
  function show(n, user) {
    cur = (n + panels.length) % panels.length;
    tabs.forEach(function (b, i) { var on = i === cur; b.classList.toggle('is-on', on); b.setAttribute('aria-selected', on); b.tabIndex = on ? 0 : -1; });
    panels.forEach(function (p, i) { var on = i === cur; p.hidden = !on; p.classList.toggle('is-on', on); });
    t = 0; if (user) { held = true; beacon('cta', 'demo-tab-' + cur); }
  }
  tabs.forEach(function (b, i) { b.addEventListener('click', function () { show(i, true); }); b.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight') { show(cur + 1, true); tabs[cur].focus(); } if (e.key === 'ArrowLeft') { show(cur - 1, true); tabs[cur].focus(); } }); });
  views.forEach(function (b) { b.addEventListener('click', function () { var m = b.getAttribute('data-view') === 'mobile'; box.classList.toggle('is-mobile', m); views.forEach(function (v) { v.classList.toggle('is-on', v === b); v.setAttribute('aria-pressed', v === b); }); held = true; beacon('cta', 'demo-view-' + (m ? 'mobile' : 'desktop')); }); });
  if (W.matchMedia('(max-width:720px)').matches) { var mv = d.querySelector('[data-view="mobile"]'); if (mv) mv.click(); held = false; }
  box.addEventListener('pointerenter', function () { box.classList.add('is-hover'); }); box.addEventListener('pointerleave', function () { box.classList.remove('is-hover'); });
  if ('IntersectionObserver' in W) new IntersectionObserver(function (es) { vis = es[0].isIntersecting; }, { threshold: .35 }).observe(box); else vis = true;
  if (RM) return;
  (function loop(now) { var dt = last ? now - last : 0; last = now;
    if (!held && vis && !d.hidden && !box.classList.contains('is-hover')) { t += dt; if (t >= DUR) show(cur + 1); }
    if (bar) bar.style.width = (held ? 100 : Math.min(100, t / DUR * 100)) + '%';
    requestAnimationFrame(loop); })(0);
})();

/* r104: horizontal journey timeline fills step by step when it scrolls into view */
(function () {
  var d = document, W = window, RM = W.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  [].forEach.call(d.querySelectorAll('[data-htl]'), function (tl) {
    var li = [].slice.call(tl.children), n = li.length;
    function play() { li.forEach(function (x, i) { setTimeout(function () { x.classList.add('is-active'); tl.style.setProperty('--fill', n > 1 ? i / (n - 1) : 1); }, RM ? 0 : 350 + i * 450); }); }
    tl.style.setProperty('--fill', 0);
    if (RM || !('IntersectionObserver' in W)) return play();
    var io = new IntersectionObserver(function (es) { if (es[0].isIntersecting) { play(); io.disconnect(); } }, { threshold: .45 }); io.observe(tl);
  });
})();
