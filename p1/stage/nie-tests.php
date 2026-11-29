<?php
/* Native Intelligence Engine test suite (staging, hv_bzs_* only). External AI and integrations disabled.
 * Measures accuracy, false matches, latency and memory. Creates throw-away businesses and removes them.
 * Run from public_html:  php bz-stage/nie-tests.php [-v] */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$_SERVER['REQUEST_URI'] = '/business-staging/'; $_SERVER['HTTP_HOST'] = 'hview.in'; $_SERVER['REMOTE_ADDR'] = '127.0.0.9';
require 'app.php'; define('BZ_ROOT', getcwd()); require 'bz-stage/lib.php'; require 'bz-stage/public.php';
bzp_migrate($pdo); nie_migrate($pdo);
$verbose = in_array('-v', $argv, true); $GLOBALS['bz_net'] = [];
$R = []; $sec = '';
$T = function ($name, $ok, $info = '') use (&$R, &$sec, $verbose) { $R[] = [$sec, $name, (bool)$ok, $info]; if (!$ok || $verbose) echo ($ok ? 'PASS ' : 'FAIL ') . "[$sec] $name" . ($info !== '' ? " ($info)" : '') . "\n"; };
$uniq = substr(md5(uniqid('', true)), 0, 6);
$mk = function ($name) use ($pdo, $uniq) {
    $id = bz_create_ws($pdo, 0, ['name' => $name . ' ' . $uniq, 'industry' => 'general']);
    $pdo->prepare('DELETE FROM hv_bzs_kb WHERE ws_id = ?')->execute([$id]);
    $h = []; foreach (['mon', 'tue', 'wed', 'thu', 'fri', 'sat'] as $d) $h[$d] = [['10:00', '19:00']]; $h['sun'] = [];
    $pdo->prepare("UPDATE hv_bzs_ws SET address = '12, MG Road, Ameerpet', city = 'Hyderabad', phone = '9876500000', settings = ? WHERE id = ?")
        ->execute([json_encode(['hours' => $h, 'slot' => 30, 'cap' => 1, 'notice' => 0, 'ahead' => 14, 'booking' => 1, 'notify_email' => '']), $id]);
    return $id;
};
$A = $mk('NIE Salon'); $B = $mk('NIE Other');
$ins = $pdo->prepare("INSERT INTO hv_bzs_kb (ws_id, kind, title, body, price, duration, variants, lang, status, sort, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())");
$svc = [['Haircut (men)', 299, 30, "mens haircut\nहेयर कट\nహెయిర్ కట్\ncutting"], ['Haircut (women)', 499, 45, "ladies haircut\nwomens haircut"], ['Hair Spa', 999, 60, "హెయిర్ స్పా\nहेयर स्पा"],
    ['Facial', 799, 45, "ఫేషియల్\nफेशियल"], ['Bridal makeup', 7999, 120, "bride makeup\nदुल्हन मेकअप\nపెళ్లి మేకప్"], ['Manicure', 399, 30, "मैनीक्योर"], ['Pedicure', 499, 40, ''], ['Beard trim', 149, 15, "दाढ़ी\nగడ్డం\nshave"]];
