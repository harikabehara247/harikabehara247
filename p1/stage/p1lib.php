<?php
/* =====================================================================
 * Priority 1 fixes for the AI Receptionist (staging build: hv_bzs_ tables, bzs_ settings).
 * Loaded from lib.php. Replaces: bz_use, bz_usage, bz_lead_upsert, bz_answer, bz_fetch_text,
 * bz_book (wrapper), bz_rate (public.php). Originals are kept as *_legacy for reference.
 * ===================================================================== */
require_once __DIR__ . '/ai.php';
require_once __DIR__ . '/nie/nie.php';
require_once __DIR__ . '/theme.php';

/* ---------------------------------------------------------------- additive migration (P0-03/04/05/06) */
function bzp_migrate(PDO $pdo){
    static $done = false; if ($done) return; $done = true;
    if ((string)setting_value($pdo, 'bzs_p1_schema', '') === '2') { nie_migrate($pdo); return; }
    bz_migrate($pdo);
    $cols = function ($t) use ($pdo) { return array_column($pdo->query("SHOW COLUMNS FROM $t")->fetchAll(PDO::FETCH_ASSOC), 'Field'); };
    $add = function ($t, array $defs) use ($pdo, $cols) { $have = $cols($t); foreach ($defs as $c => $d) if (!in_array($c, $have, true)) $pdo->exec("ALTER TABLE $t ADD COLUMN $c $d"); };
    $add('hv_bzs_usage', ['impressions' => 'INT NOT NULL DEFAULT 0', 'opens' => 'INT NOT NULL DEFAULT 0', 'messages' => 'INT NOT NULL DEFAULT 0', 'ai_in' => 'BIGINT NOT NULL DEFAULT 0',
        'ai_out' => 'BIGINT NOT NULL DEFAULT 0', 'ai_cost_mp' => 'BIGINT NOT NULL DEFAULT 0', 'leads' => 'INT NOT NULL DEFAULT 0', 'appt_requests' => 'INT NOT NULL DEFAULT 0',
        'bookings' => 'INT NOT NULL DEFAULT 0', 'legacy_convos' => 'INT NULL']);
    $add('hv_bzs_convos', ['counted_at' => 'DATETIME NULL', 'ai_calls' => 'INT NOT NULL DEFAULT 0']);
    $add('hv_bzs_leads', ['pref_date' => 'DATE NULL', 'pref_time' => 'VARCHAR(20) NULL', 'service' => 'VARCHAR(200) NULL']);
    $add('hv_bzs_pay', ['decided_by' => 'VARCHAR(80) NULL', 'invoice_id' => 'INT UNSIGNED NULL']);
    $idx = array_column($pdo->query('SHOW INDEX FROM hv_bzs_pay')->fetchAll(PDO::FETCH_ASSOC), 'Key_name');
    if (!in_array('uq_utr', $idx, true)) {
        $dup = (int)$pdo->query('SELECT COUNT(*) FROM (SELECT utr FROM hv_bzs_pay WHERE utr IS NOT NULL GROUP BY utr HAVING COUNT(*) > 1) d')->fetchColumn();
        if ($dup) throw new RuntimeException('Cannot add unique UTR index: ' . $dup . ' duplicate UTR(s) need review first.');
        $pdo->exec('ALTER TABLE hv_bzs_pay ADD UNIQUE KEY uq_utr (utr)');
    }
    $idx = array_column($pdo->query('SHOW INDEX FROM hv_bzs_leads')->fetchAll(PDO::FETCH_ASSOC), 'Key_name');
    if (!in_array('ix_phone', $idx, true)) $pdo->exec('ALTER TABLE hv_bzs_leads ADD INDEX ix_phone (ws_id, phone)');
    $cs = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $pdo->exec("CREATE TABLE IF NOT EXISTS hv_bzs_audit (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, ws_id INT UNSIGNED NULL, actor VARCHAR(80) NOT NULL, action VARCHAR(40) NOT NULL,
        ref VARCHAR(60) NULL, detail TEXT NULL, ip_hash CHAR(16) NULL, created_at DATETIME NOT NULL, INDEX(ws_id, id), INDEX(action)) $cs");
    $pdo->exec("CREATE TABLE IF NOT EXISTS hv_bzs_rate (k CHAR(40) NOT NULL PRIMARY KEY, win INT UNSIGNED NOT NULL, n INT UNSIGNED NOT NULL, exp INT UNSIGNED NOT NULL, INDEX(exp)) $cs");
    /* legacy numbers stay visible; "convos" is recounted as conversations with at least one customer message */
    $pdo->exec('UPDATE hv_bzs_usage SET legacy_convos = convos WHERE legacy_convos IS NULL');
    $pdo->exec("UPDATE hv_bzs_convos c JOIN (SELECT convo_id, MIN(created_at) t FROM hv_bzs_msgs WHERE role = 'user' GROUP BY convo_id) m ON m.convo_id = c.id SET c.counted_at = m.t WHERE c.counted_at IS NULL");
    $pdo->exec("UPDATE hv_bzs_usage u SET convos = (SELECT COUNT(*) FROM hv_bzs_convos c WHERE c.ws_id = u.ws_id AND c.counted_at IS NOT NULL AND DATE_FORMAT(c.counted_at, '%Y-%m') = u.month)");
    site_settings_save($pdo, ['bzs_p1_schema' => '2']);
    nie_migrate($pdo);
}

