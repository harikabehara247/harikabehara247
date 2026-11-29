<?php
/* =====================================================================
 * HView Native Intelligence Engine (NIE) v1 — primary answer engine.
 * Pure PHP + MySQL. No external AI, no vector database, no paid service.
 * Pipeline: normalise → detect language → phrase + synonym canonicalisation →
 * typo correction → intents + entities → conversation context →
 * structured answers (prices, hours, location, services) or knowledge
 * retrieval (BM25 over questions + variations + answers, character trigrams
 * for Hindi/Telugu and typos) → confidence → answer / clarify / unknown →
 * log for the Knowledge Gaps dashboard.
 * ===================================================================== */
require_once __DIR__ . '/lexicon.php';
const NIE_VERSION = '1.0';
const NIE_T_ANSWER = 0.50;   /* answer directly at or above this confidence */
const NIE_T_CLARIFY = 0.30;  /* offer options between this and NIE_T_ANSWER */

function nie_migrate(PDO $pdo){
    static $done = false; if ($done) return; $done = true;
    if ((string)setting_value($pdo, 'bzs_nie_schema', '') === '1') return;
    $have = function ($t) use ($pdo) { return array_column($pdo->query("SHOW COLUMNS FROM $t")->fetchAll(PDO::FETCH_ASSOC), 'Field'); };
    $add = function ($t, array $defs) use ($pdo, $have) { $h = $have($t); foreach ($defs as $c => $d) if (!in_array($c, $h, true)) $pdo->exec("ALTER TABLE $t ADD COLUMN $c $d"); };
    $add('hv_bzs_kb', ['variants' => 'TEXT NULL', 'lang' => "VARCHAR(10) NOT NULL DEFAULT ''", 'category' => 'VARCHAR(60) NULL', 'tags' => 'VARCHAR(255) NULL',
        'status' => "VARCHAR(10) NOT NULL DEFAULT 'published'", 'source' => 'VARCHAR(255) NULL', 'version' => 'INT NOT NULL DEFAULT 1']);
    $add('hv_bzs_convos', ['nie_state' => 'TEXT NULL']);
    $pdo->exec("CREATE TABLE IF NOT EXISTS hv_bzs_nie_log (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, ws_id INT UNSIGNED NOT NULL, convo_id INT UNSIGNED NULL, msg VARCHAR(800) NOT NULL,
        norm VARCHAR(800) NOT NULL, lang VARCHAR(10) NOT NULL, intents VARCHAR(160) NULL, doc_ref VARCHAR(40) NULL, conf DECIMAL(4,3) NULL, outcome VARCHAR(16) NOT NULL, ms INT NOT NULL DEFAULT 0,
        feedback TINYINT NULL, reviewed TINYINT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, INDEX(ws_id, outcome, id), INDEX(ws_id, reviewed)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    site_settings_save($pdo, ['bzs_nie_schema' => '1']);
}

/* ---------------------------------------------------------------- text */
function nie_norm($s){
    $s = (string)$s;
    if (class_exists('Normalizer')) $s = Normalizer::normalize($s, Normalizer::FORM_C) ?: $s;
    $s = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $s);
    $s = mb_strtolower($s, 'UTF-8');
    $s = strtr($s, ['०' => '0', '१' => '1', '२' => '2', '३' => '3', '४' => '4', '५' => '5', '६' => '6', '७' => '7', '८' => '8', '९' => '9',
        '౦' => '0', '౧' => '1', '౨' => '2', '౩' => '3', '౪' => '4', '౫' => '5', '౬' => '6', '౭' => '7', '౮' => '8', '౯' => '9', '₹' => ' rs ']);
    $s = preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', $s);
    return trim(preg_replace('/\s+/u', ' ', $s));
}
/* → 'en' | 'hi' | 'te' | 'hinglish' | 'tenglish' */
function nie_lang($s){
    $dev = preg_match_all('/[\x{0900}-\x{097F}]/u', $s); $tel = preg_match_all('/[\x{0C00}-\x{0C7F}]/u', $s); $lat = preg_match_all('/[a-z]/i', $s);
    $all = max(1, $dev + $tel + $lat);
    if ($tel / $all >= 0.3) return 'te';
    if ($dev / $all >= 0.3) return 'hi';
    $w = preg_split('/\s+/', nie_norm($s)); $h = nie_lex_hinglish_markers(); $t = nie_lex_tenglish_markers(); $hn = 0; $tn = 0;
    foreach ($w as $x) { if (isset($h[$x])) $hn++; if (isset($t[$x])) $tn++; }
    if ($tn >= 1 && $tn >= $hn) return 'tenglish';
    if ($hn >= 1) return 'hinglish';
    return 'en';
}
function nie_reply_lang($lang){ return in_array($lang, ['hi', 'te', 'hinglish'], true) ? $lang : 'en'; }
function nie_stem($t){
    if (!preg_match('/^[a-z]+$/', $t)) return $t;
    $n = strlen($t);
    if ($n > 4 && substr($t, -3) === 'ies') return substr($t, 0, -3) . 'y';
    if ($n > 4 && preg_match('/(ss|x|ch|sh)es$/', $t)) return substr($t, 0, -2);
    if ($n > 3 && substr($t, -1) === 's' && substr($t, -2) !== 'ss') return substr($t, 0, -1);
    if ($n > 5 && substr($t, -3) === 'ing') return substr($t, 0, -3);
    if ($n > 4 && substr($t, -2) === 'ed') return substr($t, 0, -2);
    return $t;
}
/* business synonyms: lines like "kesh, baal, బాలు = hair" */
function nie_ws_synonyms(array $w){
    $out = [];
    foreach (preg_split('/\r?\n/', (string)($w['cfg']['synonyms'] ?? '')) as $ln) {
        if (strpos($ln, '=') === false) continue; [$l, $r] = array_map('trim', explode('=', $ln, 2)); $r = nie_norm($r); if ($r === '') continue;
        foreach (explode(',', $l) as $a) { $a = nie_norm($a); if ($a !== '' && $a !== $r) $out[$a] = $r; }
    }
    return $out;
}
/* phrase canonicalisation on normalised text (longest first) */
function nie_phrases($norm, array $extra = []){
    static $base = null;
    if ($base === null) { $base = []; foreach (nie_lex_phrases() as $k => $v) $base[nie_norm($k)] = $v; }
    $all = $extra + $base; uksort($all, function ($a, $b) { return mb_strlen($b) <=> mb_strlen($a); });
    $s = ' ' . $norm . ' ';
    foreach ($all as $p => $c) if (mb_strpos($p, ' ') !== false && mb_strpos($s, ' ' . $p . ' ') !== false) $s = str_replace(' ' . $p . ' ', ' ' . $c . ' ', $s);
    return trim($s);
}
function nie_syn_map(){
    static $m = null; if ($m !== null) return $m;
    $m = []; foreach (nie_lex_synonyms() as $k => $v) { $n = nie_norm($k); if ($n !== '') $m[$n] = $v; } return $m;
}
/* tokens → canonical tokens. $vocab (optional) enables typo correction against known words */
function nie_tokens($norm, array $wsSyn = [], array $vocab = [], &$fixed = null){
    $syn = nie_syn_map(); $stop = nie_lex_stopwords(); $out = []; $fixed = [];
    foreach (explode(' ', $norm) as $t) {
        if ($t === '') continue;
        if (isset($wsSyn[$t])) { $out[] = $wsSyn[$t]; continue; }
        if (isset($syn[$t])) { $out[] = $syn[$t]; continue; }
        if (isset($stop[$t])) continue;
        $s = nie_stem($t);
        if (isset($syn[$s])) { $out[] = $syn[$s]; continue; }
        if ($vocab && !isset($vocab[$s]) && preg_match('/^[a-z]{4,}$/', $s)) {
            $c = nie_fuzzy($s, $vocab);
            if ($c !== null) { $fixed[$t] = $c; $out[] = $syn[$c] ?? $c; continue; }
        }
        if (mb_strlen($t) < 2 && !preg_match('/\d/', $t)) continue;
        $out[] = $s;
    }
    return $out;
}
/* typo tolerance: closest known word within 1 edit (≤6 letters) or 2 edits (longer) */
function nie_fuzzy($t, array $vocab){
    $n = strlen($t); $max = $n <= 6 ? 1 : 2; $best = null; $bd = $max + 1;
    foreach ($vocab as $v => $_) {
        if (!is_string($v) || abs(strlen($v) - $n) > $max || !preg_match('/^[a-z]+$/', $v)) continue;
        $d = levenshtein($t, $v);
        if ($d < $bd || ($d === $bd && $best !== null && $v[0] === $t[0] && $best[0] !== $t[0])) { $bd = $d; $best = $v; }
        if ($bd === 1 && $best[0] === $t[0]) { /* good enough; keep scanning only for a same-initial tie-break */ }
    }
    return $bd <= $max ? $best : null;
}
function nie_grams($norm){
    $g = [];
    foreach (explode(' ', $norm) as $w) { if ($w === '') continue; $w = '#' . $w . '#'; $L = mb_strlen($w); if ($L < 3) { $g[$w] = 1; continue; } for ($i = 0; $i <= $L - 3; $i++) $g[mb_substr($w, $i, 3)] = 1; }
    return $g;
}
function nie_dice(array $a, array $b){ if (!$a || !$b) return 0.0; return 2 * count(array_intersect_key($a, $b)) / (count($a) + count($b)); }

