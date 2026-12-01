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

  /* r98: no WhatsApp on wish pages; team requests are saved as leads (walead) */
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
  var S = { step: 'occ', occ: null, to: '', from: '' }, started = false, lastFocus = null, LG = 'en';
  /* replies in the customer's language: English, हिन्दी, Hinglish, తెలుగు (switches to whatever they type in) */
  var T = {
    hi1: { en: 'Hi! 👋 I am the H View wish helper.\nI make <b>animated wishes, invitations and surprises</b> with you, <b>free</b>, and give you a link to share on WhatsApp.\n\nWhat is the occasion?',
      hi: 'नमस्ते! 👋 मैं H View विश हेल्पर हूँ।\nमैं आपके साथ <b>एनिमेटेड विश, निमंत्रण और सरप्राइज़</b> <b>मुफ़्त</b> बनाता हूँ और WhatsApp पर भेजने के लिए लिंक देता हूँ।\n\nमौका क्या है?',
      hl: 'Namaste! 👋 Main H View wish helper hoon.\nMain aapke saath <b>animated wishes, invitations aur surprises</b> <b>free</b> mein banata hoon, aur WhatsApp par bhejne ke liye link deta hoon.\n\nOccasion kya hai?',
      te: 'నమస్కారం! 👋 నేను H View విష్ హెల్పర్.\nమీతో కలిసి <b>యానిమేటెడ్ విషెస్, ఆహ్వానాలు, సర్ప్రైజ్‌లు</b> <b>ఉచితంగా</b> చేసి, WhatsAppలో పంపడానికి లింక్ ఇస్తాను.\n\nసందర్భం ఏమిటి?' },
    other: { en: 'Type the occasion in your own words.', hi: 'मौका अपने शब्दों में लिखिए।', hl: 'Occasion apne words mein likhiye.', te: 'సందర్భాన్ని మీ మాటల్లో టైప్ చేయండి.' },
    lovely: { en: 'Lovely, a <b>{o}</b>! 🎉\nWhose name should appear on it?', hi: 'बढ़िया, <b>{o}</b>! 🎉\nइस पर किसका नाम लिखना है?', hl: 'Badhiya, <b>{o}</b>! 🎉\nIs par kiska naam aana chahiye?', te: 'చాలా బాగుంది, <b>{o}</b>! 🎉\nదీనిపై ఎవరి పేరు రావాలి?' },
    from: { en: 'And your name, so they know it is from you?', hi: 'और आपका नाम, ताकि उन्हें पता चले कि यह आपकी तरफ़ से है?', hl: 'Aur aapka naam, taaki unhe pata chale yeh aapki taraf se hai?', te: 'మీ పేరు? వారికి ఇది మీ నుండి అని తెలుస్తుంది.' },
    open: { en: 'Opening the <b>{o}</b> maker{n}.\nPick a design, tap ▶ to watch it, then <b>Get my link</b>. Free designs cost nothing.', hi: '<b>{o}</b> मेकर खोल रहा हूँ{n}।\nडिज़ाइन चुनें, ▶ दबाकर देखें, फिर <b>Get my link</b> दबाएँ। फ़्री डिज़ाइन बिल्कुल मुफ़्त हैं।',
      hl: '<b>{o}</b> maker khol raha hoon{n}.\nDesign chuniye, ▶ dabakar dekhiye, phir <b>Get my link</b> dabaiye. Free designs bilkul free hain.', te: '<b>{o}</b> మేకర్ తెరుస్తున్నాను{n}.\nడిజైన్ ఎంచుకోండి, ▶ నొక్కి చూడండి, తర్వాత <b>Get my link</b> నొక్కండి. ఫ్రీ డిజైన్లు పూర్తిగా ఉచితం.' },
    withn: { en: ' with <b>{n}</b> filled in', hi: ', <b>{n}</b> नाम के साथ', hl: ', <b>{n}</b> naam ke saath', te: ', <b>{n}</b> పేరుతో' },
    which: { en: 'Which one do you mean?', hi: 'आपका मतलब कौन-सा है?', hl: 'Aapka matlab kaunsa hai?', te: 'మీరు ఏది అంటున్నారు?' },
    nf: { en: 'I could not find that occasion. Choose one below, or tell me in other words.', hi: 'यह मौका नहीं मिला। नीचे से चुनें या दूसरे शब्दों में बताएँ।', hl: 'Yeh occasion nahi mila. Neeche se chuniye ya doosre words mein bataiye.', te: 'ఆ సందర్భం దొరకలేదు. కింద ఎంచుకోండి లేదా వేరే మాటల్లో చెప్పండి.' },
    custom: { en: 'Two ways:\n\n<b>1. Free, made by you in a minute</b> 🆓\nPick the occasion here, type the names, get your link at once.\n\n<b>2. Custom design by our team</b> 🎨 (paid)\nYour own idea, photos, scenes and words, from <b>₹499</b>, paid in advance.',
      hi: 'दो तरीके:\n\n<b>1. मुफ़्त, आप खुद एक मिनट में</b> 🆓\nयहाँ मौका चुनें, नाम लिखें, तुरंत लिंक पाएँ।\n\n<b>2. हमारी टीम का कस्टम डिज़ाइन</b> 🎨 (पेड)\nआपका अपना आइडिया, फ़ोटो और शब्द, <b>₹499</b> से, पहले भुगतान।',
      hl: 'Do tareeke:\n\n<b>1. Free, aap khud 1 minute mein</b> 🆓\nYahan occasion chuniye, naam likhiye, turant link paiye.\n\n<b>2. Hamari team ka custom design</b> 🎨 (paid)\nAapka apna idea, photos aur words, <b>₹499</b> se, advance payment.',
      te: 'రెండు మార్గాలు:\n\n<b>1. ఉచితం, మీరే ఒక నిమిషంలో</b> 🆓\nఇక్కడ సందర్భం ఎంచుకుని, పేర్లు టైప్ చేస్తే వెంటనే లింక్.\n\n<b>2. మా టీమ్ చేసే కస్టమ్ డిజైన్</b> 🎨 (చెల్లింపు)\nమీ సొంత ఐడియా, ఫోటోలు, మాటలు, <b>₹499</b> నుండి, ముందుగా చెల్లించాలి.' },
    biz: { en: '💼 <b>Websites, apps, animation websites, CRM, ERP and other digital services are paid professional services</b> by the H View team, with a quote after a short call.\nSee them on <a href="/digital-solutions/">Digital Solutions</a>, or leave your number for a free consultation.\n\nWishes and greetings on this page stay free and are made by you here.',
      hi: '💼 <b>वेबसाइट, ऐप, एनिमेशन वेबसाइट, CRM, ERP जैसी डिजिटल सेवाएँ H View टीम की पेड प्रोफ़ेशनल सेवाएँ हैं</b>, छोटी बातचीत के बाद कोटेशन मिलता है।\n<a href="/digital-solutions/">Digital Solutions</a> पर देखें या फ़्री कंसल्टेशन के लिए नंबर छोड़ें।\n\nइस पेज पर विश और ग्रीटिंग मुफ़्त हैं और आप खुद बनाते हैं।',
      hl: '💼 <b>Website, app, animation website, CRM, ERP jaisi digital services H View team ki paid professional services hain</b>, chhoti call ke baad quote milta hai.\n<a href="/digital-solutions/">Digital Solutions</a> par dekhiye ya free consultation ke liye number chhodiye.\n\nIs page par wishes aur greetings free hain aur aap khud banate hain.',
      te: '💼 <b>వెబ్‌సైట్, యాప్, యానిమేషన్ వెబ్‌సైట్, CRM, ERP వంటి డిజిటల్ సేవలు H View టీమ్ అందించే చెల్లింపు ప్రొఫెషనల్ సేవలు</b>, చిన్న కాల్ తర్వాత కొటేషన్ ఇస్తాము.\n<a href="/digital-solutions/">Digital Solutions</a> చూడండి లేదా ఉచిత కన్సల్టేషన్ కోసం నంబర్ ఇవ్వండి.\n\nఈ పేజీలో విషెస్, గ్రీటింగ్స్ ఉచితం, మీరే చేసుకుంటారు.' },
    problem: { en: 'Sorry about that! Leave your number and our team will check your link, or make a fresh one here for free.', hi: 'माफ़ कीजिए! नंबर छोड़ें, हमारी टीम आपका लिंक देखेगी, या यहाँ मुफ़्त में नया बनाइए।', hl: 'Sorry! Number chhodiye, team aapka link check karegi, ya yahan free mein naya banaiye.', te: 'క్షమించండి! నంబర్ ఇవ్వండి, మా టీమ్ మీ లింక్ చూస్తుంది, లేదా ఇక్కడ ఉచితంగా కొత్తది చేయండి.' },
    person: { en: 'I can make your wish with you right now, free. If you need our team (Mon–Sat, 10 am–7 pm), leave your number.', hi: 'मैं अभी आपके साथ मुफ़्त में विश बना सकता हूँ। टीम से बात करनी हो (सोम–शनि, 10–7) तो नंबर छोड़ें।', hl: 'Main abhi aapke saath free mein wish bana sakta hoon. Team se baat karni ho (Mon–Sat, 10–7) toh number chhodiye.', te: 'ఇప్పుడే మీతో ఉచితంగా విష్ చేయగలను. టీమ్ కావాలంటే (సోమ–శని, 10–7) నంబర్ ఇవ్వండి.' },
    lname: { en: 'Sure! Our team will contact you on WhatsApp (Mon–Sat, 10 am–7 pm).\nWhat is your name?', hi: 'ज़रूर! हमारी टीम WhatsApp पर संपर्क करेगी (सोम–शनि, 10–7)।\nआपका नाम?', hl: 'Zaroor! Hamari team WhatsApp par contact karegi (Mon–Sat, 10–7).\nAapka naam?', te: 'తప్పకుండా! మా టీమ్ WhatsAppలో సంప్రదిస్తుంది (సోమ–శని, 10–7).\nమీ పేరు?' },
    lphone: { en: 'Thanks, {n}! Your 10-digit mobile number?', hi: 'धन्यवाद, {n}! आपका 10 अंकों का मोबाइल नंबर?', hl: 'Thanks, {n}! Aapka 10-digit mobile number?', te: 'ధన్యవాదాలు, {n}! మీ 10 అంకెల మొబైల్ నంబర్?' },
    lbad: { en: 'Please type a valid 10-digit Indian mobile number.', hi: 'कृपया सही 10 अंकों का मोबाइल नंबर लिखें।', hl: 'Please sahi 10-digit mobile number likhiye.', te: 'దయచేసి సరైన 10 అంకెల మొబైల్ నంబర్ టైప్ చేయండి.' },
    ldone: { en: 'Thank you, {n}! ✅ Our team has your request and will message you on WhatsApp soon.\nMeanwhile, you can make a free wish right here.', hi: 'धन्यवाद, {n}! ✅ आपकी रिक्वेस्ट मिल गई, टीम जल्द WhatsApp पर मैसेज करेगी।\nतब तक यहाँ मुफ़्त विश बनाइए।', hl: 'Thank you, {n}! ✅ Aapki request mil gayi, team jaldi WhatsApp par message karegi.\nTab tak yahan free wish banaiye.', te: 'ధన్యవాదాలు, {n}! ✅ మీ రిక్వెస్ట్ అందింది, మా టీమ్ త్వరలో WhatsAppలో మెసేజ్ చేస్తుంది.\nఅప్పటివరకు ఇక్కడ ఉచితంగా విష్ చేయండి.' },
    lerr: { en: 'Sorry, that did not save ({e}). Please refresh the page and try again.', hi: 'माफ़ कीजिए, सेव नहीं हुआ ({e})। पेज रिफ़्रेश करके फिर कोशिश करें।', hl: 'Sorry, save nahi hua ({e}). Page refresh karke dobara try kariye.', te: 'క్షమించండి, సేవ్ కాలేదు ({e}). పేజీ రిఫ్రెష్ చేసి మళ్లీ ప్రయత్నించండి.' }
  };
  var B = { /* button labels */
    other: { en: '➕ Something else', hi: '➕ कुछ और', hl: '➕ Kuch aur', te: '➕ ఇంకేదైనా' }, custom: { en: '🎨 Custom design (paid)', hi: '🎨 कस्टम डिज़ाइन (पेड)', hl: '🎨 Custom design (paid)', te: '🎨 కస్టమ్ డిజైన్ (చెల్లింపు)' },
    biz: { en: '💼 Website / CRM / business (paid)', hi: '💼 वेबसाइट / CRM / बिज़नेस (पेड)', hl: '💼 Website / CRM / business (paid)', te: '💼 వెబ్‌సైట్ / CRM / బిజినెస్ (చెల్లింపు)' },
    skipTo: { en: 'Skip, I will type it later', hi: 'छोड़ें, बाद में लिखूँगा', hl: 'Skip, baad mein likhunga', te: 'తర్వాత టైప్ చేస్తాను' }, skip: { en: 'Skip', hi: 'छोड़ें', hl: 'Skip', te: 'వదిలేయండి' },
    openM: { en: 'Open the maker →', hi: 'मेकर खोलें →', hl: 'Maker kholiye →', te: 'మేకర్ తెరవండి →' }, another: { en: 'Choose another occasion', hi: 'दूसरा मौका चुनें', hl: 'Doosra occasion', te: 'వేరే సందర్భం' },
    free: { en: 'Make it free now', hi: 'अभी मुफ़्त बनाएँ', hl: 'Abhi free banaiye', te: 'ఇప్పుడే ఉచితంగా చేయండి' }, reqCustom: { en: 'Request custom design (₹499+)', hi: 'कस्टम डिज़ाइन माँगें (₹499+)', hl: 'Custom design request (₹499+)', te: 'కస్టమ్ డిజైన్ కావాలి (₹499+)' },
    quote: { en: 'Get a free consultation', hi: 'फ़्री कंसल्टेशन लें', hl: 'Free consultation lijiye', te: 'ఉచిత కన్సల్టేషన్' }, newFree: { en: 'Make a new one free', hi: 'नया मुफ़्त बनाएँ', hl: 'Naya free banaiye', te: 'కొత్తది ఉచితంగా' },
    check: { en: 'Team should check it', hi: 'टीम जाँच करे', hl: 'Team check kare', te: 'టీమ్ చూడాలి' }, wishNow: { en: 'Make my wish now', hi: 'अभी विश बनाएँ', hl: 'Abhi wish banaiye', te: 'ఇప్పుడే విష్ చేయండి' },
    leave: { en: 'Leave my number', hi: 'नंबर छोड़ें', hl: 'Number chhodiye', te: 'నంబర్ ఇవ్వండి' }, team: { en: 'Talk to our team', hi: 'टीम से बात', hl: 'Team se baat', te: 'టీమ్‌తో మాట్లాడండి' }
  };
  var PH = { occ: { en: 'Type the occasion, e.g. birthday', hi: 'मौका लिखें, जैसे जन्मदिन', hl: 'Occasion likhiye, jaise birthday', te: 'సందర్భం టైప్ చేయండి, ఉదా. పుట్టినరోజు' },
    to: { en: 'Their name, e.g. Ananya', hi: 'उनका नाम, जैसे अनन्या', hl: 'Unka naam, jaise Ananya', te: 'వారి పేరు, ఉదా. అనన్య' }, from: { en: 'Your name (optional)', hi: 'आपका नाम (वैकल्पिक)', hl: 'Aapka naam (optional)', te: 'మీ పేరు (ఐచ్ఛికం)' },
    name: { en: 'Your name', hi: 'आपका नाम', hl: 'Aapka naam', te: 'మీ పేరు' }, phone: { en: '10-digit mobile number', hi: '10 अंकों का मोबाइल नंबर', hl: '10-digit mobile number', te: '10 అంకెల మొబైల్ నంబర్' } };
  function t(k, v) { var s = (T[k] || B[k] || PH[k])[LG] || (T[k] || B[k] || PH[k]).en; for (var x in (v || {})) s = s.split('{' + x + '}').join(v[x]); return s; }
  function b(k) { return B[k][LG] || B[k].en; }
  function detect(txt) {
    if (/[ఀ-౿]/.test(txt)) return 'te'; if (/[ऀ-ॿ]/.test(txt)) return 'hi';
    if (/\b(kya|hai|hain|mujhe|chahiye|karna|banana|banao|kaise|aap|mera|meri|kitna|nahi|bhai|didi|ka|ki|ke liye)\b/i.test(txt)) return 'hl';
    if (/\b(enti|ela|kavali|cheyandi|cheppandi|undi|naaku|meeru)\b/i.test(txt)) return 'en';
    return /[a-z]/i.test(txt) && txt.split(/\s+/).length >= 3 ? 'en' : LG;
  }
  var BIZ = /(website|web ?site|webside|app (bana|develop)|application|crm|erp|software|billing|gst|seo|google ranking|online store|e-?commerce|business|company|logo|branding|digital marketing|वेबसाइट|सॉफ्टवेयर|వెబ్‌సైట్|సాఫ్ట్‌వేర్)/i;

  function say(html, me) { var m = d.createElement('div'); m.className = 'ixh-m' + (me ? ' me' : ''); if (me) m.textContent = html; else m.innerHTML = html; log.appendChild(m); log.scrollTop = log.scrollHeight; }
  function bot(html, then) { var tp = d.createElement('div'); tp.className = 'ixh-m ixh-typing'; tp.innerHTML = '<i></i><i></i><i></i>'; log.appendChild(tp); log.scrollTop = log.scrollHeight;
    setTimeout(function () { tp.remove(); say(html); if (then) then(); }, 450); }
  function ask(list) { chips.innerHTML = ''; list.forEach(function (x) { var bt = d.createElement('button'); bt.type = 'button'; bt.textContent = x[0]; if (x[2]) bt.className = 'pri'; bt.addEventListener('click', function () { say(x[0], true); chips.innerHTML = ''; x[1](); }); chips.appendChild(bt); }); }
  function ph(k) { inp.placeholder = t(k); }
  function oname(o) { return o[1].replace(/^\S+\s/, ''); }

  function langPick() {
    say('Hi! 👋 I am the <b>H View wish helper</b>. I make free animated wishes with you.\n\nChoose your language · अपनी भाषा चुनें · మీ భాష ఎంచుకోండి\n(or just type the occasion)');
    ask([['English', function () { LG = 'en'; home(); }], ['हिन्दी', function () { LG = 'hi'; home(); }], ['Hinglish', function () { LG = 'hl'; home(); }], ['తెలుగు', function () { LG = 'te'; home(); }]]);
  }
  function home() {
    S = { step: 'occ', occ: null, to: '', from: '' }; ph('occ');
    bot(t('hi1'), function () {
      ask(TOP.filter(function (k) { return bySlug[k] && OCC.indexOf(bySlug[k]) !== -1; }).map(function (k) { return [bySlug[k][1], function () { pick(bySlug[k]); }]; })
        .concat([[b('other'), other], [b('custom'), custom], [b('biz'), biz]]));
    });
  }
  function other() { S.step = 'occ'; ph('occ'); bot(t('other')); inp.focus(); }
  function pick(o) { S.occ = o; S.step = 'to'; ph('to'); bot(t('lovely', { o: esc(oname(o)) }), function () { ask([[b('skipTo'), function () { S.to = ''; askFrom(); }]]); inp.focus(); }); }
  function askFrom() { S.step = 'from'; ph('from'); bot(t('from'), function () { ask([[b('skip'), function () { S.from = ''; go(); }]]); inp.focus(); }); }
  function go() {
    var o = S.occ, u = '/interactive/' + o[0] + '/?src=hub-helper' + (S.to ? '&to=' + encodeURIComponent(S.to) : '') + (S.from ? '&from=' + encodeURIComponent(S.from) : '') + '#create';
    bot(t('open', { o: esc(oname(o)), n: S.to ? t('withn', { n: esc(S.to) }) : '' }), function () {
      ask([[b('openM'), function () { location.href = u; }, true], [b('another'), home]]);
      setTimeout(function () { location.href = u; }, 1800);
    });
  }
  /* no WhatsApp on these pages: people who need a person leave their name and number (saved as a lead for the team) */
  function lead(reason) {
    var L = { name: '' }; S.step = 'lead';
    bot(t('lname'), function () { ph('name'); inp.focus(); });
    S.lead = function (x) {
      if (!L.name) { L.name = x.slice(0, 60); ph('phone'); bot(t('lphone', { n: esc(L.name) })); return; }
      var p = x.replace(/\D/g, '').replace(/^91(?=\d{10}$)/, '').replace(/^0(?=\d{10}$)/, '');
      if (!/^[6-9]\d{9}$/.test(p)) { bot(t('lbad')); return; }
      S.step = 'done'; ph('occ');
      fetch((C.api || '/interactive/api/') + 'walead/', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ name: L.name, phone: p, cc: '91', message: '[Wish helper] ' + reason, product: S.occ ? S.occ[0] : '', u: location.href, rf: d.referrer, website: '', csrf: C.csrf }) })
        .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok || j.error) throw new Error(j.error || 'Could not save'); }); })
        .then(function () { bot(t('ldone', { n: esc(L.name) }), function () { ask([[b('wishNow'), home, true]]); }); })
        .catch(function (e) { bot(t('lerr', { e: esc(e.message) })); });
    };
  }
  function custom() { bot(t('custom'), function () { ask([[b('free'), home, true], [b('reqCustom'), function () { lead('Custom design ₹499+ request (paid). Occasion: ' + (S.occ ? oname(S.occ) : 'not chosen') + (S.to ? '. Name: ' + S.to : '')); }]]); }); }
  function biz() { bot(t('biz'), function () { ask([[b('quote'), function () { lead('PAID SERVICE enquiry from the wish page: website / CRM / digital service'); }], [b('wishNow'), home, true]]); }); }
  function problem() { bot(t('problem'), function () { ask([[b('newFree'), home, true], [b('check'), function () { lead('Problem with a greeting link'); }]]); }); }
  function person() { bot(t('person'), function () { ask([[b('wishNow'), home, true], [b('leave'), function () { lead('Wants to talk to the team'); }]]); }); }
  form.addEventListener('submit', function (e) {
    e.preventDefault(); var x = inp.value.trim(); if (!x) return; inp.value = ''; say(x, true); chips.innerHTML = '';
    if (S.step === 'lead' && S.lead) { S.lead(x); return; }
    if (S.step === 'to') { S.to = x.replace(/\s+/g, ' ').slice(0, 40); askFrom(); return; }
    if (S.step === 'from') { S.from = x.replace(/\s+/g, ' ').slice(0, 40); go(); return; }
    LG = detect(x);
    if (BIZ.test(x) && !matchOcc(x).length) { biz(); return; }
    if (MAKE_FOR_ME.test(x)) { custom(); return; }
    if (PROBLEM.test(x)) { problem(); return; }
    var m = matchOcc(x);
    if (m.length === 1 || (m.length && /^\S+$/.test(x))) { pick(m[0]); return; }
    if (m.length) { bot(t('which'), function () { ask(m.map(function (o) { return [o[1], function () { pick(o); }]; }).concat([[b('other'), other]])); }); return; }
    if (PERSON.test(x)) { person(); return; }
    bot(t('nf'), function () { ask(OCC.slice(0, 16).map(function (o) { return [o[1], function () { pick(o); }]; }).concat([[b('custom'), custom], [b('biz'), biz], [b('team'), person]])); });
  });
  function open() { lastFocus = d.activeElement; pane.hidden = false; d.documentElement.classList.add('ixh-on'); if (nudge) nudge.remove(); if (!started) { started = true; langPick(); } setTimeout(function () { inp.focus(); }, 60); }
  function close() { pane.hidden = true; d.documentElement.classList.remove('ixh-on'); if (lastFocus && lastFocus.focus) lastFocus.focus(); }
  fab.addEventListener('click', open); pane.querySelector('.ixh-x').addEventListener('click', close);
  d.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !pane.hidden) close(); });
  /* any leftover WhatsApp button on this page opens the helper instead */
  d.addEventListener('click', function (e) { var a = e.target.closest && e.target.closest('[data-ix-wa-float], .hvw-fab'); if (!a || !pane.hidden) return; e.preventDefault(); e.stopPropagation(); open(); }, true);
  /* a gentle one-time hint */
  var nudge = null;
  try { if (!sessionStorage.getItem('ixh_n')) setTimeout(function () { if (!pane.hidden) return; sessionStorage.setItem('ixh_n', '1');
    nudge = d.createElement('div'); nudge.className = 'ixh-nudge'; nudge.setAttribute('role', 'status');
    nudge.innerHTML = '<b>Want a wish made? ✨</b>I will make it with you here, free, in a minute.<button type="button" aria-label="Dismiss">×</button>';
    nudge.addEventListener('click', function (e) { if (e.target.tagName === 'BUTTON') { nudge.remove(); return; } open(); }); d.body.appendChild(nudge); }, 7000); } catch (e) {}
  if (/[?&]help=1\b/.test(location.search)) open();
})();