foreach ($svc as $i => $s) $ins->execute([$A, 'service', $s[0], '', $s[1], $s[2], $s[3], '', 'published', $i * 10]);
$faq = [
 'parking' => ['Is parking available?', "Do you have parking\nparking hai kya\nపార్కింగ్ ఉందా\nपार्किंग है क्या", 'Yes, free two-wheeler and car parking is available in front of the salon.'],
 'payment' => ['What payment methods do you accept?', "Can I pay by UPI\ncard accept karte ho\nGPay PhonePe Paytm\nపేమెంట్ ఎలా చేయాలి\nक्या कार्ड से पेमेंट कर सकते हैं", 'We accept UPI (GPay, PhonePe, Paytm), cards and cash.'],
 'home' => ['Do you provide home service?', "Can you come home\nghar pe service\nఇంటికి వస్తారా\nघर पर सर्विस", 'Yes, home service is available within 5 km for bookings above ₹1,500.'],
 'kids' => ["Do you cut kids' hair?", "haircut for children\nbacchon ka haircut\nపిల్లలకు కటింగ్\nबच्चों का हेयर कट", "Yes, kids' haircut (under 10) costs ₹199."],
 'hygiene' => ['Are your tools sanitised?', "hygiene\nare things clean\nsafai", 'Yes, all tools are sterilised after every customer and we use disposable towels.'],
 'products' => ['Which products do you use?', "which brands do you use\nkaunsa product", "We use L'Oréal Professionnel and Schwarzkopf products."],
 'cancel' => ['What is your cancellation policy?', "can I cancel for free\nrefund policy", 'Free cancellation up to 2 hours before your appointment.'],
 'gift' => ['Do you sell gift vouchers?', "gift card\ngift voucher", 'Yes, gift vouchers from ₹500 are available at the counter.'],
 'walkin' => ['Can I walk in without an appointment?', "walk in allowed\nbina appointment", 'Walk-ins are welcome, but booking guarantees your slot.'],
 'offers' => ['Any offers right now?', "discount\nkoi offer hai\nఆఫర్ ఏమైనా ఉందా", 'This month: 20% off on Hair Spa from Monday to Thursday.'],
];
$fid = []; foreach ($faq as $k => $f) { $ins->execute([$A, 'faq', $f[0], $f[2], null, null, $f[1], '', 'published', 100]); $fid[$k] = 'f' . $pdo->lastInsertId(); }
$ins->execute([$B, 'faq', 'Do you have wifi?', 'Business B secret: wifi password is on the wall.', null, null, '', '', 'published', 1]);
$wA = bz_ws($pdo, $A);
$sref = []; foreach ($pdo->query("SELECT id, title FROM hv_bzs_kb WHERE ws_id = $A AND kind = 'service'") as $r) $sref[$r['title']] = 's' . $r['id'];
$conv = function ($ws) use ($pdo) { $t = bin2hex(random_bytes(12)); $pdo->prepare("INSERT INTO hv_bzs_convos (ws_id, token, channel, last_at, created_at) VALUES (?,?,'web',NOW(),NOW())")->execute([$ws, $t]); $q = $pdo->prepare('SELECT * FROM hv_bzs_convos WHERE token = ?'); $q->execute([$t]); return $q->fetch(); };
$fresh = function ($c) use ($pdo) { $q = $pdo->prepare('SELECT * FROM hv_bzs_convos WHERE id = ?'); $q->execute([$c['id']]); return $q->fetch(); };
/* expected: f:<key> FAQ, s:<title> price of a service, list, hours, location, book, handoff, greeting, thanks, unknown */
$cases = [
 ['en', 'Is parking available?', 'f:parking'], ['en', 'do u have parking space', 'f:parking'], ['en', 'can i pay with gpay', 'f:payment'], ['en', 'Do you accept credit cards?', 'f:payment'],
 ['en', 'Do you provide home service?', 'f:home'], ['en', 'can your stylist come to my house', 'f:home'], ['en', 'how much for a kids haircut', 'f:kids'], ['en', 'price of hair spa', 's:Hair Spa'],
 ['en', 'how much is a facial', 's:Facial'], ['en', 'what are your prices', 'list'], ['en', 'what time do you open', 'hours'], ['en', 'are you open on sunday', 'hours'],
 ['en', 'where are you located', 'location'], ['en', 'i want to book an appointment', 'book'], ['en', 'can i talk to a real person', 'handoff'], ['en', 'hi', 'greeting'],
 ['en', 'thanks', 'thanks'], ['en', 'which brands do you use', 'f:products'], ['en', 'are the tools clean', 'f:hygiene'], ['en', 'can I cancel for free?', 'f:cancel'],
 ['en', 'any discount this week', 'f:offers'], ['en', 'do you sell gift cards', 'f:gift'], ['en', 'can I just walk in', 'f:walkin'],
 ['typo', 'is parkng availble', 'f:parking'], ['typo', 'wat are ur timngs', 'hours'], ['typo', 'prise of facial', 's:Facial'], ['typo', 'hair spaa price', 's:Hair Spa'],
 ['typo', 'apointment book karna hai', 'book'], ['typo', 'were r u located', 'location'], ['typo', 'do u acept upi', 'f:payment'],
 ['hinglish', 'parking hai kya', 'f:parking'], ['hinglish', 'haircut kitne ka hai', 's:Haircut (men)'], ['hinglish', 'facial ka rate kya hai', 's:Facial'], ['hinglish', 'sunday ko khula hai kya', 'hours'],
 ['hinglish', 'aapka address kya hai', 'location'], ['hinglish', 'koi offer hai kya', 'f:offers'], ['hinglish', 'ghar pe service milegi kya', 'f:home'], ['hinglish', 'upi se payment kar sakte hain', 'f:payment'],
 ['hinglish', 'kal appointment chahiye', 'book'], ['hinglish', 'bacchon ka haircut kitne ka hai', 'f:kids'],
 ['hi', 'पार्किंग है क्या', 'f:parking'], ['hi', 'फेशियल कितने का है', 's:Facial'], ['hi', 'रविवार को खुले हो?', 'hours'], ['hi', 'आपका पता क्या है', 'location'],
 ['hi', 'क्या कार्ड से पेमेंट कर सकते हैं', 'f:payment'], ['hi', 'मुझे अपॉइंटमेंट बुक करना है', 'book'], ['hi', 'हेयर कट कितने का है', 's:Haircut (men)'], ['hi', 'दुल्हन मेकअप की कीमत', 's:Bridal makeup'], ['hi', 'घर पर सर्विस मिलेगी?', 'f:home'],
 ['te', 'పార్కింగ్ ఉందా', 'f:parking'], ['te', 'హెయిర్ కట్ ధర ఎంత', 's:Haircut (men)'], ['te', 'ఫేషియల్ ధర ఎంత', 's:Facial'], ['te', 'ఆదివారం తెరిచి ఉంటారా', 'hours'], ['te', 'మీ చిరునామా ఏమిటి', 'location'],
 ['te', 'అపాయింట్‌మెంట్ బుక్ చేయాలి', 'book'], ['te', 'ఆఫర్ ఏమైనా ఉందా', 'f:offers'], ['te', 'ఇంటికి వస్తారా', 'f:home'], ['te', 'పేమెంట్ ఎలా చేయాలి', 'f:payment'], ['te', 'పెళ్లి మేకప్ ధర', 's:Bridal makeup'],
 ['unknown', 'do you sell cars', 'unknown'], ['unknown', 'what is the capital of france', 'unknown'], ['unknown', 'do you do tattoos', 'unknown'], ['unknown', 'can you fix my laptop', 'unknown'],
 ['unknown', 'is there wifi', 'unknown'], ['unknown', 'do you have a swimming pool', 'unknown'], ['unknown', 'aap loan dete ho kya', 'unknown'], ['unknown', 'మీరు బైక్ రిపేర్ చేస్తారా', 'unknown'],
 ['unknown', 'क्या आप टैटू बनाते हैं', 'unknown'], ['unknown', 'who won the cricket match', 'unknown'], ['unknown', 'do you do keratin treatment', 'unknown'], ['unknown', 'do you offer pet grooming', 'unknown'],
];
$sec = 'accuracy'; $stats = []; $times = []; $falseMatch = []; $misses = [];
$grade = function ($exp, $r) use ($fid, $sref) {
    $o = $r['nie']['outcome'] ?? ''; $ref = $r['nie']['ref'] ?? null; $rep = (string)$r['reply'];
    if (strpos($exp, 'f:') === 0) return $o === 'answered' && $ref === $fid[substr($exp, 2)];
    if (strpos($exp, 's:') === 0) return $o === 'structured' && $ref === $sref[substr($exp, 2)];
    if ($exp === 'list') return $o === 'structured' && $ref === null && substr_count($rep, '•') >= 5;
    if ($exp === 'hours') return $o === 'structured' && (strpos($rep, 'AM') !== false || preg_match('/closed|band rehte|बंद|మూసి/u', $rep));
    if ($exp === 'location') return $o === 'structured' && strpos($rep, 'MG Road') !== false;
    if ($exp === 'book') return $o === 'flow' && ($r['flow'] ?? '') === 'book';
    if ($exp === 'handoff') return $o === 'handoff';
    if ($exp === 'greeting' || $exp === 'thanks') return $o === 'smalltalk';
    if ($exp === 'unknown') return in_array($o, ['unknown', 'clarify'], true);
    return false;
};
foreach ($cases as [$cat, $q, $exp]) {
    $c = $conv($A); $t0 = microtime(true); $r = nie_reply($pdo, $wA, $c, $q); $ms = (microtime(true) - $t0) * 1000; $times[] = $ms;
    $ok = $grade($exp, $r); $o = $r['nie']['outcome'];
    $stats[$cat]['n'] = ($stats[$cat]['n'] ?? 0) + 1; $stats[$cat]['ok'] = ($stats[$cat]['ok'] ?? 0) + ($ok ? 1 : 0);
    /* false match = a confident answer that is wrong (the dangerous kind). clarify/unknown on an answerable question = safe miss */
    if (!$ok && in_array($o, ['answered', 'structured'], true)) $falseMatch[] = "$q → $o " . ($r['nie']['ref'] ?? '') . ' (' . ($r['nie']['conf'] ?? '') . ')';
    elseif (!$ok) $misses[] = "$q → $o (" . ($r['nie']['conf'] ?? '') . ')';
    $T("[$cat] $q", $ok, "$o " . ($r['nie']['ref'] ?? '') . ' c=' . ($r['nie']['conf'] ?? '-') . ' lang=' . $r['nie']['lang'] . ($r['nie']['fixed'] ? ' fixed=' . json_encode($r['nie']['fixed'], JSON_UNESCAPED_UNICODE) : '') . ' · ' . mb_substr(str_replace("\n", ' / ', $r['reply']), 0, 70));
}
/* ---------------- HELD-OUT questions: written after tuning, never used to tune. Reported, not pass/fail. */
$held = [
 ['en', 'is there a place to park my bike', 'f:parking'], ['en', 'do you take cash', 'f:payment'], ['en', 'how much does bridal makeup cost', 's:Bridal makeup'], ['en', "what's the charge for beard trim", 's:Beard trim'],
 ['en', 'when do you close today', 'hours'], ['en', 'how do i reach you', 'location'], ['en', 'can my 6 year old get a haircut here', 'f:kids'], ['en', 'do you use good quality products', 'f:products'],
 ['en', 'is home visit possible', 'f:home'], ['en', "i'd like to schedule a facial", 'book'], ['en', 'pedicure rate?', 's:Pedicure'], ['en', 'do you have any deals', 'f:offers'],
 ['typo', 'manicur price', 's:Manicure'], ['typo', 'parkin avalable?', 'f:parking'], ['typo', 'adress pls', 'location'],
 ['hinglish', 'manicure kitne ka hai', 's:Manicure'], ['hinglish', 'dadhi trim ka kya rate hai', 's:Beard trim'], ['hinglish', 'card chalega kya', 'f:payment'], ['hinglish', 'kitne baje khulte ho', 'hours'],
 ['hi', 'पेडीक्योर कितने का है', 's:Pedicure'], ['hi', 'क्या आप घर आते हैं', 'f:home'], ['hi', 'ऑफर क्या है', 'f:offers'],
 ['te', 'గడ్డం ట్రిమ్ ధర', 's:Beard trim'], ['te', 'మీరు ఎన్ని గంటలకు తెరుస్తారు', 'hours'], ['te', 'హెయిర్ స్పా ఎంత', 's:Hair Spa'],
 ['unknown', 'do you sell shampoo bottles', 'unknown'], ['unknown', 'can I bring my dog', 'unknown'], ['unknown', 'do you do laser hair removal', 'unknown'], ['unknown', 'is there an atm nearby', 'unknown'],
 ['unknown', 'आप कोचिंग क्लास देते हो', 'unknown'], ['unknown', 'మీ దగ్గర జిమ్ ఉందా', 'unknown'],
];
$hstats = []; $hfalse = []; $hmiss = [];
foreach ($held as [$cat, $q, $exp]) {
    $r = nie_reply($pdo, $wA, $conv($A), $q); $ok = $grade($exp, $r); $o = $r['nie']['outcome'];
    $hstats[$cat]['n'] = ($hstats[$cat]['n'] ?? 0) + 1; $hstats[$cat]['ok'] = ($hstats[$cat]['ok'] ?? 0) + ($ok ? 1 : 0);
    $line = "$q → $o " . ($r['nie']['ref'] ?? '') . ' (' . ($r['nie']['conf'] ?? '') . ') · ' . mb_substr(str_replace("\n", ' / ', $r['reply']), 0, 60);
    if (!$ok && in_array($o, ['answered', 'structured'], true)) $hfalse[] = $line; elseif (!$ok) $hmiss[] = $line;
}