/* ---------------------------------------------------------------- knowledge index (built per request; small business KBs) */
function nie_index(PDO $pdo, array $w){
    static $cache = [];
    $key = (int)$w['id'] . ':' . md5((string)($w['cfg']['synonyms'] ?? ''));
    $q = $pdo->prepare("SELECT * FROM hv_bzs_kb WHERE ws_id = ? AND active = 1 AND kind IN ('faq','service','doc') AND (status = 'published' OR status = '') ORDER BY sort, id"); $q->execute([(int)$w['id']]);
    $rows = $q->fetchAll(PDO::FETCH_ASSOC);
    $ver = md5(json_encode(array_map(function ($r) { return [$r['id'], $r['updated_at'], $r['version'] ?? 1]; }, $rows)));
    if (isset($cache[$key]) && $cache[$key]['ver'] === $ver) return $cache[$key];
    $wsSyn = nie_ws_synonyms($w); $docs = []; $services = [];
    foreach ($rows as $r) {
        $vars = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string)($r['variants'] ?? '')))));
        if ($r['kind'] === 'doc') {
            $paras = preg_split('/\n\s*\n|(?<=[.!?।])\s+(?=\p{Lu})/u', (string)$r['body']); $n = 0;
            foreach ($paras as $p) { $p = trim($p); if (mb_strlen($p) < 25) continue; $docs[] = ['ref' => 'd' . $r['id'] . '.' . (++$n), 'kind' => 'doc', 'row' => $r, 'qs' => $r['title'] ? [$r['title']] : [], 'body' => $p, 'lang' => $r['lang'] ?? '']; }
            continue;
        }
        $d = ['ref' => ($r['kind'] === 'faq' ? 'f' : 's') . $r['id'], 'kind' => $r['kind'], 'row' => $r, 'qs' => array_merge([(string)$r['title']], $vars), 'body' => (string)$r['body'], 'lang' => $r['lang'] ?? ''];
        $docs[] = $d;
    }
    $df = []; $tot = 0;
    foreach ($docs as &$d) {
        $qtok = []; $d['qnorm'] = []; $d['qgrams'] = [];
        foreach ($d['qs'] as $qq) { $n = nie_phrases(nie_norm($qq), $wsSyn); if ($n === '') continue; $d['qnorm'][] = $n; $d['qgrams'][] = nie_grams($n); foreach (nie_tokens($n, $wsSyn) as $t) $qtok[] = $t; }
        $btok = nie_tokens(nie_phrases(nie_norm($d['body']), $wsSyn), $wsSyn);
        $d['rgrams'] = array_map(function ($q) { return nie_grams(nie_norm($q)); }, $d['qs']);
        $d['tf_q'] = array_count_values($qtok); $d['tf_b'] = array_count_values($btok);
        $d['dl'] = 2 * count($qtok) + count($btok); $tot += $d['dl'];
        foreach (array_keys($d['tf_q'] + $d['tf_b']) as $t) $df[$t] = ($df[$t] ?? 0) + 1;
    }
    unset($d);
    $services = array_values(array_filter($docs, function ($d) { return $d['kind'] === 'service'; }));
    $vocab = $df; foreach (nie_syn_map() as $k => $v) if (preg_match('/^[a-z]{4,}$/', $k)) $vocab[$k] = 1;
    foreach ($wsSyn as $k => $v) if (preg_match('/^[a-z]{4,}$/', $k)) $vocab[$k] = 1;
    return $cache[$key] = ['ver' => $ver, 'docs' => $docs, 'services' => $services, 'df' => $df, 'N' => count($docs), 'avgdl' => $docs ? $tot / count($docs) : 1, 'vocab' => $vocab, 'wsSyn' => $wsSyn];
}
function nie_idf(array $ix, $t){ $n = $ix['df'][$t] ?? 0; return log(1 + ($ix['N'] - $n + 0.5) / ($n + 0.5)); }