/* ---------------------------------------------------------------- usage (P0-04) */
function bz_usage_fields(){ return ['convos', 'ai_calls', 'tokens', 'impressions', 'opens', 'messages', 'ai_in', 'ai_out', 'ai_cost_mp', 'leads', 'appt_requests', 'bookings']; }
function bz_usage(PDO $pdo, $wsId){
    $q = $pdo->prepare('SELECT * FROM hv_bzs_usage WHERE ws_id = ? AND month = ?'); $q->execute([(int)$wsId, date('Y-m')]);
    return ($q->fetch() ?: []) + array_fill_keys(bz_usage_fields(), 0) + ['legacy_convos' => null];
}
function bz_use(PDO $pdo, $wsId, $field, $n = 1){
    if (!in_array($field, bz_usage_fields(), true) || !$wsId) return;
    $pdo->prepare("INSERT INTO hv_bzs_usage (ws_id, month, $field) VALUES (?,?,?) ON DUPLICATE KEY UPDATE $field = $field + VALUES($field)")->execute([(int)$wsId, date('Y-m'), (int)$n]);
}
/* a conversation is counted once, when the customer sends the first message (atomic: safe under parallel requests) */
function bzp_count_message(PDO $pdo, array $w, array $c){
    bz_use($pdo, $w['id'], 'messages');
    $q = $pdo->prepare('UPDATE hv_bzs_convos SET counted_at = NOW() WHERE id = ? AND counted_at IS NULL'); $q->execute([(int)$c['id']]);
    if ($q->rowCount() === 1) { bz_use($pdo, $w['id'], 'convos'); return true; }
    return false;
}

/* ---------------------------------------------------------------- rate limits in the database (P0-05) */
function bzp_rate(PDO $pdo, $key, $max, $sec){
    $sec = max(1, (int)$sec); $k = sha1($key . '|' . $sec); $win = intdiv(time(), $sec);
    $pdo->prepare('INSERT INTO hv_bzs_rate (k, win, n, exp) VALUES (?,?,1,?) ON DUPLICATE KEY UPDATE n = IF(win = VALUES(win), n + 1, 1), win = VALUES(win), exp = VALUES(exp)')
        ->execute([$k, $win, ($win + 1) * $sec]);
    $q = $pdo->prepare('SELECT n FROM hv_bzs_rate WHERE k = ?'); $q->execute([$k]); $n = (int)$q->fetchColumn();
    if (mt_rand(1, 200) === 1) $pdo->prepare('DELETE FROM hv_bzs_rate WHERE exp < ?')->execute([time() - 3600]);
    return $n <= (int)$max;
}
function bz_rate(PDO $pdo, $key, $max, $sec){ return bzp_rate($pdo, $key, $max, $sec); }

/* ---------------------------------------------------------------- audit log */
function bzp_audit(PDO $pdo, $wsId, $actor, $action, $ref = null, array $detail = []){
    try {
        $pdo->prepare('INSERT INTO hv_bzs_audit (ws_id, actor, action, ref, detail, ip_hash, created_at) VALUES (?,?,?,?,?,?,NOW())')
            ->execute([$wsId ?: null, mb_substr((string)$actor, 0, 80), mb_substr((string)$action, 0, 40), $ref !== null ? mb_substr((string)$ref, 0, 60) : null,
                $detail ? json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null, function_exists('bz_iphash') ? bz_iphash() : null]);
    } catch (Throwable $e) { error_log('BZ audit: ' . $e->getMessage()); }
}

