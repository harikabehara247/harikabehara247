/* H View site offers (r100): blog slide-in, interactive celebration card, page offer, in-article poster banner.
   Popup opens on every page load after 3 seconds or when visitors reach halfway. Tracks to /lp/api/ev. */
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
  var IC = {
    arrow: '<path d="M5 12h14M13 6l6 6-6 6"/>', check: '<path d="M20 6 9 17l-5-5"/>', x: '<path d="M18 6 6 18M6 6l12 12"/>',
    bolt: '<path d="M13 2 4 14h7l-1 8 9-12h-7l1-8z"/>', doc: '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>',
    headset: '<path d="M4 15v-3a8 8 0 0 1 16 0v3"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/>',
    mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>', bell: '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/>',
    rupee: '<path d="M6 4h12M6 9h12M14 20 7 13h2a4 4 0 0 0 0-9"/>', monitor: '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
    users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>', layers: '<path d="m12 3 9 5-9 5-9-5 9-5z"/><path d="m3 13 9 5 9-5"/>',
    lock: '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>', spark: '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6"/>'
  };
  var WA = '<svg class="hvp-ic" viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.22 1.36.19 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35zM12.05 21.79h-.01a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.74.98 1-3.65-.24-.37a9.86 9.86 0 0 1-1.51-5.26c0-5.45 4.44-9.88 9.89-9.88 2.64 0 5.12 1.03 6.99 2.9a9.82 9.82 0 0 1 2.89 6.99c0 5.45-4.44 9.88-9.89 9.88zm8.41-18.3A11.82 11.82 0 0 0 12.05 0C5.5 0 .16 5.34.16 11.89c0 2.1.55 4.14 1.59 5.95L.06 24l6.31-1.65a11.88 11.88 0 0 0 5.68 1.45h.01c6.55 0 11.89-5.34 11.89-11.89 0-3.18-1.24-6.16-3.49-8.41z"/></svg>';
  function ic(n) { return '<svg class="hvp-ic" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + IC[n] + '</svg>'; }
  function gh(t) { var w = String(t).split(' '), n = w.length > 4 ? 2 : 1; return esc(w.slice(0, -n).join(' ')) + ' <span class="hvp-g">' + esc(w.slice(-n).join(' ')) + '</span>'; }
  function art(k) { /* small product screen per service with sample data (decorative) */
    var bar = function (t) { return '<div class="hvp-ui-bar"><i></i><i></i><i></i><b>' + t + '</b></div>'; };
    if (k === 'erp') return '<div class="hvp-art" aria-hidden="true"><div class="hvp-ui">' + bar('Tax invoice · INV-0482')
      + '<div class="hvp-ui-b"><div class="hvp-inv-h"><b>Sri Balaji Traders</b><small>GST invoice · 03 Dec</small></div>'
      + '<div class="hvp-row"><span>Steel pipe 2"</span><b>₹18,400</b></div><div class="hvp-row"><span>Elbow joints</span><b>₹3,200</b></div><div class="hvp-row"><span>PVC fittings</span><b>₹5,600</b></div>'
      + '<div class="hvp-row hvp-tot"><span>Total incl. GST</span><b>₹32,096</b></div></div></div>'
      + '<div class="hvp-chip">' + ic('rupee') + '<span><b>Payment received</b>₹32,096 · paid</span></div></div>';
    if (k === 'crm') return '<div class="hvp-art" aria-hidden="true"><div class="hvp-ui">' + bar('Sales pipeline')
      + '<div class="hvp-ui-b hvp-board"><div class="hvp-col"><small>New</small><i><b>Priya S.</b><em>₹45k</em></i><i class="mv"><b>Rahul M.</b><em>₹18k</em></i></div>'
      + '<div class="hvp-col"><small>Quoted</small><i><b>Suresh P.</b><em>₹1.2L</em></i></div><div class="hvp-col won"><small>Won</small><i><b>Arjun D.</b><em>₹45k</em></i></div></div></div>'
      + '<div class="hvp-chip">' + ic('bell') + '<span><b>Follow-up due</b>Call Priya at 4 pm</span></div></div>';
    return '<div class="hvp-art" aria-hidden="true"><div class="hvp-ui">' + bar('yourbusiness.in')
      + '<div class="hvp-ui-b hvp-site"><div class="hvp-site-nav"><b></b><i></i><i></i><i></i></div><div class="hvp-site-hero"><div><b></b><b class="s"></b><i></i><em>Enquire now</em></div><span></span></div></div></div>'
      + '<div class="hvp-chip">' + ic('mail') + '<span><b>New enquiry</b>from your website</span></div></div>';
  }
  /* r114: the pop-up books a call. Name, email + mobile, requirement, date (calendar) and a one-hour slot, all required. */
  var NEED = { web: 'I need a website for my business', crm: 'I need a CRM (leads and sales)', erp: 'I need an ERP (billing and stock)' };
  function ymd(t) { return t.getFullYear() + '-' + ('0' + (t.getMonth() + 1)).slice(-2) + '-' + ('0' + t.getDate()).slice(-2); }
  function hr(h) { return (h % 12 || 12) + (h < 12 ? ' am' : ' pm'); }
  function dayOf(v) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v || ''); return m ? new Date(+m[1], m[2] - 1, +m[3]) : null; }
  function nowOpen() { var t = new Date(); return t.getDay() !== 0 && (t.getHours() * 60 + t.getMinutes()) >= 600 && (t.getHours() * 60 + t.getMinutes()) < 1125; } /* r116: Mon–Sat, 10:00–18:45 */
  function hoursFor(v) { var dt = dayOf(v), out = [], now = Date.now(); if (!dt) return out; for (var h = 10; h <= 18; h++) { var t = new Date(dt.getFullYear(), dt.getMonth(), dt.getDate(), h).getTime(); if (t + 3600e3 > now + 15 * 6e4) out.push(h); } return out; }
  function firstDay() { var t = new Date(); for (var i = 0; i < 8; i++) { var x = new Date(t.getFullYear(), t.getMonth(), t.getDate() + i); if (x.getDay() !== 0 && hoursFor(ymd(x)).length) return ymd(x); } return ymd(t); }
  function dayLabel(v) { var dt = dayOf(v); return dt ? dt.toLocaleDateString('en-IN', { weekday: 'short', day: 'numeric', month: 'short' }) : v; }
  function form(k, place, waOk) {
    var opts = '<option value="" selected disabled>Select your requirement</option>'; for (var x in NEED) opts += '<option value="' + x + '">' + esc(NEED[x]) + '</option>';
    return '<form class="hvp-form hvp-book" novalidate data-k="' + k + '">'
      + '<label><span class="hvp-sr">Your name</span><input name="name" autocomplete="name" required maxlength="80" placeholder="Your name"></label>'
      + '<div class="hvp-f2 hvp-row2"><label><span class="hvp-sr">Email address</span><input name="email" type="email" autocomplete="email" required maxlength="160" placeholder="Email address"></label><label><span class="hvp-sr">Mobile number</span><input name="phone" type="tel" inputmode="numeric" autocomplete="tel" required maxlength="14" placeholder="Mobile number"></label></div>'
      + '<label><span class="hvp-sr">Your requirement</span><select name="need" required>' + opts + '</select></label>'
      + '<label><span class="hvp-sr">About your requirement</span><textarea name="notes" rows="2" required maxlength="500" placeholder="What do you need? e.g. website for my clothing store"></textarea></label>' /* r116 */
      + '<p class="hvp-when">When should we call you? <small>Mon–Sat, 10 am–7 pm</small></p>'
      + '<div class="hvp-f2 hvp-row2"><label><span class="hvp-sr">Call date</span><input name="call_date" type="date" required></label><label><span class="hvp-sr">Call time</span><select name="call_hour" required><option value="" selected disabled>Select time</option></select></label></div>'
      + '<label class="hvp-ok"><input type="checkbox" name="biz_ok" required><span>I need a <b>paid</b> website, CRM or ERP for my business. This is <b>not</b> for making a birthday wish or greeting.</span></label>' /* r115 */
      + '<input class="hvp-hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true"><button class="hvp-btn" type="submit"><span>Schedule a free call</span>' + ic('arrow') + '</button><p class="hvp-msg" role="status"></p>'
      + '<p class="hvp-fine">' + ic('lock') + 'For business enquiries only, not a sign-in. We may call, WhatsApp or email you about it.' /* r106, r114 */ + '</p></form>';
  }
  function setupBook() {
    var f = box && box.querySelector('.hvp-book'); if (!f) return; var el = f.elements, t = new Date();
    el.call_date.min = ymd(t); el.call_date.max = ymd(new Date(t.getFullYear(), t.getMonth(), t.getDate() + 14)); el.call_date.value = firstDay();
    function hours() { var keep = el.call_hour.value, hs = hoursFor(el.call_date.value), h = '<option value="" selected disabled>' + (hs.length ? 'Select time' : 'No times left that day') + '</option>' + (el.call_date.value === ymd(new Date()) && nowOpen() ? '<option value="now"' + (keep === 'now' ? ' selected' : '') + '>Call me now (in 15 min)</option>' : '');
      hs.forEach(function (x) { h += '<option value="' + x + '"' + (String(x) === keep ? ' selected' : '') + '>' + hr(x) + ' – ' + hr(x + 1) + '</option>'; }); el.call_hour.innerHTML = h; }
    hours();
    el.call_date.addEventListener('change', function () { var msg = f.querySelector('.hvp-msg'), dt = dayOf(el.call_date.value); el.call_date.classList.remove('is-bad');
      if (dt && dt.getDay() === 0) { el.call_date.classList.add('is-bad'); msg.className = 'hvp-msg err'; msg.textContent = 'We call Monday to Saturday. Please choose another day.'; } else if (msg.className === 'hvp-msg err') { msg.textContent = ''; msg.className = 'hvp-msg'; }
      hours(); });
    el.need.addEventListener('change', function () { var k = el.need.value; if (C.svcs[k]) { box.setAttribute('data-k', k); fill(k); } el.need.classList.remove('is-bad'); });
    el.call_hour.addEventListener('change', function () { el.call_hour.classList.remove('is-bad'); });
  }


  /* ---------- show / close */
  var hid = [], shown = false, box = null, back = null, lastFocus = null, tok = null, tokAt = 0;
  function snoozed() { return false; }
  function seen(m) { if (m.closest('.hvp') || m.hidden) return false; var r = m.getBoundingClientRect(), cs = getComputedStyle(m); return r.width > 40 && r.height > 40 && r.right > 0 && r.left < innerWidth && r.bottom > 0 && r.top < innerHeight && cs.visibility !== 'hidden' && cs.display !== 'none' && +cs.opacity > .1; }
  function busy() { if ([].some.call(d.querySelectorAll('[aria-modal="true"],dialog[open]'), seen)) return true; return /^hidden/.test(getComputedStyle(d.body).overflowY) || /^hidden/.test(getComputedStyle(d.documentElement).overflowY); }
  function getTok() { tokAt = Date.now(); return fetch('/lp/api/tok', { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (j) { tok = j; return j; }).catch(function () { return null; }); }
  function close(why) {
    if (!box) return; send(box.getAttribute('data-k'), 'pop_close', kind);
    box.classList.remove('is-in'); if (back) back.classList.remove('is-in'); var b = box, bk = back; box = null; back = null;
    setTimeout(function () { b.remove(); if (bk) bk.remove(); }, RM ? 0 : 320); hid.forEach(function (n) { n.style.visibility = ''; }); hid = []; d.removeEventListener('keydown', onKey); if (lastFocus && lastFocus.focus) try { lastFocus.focus(); } catch (e) {}
  }
  function onKey(e) { if (e.key === 'Escape') close('esc'); if (e.key === 'Tab' && box && box.getAttribute('aria-modal') === 'true') { var f = [].slice.call(box.querySelectorAll('a[href],button,input:not([tabindex="-1"]),select')).filter(function (x) { return x.offsetParent !== null; }); if (!f.length) return; var a = f[0], z = f[f.length - 1]; if (e.shiftKey && d.activeElement === a) { e.preventDefault(); z.focus(); } else if (!e.shiftKey && d.activeElement === z) { e.preventDefault(); a.focus(); } } }
  function wire(k0) {
    box.addEventListener('click', function (e) {
      var t = e.target;
      if (t.closest('[data-x]')) { e.preventDefault(); close('x'); return; }
      var go = t.closest('[data-go]'); if (go) { send(box.getAttribute('data-k'), 'pop_click', kind); return; }
      var pick = t.closest('[data-pick]'); if (pick) { var k = pick.getAttribute('data-pick'); box.setAttribute('data-k', k); box.setAttribute('data-picked', '1'); var pm = box.querySelector('.hvp-msg'); if (pm && pm.getAttribute('data-need-pick')) { pm.textContent = ''; pm.className = 'hvp-msg'; pm.removeAttribute('data-need-pick'); } [].forEach.call(box.querySelectorAll('[data-pick]'), function (b) { var on = b === pick; b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); }); fill(k); }
    });
    if (back) back.addEventListener('click', function () { close('backdrop'); });
    box.addEventListener('submit', submit); d.addEventListener('keydown', onKey);
    box.addEventListener('focusin', function once() { if (!tok) getTok(); box.removeEventListener('focusin', once); });
  }
  function fill(k) { var s = C.svcs[k]; var set = function (sel, h) { var el = box.querySelector(sel); if (el) el.innerHTML = h; };
    set('[data-h]', gh(s.h)); set('[data-p]', esc(s.p)); set('[data-price]', 'From <b>' + esc(s.price) + '</b>'); set('[data-pts]', s.pts.map(function (p) { return '<li>' + ic('check') + esc(p) + '</li>'; }).join('')); set('[data-art]', art(k));
    var photo = box.querySelector('[data-photo]'); if (photo) { photo.onerror = function () { if (s.fallback && photo.src.indexOf(s.fallback) < 0) { photo.onerror = null; photo.src = s.fallback; } }; photo.src = s.photo || s.fallback || ''; }
    var g = box.querySelector('[data-go]'); if (g) g.href = link(k, kind); }
  function submit(e) {
    e.preventDefault(); var f = e.target; if (!f.classList.contains('hvp-form')) return;
    var msg = f.querySelector('.hvp-msg'), btn = f.querySelector('button'), el = f.elements, k = el.need.value;
    var ph = el.phone.value.replace(/\D/g, '').replace(/^91(?=\d{10}$)/, '').replace(/^0(?=\d{10}$)/, ''), bad = null, dt = dayOf(el.call_date.value);
    [el.name, el.email, el.phone, el.need, el.notes, el.call_date, el.call_hour, el.biz_ok].forEach(function (x) { x.classList.remove('is-bad'); });
    if (el.name.value.trim().length < 2) bad = [el.name, 'Please enter your name.'];
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(el.email.value.trim())) bad = [el.email, 'Please enter a valid email address.'];
    else if (!/^[6-9]\d{9}$/.test(ph)) bad = [el.phone, 'Please enter a valid 10-digit mobile number.'];
    else if (!C.svcs[k]) bad = [el.need, 'Please select your requirement.'];
    else if (el.notes.value.trim().length < 10) bad = [el.notes, 'Please tell us a little about what you need, in a few words.'];
    else if (!dt) bad = [el.call_date, 'Please choose a date for the call.'];
    else if (dt.getDay() === 0) bad = [el.call_date, 'We call Monday to Saturday. Please choose another day.'];
    else if (!el.call_hour.value) bad = [el.call_hour, 'Please choose a time for the call.'];
    else if (!el.biz_ok.checked) bad = [el.biz_ok, 'Please tick the box to confirm this is a business enquiry. To make a wish or greeting, close this form.'];
    if (bad) { bad[0].classList.add('is-bad'); bad[0].focus(); msg.className = 'hvp-msg err'; msg.textContent = bad[1]; return; }
    box.setAttribute('data-k', k);
    btn.disabled = true; msg.className = 'hvp-msg'; msg.textContent = 'Sending…';
    (tok ? Promise.resolve(tok) : getTok()).then(function (j) {
      if (!j || !j.csrf) throw new Error('Could not connect. Please try again.');
      var t = j.now - Math.max(3, Math.round((Date.now() - tokAt) / 1000)) - 1;
      return fetch('/lp/api/lead', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ svc: k, csrf: j.csrf, t: t, sid: sid, name: el.name.value, email: el.email.value.trim(), page: path.slice(0, 160), phone: ph, website: el.website.value, via: 'popup', src: 'hview-site', med: kind, cmp: 'popup',
        need: NEED[k], notes: el.notes.value.trim(), biz_ok: el.biz_ok.checked ? 1 : 0, call_date: el.call_date.value, call_hour: el.call_hour.value, message: 'Requirement: ' + el.notes.value.trim().slice(0, 500) + '\n\nPop-up on ' + (kind === 'blog' ? 'article' : kind === 'ix' ? 'interactive page' : 'site page') + ': ' + (d.title || '').slice(0, 140) + ' (' + path.slice(0, 120) + ')' }) })
        .then(function (r) { return r.json().catch(function () { return { error: 'Unexpected response (' + r.status + ')' }; }).then(function (x) { if (!r.ok || x.error) throw new Error(x.error || 'Could not send'); return x; }); });
    }).then(function (x) {
      send(k, 'pop_lead', kind);
      var first = esc(el.name.value.trim().split(' ')[0]), now = el.call_hour.value === 'now', when = x.slot ? esc(x.slot) : (now ? 'within the next 15 minutes' : esc(dayLabel(el.call_date.value) + ', ' + hr(+el.call_hour.value) + ' – ' + hr(+el.call_hour.value + 1)));
      f.outerHTML = '<div class="hvp-done"><div class="hvp-tick">' + ic('check') + '</div><b>Your call is booked, ' + first + '!</b><p>Our team will call you on <strong>' + ph.slice(0, 5) + ' ' + ph.slice(5) + '</strong> ' + (now ? '' : 'on ') + '<strong>' + when + '</strong> about: ' + esc(NEED[k].replace(/^I need /, '')) + '.</p><p class="hvp-done-s">A confirmation has been sent to ' + esc(el.email.value.trim()) + '. Ref #L' + (+x.id) + '.</p>'
        + '<div class="hvp-now"><a class="hvp-call" href="tel:+' + esc(x.tel || '917075146751') + '">' + ic('headset') + 'Call us now</a>' + (x.wa ? '<a class="hvp-wa" href="' + esc(x.wa) + '" target="_blank" rel="noopener">' + WA + 'WhatsApp us</a>' : '') + '</div><p class="hvp-done-s">Mon–Sat, 10 am–7 pm. Save our number so you know it is us when we call.</p></div>';
    }).catch(function (er) { btn.disabled = false; msg.className = 'hvp-msg err'; msg.textContent = er.message; });
  }
  function head(k, links) { return '<div class="hvp-kick"><span class="hvp-dot"></span>H View Digital Solutions</div><h3>Websites, CRM &amp; ERP <span class="hvp-g">for Your Business</span></h3><p class="hvp-p">' + (links ? 'Websites from ' + esc(C.svcs.web.price) + ', CRM from ' + esc(C.svcs.crm.price) + ' and ERP from ' + esc(C.svcs.erp.price) + '. See the plans and book a free call.' : 'Book a free call with our team at a time that suits you. Websites start at ' + esc(C.svcs.web.price) + '.') + '</p>'; } /* r114, r117 */
  /* r117: on articles and wish pages the pop-up only links to the service pages (the booking form lives there) */
  function goCard(k, place) {
    var lab = { web: 'See website plans', crm: 'See CRM plans', erp: 'See ERP and billing plans' }, nm = { web: 'Websites', crm: 'CRM', erp: 'ERP and billing' }, alt = Object.keys(lab).filter(function (x) { return x !== k; });
    return '<div class="hvp-go"><a class="hvp-btn" data-go href="' + link(k, place) + '"><span>' + lab[k] + '</span>' + ic('arrow') + '</a>'
      + '<p class="hvp-go-alt">Or see <a data-go href="' + link(alt[0], place) + '">' + nm[alt[0]] + '</a> · <a data-go href="' + link(alt[1], place) + '">' + nm[alt[1]] + '</a></p></div>';
  }
  var PIC = { web: 'monitor', crm: 'users', erp: 'layers' };
  function picks(k) { var h = '<div class="hvp-picks" role="group" aria-label="Choose a service">'; for (var x in C.svcs) h += '<button type="button" class="hvp-pick" data-pick="' + x + '" aria-pressed="false">' + ic(PIC[x]) + '<b>' + esc(C.svcs[x].short) + '</b><small>from ' + esc(C.svcs[x].price) + '</small></button>'; return h + '</div>'; }
  function confetti() { if (RM) return ''; var h = '<div class="hvp-confetti" aria-hidden="true">'; for (var i = 0; i < 18; i++) h += '<i style="--x:' + (Math.random() * 100).toFixed(1) + '%;--d:' + (Math.random() * .6).toFixed(2) + 's;--r:' + Math.round(Math.random() * 360) + 'deg;--c:' + ['#1E4CFF', '#D81B76', '#6553D9', '#7C9BFF', '#F28AB9'][i % 5] + '"></i>'; return h + '</div>'; }

  function show() {
    if (shown || snoozed()) return; if (busy()) { setTimeout(show, 3000); return; }
    shown = true;
    var k = kind === 'blog' ? topic() : (/^\/crm-development\/?$/.test(path) ? 'crm' : (/^\/erp-development\/?$/.test(path) ? 'erp' : 'web'));
    loadCss(function () {
      lastFocus = d.activeElement; box = d.createElement('div'); box.setAttribute('data-k', k); box.setAttribute('role', 'dialog');
      var x = '<button class="hvp-x" type="button" data-x aria-label="Close">' + ic('x') + '</button>';
      if (kind === 'blog') {
        box.className = 'hvp hvp-blog'; box.setAttribute('aria-label', 'Offer from H View'); box.setAttribute('aria-modal', 'false');
        box.innerHTML = x + '<div class="hvp-top"><i class="hvp-b1"></i><i class="hvp-b2"></i><div data-art>' + art(k) + '</div><span class="hvp-price" data-price>From <b>' + esc(C.svcs[k].price) + '</b></span></div><div class="hvp-body">' + head(k, true) + goCard(k, kind) + '</div>';
      } else if (kind === 'ix') {
        box.className = 'hvp hvp-ix'; box.setAttribute('aria-label', 'H View paid services'); box.setAttribute('aria-modal', 'false');
        box.innerHTML = x + confetti() + '<div class="hvp-body"><span class="hvp-paid">Paid service</span>' + head(k, true) + goCard(k, kind) + '<button type="button" class="hvp-wish" data-x>Making a wish? Close this, it stays free ' + ic('arrow') + '</button></div>';
      } else {
        box.className = 'hvp hvp-page'; box.setAttribute('aria-label', 'Offer from H View'); box.setAttribute('aria-modal', 'true');
        back = d.createElement('div'); back.className = 'hvp-back';
        box.innerHTML = x + '<div class="hvp-side" aria-hidden="true"><img class="hvp-photo" data-photo src="' + esc(C.svcs[k].photo || C.svcs[k].fallback || '') + '" alt="" loading="eager"></div>'
          + '<div class="hvp-body">' + head(k) + form(k, kind) + '</div>';
        var initialPhoto = box.querySelector('[data-photo]'); if (initialPhoto) initialPhoto.onerror = function () { var svc = C.svcs[k]; if (svc && svc.fallback) { initialPhoto.onerror = null; initialPhoto.src = svc.fallback; } };
        d.body.appendChild(back);
      }
      hid = [].filter.call(d.querySelectorAll('.hva-nudge.is-on'), seen); hid.forEach(function (n) { n.style.visibility = 'hidden'; });
      d.body.appendChild(box); wire(k); setupBook(); send(k, 'pop_view', kind);
      requestAnimationFrame(function () { requestAnimationFrame(function () { box.classList.add('is-in'); if (back) back.classList.add('is-in'); if (kind === 'page') { var i = box.querySelector('input[name=name]'); if (i && W.innerWidth > 720) i.focus({ preventScroll: true }); } }); });
    });
  }

  /* ---------- triggers */
  var on = C.on || {};
  function scrolled() { var h = d.documentElement; return (h.scrollTop + innerHeight) / Math.max(1, h.scrollHeight); }
  /* r107: show after 3 seconds or once visitors reach halfway, whichever happens first. */
  var triggerTimer = null, triggerDone = false;
  function triggerOffer() {
    if (triggerDone || shown || snoozed()) return;
    triggerDone = true; if (triggerTimer) clearTimeout(triggerTimer);
    W.removeEventListener('scroll', onOfferScroll); show();
  }
  function onOfferScroll() { if (scrolled() >= 0.5) triggerOffer(); }
  var isTool = /^\/tools\/[a-z0-9-]+\/?$/.test(path); /* r108: on a tool page the offer waits until the tool has finished its job */