/* analyse one message */
function nie_analyze(array $ix, $text){
    $norm = nie_norm($text); $lang = nie_lang($text);
    $canon = nie_phrases($norm, $ix['wsSyn']);
    $tok = nie_tokens($canon, $ix['wsSyn'], $ix['vocab'], $fixed);
    $intentSet = array_flip(nie_lex_intents());
    $concepts = []; foreach ($tok as $t) if (isset($intentSet[$t]) || in_array($t, ['today', 'tomorrow', 'dayaftertomorrow', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'], true)) $concepts[$t] = 1;
    $unk = []; foreach ($tok as $t) if (!isset($ix['vocab'][$t]) && !isset($concepts[$t]) && !preg_match('/^\d+$/', $t) && !in_array($t, nie_lex_intents(), true) && !in_array($t, array_values(nie_syn_map()), true)) $unk[] = $t;
    return ['norm' => $norm, 'canon' => $canon, 'lang' => $lang, 'tokens' => $tok, 'concepts' => $concepts, 'fixed' => $fixed, 'grams' => nie_grams($canon), 'rgrams' => nie_grams($norm), 'unknown' => array_values(array_unique($unk))];
}
/* ranked knowledge matches → [[doc, conf, parts], ...] */
function nie_search(array $ix, array $a, $kinds = ['faq', 'service', 'doc'], $limit = 5){
    if (!$ix['docs']) return [];
    $k1 = 1.2; $b = 0.75; $q = array_values(array_unique($a['tokens'])); $res = [];
    /* denominator: what a perfect question match would score (unknown words count, so off-topic questions score low) */
    $maxIdf = log(1 + ($ix['N'] + 0.5) / 0.5); $den = 0.0;
    foreach ($q as $t) $den += (isset($ix['df'][$t]) ? nie_idf($ix, $t) : $maxIdf) * (2 * ($k1 + 1)) / (2 + $k1);
    foreach ($ix['docs'] as $d) {
        if (!in_array($d['kind'], $kinds, true)) continue;
        $s = 0.0; $hit = 0;
        foreach ($q as $t) {
            $tf = 2 * ($d['tf_q'][$t] ?? 0) + ($d['tf_b'][$t] ?? 0); if (!$tf) continue; $hit++;
            $s += nie_idf($ix, $t) * ($tf * ($k1 + 1)) / ($tf + $k1 * (1 - $b + $b * $d['dl'] / $ix['avgdl']));
        }
        $r = $den > 0 ? min(1.0, $s / $den) : 0.0;
        $dice = 0.0; $exact = false;
        foreach ($d['qgrams'] as $i => $g) { $dice = max($dice, nie_dice($a['grams'], $g)); if ($d['qnorm'][$i] === $a['canon']) $exact = true; }
        if (!$hit && $dice < 0.45) continue;
        $conf = $exact ? 1.0 : min(1.0, max(0.65 * $r + 0.35 * $dice, $dice >= 0.8 ? $dice : 0));
        $res[] = [$d, round($conf, 3), ['bm25' => round($s, 3), 'r' => round($r, 3), 'dice' => round($dice, 3), 'exact' => $exact, 'cov' => $q ? round($hit / count($q), 3) : 0]];
    }
    usort($res, function ($x, $y) { return $y[1] <=> $x[1]; });
    return array_slice($res, 0, $limit);
}
/* which service is the customer talking about? → [doc, score] or null */
function nie_find_service(array $ix, array $a){
    $best = null; $bs = 0.0; $score = []; $byRef = [];
    foreach ($ix['services'] as $d) {
        foreach ($d['qnorm'] as $i => $qn) {
            $sc = 0.0;
            if ($qn !== '' && mb_strpos(' ' . $a['canon'] . ' ', ' ' . $qn . ' ') !== false) $sc = 1.0;
            else {
                $st = array_unique(nie_tokens($qn, $ix['wsSyn'])); if (!$st) continue;
                $in = count(array_intersect($st, $a['tokens'])); $cov = $in / count($st);
                $rg = $d['rgrams'][$i] ?? []; $contain = $rg ? count(array_intersect_key($rg, $a['rgrams'])) / count($rg) : 0;   /* spelling slips inside a service name */
                $sc = max($in ? 0.5 + 0.5 * $cov : 0, nie_dice($a['grams'], $d['qgrams'][$i]) >= 0.6 ? 0.75 : 0, count($rg) >= 5 && $contain >= 0.8 ? 0.8 : 0);
            }
            if ($sc > $bs) { $bs = $sc; $best = $d; }
            $score[$d['ref']] = max($score[$d['ref']] ?? 0, $sc); $byRef[$d['ref']] = $d;
        }
    }
    if ($bs < 0.75) return null;
    $ties = []; foreach ($score as $ref => $sc) if (abs($sc - $bs) < 0.001) $ties[] = $byRef[$ref];   /* "haircut" when there is a men's and a women's haircut */
    return [$best, $bs, $ties];
}

/* ---------------------------------------------------------------- answers */
function nie_t($key, $lang, array $v = []){
    $T = nie_lex_templates(); $s = $T[$key][$lang] ?? $T[$key]['en'] ?? $key;
    foreach ($v as $k => $x) $s = str_replace('{' . $k . '}', (string)$x, $s);
    return $s;
}
function nie_buttons(array $keys, $lang){ $B = nie_lex_buttons(); return array_values(array_map(function ($k) use ($B, $lang) { return $B[$k][$lang] ?? $B[$k]['en']; }, $keys)); }
function nie_day_name($k, $lang){ $D = nie_lex_days(); return $D[$lang][$k] ?? $D['en'][$k]; }
function nie_state_get(array $c){ $s = json_decode((string)($c['nie_state'] ?? ''), true); if (!is_array($s) || (time() - (int)($s['t'] ?? 0)) > 1800) return []; return $s; }
function nie_state_put(PDO $pdo, array $c, array $s){ if (empty($c['id'])) return; $s['t'] = time(); $pdo->prepare('UPDATE hv_bzs_convos SET nie_state = ? WHERE id = ?')->execute([json_encode($s, JSON_UNESCAPED_UNICODE), (int)$c['id']]); }
function nie_log(PDO $pdo, array $w, array $c, $text, array $a, $outcome, $ref, $conf, $ms){
    try {
        $pdo->prepare('INSERT INTO hv_bzs_nie_log (ws_id, convo_id, msg, norm, lang, intents, doc_ref, conf, outcome, ms, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())')
            ->execute([(int)$w['id'], !empty($c['id']) ? (int)$c['id'] : null, mb_substr((string)$text, 0, 800), mb_substr($a['canon'], 0, 800), $a['lang'], mb_substr(implode(',', array_keys($a['concepts'])), 0, 160), $ref, $conf, $outcome, (int)$ms]);
    } catch (Throwable $e) { error_log('NIE log: ' . $e->getMessage()); }
}
function nie_svc_price_line(array $w, array $d, $lang){
    $r = $d['row']; $min = (int)$r['duration'] ?: (int)$w['cfg']['slot'];
    return nie_t('price_one', $lang, ['s' => $r['title'], 'p' => bz_price_txt($r), 'd' => $min ? ' (' . $min . ' min)' : '']);
}
function nie_hours_lines(array $w, array $days, $lang){
    $ln = [];
    foreach (array_unique($days) as $k) {
        $r = $w['cfg']['hours'][$k] ?? [];
        $ln[] = $r ? nie_t('open_day', $lang, ['day' => nie_day_name($k, $lang), 'h' => implode(', ', array_map(function ($x) { return bz_t12($x[0]) . '–' . bz_t12($x[1]); }, $r))])
                   : nie_t('closed_day', $lang, ['day' => nie_day_name($k, $lang)]);
    }
    return $ln;
}

/* Answer one message natively. Never calls the network. → ['reply','buttons','engine'=>'native','flow'?, 'nie'=>meta] */
function nie_reply(PDO $pdo, array $w, array $c, $text){
    $t0 = microtime(true);
    $ix = nie_index($pdo, $w); $a = nie_analyze($ix, $text); $L = nie_reply_lang($a['lang']); $C = $a['concepts'];
    $st = nie_state_get($c); $meta = ['lang' => $a['lang'], 'intents' => array_keys($C), 'fixed' => $a['fixed']];
    $done = function (array $r, $outcome, $ref = null, $conf = null, array $state = []) use ($pdo, $w, $c, $text, $a, $t0, &$meta) {
        $ms = (int)round((microtime(true) - $t0) * 1000);
        nie_log($pdo, $w, $c, $text, $a, $outcome, $ref, $conf, $ms);
        if ($state) nie_state_put($pdo, $c, $state);
        $meta += ['outcome' => $outcome, 'ref' => $ref, 'conf' => $conf, 'ms' => $ms];
        return $r + ['engine' => 'native', 'nie' => $meta];
    };
    $svc = nie_find_service($ix, $a);
    $svcFromContext = false;
    if (!$svc && !empty($st['svc']) && (isset($C['price']) || isset($C['duration']) || isset($C['book']) || isset($C['yes']))) {
        foreach ($ix['services'] as $d) if ((int)$d['row']['id'] === (int)$st['svc']) { $svc = [$d, 1.0, [$d]]; $svcFromContext = true; }
    }
    $sid = $svc ? (int)$svc[0]['row']['id'] : ($st['svc'] ?? null);
    $phone = $c['phone'] ?? '';
    $btnStd = nie_buttons(array_filter([!empty($w['cfg']['booking']) ? 'book' : null, 'prices', 'timings']), $L);

    /* 1. a person, cancellations */
    if (isset($C['handoff'])) {
        $pdo->prepare("UPDATE hv_bzs_convos SET status = 'handoff' WHERE id = ?")->execute([(int)($c['id'] ?? 0)]);
        bz_notify($pdo, $w, 'A customer asked for a person', 'A customer asked to talk to your team: "' . mb_substr($text, 0, 200) . '"', '/business-staging/app/inbox/?c=' . (int)($c['id'] ?? 0));
        return $done(['reply' => $phone ? nie_t('handoff', $L, ['p' => $phone]) : nie_t('handoff_ask', $L) . ($w['phone'] ? "\n" . nie_t('call', $L, ['p' => $w['phone']]) : ''), 'buttons' => []], 'handoff');
    }
    /* 2. yes / no after "Would you like to book?" */
    if (isset($C['yes']) && count($C) === 1 && ($st['pending'] ?? '') === 'book' && !empty($w['cfg']['booking'])) return $done(['reply' => nie_t('book_prompt', $L), 'buttons' => [], 'flow' => 'book'], 'flow', null, null, ['svc' => $sid]);
    if (isset($C['no']) && count($C) === 1) return $done(['reply' => nie_t('thanks', $L), 'buttons' => $btnStd], 'smalltalk', null, null, ['svc' => $sid]);
    /* 3. FAQ first when it clearly answers the question and no specific service is named */
    $hits = nie_search($ix, $a, ['faq', 'doc']);
    $top = $hits[0] ?? null;
    $faqExtra = false;
    if ($top && $svc) { $svTok = array_merge(...array_map(function ($q) use ($ix) { return nie_tokens($q, $ix['wsSyn']); }, $svc[0]['qnorm'] ?: [''])); $intentSet = nie_lex_intents();
        foreach ($a['tokens'] as $t) if (isset($top[0]['tf_q'][$t]) && !in_array($t, $svTok, true) && !in_array($t, $intentSet, true)) { $faqExtra = true; break; } }
    if ($top && $top[1] >= 0.62 && !isset($C['book']) && (!$svc || ($top[1] >= 0.7 && $faqExtra))) {
        return $done(['reply' => trim($top[0]['body']), 'buttons' => $btnStd], 'answered', $top[0]['ref'], $top[1], ['svc' => $sid, 'pending' => null]);
    }
    if (isset($C['cancel']) || isset($C['reschedule'])) {
        $pdo->prepare("UPDATE hv_bzs_convos SET status = 'handoff' WHERE id = ?")->execute([(int)($c['id'] ?? 0)]);
        bz_notify($pdo, $w, 'Booking change requested', 'A customer wants to cancel or change a booking: "' . mb_substr($text, 0, 200) . '"', '/business-staging/app/inbox/?c=' . (int)($c['id'] ?? 0));
        return $done(['reply' => nie_t('cancel', $L), 'buttons' => []], 'handoff');
    }

    /* 4. booking */
    $info = isset($C['price']) || isset($C['hours']) || isset($C['location']) || isset($C['duration']);
    if (isset($C['book']) && !$info) {
        if (empty($w['cfg']['booking'])) return $done(['reply' => nie_t('handoff_ask', $L), 'buttons' => []], 'flow');
        return $done(['reply' => nie_t('book_prompt', $L), 'buttons' => [], 'flow' => 'book'], 'flow', $svc ? $svc[0]['ref'] : null, null, ['svc' => $sid]);
    }
    /* 5. structured answers from the business's own data (several in one message) */
    $parts = []; $days = [];
    foreach (['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'] as $k) if (isset($C[$k])) $days[] = $k;
    if (isset($C['today'])) $days[] = strtolower(date('D'));
    if (isset($C['tomorrow'])) $days[] = strtolower(date('D', strtotime('+1 day')));
    if (isset($C['dayaftertomorrow'])) $days[] = strtolower(date('D', strtotime('+2 days')));
    $asksPrice = isset($C['price']) || (!$C && $svc && ($st['intent'] ?? '') === 'price');
    if ($asksPrice) {
        if ($svc && count($svc[2]) > 1) $parts[] = implode("\n", array_map(function ($d) use ($w, $L) { return '• ' . nie_svc_price_line($w, $d, $L); }, $svc[2]));
        elseif ($svc) $parts[] = nie_svc_price_line($w, $svc[0], $L);
        elseif ($ix['services'] && !$a['unknown']) { $l = []; foreach (array_slice($ix['services'], 0, 12) as $d) $l[] = '• ' . $d['row']['title'] . ' — ' . bz_price_txt($d['row']); $parts[] = nie_t('price_list', $L) . "\n" . implode("\n", $l); }
    }
    if (isset($C['duration']) && $svc) $parts[] = nie_t('duration_one', $L, ['s' => $svc[0]['row']['title'], 'm' => (int)$svc[0]['row']['duration'] ?: (int)$w['cfg']['slot']]);
    if ($days || isset($C['hours'])) {
        if ($days) $parts[] = implode("\n", nie_hours_lines($w, $days, $L));
        else $parts[] = nie_t('hours_all', $L) . "\n" . bz_hours_txt($w) . "\n" . (bz_open_now($w) ? nie_t('open_now', $L) : nie_t('closed_now', $L));
    }
    if (isset($C['location'])) {
        $ad = trim($w['address'] . ', ' . $w['city'], ', ');
        $parts[] = ($ad ? nie_t('location', $L, ['a' => $ad]) : nie_t('no_address', $L)) . (!empty($w['cfg']['map']) ? "\n" . nie_t('map', $L, ['m' => $w['cfg']['map']]) : '') . ($w['phone'] ? "\n" . nie_t('call', $L, ['p' => $w['phone']]) : '');
    }
    if (isset($C['contact']) && !isset($C['location']) && $w['phone']) $parts[] = nie_t('call', $L, ['p' => $w['phone']]);
    if (isset($C['services']) && $ix['services'] && !$asksPrice && !$a['unknown']) { $l = []; foreach (array_slice($ix['services'], 0, 15) as $d) $l[] = '• ' . $d['row']['title']; $parts[] = nie_t('services_list', $L) . "\n" . implode("\n", $l); }
    if (!$parts && $svc && !$info) { /* a service named on its own: describe it */
        $r = $svc[0]['row']; $parts[] = nie_svc_price_line($w, $svc[0], $L) . ($r['body'] ? "\n" . trim($r['body']) : '');
    }
    if ($parts) {
        $intent = $asksPrice ? 'price' : (isset($C['hours']) || $days ? 'hours' : (isset($C['location']) ? 'location' : ($svc ? 'service' : 'info')));
        $ask = !empty($w['cfg']['booking']) ? "\n\n" . nie_t('ask_book', $L) : '';
        return $done(['reply' => implode("\n\n", $parts) . $ask, 'buttons' => $btnStd], 'structured', $svc ? $svc[0]['ref'] : null, $svc ? round($svc[1], 3) : null, ['svc' => $sid, 'intent' => $intent, 'pending' => $ask ? 'book' : null]);
    }
    /* 6. knowledge answer, clarification or small talk */
    $tAns = NIE_T_ANSWER + ($a['unknown'] ? 0.15 : 0);   /* words the business never uses → need more certainty */
    if ($top && $top[1] >= $tAns && (($top[2]['r'] >= 0.4 && $top[2]['cov'] >= 0.6) || $top[2]['dice'] >= 0.8 || $top[2]['exact']) && (!isset($hits[1]) || $top[1] - $hits[1][1] >= 0.08 || trim($hits[1][0]['body']) === trim($top[0]['body']))) {
        return $done(['reply' => trim($top[0]['body']), 'buttons' => $btnStd], 'answered', $top[0]['ref'], $top[1], ['svc' => $sid, 'pending' => null]);
    }
    if (isset($C['greeting']) || mb_strlen($a['norm']) < 3) return $done(['reply' => !empty($w['cfg']['greeting']) && $L === 'en' ? $w['cfg']['greeting'] : nie_t('greeting', $L, ['b' => $w['name']]), 'buttons' => $btnStd], 'smalltalk');
    if (isset($C['thanks'])) return $done(['reply' => nie_t('thanks', $L), 'buttons' => $btnStd], 'smalltalk');
    if ($top && $top[1] >= NIE_T_CLARIFY) {
        $opts = []; foreach ($hits as $h) { if ($h[1] < NIE_T_CLARIFY || $h[0]['kind'] === 'doc' || !$h[0]['qs']) continue; $opts[$h[0]['qs'][0]] = 1; if (count($opts) >= 3) break; }
        if ($opts) return $done(['reply' => nie_t('clarify', $L), 'buttons' => array_map(function ($x) { return mb_substr($x, 0, 60); }, array_keys($opts))], 'clarify', $top[0]['ref'], $top[1], ['svc' => $sid]);
    }
    /* 7. unknown: never invent; record the gap and offer the team */
    $pdo->prepare('UPDATE hv_bzs_convos SET unread = 1 WHERE id = ?')->execute([(int)($c['id'] ?? 0)]);
    return $done(['reply' => $phone ? nie_t('unknown_phone', $L, ['p' => $phone]) : nie_t('unknown', $L), 'buttons' => nie_buttons(array_filter([!empty($w['cfg']['booking']) ? 'book' : null, 'team']), $L)], 'unknown', $top ? $top[0]['ref'] : null, $top ? $top[1] : null, ['svc' => $sid]);
}