/* ---------------------------------------------------------------- payments (P0-03) */
/* A typed UTR only records a pending payment. It never changes plan, status, trial or limits. → [ok, message, id] */
function bzp_pay_submit(PDO $pdo, array $w, $memberId, $plan, $months, $amount, $utr){
    $utr = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$utr));
    if (!preg_match('/^[A-Z0-9]{10,40}$/', $utr)) return [false, 'Please enter the 12-digit UTR / transaction ID from your UPI app.', 0];
    $q = $pdo->prepare('SELECT id, ws_id, status FROM hv_bzs_pay WHERE utr = ? LIMIT 1'); $q->execute([$utr]); $ex = $q->fetch();
    if ($ex) {
        bzp_audit($pdo, $w['id'], 'member:' . (int)$memberId, 'pay_duplicate', $utr, ['existing_pay' => (int)$ex['id'], 'existing_ws' => (int)$ex['ws_id'], 'status' => $ex['status']]);
        return [false, (int)$ex['ws_id'] === (int)$w['id'] ? 'This UTR was already submitted (status: ' . $ex['status'] . '). We will update you once it is verified.' : 'This UTR has already been used. Please check the transaction ID or contact H View support.', (int)$ex['id']];
    }
    try {
        $pdo->prepare("INSERT INTO hv_bzs_pay (ws_id, member_id, plan, months, amount, utr, status, created_at) VALUES (?,?,?,?,?,?,'pending',NOW())")
            ->execute([(int)$w['id'], (int)$memberId ?: null, (string)$plan, (int)$months, (int)$amount, $utr]);
    } catch (PDOException $e) {
        if ((int)($e->errorInfo[1] ?? 0) === 1062) return [false, 'This UTR has already been submitted.', 0]; /* lost a race with an identical submission */
        throw $e;
    }
    $id = (int)$pdo->lastInsertId();
    bzp_audit($pdo, $w['id'], 'member:' . (int)$memberId, 'pay_submitted', $utr, ['pay' => $id, 'plan' => $plan, 'months' => (int)$months, 'amount' => (int)$amount]);
    return [true, 'Thank you! We are verifying your payment, usually within a few hours. Your plan is activated as soon as the payment is confirmed.', $id];
}
/* Admin decision. Idempotent: a payment is decided once; a second click changes nothing. → [ok, message] */
function bzp_pay_decide(PDO $pdo, $payId, $decision, $actor, $note = ''){
    if (!in_array($decision, ['approve', 'reject'], true)) return [false, 'Unknown decision.'];
    $pdo->beginTransaction();
    try {
        $q = $pdo->prepare('SELECT * FROM hv_bzs_pay WHERE id = ? FOR UPDATE'); $q->execute([(int)$payId]); $p = $q->fetch();
        if (!$p) { $pdo->rollBack(); return [false, 'Payment not found.']; }
        if ($p['status'] !== 'pending') { $pdo->rollBack(); bzp_audit($pdo, $p['ws_id'], $actor, 'pay_repeat_ignored', $p['utr'], ['pay' => (int)$p['id'], 'status' => $p['status'], 'tried' => $decision]); return [false, 'Already ' . $p['status'] . '; nothing changed.']; }
        if ($decision === 'reject') {
            $pdo->prepare("UPDATE hv_bzs_pay SET status = 'rejected', note = ?, decided_at = NOW(), decided_by = ? WHERE id = ?")->execute([mb_substr((string)$note, 0, 255), mb_substr((string)$actor, 0, 80), (int)$p['id']]);
            $pdo->commit(); bzp_audit($pdo, $p['ws_id'], $actor, 'pay_rejected', $p['utr'], ['pay' => (int)$p['id'], 'note' => mb_substr((string)$note, 0, 255)]);
            return [true, 'Payment rejected.'];
        }
        $q = $pdo->prepare('SELECT * FROM hv_bzs_ws WHERE id = ? FOR UPDATE'); $q->execute([(int)$p['ws_id']]); $w = $q->fetch();
        if (!$w) { $pdo->rollBack(); return [false, 'Business not found.']; }
        if (!isset(bz_plans($pdo)[$p['plan']])) { $pdo->rollBack(); return [false, 'Unknown plan on this payment.']; }
        $from = ($w['paid_until'] && $w['paid_until'] >= date('Y-m-d')) ? $w['paid_until'] : date('Y-m-d');
        $until = date('Y-m-d', strtotime($from . ' +' . max(1, (int)$p['months']) . ' months'));
        $pdo->prepare("UPDATE hv_bzs_ws SET plan = ?, status = 'active', paid_until = ?, updated_at = NOW() WHERE id = ?")->execute([$p['plan'], $until, (int)$w['id']]);
        $pdo->prepare("UPDATE hv_bzs_pay SET status = 'approved', decided_at = NOW(), decided_by = ? WHERE id = ? AND status = 'pending'")->execute([mb_substr((string)$actor, 0, 80), (int)$p['id']]);
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    bzp_audit($pdo, $w['id'], $actor, 'pay_approved', $p['utr'], ['pay' => (int)$p['id'], 'plan' => $p['plan'], 'months' => (int)$p['months'], 'from' => $from, 'paid_until' => $until]);
    $ws = bz_ws($pdo, $w['id']);
    if ($ws) bz_notify($pdo, $ws, 'Payment confirmed: ' . (bz_plans($pdo)[$p['plan']]['name'] ?? $p['plan']) . ' plan active', 'We received ' . bz_money($p['amount']) . ' (UTR ' . $p['utr'] . '). Your ' . (bz_plans($pdo)[$p['plan']]['name'] ?? $p['plan']) . ' plan is active until ' . date('j F Y', strtotime($until)) . '.', '/business-staging/app/billing/');
    return [true, 'Payment approved. Plan active until ' . date('j M Y', strtotime($until)) . '.'];
}

/* ---------------------------------------------------------------- safe website import (P0-05) */
function bzp_ip_public($ip){
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return false;
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $n = ip2long($ip);
        foreach ([['100.64.0.0', 10], ['192.0.0.0', 24], ['198.18.0.0', 15], ['0.0.0.0', 8], ['169.254.0.0', 16], ['127.0.0.0', 8], ['224.0.0.0', 4], ['240.0.0.0', 4]] as [$net, $bits])
            if (($n & (-1 << (32 - $bits))) === (ip2long($net) & (-1 << (32 - $bits)))) return false;
    } else {
        $l = strtolower($ip);
        if ($l === '::1' || $l === '::' || strpos($l, 'fe80:') === 0 || strpos($l, 'fc') === 0 || strpos($l, 'fd') === 0 || strpos($l, '::ffff:') === 0) return false;
    }
    return true;
}
function bzp_resolve($host){
    if (filter_var($host, FILTER_VALIDATE_IP)) return [$host];
    $ips = @gethostbynamel($host) ?: [];
    $v6 = @dns_get_record($host, DNS_AAAA) ?: [];
    foreach ($v6 as $r) if (!empty($r['ipv6'])) $ips[] = $r['ipv6'];
    return array_values(array_unique($ips));
}
function bzp_abs_url($base, $loc){
    $loc = trim((string)$loc); if ($loc === '') return '';
    if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $loc)) return $loc;
    $b = parse_url($base); $origin = $b['scheme'] . '://' . $b['host'] . (isset($b['port']) ? ':' . $b['port'] : '');
    if (strpos($loc, '//') === 0) return $b['scheme'] . ':' . $loc;
    if ($loc[0] === '/') return $origin . $loc;
    $dir = preg_replace('#/[^/]*$#', '/', $b['path'] ?? '/'); return $origin . $dir . $loc;
}
/* fetch a public web page safely: http(s) only, ports 80/443, no credentials, every redirect hop re-checked,
   connection pinned to the checked IP (no DNS rebinding), 2 MB and 15 s limits */