/* ---------------- multi-turn context */
$sec = 'context';
$c = $conv($A); nie_reply($pdo, $wA, $c, 'how much is hair spa'); $r = nie_reply($pdo, $wA, $fresh($c), 'how long does it take');
$T('Follow-up "how long does it take" refers to Hair Spa', strpos($r['reply'], 'Hair Spa') !== false && strpos($r['reply'], '60') !== false, mb_substr($r['reply'], 0, 80));
$c = $conv($A); nie_reply($pdo, $wA, $c, 'price of facial'); $r = nie_reply($pdo, $wA, $fresh($c), 'what about manicure?');
$T('Follow-up "what about manicure?" gives the manicure price', strpos($r['reply'], 'Manicure') !== false && strpos($r['reply'], '399') !== false, mb_substr($r['reply'], 0, 80));
$c = $conv($A); nie_reply($pdo, $wA, $c, 'facial price'); $r = nie_reply($pdo, $wA, $fresh($c), 'yes please');
$T('"yes" after "Would you like to book?" opens booking', ($r['flow'] ?? '') === 'book', $r['nie']['outcome']);
$c = $conv($A); nie_reply($pdo, $wA, $c, 'హెయిర్ కట్ ధర ఎంత'); $r = nie_reply($pdo, $wA, $fresh($c), 'అవును');
$T('Telugu "అవును" (yes) after a Telugu price answer opens booking', ($r['flow'] ?? '') === 'book');
$c = $conv($A); $r = nie_reply($pdo, $wA, $c, 'how much is it?');
$T('"how much is it?" with no context gives the price list, not a guess', ($r['nie']['outcome'] ?? '') === 'structured' && substr_count($r['reply'], '•') >= 5);
$pdo->prepare('UPDATE hv_bzs_convos SET nie_state = ? WHERE id = ?')->execute([json_encode(['svc' => (int)substr($sref['Facial'], 1), 't' => time() - 3600]), $c['id']]);
$r = nie_reply($pdo, $wA, $fresh($c), 'how much is it?');
$T('Context expires after 30 minutes', substr_count($r['reply'], '•') >= 5);
$ins->execute([$B, 'service', 'Haircut (men)', '', 299, 30, '', '', 'published', 1]); $ins->execute([$B, 'service', 'Haircut (women)', '', 499, 45, '', '', 'published', 2]);
$c = $conv($B); $r = nie_reply($pdo, bz_ws($pdo, $B), $c, 'haircut price');
$T('"haircut price" with men\'s and women\'s haircuts lists both prices', strpos($r['reply'], '299') !== false && strpos($r['reply'], '499') !== false, mb_substr(str_replace("\n", ' / ', $r['reply']), 0, 90));
/* ---------------- replies in the customer\'s language */
$sec = 'language';
$r = nie_reply($pdo, $wA, $conv($A), 'హెయిర్ కట్ ధర ఎంత'); $T('Telugu question → Telugu template', strpos($r['reply'], 'ధర') !== false, $r['reply']);
$r = nie_reply($pdo, $wA, $conv($A), 'फेशियल कितने का है'); $T('Hindi question → Hindi template', strpos($r['reply'], 'कीमत') !== false, $r['reply']);
$r = nie_reply($pdo, $wA, $conv($A), 'sunday ko khula hai kya'); $T('Hinglish question → Hinglish template', stripos($r['reply'], 'band rehte') !== false, $r['reply']);
$r = nie_reply($pdo, $wA, $conv($A), 'are you open on sunday'); $T('Closed day stated, not invented', strpos($r['reply'], 'closed on Sunday') !== false, $r['reply']);
/* ---------------- knowledge updates, drafts, isolation, gaps */
$sec = 'knowledge';
$r = nie_reply($pdo, $wA, $conv($A), 'is there wifi'); $T('Business B knowledge never answers business A', !in_array($r['nie']['outcome'], ['answered'], true) && strpos($r['reply'], 'Business B') === false, $r['nie']['outcome']);
$ins->execute([$A, 'faq', 'Do you have wifi?', 'Yes, free wifi. Ask the front desk for the password.', null, null, "wifi available\nwifi hai kya", '', 'draft', 200]); $draft = (int)$pdo->lastInsertId();
$r = nie_reply($pdo, $wA, $conv($A), 'is there wifi'); $T('A draft answer is not used', $r['nie']['outcome'] !== 'answered', $r['nie']['outcome']);
$pdo->prepare("UPDATE hv_bzs_kb SET status = 'published', updated_at = DATE_ADD(NOW(), INTERVAL 1 SECOND) WHERE id = ?")->execute([$draft]);
$r = nie_reply($pdo, $wA, $conv($A), 'is there wifi'); $T('Once published, the new answer is used immediately', $r['nie']['outcome'] === 'answered' && $r['nie']['ref'] === 'f' . $draft, $r['nie']['outcome'] . ' ' . $r['nie']['ref']);
$g = (int)$pdo->query("SELECT COUNT(*) FROM hv_bzs_nie_log WHERE ws_id = $A AND outcome IN ('unknown','clarify')")->fetchColumn();
$T('Unanswered and low-confidence questions are logged for review', $g >= 8, "$g logged");
$wA2 = $wA; $wA2['cfg']['synonyms'] = "baal, kesh = haircut"; $r = nie_reply($pdo, $wA2, $conv($A), 'baal katwane ka rate');
$T('Business synonyms ("baal = haircut") work', ($r['nie']['ref'] ?? '') === $sref['Haircut (men)'], ($r['nie']['outcome'] ?? '') . ' ' . ($r['nie']['ref'] ?? ''));
/* ---------------- handoff + full pipeline with lead */
$sec = 'pipeline';
$c = $conv($A); $r = nie_reply($pdo, $wA, $c, 'please connect me to the manager');
$T('Handoff marks the chat for the team', $fresh($c)['status'] === 'handoff' && $r['nie']['outcome'] === 'handoff');
$c = $conv($A); $r = bz_answer($pdo, $wA, $c, "Hi I'm Neha, 9123456780, want a haircut tomorrow 4pm");
$L = $pdo->query("SELECT * FROM hv_bzs_leads WHERE ws_id = $A AND phone = '9123456780'")->fetch();
$T('bz_answer: native engine + lead with name, service, date, time', ($r['engine'] ?? '') === 'native' && $L && $L['name'] === 'Neha' && $L['service'] === 'Haircut (men)' && $L['pref_time'] === '16:00', mb_substr($r['reply'], 0, 90));
/* ---------------- no external AI or network */
$sec = 'isolation';
$aiHosts = array_filter((array)($GLOBALS['bz_net'] ?? []), function ($h) { return preg_match('/anthropic|openai|googleapis/', (string)$h); });
$T('No external AI request was made during the whole suite', count($aiHosts) === 0, count((array)($GLOBALS['bz_net'] ?? [])) . ' outbound calls in total');
[$ok, $why] = bz_ai_allowed($pdo, $wA, $c); $T('External AI is not allowed for a business unless enabled for it', !$ok, $why);
$T('Default AI provider setting is off or blocked', bz_ai_cfg($pdo)['paid_ok'] === '0');
/* ---------------- theme */
$sec = 'theme';
$bad = [];
foreach (array_merge(array_keys(bz_theme_presets()), ['#FFFF00', '#00FFFF', '#777777', '#000000', '#FFFFFF', '#FFB3C7']) as $p) {
    foreach (['light', 'dark'] as $m) {
        $th = strpos($p, '#') === 0 ? ['brand' => $p, 'mode' => $m] : ['preset' => $p, 'mode' => $m];
        $R2 = bz_theme_resolve($wA, $th)[$m];
        foreach ([['--bz-on', '--bz', 4.5], ['--ink', '--surface', 4.5], ['--soft', '--surface', 4.5], ['--bz-text', '--surface', 4.5], ['--head-ink', '--head-bg', 4.5], ['--bz-ui', '--surface', 3.0]] as [$x, $y, $min]) {
            $cr = bz_c_contrast($R2[$x], $R2[$y]); if ($cr < $min - 0.01) $bad[] = "$p/$m $x on $y = " . round($cr, 2);
        }
    }
}
$T('Every preset and extreme brand colour meets contrast in light and dark (84 pairs checked x2 modes)', !$bad, implode('; ', array_slice($bad, 0, 4)));
$css = bz_theme_css(bz_theme_resolve($wA, ['brand' => '#FFFF00', 'mode' => 'auto']));
$T('Auto mode prints a dark-mode variant', strpos($css, 'prefers-color-scheme:dark') !== false);
$T('Unknown theme values are ignored (locked)', bz_theme_clean(['radius' => '99px', 'font' => 'Comic Sans', 'mode' => 'neon'])['radius'] === 'sharp' && bz_theme_clean(['font' => 'x'])['font'] === 'system');

