/* =====================================================================
 * H View Interactive — wish helper on the /interactive/ hub (r97, 30 Nov 2026)
 * A visible "Make my wish" assistant so visitors create their greeting here
 * instead of asking on WhatsApp. No AI: guided steps + keyword matching.
 * Occasion → their name → your name → opens the free maker pre-filled.
 * ===================================================================== */
(function () {
  'use strict';
  if (window.__ixHub) return; window.__ixHub = 1;
  var d = document, C = window.IX || {};
  var waA = d.querySelector('a[href*="wa.me/"]');
  var WA = String(C.wa || (waA && (waA.getAttribute('href').match(/wa\.me\/(\d+)/) || [])[1]) || '').replace(/\D/g, '');
  var OCC = [ /* slug, button label, keywords (English, Hinglish, Hindi, Telugu) */
    ['birthday', '🎂 Birthday wish', 'birthday bday b day janamdin janmdin happy birthday hbd जन्मदिन बर्थडे పుట్టినరోజు బర్త్‌డే'],
    ['christmas', '🎄 Christmas', 'christmas xmas santa merry क्रिसमस క్రిస్మస్'],
    ['new-year', '🎆 New Year', 'new year newyear 2027 naya saal नया साल నూతన సంవత్సర కొత్త సంవత్సరం'],
    ['anniversary', '💞 Anniversary', 'anniversary salgirah marriage anniversary wedding anniversary सालगिरह वर्षगांठ వార్షికోత్సవం'],
    ['wedding-invitation', '💌 Wedding invitation', 'wedding invitation shaadi shadi marriage card wedding card vivah शादी विवाह निमंत्रण పెళ్లి ఆహ్వానం పెళ్ళి'],
    ['birthday-invitation', '🎉 Party invitation', 'party invitation invite birthday party invitation बर्थडे पार्टी'],
    ['proposal', '💝 Proposal / love', 'propose proposal valentine love i love you crush pyaar प्यार प्रपोज ప్రేమ ప్రపోజ్'],
    ['congratulations', '🏆 Congratulations', 'congratulations congrats badhai mubarak promotion result बधाई అభినందనలు'],
    ['thank-you-card', '🙏 Thank you', 'thank you thanks shukriya dhanyavad धन्यवाद शुक्रिया ధన్యవాదాలు'],
    ['gift-box', '🎁 Surprise gift box', 'gift surprise box tohfa तोहफा सरप्राइज़ గిఫ్ట్ సర్ప్రైజ్'],
    ['secret-message', '🤫 Secret message', 'secret message hidden message raaz राज़ రహస్య'],
    ['greeting-card', '💐 Greeting card', 'greeting card card wishes card ग्रीटिंग కార్డ్'],
    ['diwali', '🪔 Diwali', 'diwali deepavali दिवाली दीपावली దీపావళి'], ['holi', '🎨 Holi', 'holi होली హోలీ'],
    ['sankranti', '🪁 Sankranti / Pongal', 'sankranti sankranthi pongal makar संक्रांति సంక్రాంతి'], ['ugadi', '🌿 Ugadi / Gudi Padwa', 'ugadi gudi padwa उगादी ఉగాది'],
    ['raksha-bandhan', '🧵 Raksha Bandhan', 'rakhi raksha bandhan रक्षाबंधन राखी రాఖీ'], ['eid', '🌙 Eid', 'eid ramzan ramadan ईद ఈద్'],
    ['ganesh-chaturthi', '🐘 Ganesh Chaturthi', 'ganesh ganpati vinayaka chaturthi गणेश వినాయక'], ['dussehra', '🏹 Dussehra', 'dussehra dasara vijayadashami दशहरा దసరా'],
    ['friendship-day', '🤝 Friendship Day', 'friendship day friend dost दोस्त స్నేహం'], ['mothers-day', '👩 Mother\'s Day', 'mother mom mummy maa mothers day माँ అమ్మ'],
    ['fathers-day', '👨 Father\'s Day', 'father dad papa fathers day पापा నాన్న'], ['teachers-day', '📚 Teachers\' Day', 'teacher teachers day guru शिक्षक టీచర్'],
    ['independence-day', '🇮🇳 Independence Day', 'independence day 15 august swatantrata स्वतंत्रता స్వాతంత్ర్య'],
    ['housewarming', '🏠 Housewarming', 'housewarming griha pravesh new home गृह प्रवेश గృహప్రవేశం'], ['baby-ceremony', '👶 Baby shower / naming', 'baby shower naming ceremony namkaran barasala गोद भराई नामकरण బారసాల సీమంతం'],
    ['save-the-date', '📅 Save the date', 'save the date engagement sagai सगाई నిశ్చితార్థం'], ['certificates', '🏅 Certificate', 'certificate award achievement प्रमाणपत्र సర్టిఫికేట్'],
    ['photo-slideshow', '🖼️ Photo slideshow', 'photo slideshow photos pictures video tasveer फोटो ఫోటో'], ['memory-book', '📖 Memory book', 'memory book memories yaadein यादें జ్ఞాపకాలు'],
    ['event-countdown', '⏳ Countdown', 'countdown timer days left'], ['scratch-card', '🪙 Scratch card', 'scratch card reveal'],
    ['spin-wheel', '🎡 Spin the wheel', 'spin wheel'], ['friendship-quiz', '❓ Friendship quiz', 'quiz friendship quiz know me'],
    ['secret-santa', '🎅 Secret Santa', 'secret santa draw'], ['christmas-invitation', '🎄 Christmas party invite', 'christmas party invitation'],
    ['business-greetings', '🏢 Business greetings', 'business greetings company clients customers festival offer shop'], ['thanksgiving', '🦃 Thanksgiving', 'thanksgiving']
  ];
  var TOP = ['birthday', 'christmas', 'new-year', 'anniversary', 'wedding-invitation', 'proposal', 'congratulations', 'gift-box'];
  var bySlug = {}; OCC.forEach(function (o) { bySlug[o[0]] = o; });
  if (Array.isArray(C.samples) && C.samples.length) { /* keep only occasions that are live */
    var live = {}; C.samples.forEach(function (s) { var k = s && (s.slug || s.product || s.p); if (k) live[k] = 1; });
    if (Object.keys(live).length > 5) OCC = OCC.filter(function (o) { return live[o[0]]; });
  }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function norm(s) { return String(s || '').toLowerCase().replace(/[^\p{L}\p{M}\p{N}\s]/gu, ' ').replace(/\s+/g, ' ').trim(); }
  function matchOcc(text) {
    var t = ' ' + norm(text) + ' ', scored = [];
    OCC.forEach(function (o) {
      var s = 0; o[2].split(' ').forEach(function (k) { if (k.length > 1 && t.indexOf(' ' + norm(k)) !== -1) s += k.length > 4 ? 2 : 1; });
      if (s) scored.push([s, o]);
    });
    scored.sort(function (a, b) { return b[0] - a[0]; });
    return scored.slice(0, 3).map(function (x) { return x[1]; });
  }
  var MAKE_FOR_ME = /(bana ?ke ?do|bana ?do|banake|bana dijiye|make (it|my|one)? ?for me|create (it )?for me|you make|custom|customi[sz]e|banao|banaiye|chesi ivvandi|cheyandi|बना (दो|दीजिए)|बनाकर)/i;
  var PROBLEM = /(problem|not (open|work)|link (nahi|not)|error|issue|kaam nahi|khul nahi|open nahi|समस्या|నడవడం లేదు|పని చేయడం లేదు)/i;
  var PERSON = /(talk|call me|person|human|agent|team|baat|whatsapp)/i;

  /* ------------------------------------------------ styles (scoped, no external fonts) */
  var css = '.ixh-fab{position:fixed;left:max(14px,env(safe-area-inset-left));bottom:calc(var(--ixfb,18px) + env(safe-area-inset-bottom));z-index:9992;display:inline-flex;align-items:center;gap:8px;min-height:50px;padding:0 18px 0 8px;border:0;border-radius:999px;background:linear-gradient(135deg,#c81b84,#5b3fd1);color:#fff;font:700 15px/1 system-ui,-apple-system,"Segoe UI",Roboto,"Noto Sans",sans-serif;box-shadow:0 14px 30px -10px rgba(91,63,209,.6);cursor:pointer;transition:transform .2s}'
    + '.ixh-fab:hover{transform:translateY(-2px)}.ixh-fab:focus-visible{outline:3px solid #ffd36b;outline-offset:3px}.ixh-fab i{display:grid;place-items:center;width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,.2);font-style:normal;font-size:19px}'
    + '.ixh-nudge{position:fixed;left:max(14px,env(safe-area-inset-left));bottom:calc(var(--ixfb,18px) + 62px + env(safe-area-inset-bottom));z-index:9992;max-width:min(290px,calc(100vw - 28px));padding:12px 34px 12px 14px;border-radius:14px;background:#0c1a3d;color:#fff;font:500 14px/1.4 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;box-shadow:0 16px 34px -14px rgba(10,23,53,.6)}'
    + '.ixh-nudge b{display:block;font-size:15px;margin-bottom:2px}.ixh-nudge button{position:absolute;right:6px;top:6px;width:28px;height:28px;border:0;background:none;color:#c9d2ff;font-size:18px;cursor:pointer}'
    + '.ixh{position:fixed;z-index:2147483000;left:16px;bottom:16px;width:min(400px,calc(100vw - 24px));height:min(620px,calc(100vh - 32px));display:flex;flex-direction:column;background:#fff;border-radius:20px;box-shadow:0 30px 80px -20px rgba(12,18,40,.55);overflow:hidden;font:15px/1.45 system-ui,-apple-system,"Segoe UI",Roboto,"Noto Sans","Noto Sans Telugu","Noto Sans Devanagari",sans-serif;color:#14182b}'
    + '.ixh[hidden]{display:none}.ixh-h{display:flex;align-items:center;gap:10px;padding:12px 12px 12px 16px;background:linear-gradient(135deg,#c81b84,#5b3fd1);color:#fff}.ixh-h b{display:block;font-size:16px}.ixh-h small{opacity:.9;font-size:12.5px}'
    + '.ixh-av{display:grid;place-items:center;width:38px;height:38px;border-radius:50%;background:rgba(255,255,255,.2);font-size:19px;flex:none}.ixh-x{margin-left:auto;width:44px;height:44px;border:0;border-radius:50%;background:rgba(255,255,255,.18);color:#fff;font-size:22px;cursor:pointer}'
    + '.ixh-log{flex:1;overflow-y:auto;padding:14px;display:flex;flex-direction:column;gap:8px;background:#f6f5fb;overscroll-behavior:contain}'
    + '.ixh-m{max-width:88%;padding:10px 13px;border-radius:16px 16px 16px 4px;background:#fff;box-shadow:0 0 0 1px #e6e3f2;white-space:pre-wrap;overflow-wrap:anywhere}.ixh-m.me{align-self:flex-end;background:#5b3fd1;color:#fff;border-radius:16px 16px 4px 16px;box-shadow:none}'
    + '.ixh-m a{color:#5b3fd1;font-weight:700}.ixh-chips{display:flex;flex-wrap:wrap;gap:6px;padding:8px 12px 4px;background:#f6f5fb}.ixh-chips:empty{display:none}'
    + '.ixh-chips button{font:inherit;font-size:14px;font-weight:600;min-height:40px;padding:8px 13px;border-radius:999px;border:1px solid #b9aef0;background:#fff;color:#3b2a9e;cursor:pointer}.ixh-chips button:hover{background:#efebff}.ixh-chips button.pri{background:#5b3fd1;border-color:#5b3fd1;color:#fff}'
    + '.ixh-f{display:flex;gap:8px;padding:10px 12px;padding-bottom:max(10px,env(safe-area-inset-bottom));border-top:1px solid #e6e3f2;background:#fff}.ixh-f input{flex:1;min-width:0;font:inherit;font-size:16px;min-height:44px;padding:0 14px;border:1px solid #d9d4ee;border-radius:22px;outline:none}.ixh-f input:focus{border-color:#5b3fd1;box-shadow:0 0 0 3px rgba(91,63,209,.18)}'
    + '.ixh-f button{width:44px;height:44px;border:0;border-radius:50%;background:#5b3fd1;color:#fff;cursor:pointer;flex:none;display:grid;place-items:center}'
    + '.ixh-typing{display:inline-flex;gap:4px;padding:12px 14px}.ixh-typing i{width:7px;height:7px;border-radius:50%;background:#9a93b8;animation:ixhd 1s infinite}.ixh-typing i:nth-child(2){animation-delay:.15s}.ixh-typing i:nth-child(3){animation-delay:.3s}@keyframes ixhd{50%{opacity:.25;transform:translateY(-3px)}}'
    + '@media (max-width:700px){.ixh{left:0;bottom:0;width:100vw;height:min(84vh,680px);border-radius:20px 20px 0 0}.ixh-fab{min-height:46px;font-size:14px;padding-right:15px}.ixh-fab i{width:32px;height:32px}}'
    + '.ixh-on .ixh-fab,.ixh-on .ixh-nudge{display:none}@media (prefers-reduced-motion:reduce){.ixh-typing i{animation:none}}';
  var st = d.createElement('style'); st.textContent = css; d.head.appendChild(st);

  /* ------------------------------------------------ UI */
  var fab = d.createElement('button'); fab.type = 'button'; fab.className = 'ixh-fab'; fab.setAttribute('aria-haspopup', 'dialog');
  fab.innerHTML = '<i aria-hidden="true">✨</i><span>Make my wish</span>';
  var pane = d.createElement('section'); pane.className = 'ixh'; pane.hidden = true; pane.setAttribute('role', 'dialog'); pane.setAttribute('aria-label', 'Wish helper');
  pane.innerHTML = '<header class="ixh-h"><span class="ixh-av" aria-hidden="true">✨</span><span><b>Wish helper</b><small>Makes your wish with you, free, in a minute</small></span><button type="button" class="ixh-x" aria-label="Close">×</button></header>'
    + '<div class="ixh-log" aria-live="polite"></div><div class="ixh-chips"></div>'
    + '<form class="ixh-f" autocomplete="off"><label class="ixh-sr" for="ixh-in" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)">Type here</label><input id="ixh-in" maxlength="60" placeholder="Type the occasion, e.g. birthday"><button type="submit" aria-label="Send"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M3 20.5 21 12 3 3.5 3 10l12 2-12 2z"/></svg></button></form>';
  d.body.appendChild(fab); d.body.appendChild(pane);
  var log = pane.querySelector('.ixh-log'), chips = pane.querySelector('.ixh-chips'), form = pane.querySelector('form'), inp = pane.querySelector('input');
  var S = { step: 'occ', occ: null, to: '', from: '' }, started = false, lastFocus = null;

  function say(html, me) { var m = d.createElement('div'); m.className = 'ixh-m' + (me ? ' me' : ''); if (me) m.textContent = html; else m.innerHTML = html; log.appendChild(m); log.scrollTop = log.scrollHeight; }
  function bot(html, then) { var t = d.createElement('div'); t.className = 'ixh-m ixh-typing'; t.innerHTML = '<i></i><i></i><i></i>'; log.appendChild(t); log.scrollTop = log.scrollHeight;
    setTimeout(function () { t.remove(); say(html); if (then) then(); }, 450); }
  function ask(list) { chips.innerHTML = ''; list.forEach(function (x) { var b = d.createElement('button'); b.type = 'button'; b.textContent = x[0]; if (x[2]) b.className = 'pri'; b.addEventListener('click', function () { say(x[0], true); chips.innerHTML = ''; x[1](); }); chips.appendChild(b); }); }
  function ph(t) { inp.placeholder = t; }
  function wa(text) { return WA ? 'https://wa.me/' + WA + '?text=' + encodeURIComponent(text) : ''; }

  function home() {
    S = { step: 'occ', occ: null, to: '', from: '' }; ph('Type the occasion, e.g. birthday');
    bot('Hi! 👋 I am the H View wish helper.\nI make <b>animated wishes, invitations and surprises</b> with you, <b>free</b>, and give you a link to share on WhatsApp.\n\nWhat is the occasion?', function () {
      ask(TOP.filter(function (k) { return bySlug[k] && OCC.indexOf(bySlug[k]) !== -1; }).map(function (k) { return [bySlug[k][1], function () { pick(bySlug[k]); }]; })
        .concat([['➕ Something else', other], ['🎨 Make it for me (custom)', custom]]));
    });
  }
  function other() { S.step = 'occ'; ph('Type the occasion, e.g. Diwali, rakhi, engagement'); bot('Type the occasion in your own words (English, Hindi or Telugu is fine).'); inp.focus(); }
  function pick(o) {
    S.occ = o; S.step = 'to'; ph('Their name, e.g. Ananya');
    bot('Lovely, a <b>' + esc(o[1].replace(/^\S+\s/, '')) + '</b>! 🎉\nWhose name should appear on it?', function () { ask([['Skip, I will type it later', function () { S.to = ''; askFrom(); }]]); inp.focus(); });
  }
  function askFrom() { S.step = 'from'; ph('Your name (optional)'); bot('And your name, so they know it is from you?', function () { ask([['Skip', function () { S.from = ''; go(); }]]); inp.focus(); }); }
  function go() {
    var o = S.occ, u = '/interactive/' + o[0] + '/?src=hub-helper' + (S.to ? '&to=' + encodeURIComponent(S.to) : '') + (S.from ? '&from=' + encodeURIComponent(S.from) : '') + '#create';
    bot('Opening the <b>' + esc(o[1].replace(/^\S+\s/, '')) + '</b> maker' + (S.to ? ' with <b>' + esc(S.to) + '</b> filled in' : '') + '.\nPick a design you like, tap ▶ to watch it, then <b>Get my link</b>. Free designs cost nothing.', function () {
      ask([['Open the maker →', function () { location.href = u; }, true], ['Choose another occasion', home]]);
      setTimeout(function () { location.href = u; }, 1600);
    });
  }
  function custom() {
    bot('Two ways:\n\n<b>1. Free, made by you in a minute</b> 🆓\nPick the occasion here, type the names and you get your own link at once.\n\n<b>2. Custom design by our team</b> 🎨\nYour own idea, your photos, scenes and words, from <b>₹499</b>, paid in advance. Our team makes it and sends you the link.', function () {
      var l = [['Make it free now', home, true]];
      if (WA) l.push(['Order a custom design (₹499+)', function () { window.open(wa('Hi H View, I want a custom animated design (₹499+). Occasion: ' + (S.occ ? S.occ[1].replace(/^\S+\s/, '') : '') + '. Name: ' + (S.to || '')), '_blank', 'noopener'); bot('I have opened WhatsApp with your request. Our team replies Mon–Sat, 10 am–7 pm.'); }]);
      ask(l);
    });
  }
  function problem() {
    bot('Sorry about that! Please send us your greeting link on WhatsApp and our team will fix it. Meanwhile, you can make a fresh one here for free.', function () {
      var l = [['Make a new one', home, true]]; if (WA) l.unshift(['Send my link on WhatsApp', function () { window.open(wa('Hi H View, there is a problem with my greeting link: '), '_blank', 'noopener'); }]);
      ask(l);
    });
  }
  function person() {
    bot('Our team is available Mon–Sat, 10 am–7 pm. For a quick wish, I can make it with you right now.', function () {
      var l = [['Make my wish now', home, true]]; if (WA) l.push(['Chat on WhatsApp', function () { window.open(wa('Hi H View, I need help with a greeting.'), '_blank', 'noopener'); }]);
      ask(l);
    });
  }
  form.addEventListener('submit', function (e) {
    e.preventDefault(); var t = inp.value.trim(); if (!t) return; inp.value = ''; say(t, true); chips.innerHTML = '';
    if (S.step === 'to') { S.to = t.replace(/\s+/g, ' ').slice(0, 40); askFrom(); return; }
    if (S.step === 'from') { S.from = t.replace(/\s+/g, ' ').slice(0, 40); go(); return; }
    if (MAKE_FOR_ME.test(t)) { custom(); return; }
    if (PROBLEM.test(t)) { problem(); return; }
    var m = matchOcc(t);
    if (m.length === 1 || (m.length && /^\S+$/.test(t))) { pick(m[0]); return; }
    if (m.length) { bot('Which one do you mean?', function () { ask(m.map(function (o) { return [o[1], function () { pick(o); }]; }).concat([['Something else', other]])); }); return; }
    if (PERSON.test(t)) { person(); return; }
    bot('I could not find that occasion. Here are all the options, or tell me in other words.', function () {
      ask(OCC.slice(0, 16).map(function (o) { return [o[1], function () { pick(o); }]; }).concat([['🎨 Make it for me (custom)', custom], ['Talk to our team', person]]));
    });
  });
  function open() { lastFocus = d.activeElement; pane.hidden = false; d.documentElement.classList.add('ixh-on'); if (nudge) nudge.remove(); if (!started) { started = true; home(); } setTimeout(function () { inp.focus(); }, 60); }
  function close() { pane.hidden = true; d.documentElement.classList.remove('ixh-on'); if (lastFocus && lastFocus.focus) lastFocus.focus(); }
  fab.addEventListener('click', open); pane.querySelector('.ixh-x').addEventListener('click', close);
  d.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !pane.hidden) close(); });
  /* WhatsApp buttons on this page open the helper first (it still offers WhatsApp) */
  d.addEventListener('click', function (e) { var a = e.target.closest && e.target.closest('[data-ix-wa-float], .hvw-fab'); if (!a || !pane.hidden) return; e.preventDefault(); e.stopPropagation(); open(); }, true);
  /* a gentle one-time hint */
  var nudge = null;
  try { if (!sessionStorage.getItem('ixh_n')) setTimeout(function () { if (!pane.hidden) return; sessionStorage.setItem('ixh_n', '1');
    nudge = d.createElement('div'); nudge.className = 'ixh-nudge'; nudge.setAttribute('role', 'status');
    nudge.innerHTML = '<b>Want a wish made? ✨</b>I will make it with you here, free, in a minute.<button type="button" aria-label="Dismiss">×</button>';
    nudge.addEventListener('click', function (e) { if (e.target.tagName === 'BUTTON') { nudge.remove(); return; } open(); }); d.body.appendChild(nudge); }, 7000); } catch (e) {}
  if (/[?&]help=1\b/.test(location.search)) open();
})();