function bzp_fetch($url, $maxBytes = 2000000){
    for ($hop = 0; $hop <= 3; $hop++) {
        $p = parse_url((string)$url);
        if (!$p || empty($p['scheme']) || empty($p['host'])) throw new RuntimeException('Please enter a full website address starting with https://');
        $scheme = strtolower($p['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) throw new RuntimeException('Only http and https website addresses can be read.');
        if (isset($p['user']) || isset($p['pass'])) throw new RuntimeException('Website addresses with a username or password cannot be read.');
        $port = isset($p['port']) ? (int)$p['port'] : ($scheme === 'https' ? 443 : 80);
        if (!in_array($port, [80, 443], true)) throw new RuntimeException('That address cannot be read.');
        $host = strtolower(trim($p['host'], '[]'));
        if ($host === 'localhost' || substr($host, -10) === '.localhost' || substr($host, -6) === '.local' || substr($host, -9) === '.internal') throw new RuntimeException('That address cannot be read.');
        $ips = bzp_resolve($host);
        if (!$ips) throw new RuntimeException('That website address could not be found.');
        foreach ($ips as $ip) if (!bzp_ip_public($ip)) throw new RuntimeException('That address cannot be read.');
        $ip = $ips[0]; foreach ($ips as $x) if (filter_var($x, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) { $ip = $x; break; }
        $GLOBALS['bz_net'][] = $host;
        $buf = ''; $loc = ''; $tooBig = false;
        $ch = curl_init($url);
        $opt = [CURLOPT_RETURNTRANSFER => false, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_NOSIGNAL => true,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_USERAGENT => 'HViewBusinessBot/1.0 (+https://hview.in/business/)',
            CURLOPT_HEADERFUNCTION => function ($ch, $h) use (&$loc) { if (stripos($h, 'location:') === 0) $loc = trim(substr($h, 9)); return strlen($h); },
            CURLOPT_WRITEFUNCTION => function ($ch, $d) use (&$buf, &$tooBig, $maxBytes) { $buf .= $d; if (strlen($buf) > $maxBytes) { $tooBig = true; return 0; } return strlen($d); }];
        if (!filter_var($host, FILTER_VALIDATE_IP)) $opt[CURLOPT_RESOLVE] = [$host . ':' . $port . ':' . (strpos($ip, ':') !== false ? '[' . $ip . ']' : $ip)];
        curl_setopt_array($ch, $opt);
        $ok = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
        if ($tooBig) throw new RuntimeException('That page is too large to read (over 2 MB).');
        if ($ok === false && $code === 0) throw new RuntimeException('Could not open that page: ' . mb_substr($err, 0, 120));
        if (in_array($code, [301, 302, 303, 307, 308], true)) { $url = bzp_abs_url($url, $loc); if ($url === '') throw new RuntimeException('Could not follow the redirect.'); continue; }
        if ($code >= 400 || $buf === '') throw new RuntimeException('Could not open that page (HTTP ' . $code . ').');
        return $buf;
    }
    throw new RuntimeException('That page redirects too many times.');
}
function bz_fetch_text($url){
    $h = bzp_fetch($url);
    $h = preg_replace('#<(script|style|noscript|svg|nav|footer)[^>]*>.*?</\1>#is', ' ', (string)$h);
    $h = preg_replace('#<(br|/p|/div|/li|/h[1-6]|/tr)[^>]*>#i', "\n", $h);
    $t = html_entity_decode(strip_tags($h), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $t = preg_replace("/[ \t\x{00A0}]+/u", ' ', $t); $t = preg_replace("/\n\s*\n+/", "\n\n", $t);
    return mb_substr(trim($t), 0, 20000);
}

/* ---------------------------------------------------------------- widget domain restriction (P0-05) */
function bzp_frame_policy(array $w){
    $doms = array_filter(array_map('trim', preg_split('/[\s,]+/', strtolower((string)($w['cfg']['domains'] ?? '')))));
    if (!$doms) return;
    $src = ["'self'"]; foreach ($doms as $d) { $d = preg_replace('#^https?://#', '', rtrim($d, '/')); if (preg_match('/^(\*\.)?[a-z0-9.-]+\.[a-z]{2,}$/', $d)) $src[] = 'https://' . $d; }
    header('Content-Security-Policy: frame-ancestors ' . implode(' ', $src));
}

/* ---------------------------------------------------------------- lead extraction (P0-06) */
function bzp_clean_name($s){
    $s = trim(preg_replace('/\s+/u', ' ', (string)$s), " .,-'");
    if (!preg_match('/^[\p{L}][\p{L}\p{M} .\'-]{1,59}$/u', $s)) return '';
    $words = explode(' ', $s); $stop = ['looking', 'interested', 'from', 'not', 'available', 'free', 'coming', 'planning', 'here', 'fine', 'ok', 'okay', 'good', 'waiting', 'calling',
        'asking', 'trying', 'want', 'wanting', 'need', 'the', 'a', 'an', 'at', 'in', 'on', 'very', 'so', 'just', 'also', 'and', 'busy', 'new', 'sorry', 'thinking', 'going', 'happy', 'sure', 'hai', 'he', 'h'];
    $out = []; foreach ($words as $x) { if (in_array(mb_strtolower($x), $stop, true)) break; $out[] = $x; if (count($out) >= 3) break; }
    if (!$out || mb_strlen(implode(' ', $out)) < 2) return '';
    $n = implode(' ', $out);
    return $n === mb_strtolower($n) ? mb_convert_case($n, MB_CASE_TITLE, 'UTF-8') : $n;   /* keep the customer's own capitals (McDonald, D'Souza) */
}
/* → ['name','phone','email','pref_date','pref_time','service_id','service'] (only the fields found) */
function bzp_extract($text, array $services = [], $now = null){
    $now = $now ?: time(); $t = ' ' . trim((string)$text) . ' '; $lt = mb_strtolower($t); $o = [];
    if (preg_match('/(?:\+?91[\s-]?)?[6-9]\d{4}[\s-]?\d{5}/', $t, $m) && ($p = bz_phone($m[0]))) $o['phone'] = $p;
    if (preg_match('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', $t, $m) && filter_var($m[0], FILTER_VALIDATE_EMAIL)) $o['email'] = strtolower($m[0]);
    $nm = '';
    if (preg_match('/\b(?:my name is|my name\'s|name is|name\s*[:\-])\s*([\p{L}][\p{L}\p{M} .\'-]{1,60})/iu', $t, $m)) $nm = bzp_clean_name($m[1]);
    /* weaker phrases ("I am ...", "this is ...") only when the words stand alone, e.g. "Hi, this is Priya." */
    if (!$nm && preg_match('/\b(?:this is|i am|i\'m|im|myself)\s+([\p{L}]+(?:\s+[\p{L}]+)?)\s*(?:$|[,.!?]|\s(?:and|here|from|speaking|calling|my)\b)/iu', $t, $m)) {
        $bad = ['expensive', 'interested', 'looking', 'fine', 'good', 'ok', 'okay', 'available', 'free', 'busy', 'new', 'sorry', 'coming', 'ready', 'late', 'confused', 'happy', 'sure', 'done', 'there', 'waiting', 'not', 'great', 'too', 'very', 'costly', 'the', 'it', 'what', 'that'];
        $w1 = mb_strtolower(explode(' ', trim($m[1]))[0]);
        if (!in_array($w1, $bad, true)) $nm = bzp_clean_name($m[1]);
    }
    if (!$nm && preg_match('/\b(?:mera|meraa)\s+(?:naam|nam)\s+([\p{L}]+(?:\s+[\p{L}]+)?)\s+(?:hai|he|h)\b/iu', $t, $m)) $nm = bzp_clean_name($m[1]);
    if (!$nm && preg_match('/मेरा नाम\s+([^\s,.!?।]+(?:\s+[^\s,.!?।]+)?)\s+है/u', $t, $m)) $nm = bzp_clean_name($m[1]);
    if (!$nm && preg_match('/నా పేరు\s+([^\s,.!?]+)/u', $t, $m)) $nm = bzp_clean_name($m[1]);
    if ($nm) $o['name'] = $nm;
    /* preferred date */
    $d = null;
    if (preg_match('/\b(day after tomorrow|parso|parson)\b|ఎల్లుండి/u', $lt)) $d = strtotime('+2 days', $now);
    elseif (preg_match('/\b(tomorrow|tmrw|tmr|kal)\b|कल|రేపు/u', $lt)) $d = strtotime('+1 day', $now);
    elseif (preg_match('/\b(today|tonight|aaj|abhi)\b|आज|ఈ ?రోజు/u', $lt)) $d = $now;
    elseif (preg_match('/\b(mon|tue|wed|thu|fri|sat|sun)(?:day|sday|nesday|rsday|urday)?\b/u', $lt, $m)) { $d = strtotime('next ' . $m[1], strtotime('yesterday', $now)); if (date('Y-m-d', $d) < date('Y-m-d', $now)) $d = strtotime('+7 days', $d); }
    else {
        $mon = 'jan|feb|mar|apr|may|jun|jul|aug|sep|sept|oct|nov|dec';
        if (preg_match('/\b(\d{1,2})(?:st|nd|rd|th)?\s*(' . $mon . ')[a-z]*\b/u', $lt, $m) || preg_match('/\b(' . $mon . ')[a-z]*\s*(\d{1,2})(?:st|nd|rd|th)?\b/u', $lt, $m2)) {
            if (!empty($m)) { $dd = (int)$m[1]; $mm = $m[2]; } else { $dd = (int)$m2[2]; $mm = $m2[1]; }
            $mi = array_search(substr($mm, 0, 3), ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'], true);
            if ($mi !== false && $dd >= 1 && $dd <= 31) { $y = (int)date('Y', $now); $c = mktime(12, 0, 0, $mi + 1, $dd, $y); if (date('Y-m-d', $c) < date('Y-m-d', $now)) $c = mktime(12, 0, 0, $mi + 1, $dd, $y + 1); if ((int)date('j', $c) === $dd) $d = $c; }
        } elseif (preg_match('#\b(\d{1,2})[/.-](\d{1,2})(?:[/.-](\d{2,4}))?\b#', $lt, $m) && !preg_match('/\d{6,}/', $m[0])) {
            $dd = (int)$m[1]; $mm = (int)$m[2]; $y = isset($m[3]) && $m[3] !== '' ? (int)$m[3] : (int)date('Y', $now); if ($y < 100) $y += 2000;
            if (checkdate($mm, $dd, $y)) { $c = mktime(12, 0, 0, $mm, $dd, $y); if (empty($m[3]) && date('Y-m-d', $c) < date('Y-m-d', $now)) $c = mktime(12, 0, 0, $mm, $dd, $y + 1); $d = $c; }
        }
    }
    if ($d && date('Y-m-d', $d) >= date('Y-m-d', $now) && $d <= strtotime('+366 days', $now)) $o['pref_date'] = date('Y-m-d', $d);
    /* preferred time */
    if (preg_match('/\b([01]?\d|2[0-3])(?:[:.]([0-5]\d))?\s*(am|pm|a\.m\.|p\.m\.)(?![a-z])/u', $lt, $m)) {
        $h = (int)$m[1]; $mi = isset($m[2]) && $m[2] !== '' ? (int)$m[2] : 0; $ap = $m[3][0];
        if ($h >= 1 && $h <= 12) { if ($ap === 'p' && $h < 12) $h += 12; if ($ap === 'a' && $h === 12) $h = 0; $o['pref_time'] = sprintf('%02d:%02d', $h, $mi); }
    } elseif (preg_match('/\b(?:at|@|by|around)\s*([01]?\d|2[0-3]):([0-5]\d)\b/u', $lt, $m)) $o['pref_time'] = sprintf('%02d:%02d', (int)$m[1], (int)$m[2]);
    elseif (preg_match('/\b(morning|afternoon|evening|night|subah|shaam|sham|dopahar)\b|सुबह|शाम|ఉదయం|సాయంత్రం|మధ్యాహ్నం/u', $lt, $m)) {
        $map = ['subah' => 'morning', 'सुबह' => 'morning', 'ఉదయం' => 'morning', 'shaam' => 'evening', 'sham' => 'evening', 'शाम' => 'evening', 'సాయంత్రం' => 'evening', 'dopahar' => 'afternoon', 'మధ్యాహ్నం' => 'afternoon'];
        $o['pref_time'] = $map[$m[0]] ?? $m[0];
    }
    /* service mentioned by name */
    if ($services) {
        $best = null; $bestScore = 0; $tok = bz_tokens($text);
        foreach ($services as $s) {
            $title = mb_strtolower((string)$s['title']);
            if ($title !== '' && mb_strpos($lt, $title) !== false) { $score = 100 + mb_strlen($title); }
            else { $st = bz_tokens($s['title']); $hit = count(array_intersect($st, $tok)); $score = $st && $hit ? $hit / count($st) * 10 : 0; if ($score < 5) $score = 0; }
            if ($score > $bestScore) { $bestScore = $score; $best = $s; }
        }
        if ($best) { $o['service_id'] = (int)$best['id']; $o['service'] = (string)$best['title']; }
    }
    return $o;
}

/* ---------------------------------------------------------------- leads (P0-06): validated, no duplicates, no weaker overwrites */
function bz_lead_upsert(PDO $pdo, array $w, $convoId, array $f){
    $order = ['new' => 0, 'qualified' => 1, 'quoted' => 2, 'booked' => 3, 'won' => 4, 'lost' => 4];
    $name = bzp_clean_name($f['name'] ?? ''); if ($name === '' && !empty($f['name']) && !empty($f['name_exact'])) $name = mb_substr(trim((string)$f['name']), 0, 80);
    $phone = bz_phone($f['phone'] ?? '');
    $email = filter_var(trim((string)($f['email'] ?? '')), FILTER_VALIDATE_EMAIL) ? strtolower(trim((string)$f['email'])) : '';
    $need = mb_substr(trim((string)($f['need'] ?? '')), 0, 255);
    $pd = (string)($f['pref_date'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $pd) || $pd < date('Y-m-d') || $pd > date('Y-m-d', strtotime('+366 days'))) $pd = '';
    $pt = mb_substr(preg_replace('/[^\p{L}\p{N}: ]/u', '', (string)($f['pref_time'] ?? '')), 0, 20);
    $svc = ''; if (!empty($f['service_id'])) { $s = bz_service($pdo, $w['id'], (int)$f['service_id']); if ($s) $svc = mb_substr((string)$s['title'], 0, 200); }
    if ($svc === '' && !empty($f['service'])) $svc = mb_substr(trim((string)$f['service']), 0, 200);
    if ($svc === '' && ($f['stage'] ?? '') === 'booked' && $need !== '') $svc = mb_substr($need, 0, 200);   /* bookings pass the service title as the need */
    $value = isset($f['value']) && $f['value'] !== '' && $f['value'] !== null && is_numeric($f['value']) ? max(0, (int)$f['value']) : null;
    $row = null;
    if ($phone) { $q = $pdo->prepare("SELECT * FROM hv_bzs_leads WHERE ws_id = ? AND phone = ? AND stage NOT IN ('won','lost') ORDER BY id DESC LIMIT 1"); $q->execute([(int)$w['id'], $phone]); $row = $q->fetch() ?: null; }
    if (!$row && $convoId) { $q = $pdo->prepare('SELECT * FROM hv_bzs_leads WHERE ws_id = ? AND convo_id = ? ORDER BY id DESC LIMIT 1'); $q->execute([(int)$w['id'], (int)$convoId]); $row = $q->fetch() ?: null; if ($row && $phone && $row['phone'] && $row['phone'] !== $phone) $row = null; }
    $stage = !empty($f['stage']) && isset($order[$f['stage']]) ? $f['stage'] : ($phone ? 'qualified' : 'new');
    if ($row) {
        $st = ($order[$stage] ?? 0) > ($order[$row['stage']] ?? 0) ? $stage : $row['stage'];
        $set = ['stage' => $st];
        if ($name !== '' && (trim((string)$row['name']) === '' || !empty($f['name_exact']))) $set['name'] = $name;   /* never replace a known name with a guess */
        if ($phone && !$row['phone']) $set['phone'] = $phone;
        if ($email && !$row['email']) $set['email'] = $email;
        if ($need !== '' && (trim((string)$row['need']) === '' || !empty($f['need_strong']))) $set['need'] = $need;
        if ($svc !== '') $set['service'] = $svc;
        if ($pd !== '') $set['pref_date'] = $pd;
        if ($pt !== '') $set['pref_time'] = $pt;
        if ($value !== null) $set['value'] = $value;
        if (!$row['convo_id'] && $convoId) $set['convo_id'] = (int)$convoId;
        $sql = []; $args = []; foreach ($set as $k => $v) { $sql[] = "$k = ?"; $args[] = $v; } $args[] = (int)$row['id'];
        $pdo->prepare('UPDATE hv_bzs_leads SET ' . implode(', ', $sql) . ', updated_at = NOW() WHERE id = ?')->execute($args);
        return (int)$row['id'];
    }
    if (!$phone && !$email && empty($f['allow_anonymous'])) return 0;   /* no contact yet: keep the details on the conversation, not as a lead */
    $pdo->prepare('INSERT INTO hv_bzs_leads (ws_id, convo_id, name, phone, email, need, service, pref_date, pref_time, value, stage, source, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())')
        ->execute([(int)$w['id'], $convoId ?: null, $name ?: null, $phone ?: null, $email ?: null, $need ?: null, $svc ?: null, $pd ?: null, $pt ?: null, $value, $stage, mb_substr((string)($f['source'] ?? 'chat'), 0, 20)]);
    $id = (int)$pdo->lastInsertId();
    bz_use($pdo, $w['id'], 'leads');
    if (!empty($w['cfg']['notify_new_lead']) && $stage !== 'booked') bz_notify($pdo, $w, 'New enquiry: ' . ($name ?: 'a customer') . ($svc || $need ? ' · ' . ($svc ?: mb_substr($need, 0, 60)) : ''),
        trim(($name ?: 'A customer') . ' (' . ($phone ?: ($email ?: 'no phone yet')) . ') asked about ' . ($svc ?: ($need ?: 'your services')) . ($pd ? ', preferred date ' . date('D j M', strtotime($pd)) : '') . ($pt ? ' ' . $pt : '') . '.'), '/business-staging/app/leads/');
    return $id;
}

/* ---------------------------------------------------------------- answering (P0-01 gating + P0-06 extraction) */
function bz_answer(PDO $pdo, array $w, array $c, $text){
    $text = trim(mb_substr((string)$text, 0, 800));
    $x = bzp_extract($text, bz_kb($pdo, $w['id'], 'service'));
    if (!empty($x['phone']) || !empty($x['name']) || !empty($x['email'])) {
        $set = []; $a = [];
        if (!empty($x['phone'])) { $set[] = 'phone = ?'; $a[] = $x['phone']; $c['phone'] = $x['phone']; }
        if (!empty($x['name']) && trim((string)($c['name'] ?? '')) === '') { $set[] = 'name = ?'; $a[] = $x['name']; $c['name'] = $x['name']; }
        if (!empty($x['email']) && empty($c['email'])) { $set[] = 'email = ?'; $a[] = $x['email']; $c['email'] = $x['email']; }
        if ($set) { $a[] = (int)$c['id']; $pdo->prepare('UPDATE hv_bzs_convos SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($a); }
    }
    if ($x) {
        $f = $x + ['need' => mb_substr($text, 0, 200)];
        if (empty($f['phone']) && !empty($c['phone'])) $f['phone'] = $c['phone'];
        if (empty($f['name']) && !empty($c['name'])) $f['name'] = $c['name'];
        bz_lead_upsert($pdo, $w, (int)$c['id'], $f);
    }
    /* Mode A (default): HView native engine. Mode C: external AI only when explicitly enabled for this business. */
    $why = 'Native engine (external AI is not enabled for this business)';
    if ((string)($w['cfg']['ai_mode'] ?? 'native') === 'external') {
        [$ok, $why] = bz_ai_allowed($pdo, $w, $c);
        if ($ok) {
            $GLOBALS['bzs_ai_ctx'] = ['ws' => (int)$w['id'], 'convo' => (int)$c['id']];
            try { $r = bz_answer_ai($pdo, $w, $c, $text); unset($GLOBALS['bzs_ai_ctx']); return $r; }
            catch (Throwable $e) { unset($GLOBALS['bzs_ai_ctx']); error_log('BZ AI: ' . $e->getMessage()); bzp_audit($pdo, $w['id'], 'system', 'ai_error', null, ['convo' => (int)$c['id'], 'error' => mb_substr($e->getMessage(), 0, 200)]); }
        }
    }
    try { $r = nie_reply($pdo, $w, $c, $text); }
    catch (Throwable $e) { error_log('NIE: ' . $e->getMessage()); bzp_audit($pdo, $w['id'], 'system', 'nie_error', null, ['error' => mb_substr($e->getMessage(), 0, 200)]); $r = bz_answer_rules($pdo, $w, $c, $text); }
    /* confirm the details the customer just gave, so they know they were understood */
    $out = $r['nie']['outcome'] ?? '';
    if (!empty($x['phone']) && empty($r['flow']) && $out !== 'handoff') {
        $L = nie_reply_lang(nie_lang($text)); $bits = [];
        if (!empty($x['service'])) $bits[] = $x['service'];
        if (!empty($x['pref_date'])) $bits[] = date('D j M', strtotime($x['pref_date']));
        if (!empty($x['pref_time'])) $bits[] = preg_match('/^\d{2}:\d{2}$/', $x['pref_time']) ? bz_t12($x['pref_time']) : $x['pref_time'];
        $ack = nie_t('ack', $L, ['n' => !empty($c['name']) ? ', ' . $c['name'] : '', 'p' => substr($x['phone'], 0, 5) . ' ' . substr($x['phone'], 5),
            'r' => $bits ? ($L === 'en' ? ' and your request for ' . implode(', ', $bits) : ' (' . implode(', ', $bits) . ')') : '']);
        $r['reply'] = $out === 'unknown' ? $ack : $ack . (trim((string)$r['reply']) !== '' ? "\n\n" . $r['reply'] : '');
    }
    $r['ai_skipped'] = $why;
    return $r;
}

/* ---------------------------------------------------------------- bookings: counters around the existing locked booking */
function bz_book(PDO $pdo, array $w, array $in){
    bz_use($pdo, $w['id'], 'appt_requests');   /* every booking attempt (chat form or AI), successful or not */
    $b = bz_book_legacy($pdo, $w, $in);
    bz_use($pdo, $w['id'], 'bookings');
    return $b;
}