if (isTool) { d.addEventListener('hvt:completed', function () { loadCss(function () {}); setTimeout(triggerOffer, 6000); }, { once: true }); }
else if (kind === 'page' || kind === 'blog' || kind === 'ix') {
    loadCss(function () {});
    triggerTimer = setTimeout(triggerOffer, 3000);
    W.addEventListener('scroll', onOfferScroll, { passive: true });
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
      a.innerHTML = '<a class="hvp-ad-in" href="' + link(k, 'inart') + '"><span class="hvp-ad-glow" aria-hidden="true"></span><span class="hvp-ad-copy"><small>' + ic('spark') + 'From H View · Digital Solutions</small><b>' + esc(s.h) + '</b><span>' + esc(s.p) + '</span><em><span class="hvp-ad-cta">See plans ' + ic('arrow') + '</span><span class="hvp-ad-price">From <b>' + esc(s.price) + '</b></span></em></span>' + art(k) + '</a>';
      at.parentNode.insertBefore(a, at.nextSibling);
      a.querySelector('a').addEventListener('click', function () { send(k, 'ad_click', 'inart'); });
      if ('IntersectionObserver' in W) { var io = new IntersectionObserver(function (es) { if (es[0].isIntersecting) { a.classList.add('is-in'); send(k, 'ad_view', 'inart'); io.disconnect(); } }, { threshold: .5 }); io.observe(a); } else a.classList.add('is-in');
    });
  })();
})();
