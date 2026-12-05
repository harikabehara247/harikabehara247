/* H View service landing pages (r99): tracking, motion, lead form and the H View assistant (no external AI). */
(function () {
  'use strict';
  var C = window.LP || {}, d = document, W = window, $ = function (s, r) { return (r || d).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || d).querySelectorAll(s)); };
  var RM = W.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  /* ------------------------------------------------ ids, source, events */
  function hex(n) { var a = new Uint8Array(n), s = ''; try { crypto.getRandomValues(a); } catch (e) { for (var i = 0; i < n; i++) a[i] = Math.random() * 256; } for (var j = 0; j < n; j++) s += ('0' + a[j].toString(16)).slice(-2); return s; }
  function ls(k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } }
  function ss(k, v) { try { if (v === undefined) return sessionStorage.getItem(k); sessionStorage.setItem(k, v); } catch (e) { return null; } }
  var vid = ls('lp_vid'); if (!/^[a-f0-9]{16}$/.test(vid || '')) { vid = hex(8); ls('lp_vid', vid); }
  var sid = ss('lp_sid'), last = +(ss('lp_last') || 0); if (!/^[a-f0-9]{16}$/.test(sid || '') || Date.now() - last > 1800000) { sid = hex(8); ss('lp_sid', sid); }
  ss('lp_last', Date.now());
  var P = new URLSearchParams(location.search), utm = {};
  try { utm = JSON.parse(ss('lp_utm') || '{}'); } catch (e) {}
  if (P.get('utm_source') || P.get('gclid') || P.get('fbclid')) { utm = { src: (P.get('utm_source') || (P.get('gclid') ? 'google-ads' : 'facebook-ads')).slice(0, 40), med: (P.get('utm_medium') || (P.get('gclid') || P.get('fbclid') ? 'cpc' : '')).slice(0, 40), cmp: (P.get('utm_campaign') || '').slice(0, 60) }; ss('lp_utm', JSON.stringify(utm)); }
  function send(e, x) {
    try { var f = new FormData(); f.append('svc', C.svc); f.append('e', e); f.append('x', String(x || '').slice(0, 80)); f.append('sid', sid); f.append('vid', vid);
      f.append('src', utm.src || ''); f.append('med', utm.med || ''); f.append('cmp', utm.cmp || ''); f.append('ref', d.referrer || '');
      if (!(navigator.sendBeacon && navigator.sendBeacon('/lp/api/ev', f))) fetch('/lp/api/ev', { method: 'POST', body: f, keepalive: true }); } catch (er) {}
    try { if (W.gtag) W.gtag('event', 'lp_' + e, { service: C.svc, detail: x || '' }); } catch (er) {}
  }
  send('view', location.pathname);
  var depth = {}; W.addEventListener('scroll', function () { var h = d.documentElement, p = (h.scrollTop + innerHeight) / h.scrollHeight;
    [50, 90].forEach(function (m) { if (p * 100 >= m && !depth[m]) { depth[m] = 1; send('scroll', m); } }); top(); }, { passive: true });
  setTimeout(function () { if (!d.hidden) send('engaged', '15s'); }, 15000);
  d.addEventListener('click', function (ev) {
    var a = ev.target.closest && ev.target.closest('[data-lp-ev]'); if (!a) return;
    send(a.getAttribute('data-lp-ev'), a.getAttribute('data-x') || '');
    var need = a.getAttribute('data-need'); if (need) { var s = $('[data-lp-form] select[name=need]'); if (s) { [].forEach.call(s.options, function (o) { if (o.text.toLowerCase().indexOf(need.toLowerCase().split(' ')[0]) !== -1 && !s.value) s.value = o.text; }); } }
  });
  /* ------------------------------------------------ top bar, reveal, counters, tilt */
  var bar = $('[data-lp-top]'); function top() { if (bar) bar.classList.toggle('is-solid', scrollY > 40); } top();
  $$('.lp-hero [data-r]').forEach(function (el, i) { el.style.setProperty('--i', i); });
  function count(el) { var to = +el.getAttribute('data-count'), t0 = performance.now(), dur = 1400; (function step(t) { var k = Math.min(1, (t - t0) / dur), v = Math.round(to * (1 - Math.pow(1 - k, 3))); el.textContent = v.toLocaleString('en-IN'); if (k < 1) requestAnimationFrame(step); })(t0); }
  if ('IntersectionObserver' in W && !RM) {
    var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (!e.isIntersecting) return; e.target.classList.add('is-in'); if (e.target.hasAttribute('data-count')) count(e.target); io.unobserve(e.target); }); }, { rootMargin: '0px 0px -8% 0px', threshold: .12 });
    $$('[data-r],[data-steps],[data-count]').forEach(function (el) { io.observe(el); });
  } else { $$('[data-r],[data-steps]').forEach(function (el) { el.classList.add('is-in'); }); $$('[data-count]').forEach(function (el) { el.textContent = (+el.getAttribute('data-count')).toLocaleString('en-IN'); }); }
  if (!RM && W.matchMedia('(hover:hover)').matches) $$('[data-tilt]').forEach(function (c) {
    c.addEventListener('pointermove', function (e) { var r = c.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
      c.style.setProperty('--mx', x * 100 + '%'); c.style.setProperty('--my', y * 100 + '%'); c.style.transform = 'perspective(900px) rotateX(' + ((.5 - y) * 6) + 'deg) rotateY(' + ((x - .5) * 8) + 'deg) translateY(-4px)'; });
    c.addEventListener('pointerleave', function () { c.style.transform = ''; });
  });
  /* hero starfield: light, pauses when hidden */
  (function () { var cv = $('[data-lp-stars]'); if (!cv || RM) return; var cx = cv.getContext('2d'), S = [], run = true, dpr = Math.min(2, W.devicePixelRatio || 1);
    function size() { cv.width = cv.offsetWidth * dpr; cv.height = cv.offsetHeight * dpr; S = []; var n = Math.min(110, Math.round(cv.offsetWidth / 12)); for (var i = 0; i < n; i++) S.push({ x: Math.random() * cv.width, y: Math.random() * cv.height, r: Math.random() * 1.4 * dpr + .3, v: Math.random() * .25 + .05, a: Math.random() }); }
    size(); W.addEventListener('resize', size);
    if ('IntersectionObserver' in W) new IntersectionObserver(function (e) { run = e[0].isIntersecting; if (run) loop(); }).observe(cv);
    function loop() { if (!run || d.hidden) return; cx.clearRect(0, 0, cv.width, cv.height); S.forEach(function (s) { s.y -= s.v * dpr; s.a += .01; if (s.y < 0) { s.y = cv.height; s.x = Math.random() * cv.width; } cx.globalAlpha = .35 + Math.abs(Math.sin(s.a)) * .5; cx.fillStyle = '#fff'; cx.beginPath(); cx.arc(s.x, s.y, s.r, 0, 6.3); cx.fill(); }); requestAnimationFrame(loop); }
    loop(); d.addEventListener('visibilitychange', function () { if (!d.hidden) loop(); }); })();
  /* ------------------------------------------------ lead form */
  var form = $('[data-lp-form]'), t0 = Math.floor(Date.now() / 1000), started = false;
  function lead(data) {
    return fetch('/lp/api/lead', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(Object.assign({ svc: C.svc, csrf: C.csrf, t: t0, sid: sid, src: utm.src || (d.referrer ? '' : 'direct'), med: utm.med || '', cmp: utm.cmp || '' }, data)) })
      .then(function (r) { return r.json().catch(function () { return { error: 'Unexpected response (' + r.status + ')' }; }).then(function (j) { if (!r.ok || j.error) { var e = new Error(j.error || 'Could not send'); e.fields = j.fields; throw e; } return j; }); });
  }
  if (form) {
    form.addEventListener('input', function () { if (!started) { started = true; send('form_start', ''); } }, { once: false });
    form.addEventListener('submit', function (e) {
      e.preventDefault(); var msg = $('.lp-form-msg', form), btn = $('button[type=submit]', form), f = form.elements;
      $$('.is-bad', form).forEach(function (x) { x.classList.remove('is-bad'); });
      var ph = f.phone.value.replace(/\D/g, '').replace(/^91(?=\d{10}$)/, '').replace(/^0(?=\d{10}$)/, ''), bad = null;
      if (f.name.value.trim().length < 2) bad = [f.name, 'Please enter your name.']; else if (!/^[6-9]\d{9}$/.test(ph)) bad = [f.phone, 'Please enter a valid 10-digit mobile number.'];
      else if (f.need && f.need.options && f.need.options.length > 1 && !f.need.value) bad = [f.need, 'Please choose what you need.']; /* r113 */
      if (bad) { bad[0].classList.add('is-bad'); bad[0].focus(); msg.className = 'lp-form-msg err'; msg.textContent = bad[1]; send('form_error', bad[0].name); return; }
      btn.disabled = true; btn.style.opacity = .7; msg.className = 'lp-form-msg'; msg.textContent = 'Sending…';
      lead({ name: f.name.value, phone: ph, business: f.business.value, city: f.city.value, need: f.need.value, budget: f.budget.value, message: f.message.value, website: f.website.value, via: 'form', page: location.pathname.slice(0, 160) })
        .then(function (j) { send('lead', 'form'); form.innerHTML = '<div class="lp-done"><div class="lp-done-ic">✅</div><h3>Thank you, ' + esc(f.name.value.split(' ')[0]) + '!</h3><p>We have your enquiry. Our team will call you on ' + ph.slice(0, 5) + ' ' + ph.slice(5) + ' (Mon–Sat, 10 am–7 pm).</p><a class="lp-btn lp-btn-wa" href="' + esc(j.wa) + '" target="_blank" rel="noopener" data-lp-ev="wa" data-x="after-form">Continue on WhatsApp</a></div>'; })
        .catch(function (er) { btn.disabled = false; btn.style.opacity = 1; msg.className = 'lp-form-msg err'; msg.textContent = er.message; send('form_error', 'server'); });
    });
  }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  /* ================================================ H View assistant (native, no external AI) */
  var LG = 'en';
  var TX = {
    hi1: { en: 'Hi! 👋 I am the H View assistant for <b>' + esc(C.name) + '</b>.\nAsk me about price, timeline, features or how it works, or get a free quote.', hi: 'नमस्ते! 👋 मैं <b>' + esc(C.name) + '</b> के लिए H View असिस्टेंट हूँ।\nकीमत, समय, फ़ीचर के बारे में पूछिए या फ़्री कोटेशन लीजिए।', hl: 'Namaste! 👋 Main <b>' + esc(C.name) + '</b> ke liye H View assistant hoon.\nPrice, timeline, features poochiye ya free quote lijiye.', te: 'నమస్కారం! 👋 నేను <b>' + esc(C.name) + '</b> కోసం H View అసిస్టెంట్.\nధర, సమయం, ఫీచర్ల గురించి అడగండి లేదా ఉచిత కొటేషన్ పొందండి.' },
    miss: { en: 'Good question. I want our expert to answer that exactly. Can I take your name and number? We call back Mon–Sat, 10 am–7 pm.', hi: 'अच्छा सवाल है। इसका सही जवाब हमारे एक्सपर्ट देंगे। क्या आपका नाम और नंबर ले सकता हूँ?', hl: 'Achha sawal hai. Iska exact jawab hamare expert denge. Kya aapka naam aur number le sakta hoon?', te: 'మంచి ప్రశ్న. దీనికి మా నిపుణులు సరైన సమాధానం ఇస్తారు. మీ పేరు, నంబర్ ఇవ్వగలరా?' },
    name: { en: 'Great! What is your name?', hi: 'बढ़िया! आपका नाम?', hl: 'Badhiya! Aapka naam?', te: 'సరే! మీ పేరు?' },
    phone: { en: 'Thanks, {n}! Your 10-digit mobile number?', hi: 'धन्यवाद, {n}! आपका 10 अंकों का मोबाइल नंबर?', hl: 'Thanks, {n}! Aapka 10-digit mobile number?', te: 'ధన్యవాదాలు, {n}! మీ 10 అంకెల మొబైల్ నంబర్?' },
    bad: { en: 'Please type a valid 10-digit mobile number.', hi: 'कृपया सही 10 अंकों का नंबर लिखें।', hl: 'Please sahi 10-digit number likhiye.', te: 'దయచేసి సరైన 10 అంకెల నంబర్ టైప్ చేయండి.' },
    done: { en: '✅ Done, {n}! Our team will call you soon (Mon–Sat, 10 am–7 pm). Anything else you want to know?', hi: '✅ हो गया, {n}! हमारी टीम जल्द कॉल करेगी (सोम–शनि, 10–7)। और कुछ जानना है?', hl: '✅ Ho gaya, {n}! Team jaldi call karegi (Mon–Sat, 10–7). Aur kuch jaanna hai?', te: '✅ అయింది, {n}! మా టీమ్ త్వరలో కాల్ చేస్తుంది (సోమ–శని, 10–7). ఇంకేమైనా తెలుసుకోవాలా?' },
    err: { en: 'Sorry, that did not send ({e}). You can also use the form on this page or WhatsApp us.', hi: 'माफ़ कीजिए, नहीं भेजा जा सका ({e})। पेज का फ़ॉर्म या WhatsApp इस्तेमाल करें।', hl: 'Sorry, send nahi hua ({e}). Page ka form ya WhatsApp use kariye.', te: 'క్షమించండి, పంపలేకపోయాం ({e}). పేజీలోని ఫారం లేదా WhatsApp వాడండి.' },
    more: { en: 'People also ask:', hi: 'लोग यह भी पूछते हैं:', hl: 'Log yeh bhi poochte hain:', te: 'ఇవి కూడా అడుగుతారు:' },
    note: { en: '', hi: '\n(जवाब अंग्रेज़ी में है)', hl: '', te: '\n(సమాధానం ఇంగ్లీష్‌లో ఉంది)' },
    other: { en: 'We do that too! See our {s} page: {u}', hi: 'यह भी हम करते हैं! देखें: {s} {u}', hl: 'Yeh bhi hum karte hain! Dekhiye: {s} {u}', te: 'అది కూడా చేస్తాం! చూడండి: {s} {u}' },
    hello: { en: 'Hello! 😊 What would you like to know about our ' + esc(C.short) + ' service?', hi: 'नमस्ते! 😊 हमारी ' + esc(C.short) + ' सेवा के बारे में क्या जानना है?', hl: 'Hello! 😊 Hamari ' + esc(C.short) + ' service ke baare mein kya jaanna hai?', te: 'హలో! 😊 మా ' + esc(C.short) + ' సేవ గురించి ఏమి తెలుసుకోవాలి?' },
    thanks: { en: 'You are welcome! 🙌', hi: 'आपका स्वागत है! 🙌', hl: 'Welcome! 🙌', te: 'సంతోషం! 🙌' }
  };
  var BT = { price: { en: '💰 Price', hi: '💰 कीमत', hl: '💰 Price', te: '💰 ధర' }, time: { en: '⏱️ Timeline', hi: '⏱️ कितना समय', hl: '⏱️ Kitna time', te: '⏱️ ఎంత సమయం' }, quote: { en: '📝 Get a free quote', hi: '📝 फ़्री कोटेशन', hl: '📝 Free quote', te: '📝 ఉచిత కొటేషన్' },
    person: { en: '🙋 Talk to a person', hi: '🙋 किसी से बात', hl: '🙋 Kisi se baat', te: '🙋 మనిషితో మాట్లాడాలి' }, wa: { en: 'WhatsApp us', hi: 'WhatsApp करें', hl: 'WhatsApp kariye', te: 'WhatsApp చేయండి' }, form: { en: 'Open the quote form', hi: 'कोटेशन फ़ॉर्म खोलें', hl: 'Quote form kholiye', te: 'కొటేషన్ ఫారం' } };
  function T(k, v) { var s = (TX[k] || {})[LG] || TX[k].en; for (var x in (v || {})) s = s.split('{' + x + '}').join(v[x]); return s; }
  function B(k) { return BT[k][LG] || BT[k].en; }
  /* words in Hindi / Hinglish / Telugu mapped to the English words the knowledge uses */
  var SYN = { kitna: 'price', kitne: 'price', kitni: 'price', daam: 'price', dam: 'price', keemat: 'price', kimat: 'price', rate: 'price', charges: 'price', fees: 'price', cost: 'price', costs: 'price', pricing: 'price', budget: 'price', amount: 'price', paisa: 'price', 'कीमत': 'price', 'दाम': 'price', 'कितना': 'price', 'कितने': 'price', 'रेट': 'price', 'ధర': 'price', 'ఎంత': 'price', 'ఖర్చు': 'price', entha: 'price',
    din: 'time', days: 'time', weeks: 'time', mahine: 'time', samay: 'time', time: 'time', timeline: 'time', 'समय': 'time', 'दिन': 'time', 'సమయం': 'time', 'రోజులు': 'time',
    demo: 'demo', demos: 'demo', sample: 'demo', samples: 'demo', portfolio: 'demo', examples: 'demo', kaam: 'demo', 'डेमो': 'demo', 'డెమో': 'demo',
    mobile: 'mobile', phone: 'mobile', android: 'mobile', 'मोबाइल': 'mobile', 'మొబైల్': 'mobile', hosting: 'hosting', domain: 'domain', server: 'hosting',
    seo: 'seo', google: 'google', whatsapp: 'whatsapp', 'व्हाट्सएप': 'whatsapp', gst: 'gst', 'जीएसटी': 'gst', tally: 'tally', 'टैली': 'tally', stock: 'stock', inventory: 'stock', maal: 'stock', 'స్టాక్': 'stock',
    payment: 'payment', advance: 'payment', emi: 'payment', installment: 'payment', 'भुगतान': 'payment', secure: 'secure', security: 'secure', safe: 'secure', backup: 'secure', data: 'data',
    training: 'training', sikhana: 'training', support: 'support', madad: 'support', help: 'support', 'मदद': 'support', 'సహాయం': 'support', update: 'update', edit: 'update', change: 'update', badalna: 'update',
    zoho: 'zoho', hubspot: 'zoho', vyapar: 'tally', busy: 'tally', marg: 'tally', import: 'import', excel: 'import', sheet: 'import', sheets: 'import', team: 'team', staff: 'team', users: 'team', user: 'team',
    store: 'store', ecommerce: 'store', shop: 'store', redesign: 'redesign', purani: 'redesign', old: 'redesign', reminder: 'reminder', followup: 'reminder', follow: 'reminder', monthly: 'monthly', mahina: 'monthly', amc: 'monthly', subscription: 'monthly' };
  var STOP = ' a an the is are am do does can i you we your our my me to of for in on at and or it this that what how much many please pls sir madam kya hai hain ka ki ke ko se me mein aap aapka mujhe hum bhi to ji h he tell know want need about will would should there any some get have has '.split(' ').reduce(function (o, w) { if (w) o[w] = 1; return o; }, {});
  function norm(s) { return String(s || '').toLowerCase().replace(/[^\p{L}\p{M}\p{N}\s]/gu, ' ').replace(/\s+/g, ' ').trim(); }
  function stem(w) { return /^[a-z]{5,}$/.test(w) ? w.replace(/(ing|ies|es|s)$/, function (m) { return m === 'ies' ? 'y' : ''; }) : w; }
  function toks(s) { var o = []; norm(s).split(' ').forEach(function (w) { if (!w || STOP[w]) return; var t = SYN[w] || SYN[stem(w)] || stem(w); if (t.length > 1) o.push(t); }); return o; }
  function lev(a, b) { if (Math.abs(a.length - b.length) > 1) return 9; var m = [], i, j; for (i = 0; i <= a.length; i++) { m[i] = [i]; } for (j = 1; j <= b.length; j++) m[0][j] = j;
    for (i = 1; i <= a.length; i++) for (j = 1; j <= b.length; j++) m[i][j] = Math.min(m[i - 1][j] + 1, m[i][j - 1] + 1, m[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1)); return m[a.length][b.length]; }
  var KB = (C.kb || []).map(function (it) { var qt = toks(it.q), kt = toks(it.k); var set = {}; qt.concat(kt).forEach(function (t) { set[t] = (set[t] || 0) + 1; }); return { q: it.q, a: it.a, set: set, qt: qt }; });
  var VOC = {}; KB.forEach(function (k) { for (var t in k.set) VOC[t] = 1; });
  function fix(t) { if (VOC[t] || !/^[a-z]{4,}$/.test(t)) return t; for (var v in VOC) if (lev(t, v) <= 1) return v; return t; }
  function match(text) {
    var q = toks(text).map(fix); if (!q.length) return null; var best = null, bs = 0, second = 0;
    KB.forEach(function (k, i) { var s = 0; q.forEach(function (t) { if (k.set[t]) s += 1 + (k.qt.indexOf(t) !== -1 ? .5 : 0); }); s = s / Math.sqrt(q.length + 1); if (s > bs) { second = bs; bs = s; best = i; } else if (s > second) second = s; });
    return best !== null && bs >= .55 ? { i: best, s: bs } : null;
  }
  function detect(t) { if (/[ఀ-౿]/.test(t)) return 'te'; if (/[ऀ-ॿ]/.test(t)) return 'hi'; if (/\b(kya|hai|kitna|kitne|chahiye|karna|mujhe|aap|kaise|bana|banana|nahi|kab|din)\b/i.test(t)) return 'hl'; return /[a-z]{3}/i.test(t) && t.split(/\s+/).length > 2 ? 'en' : LG; }
  var OTH = [['website', /web ?site|webpage|landing|online store|ecommerce|वेबसाइट|వెబ్‌సైట్/i], ['crm', /\bcrm\b|lead management|sales pipeline/i], ['erp', /\berp\b|billing software|gst billing|inventory software|stock software|tally/i]];
  var ag = null, log, chips, inp, S = { step: '', lead: {} }, asked = [];
  function build() {
    ag = d.createElement('section'); ag.className = 'lp-ag'; ag.hidden = true; ag.setAttribute('role', 'dialog'); ag.setAttribute('aria-label', 'H View assistant');
    ag.innerHTML = '<header class="lp-ag-h"><span class="lp-ag-av" aria-hidden="true">✦</span><span><b>H View assistant</b><small>' + esc(C.name) + ' · replies instantly</small></span><button type="button" class="lp-ag-x" aria-label="Close">×</button></header>'
      + '<div class="lp-ag-log" aria-live="polite"></div><div class="lp-ag-chips"></div><form class="lp-ag-f" autocomplete="off"><input maxlength="300" placeholder="Type your question…" aria-label="Your question"><button aria-label="Send"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M3 20.5 21 12 3 3.5 3 10l12 2-12 2z"/></svg></button></form>';
    d.body.appendChild(ag); log = $('.lp-ag-log', ag); chips = $('.lp-ag-chips', ag); inp = $('input', ag);
    $('.lp-ag-x', ag).addEventListener('click', close); $('form', ag).addEventListener('submit', function (e) { e.preventDefault(); var t = inp.value.trim(); if (!t) return; inp.value = ''; say(t, true); chips.innerHTML = ''; handle(t); });
    d.addEventListener('keydown', function (e) { if (e.key === 'Escape' && ag && !ag.hidden) close(); });
  }
  function say(h, me) { var m = d.createElement('div'); m.className = 'lp-ag-m' + (me ? ' me' : ''); if (me) m.textContent = h; else m.innerHTML = h; log.appendChild(m); log.scrollTop = log.scrollHeight; }
  function bot(h, then) { var t = d.createElement('div'); t.className = 'lp-ag-m lp-typing'; t.innerHTML = '<i></i><i></i><i></i>'; log.appendChild(t); log.scrollTop = log.scrollHeight; setTimeout(function () { t.remove(); say(h); if (then) then(); }, 420); }
  function ask(list) { chips.innerHTML = ''; list.forEach(function (x) { var b = d.createElement('button'); b.type = 'button'; b.textContent = x[0]; if (x[2]) b.className = 'pri'; b.addEventListener('click', function () { say(x[0], true); chips.innerHTML = ''; x[1](); }); chips.appendChild(b); }); }
  function std() { ask([[B('price'), function () { answer(0); }], [B('time'), function () { answer(1); }], [B('quote'), startLead, true], [B('person'), startLead]]); }
  function answer(i, viaText) {
    var k = KB[i]; if (!k) return; send('agent_answer', k.q.slice(0, 80));
    bot(esc(k.a) + (LG !== 'en' ? T('note') : ''), function () {
      var rel = []; KB.forEach(function (o, j) { if (j !== i && asked.indexOf(j) === -1 && rel.length < 2) rel.push(j); }); asked.push(i);
      ask(rel.map(function (j) { return [KB[j].q, function () { answer(j); }]; }).concat([[B('quote'), startLead, true]]));
    });
  }
  function startLead() { S.step = 'name'; S.lead = {}; send('agent_lead_start', ''); bot(T('name'), function () { inp.placeholder = LG === 'en' ? 'Your name' : '…'; inp.focus(); }); }
  function handle(t) {
    send('agent_q', t.slice(0, 80));
    var dig = t.replace(/\D/g, '').replace(/^91(?=\d{10}$)/, '').replace(/^0(?=\d{10}$)/, '');
    if (S.step === 'name') { S.lead.name = t.slice(0, 80); S.step = 'phone'; bot(T('phone', { n: esc(S.lead.name.split(' ')[0]) }), function () { inp.placeholder = '10-digit mobile'; inp.focus(); }); return; }
    if (S.step === 'phone' || (/^[6-9]\d{9}$/.test(dig) && t.replace(/[\d\s+()-]/g, '').length < 4)) {
      if (!/^[6-9]\d{9}$/.test(dig)) { bot(T('bad')); return; }
      if (!S.lead.name) { S.lead.phone = dig; S.step = 'name'; bot(T('name')); return; }
      S.step = ''; inp.placeholder = 'Type your question…';
      lead({ name: S.lead.name, phone: dig, via: 'assistant', message: 'Asked the assistant: ' + asked.map(function (i) { return KB[i].q; }).concat(S.miss || []).join(' | ').slice(0, 1500) })
        .then(function () { send('lead', 'assistant'); bot(T('done', { n: esc(S.lead.name.split(' ')[0]) }), std); })
        .catch(function (e) { bot(T('err', { e: esc(e.message) }), function () { ask([[B('wa'), function () { open_(C.wa); }], [B('form'), function () { close(); location.hash = 'quote'; }]]); }); });
      return;
    }
    LG = detect(t);
    var n = norm(t);
    if (/^(hi+|hello|hey|namaste|namaskar|hii+|నమస్కారం|नमस्ते)\b/.test(n) && n.split(' ').length <= 3) { bot(T('hello'), std); return; }
    if (/\b(thanks?|thank you|dhanyavad|shukriya|ధన్యవాదాలు|धन्यवाद)\b/.test(n)) { bot(T('thanks'), std); return; }
    if (/\b(quote|quotation|call me|callback|contact|talk|person|human|baat|number|interested|start|book)\b|कोटेशन|కొటేషన్/.test(n)) { startLead(); return; }
    var m = match(t);
    if (!m) { for (var i = 0; i < OTH.length; i++) if (OTH[i][1].test(t)) { var o = (C.others || []).filter(function (x) { return x.url.indexOf(OTH[i][0]) !== -1; })[0]; if (o) { bot(T('other', { s: esc(o.name), u: '<a href="' + o.url + '" data-lp-ev="cross" data-x="' + OTH[i][0] + '">' + location.host + o.url + '</a>' }), std); return; } } }
    if (m) { answer(m.i, true); return; }
    send('agent_miss', t.slice(0, 80)); S.miss = (S.miss || []).concat(t.slice(0, 200));
    bot(T('miss'), function () { ask([[B('quote'), startLead, true], [B('wa'), function () { open_(C.wa); }]]); });
  }
  function open_(u) { send('wa', 'assistant'); W.open(u, '_blank', 'noopener'); }
  var started = false, lastF = null;
  function openA() { if (!ag) build(); lastF = d.activeElement; ag.hidden = false; send('agent_open', ''); if (!started) { started = true; bot(T('hi1'), std); } setTimeout(function () { inp.focus(); }, 80); }
  function close() { ag.hidden = true; if (lastF && lastF.focus) lastF.focus(); }
  $$('[data-lp-agent-open]').forEach(function (b) { b.addEventListener('click', openA); });
})();