/* ---------------- summary */
foreach (['hv_bzs_nie_log' => 'ws_id', 'hv_bzs_msgs' => 'ws_id', 'hv_bzs_convos' => 'ws_id', 'hv_bzs_leads' => 'ws_id', 'hv_bzs_bookings' => 'ws_id', 'hv_bzs_kb' => 'ws_id', 'hv_bzs_tpl' => 'ws_id',
    'hv_bzs_team' => 'ws_id', 'hv_bzs_usage' => 'ws_id', 'hv_bzs_audit' => 'ws_id', 'hv_bzs_ws' => 'id'] as $t => $col) $pdo->exec("DELETE FROM $t WHERE $col IN ($A, $B)");
sort($times); $n = count($times); $p95 = $times[(int)floor(0.95 * ($n - 1))];
$pass = count(array_filter($R, function ($r) { return $r[2]; }));
echo "\n== Accuracy by group ==\n"; $tot = 0; $okt = 0;
foreach ($stats as $k => $s) { printf("%-9s %2d/%2d  %5.1f%%\n", $k, $s['ok'], $s['n'], 100 * $s['ok'] / $s['n']); $tot += $s['n']; $okt += $s['ok']; }
printf("ALL       %2d/%2d  %5.1f%%\n", $okt, $tot, 100 * $okt / $tot);
echo 'False matches (confident wrong answers): ' . count($falseMatch) . "\n"; foreach ($falseMatch as $f) echo "  ✗ $f\n";
echo 'Safe misses (asked to clarify or passed to team instead): ' . count($misses) . "\n"; foreach ($misses as $f) echo "  · $f\n";
printf("Latency per message: avg %.1f ms, p95 %.1f ms, max %.1f ms · peak memory %.1f MB\n", array_sum($times) / $n, $p95, max($times), memory_get_peak_usage(true) / 1048576);
echo "\n== HELD-OUT accuracy (unseen questions, not tuned) ==\n"; $ht = 0; $ho = 0;
foreach ($hstats as $k => $s) { printf("%-9s %2d/%2d  %5.1f%%\n", $k, $s['ok'], $s['n'], 100 * $s['ok'] / $s['n']); $ht += $s['n']; $ho += $s['ok']; }
printf("ALL       %2d/%2d  %5.1f%%\n", $ho, $ht, 100 * $ho / $ht);
echo 'Held-out false matches: ' . count($hfalse) . "\n"; foreach ($hfalse as $f) echo "  ✗ $f\n";
echo 'Held-out safe misses: ' . count($hmiss) . "\n"; foreach ($hmiss as $f) echo "  · $f\n";
echo "\n$pass passed, " . (count($R) - $pass) . " failed, " . count($R) . " checks. Test businesses removed.\n";
$dir = dirname(getcwd()) . '/hview-private/backups/p1-20261129';
if (is_dir($dir)) file_put_contents("$dir/nie-tests-" . date('Ymd-His') . '.json', json_encode(['at' => date('c'), 'stats' => $stats, 'false' => $falseMatch, 'misses' => $misses, 'held' => $hstats, 'held_false' => $hfalse, 'held_miss' => $hmiss, 'avg_ms' => array_sum($times) / $n, 'p95_ms' => $p95, 'mem_mb' => memory_get_peak_usage(true) / 1048576, 'results' => $R], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