/* r100: progress bar, hero spotlight + parallax, magnetic buttons, word reveal */
(function () {
  var d = document, W = window, RM = W.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var pb = d.querySelector('[data-lp-progress]');
  function prog() { if (!pb) return; var h = d.documentElement, m = h.scrollHeight - innerHeight; pb.style.setProperty('--p', m > 0 ? Math.min(1, h.scrollTop / m) : 0); }
  W.addEventListener('scroll', prog, { passive: true }); prog();
  if (RM) return;
  var hero = d.querySelector('.lp-hero'), spot = d.querySelector('[data-lp-spot]'), bg = d.querySelector('.lp-hero-bg');
  if (hero && W.matchMedia('(hover:hover)').matches) hero.addEventListener('pointermove', function (e) {
    var r = hero.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
    if (spot) { spot.style.setProperty('--sx', x * 100 + '%'); spot.style.setProperty('--sy', y * 100 + '%'); }
    if (bg) { bg.style.setProperty('--px', (x - .5) * 40 + 'px'); bg.style.setProperty('--py', (y - .5) * 30 + 'px'); }
  });
  if (W.matchMedia('(hover:hover)').matches) [].forEach.call(d.querySelectorAll('.lp-btn-lg,.lp-top-cta .lp-btn'), function (b) {
    b.classList.add('lp-magnet');
    b.addEventListener('pointermove', function (e) { var r = b.getBoundingClientRect(); b.style.transform = 'translate(' + ((e.clientX - r.left - r.width / 2) * .18) + 'px,' + ((e.clientY - r.top - r.height / 2) * .28) + 'px)'; });
    b.addEventListener('pointerleave', function () { b.style.transform = ''; });
  });
  var hs = [].slice.call(d.querySelectorAll('.lp-sec h2'));
  hs.forEach(function (h) { var i = 0; [].slice.call(h.childNodes).forEach(function (n) {
    if (n.nodeType === 3) { var f = d.createDocumentFragment(); n.textContent.split(/(\s+)/).forEach(function (t) { if (!t) return; if (/^\s+$/.test(t)) { f.appendChild(d.createTextNode(t)); return; } var s = d.createElement('span'); s.className = 'w'; s.style.setProperty('--wi', i++); s.textContent = t; f.appendChild(s); }); h.replaceChild(f, n); }
    else if (n.nodeType === 1) { n.classList.add('w'); n.style.setProperty('--wi', i++); } }); });
  if ('IntersectionObserver' in W) { var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('is-words'); io.unobserve(e.target); } }); }, { threshold: .3 }); hs.forEach(function (h) { io.observe(h); }); }
  else hs.forEach(function (h) { h.classList.add('is-words'); });
})();
