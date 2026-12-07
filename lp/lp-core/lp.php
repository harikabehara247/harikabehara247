<?php
/* =====================================================================
 * H View service landing pages (r99, 3 Dec 2026)
 * /website-development/  /crm-development/  /erp-development/   (standalone pages, own design)
 * /web  /crm  /erp       short links for posters & reels → page + source
 * /lp/api/ev  /lp/api/lead   tracking + lead form (JSON)
 * /lp/dashboard          → Admin › Landing pages (r100): visits, clicks, WhatsApp, calls, forms, leads, spend → CPC/CPL
 * ===================================================================== */
require_once __DIR__ . '/content.php';
require_once __DIR__ . '/leads.php'; /* r113 lead tracker */

function lp_route(PDO $pdo, $path){
    $p = trim((string)$path, '/');
    if (in_array($p, ['web', 'crm', 'erp'], true)) {
        $s = lp_services()[$p]; $q = $_GET; $src = preg_replace('/[^a-z0-9_-]/', '', strtolower((string)($q['s'] ?? $q['utm_source'] ?? 'shortlink'))) ?: 'shortlink';
        unset($q['s']); $q += ['utm_source' => $src, 'utm_medium' => $q['utm_medium'] ?? 'shortlink'];
        header('Cache-Control: no-store'); header('Location: /' . $s['slug'] . '/?' . http_build_query($q), true, 302); exit;
    }
    if (preg_match('#^(website|crm|erp)-development$#', $p)) {
        if (substr((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), -1) !== '/') { header('Location: /' . $p . '/' . (($qs = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY)) !== '' ? '?' . $qs : ''), true, 301); exit; }
        lp_migrate($pdo); $S = lp_by_slug($p); require_once __DIR__ . '/web2.php'; require_once __DIR__ . '/promo.php';
        ob_start(); $pg = lp2_pick($pdo, $S); if ($pg) lp2_render($pdo, $S, $pg); else lp_render($pdo, $S); $html = ob_get_clean();
        $tag = lp_promo_tag($pdo); if ($tag !== '' && strpos($html, '</body>') !== false) $html = str_replace('</body>', $tag . '</body>', $html);
        echo $html; exit; /* r102 */
    }
    if ($p === 'lp/api/ev') { lp_migrate($pdo); lp_api_ev($pdo); exit; }
    if ($p === 'lp/api/lead') { lp_migrate($pdo); lp_api_lead($pdo); exit; }
    if ($p === 'lp/api/tok') { lp_migrate($pdo); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex'); lp_json(['csrf' => csrf(), 'now' => time()]); }
    if ($p === 'lp/dashboard') { header('Location: /admin/?' . http_build_query(['m' => 'dashboard', 'go' => 'landing-pages'] + array_intersect_key($_GET, array_flip(['tab', 'd', 'svc']))), true, 302); exit; }
    return false;
}
function lp_migrate(PDO $pdo){
    static $done = false; if ($done) return; $done = true;
    if ((string)setting_value($pdo, 'lp_schema', '') === '1') return;
    $cs = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $pdo->exec("CREATE TABLE IF NOT EXISTS hv_lp_events (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, day DATE NOT NULL, svc VARCHAR(8) NOT NULL, ev VARCHAR(24) NOT NULL, detail VARCHAR(80) NULL,
        sid CHAR(16) NOT NULL, vid CHAR(16) NOT NULL, src VARCHAR(40) NOT NULL DEFAULT 'direct', med VARCHAR(40) NULL, cmp VARCHAR(60) NULL, ref VARCHAR(80) NULL, mobile TINYINT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL, INDEX(day, svc, ev), INDEX(sid), INDEX(svc, src)) $cs");
    $pdo->exec("CREATE TABLE IF NOT EXISTS hv_lp_leads (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, svc VARCHAR(8) NOT NULL, name VARCHAR(80) NOT NULL, phone VARCHAR(15) NOT NULL, email VARCHAR(160) NULL,
        business VARCHAR(120) NULL, city VARCHAR(80) NULL, need VARCHAR(120) NULL, budget VARCHAR(40) NULL, message TEXT NULL, via VARCHAR(12) NOT NULL DEFAULT 'form',
        src VARCHAR(40) NULL, med VARCHAR(40) NULL, cmp VARCHAR(60) NULL, sid CHAR(16) NULL, ip_hash CHAR(16) NULL, status VARCHAR(12) NOT NULL DEFAULT 'new', note TEXT NULL,
        created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX(svc, created_at), INDEX(status)) $cs");
    $pdo->exec("CREATE TABLE IF NOT EXISTS hv_lp_spend (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, day DATE NOT NULL, svc VARCHAR(8) NOT NULL, src VARCHAR(40) NOT NULL, amount INT NOT NULL,
        clicks INT NULL, note VARCHAR(120) NULL, created_at DATETIME NOT NULL, INDEX(day, svc)) $cs");
    site_settings_save($pdo, ['lp_schema' => '1']);
}
function lp_phone(PDO $pdo){ $n = preg_replace('/\D/', '', (string)setting_value($pdo, 'wa_display', '')); if (strlen($n) === 10) $n = '91' . $n; return strlen($n) >= 11 ? $n : '917075146751'; }
function lp_ip_hash(){ return substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|lp|' . date('Y-m')), 0, 16); }
function lp_json($d, $code = 200){ http_response_code($code); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
function lp_is_bot(){ return (bool)preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse|facebookexternalhit|whatsapp|curl|wget|python/i', (string)($_SERVER['HTTP_USER_AGENT'] ?? '')); }
function lp_clean($v, $n){ return mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)$v))), 0, $n); }

/* ------------------------------------------------ tracking */
function lp_api_ev(PDO $pdo){
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') lp_json(['ok' => false], 405);
    if (lp_is_bot()) lp_json(['ok' => true, 'bot' => 1]);
    $in = $_POST ?: (json_decode((string)file_get_contents('php://input'), true) ?: []);
    $svc = (string)($in['svc'] ?? ''); if (!isset(lp_services()[$svc])) lp_json(['ok' => false], 400);
    $ev = preg_replace('/[^a-z_]/', '', strtolower((string)($in['e'] ?? ''))); if ($ev === '' || strlen($ev) > 24) lp_json(['ok' => false], 400);
    $sid = preg_replace('/[^a-f0-9]/', '', (string)($in['sid'] ?? '')); $vid = preg_replace('/[^a-f0-9]/', '', (string)($in['vid'] ?? ''));
    if (strlen($sid) !== 16 || strlen($vid) !== 16) lp_json(['ok' => false], 400);
    $q = $pdo->prepare('SELECT COUNT(*) FROM hv_lp_events WHERE sid = ?'); $q->execute([$sid]); if ((int)$q->fetchColumn() > 400) lp_json(['ok' => true, 'cap' => 1]);
    $ref = (string)($in['ref'] ?? ''); $rh = strtolower((string)parse_url($ref, PHP_URL_HOST)); if ($rh === strtolower((string)($_SERVER['HTTP_HOST'] ?? ''))) $rh = 'hview.in';
    $src = strtolower(lp_clean($in['src'] ?? '', 40));
    if ($src === '') $src = $rh === '' ? 'direct' : (preg_match('/google\./', $rh) ? 'google' : (preg_match('/facebook|fb\.|instagram/', $rh) ? (strpos($rh, 'instagram') !== false ? 'instagram' : 'facebook') : (preg_match('/youtube|youtu\.be/', $rh) ? 'youtube' : ($rh === 'hview.in' ? 'hview.in' : $rh))));
    $pdo->prepare('INSERT INTO hv_lp_events (day, svc, ev, detail, sid, vid, src, med, cmp, ref, mobile, created_at) VALUES (CURDATE(),?,?,?,?,?,?,?,?,?,?,NOW())')
        ->execute([$svc, $ev, lp_clean($in['x'] ?? '', 80) ?: null, $sid, $vid, $src, lp_clean($in['med'] ?? '', 40) ?: null, lp_clean($in['cmp'] ?? '', 60) ?: null, $rh ?: null, preg_match('/Mobile|Android|iPhone/i', (string)($_SERVER['HTTP_USER_AGENT'] ?? '')) ? 1 : 0]);
    lp_json(['ok' => true]);
}
/* ------------------------------------------------ leads (form + assistant) */
function lp_api_lead(PDO $pdo){
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') lp_json(['error' => 'POST only'], 405);
    $in = json_decode((string)file_get_contents('php://input'), true); if (!is_array($in)) $in = $_POST;
    $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? ''); if ($origin !== '' && strtolower((string)parse_url($origin, PHP_URL_HOST)) !== strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')))) lp_json(['error' => 'Request refused.'], 403);
    if (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($in['csrf'] ?? ''))) lp_json(['error' => 'Your session expired. Please refresh the page and try again.'], 419);
    if (!empty($in['website']) || (isset($in['t']) && (time() - (int)$in['t']) < 3)) lp_json(['error' => 'Please try again.'], 400); /* honeypot + too-fast bots */
    $svc = (string)($in['svc'] ?? ''); $S = lp_services()[$svc] ?? null; if (!$S) lp_json(['error' => 'Unknown service.'], 400);
    $name = lp_clean($in['name'] ?? '', 80); $phone = preg_replace('/\D/', '', (string)($in['phone'] ?? ''));
    if (strlen($phone) === 12 && substr($phone, 0, 2) === '91') $phone = substr($phone, 2); if (strlen($phone) === 11 && $phone[0] === '0') $phone = substr($phone, 1);
    $email = filter_var(trim((string)($in['email'] ?? '')), FILTER_VALIDATE_EMAIL) ?: null;
    $err = [];
    if (mb_strlen($name) < 2) $err['name'] = 'Please enter your name.';
    if (!preg_match('/^[6-9]\d{9}$/', $phone)) $err['phone'] = 'Please enter a valid 10-digit mobile number.';
    $callNow = false; $slot = null; /* r114: the pop-up books a call: email, requirement, date and a one-hour slot are required */
    if (($in['via'] ?? '') === 'popup') {
        if (!$email) $err['email'] = 'Please enter a valid email address.';
        if (empty($in['biz_ok'])) $err['biz_ok'] = 'Please tick the box to confirm this is a business enquiry, not a wish or greeting.'; /* r115 */
        if (mb_strlen(trim((string)($in['notes'] ?? ''))) < 10) $err['notes'] = 'Please tell us a little about what you need, in a few words.'; /* r116 */
        $cd = (string)($in['call_date'] ?? ''); $ch = (int)($in['call_hour'] ?? 0);
        if (($in['call_hour'] ?? '') === 'now') { $nm = (int)date('G') * 60 + (int)date('i'); if (date('w') !== '0' && $nm >= 600 && $nm < 1125) { $cd = date('Y-m-d'); $ch = (int)date('G'); $callNow = true; } } /* r116: call me now (Mon–Sat, 10:00–18:45) */ $ct = preg_match('/^\d{4}-\d{2}-\d{2}$/', $cd) ? strtotime($cd . ' ' . sprintf('%02d', $ch) . ':00:00') : false;
        if (!$ct || $ch < 10 || $ch > 18) $err['slot'] = 'Please choose a date and time for the call.';
        elseif (date('w', $ct) === '0') $err['slot'] = 'We call Monday to Saturday. Please choose another day.';
        elseif (empty($callNow) && $ct + 3600 <= time() + 600) $err['slot'] = 'That time has already passed. Please choose a later time.';
        elseif ($ct > time() + 16 * 86400) $err['slot'] = 'Please choose a date in the next two weeks.';
        else $slot = !empty($callNow) ? date('Y-m-d H:i:s') : date('Y-m-d H:i:s', $ct);
    }
    if ($err) lp_json(['error' => reset($err), 'fields' => $err], 422);
    $ip = lp_ip_hash(); $q = $pdo->prepare('SELECT COUNT(*) FROM hv_lp_leads WHERE ip_hash = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)'); $q->execute([$ip]);
    if ((int)$q->fetchColumn() >= 5) lp_json(['error' => 'We already have your details. Our team will contact you soon.'], 429);
    $q = $pdo->prepare('SELECT id FROM hv_lp_leads WHERE phone = ? AND svc = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY) LIMIT 1'); $q->execute([$phone, $svc]);
    $dup = (int)$q->fetchColumn();
    $row = [$svc, $name, $phone, $email, lp_clean($in['business'] ?? '', 120) ?: null, lp_clean($in['city'] ?? '', 80) ?: null, lp_clean($in['need'] ?? '', 120) ?: null, lp_clean($in['budget'] ?? '', 40) ?: null,
        mb_substr(trim(strip_tags((string)($in['message'] ?? ''))), 0, 2000) ?: null, in_array($in['via'] ?? '', ['form', 'assistant', 'popup', 'banner'], true) ? $in['via'] : 'form',
        lp_clean($in['src'] ?? '', 40) ?: null, lp_clean($in['med'] ?? '', 40) ?: null, lp_clean($in['cmp'] ?? '', 60) ?: null, preg_replace('/[^a-f0-9]/', '', (string)($in['sid'] ?? '')) ?: null, $ip];
    $slotText = $slot ? (!empty($callNow) ? 'NOW (asked at ' . date('g:i A') . ', call within 15 minutes)' : lp_slot_label($slot)) : '';
    if ($slot) $row[8] = 'Call booked for ' . $slotText . ($row[8] ? "\n" . $row[8] : ''); /* r114 */
    if ($dup) {
        $pdo->prepare('UPDATE hv_lp_leads SET message = CONCAT(COALESCE(message, ""), ?), updated_at = NOW() WHERE id = ?')->execute(["\n\n[again " . date('d M H:i') . '] ' . ($row[8] ?? $row[6] ?? ''), $dup]);
        $id = $dup;
    } else {
        $pdo->prepare('INSERT INTO hv_lp_leads (svc, name, phone, email, business, city, need, budget, message, via, src, med, cmp, sid, ip_hash, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())')->execute($row);
        $id = (int)$pdo->lastInsertId();
        try { lp_leads_migrate($pdo); $pg = lp_clean($in['page'] ?? '', 160); if ($pg !== '') $pdo->prepare('UPDATE hv_lp_leads SET page = ? WHERE id = ?')->execute([$pg, $id]); } catch (Throwable $e) { error_log('LP page: ' . $e->getMessage()); } /* r113 */
        try { require_once dirname(__DIR__) . '/wa-core/lib.php'; if (function_exists('wa_fl_after_lead')) wa_fl_after_lead($pdo, $id); } catch (Throwable $e) { error_log('LP wa: ' . $e->getMessage()); } /* r106 */
        try {
            $f = dirname(__DIR__) . '/admin-core/notify.php'; if (is_file($f)) require_once $f;
            if (function_exists('hv_notify')) hv_notify($pdo, 'lead', '🎯 New ' . $S['short'] . ' lead: ' . $name . ($slot ? ' (call ' . $slotText . ')' : ''), $name . ' · ' . $phone . ($row[4] ? ' · ' . $row[4] : '') . ($row[5] ? ' · ' . $row[5] : '') . ($row[6] ? "\nNeeds: " . $row[6] : '') . ($row[7] ? "\nBudget: " . $row[7] : '') . ($row[8] ? "\n" . mb_substr($row[8], 0, 300) : '') . "\nSource: " . ($row[10] ?: 'direct') . ' · via ' . $row[9] . "\nPlease call within 30 minutes and log the call in the lead tracker.", '/admin/?m=dashboard&go=landing-pages&tab=leads');
        } catch (Throwable $e) { error_log('LP notify: ' . $e->getMessage()); }
    }
    if ($slot) { /* r114: keep the booked time on the lead (shown in the tracker) and confirm it by email */
        try { $pdo->prepare('UPDATE hv_lp_leads SET next_at = ? WHERE id = ?')->execute([$slot, $id]); } catch (Throwable $e) { error_log('LP slot: ' . $e->getMessage()); }
        if (!$dup && $email) register_shutdown_function(function () use ($pdo, $email, $name, $phone, $S, $svc, $slot, $id, $callNow) { try { lp_booking_mail($pdo, $email, $name, $phone, $S + ['key' => $svc], $slot, $id, !empty($callNow) ? 'within the next 15 minutes (today)' : ''); } catch (Throwable $e) { error_log('LP booking mail: ' . $e->getMessage()); } });
    }
    $wa = 'https://wa.me/' . lp_phone($pdo) . '?text=' . rawurlencode('Hi H View 👋 I am ' . $name . '. I just sent an enquiry for ' . $S['wa'] . ' (ref #L' . $id . '). [' . $S['tag'] . ']');
    lp_json(['ok' => true, 'id' => $id, 'wa' => $wa, 'tel' => lp_phone($pdo), 'slot' => $slot ? (!empty($callNow) ? 'within the next 15 minutes' : lp_slot_label($slot)) : null]);
}

/* ------------------------------------------------ page */
function lp_render(PDO $pdo, array $S){
    $k = $S['key']; $all = lp_services(); $ph = lp_phone($pdo); $tel = '+' . $ph; $disp = '+' . substr($ph, 0, 2) . ' ' . substr($ph, 2, 5) . ' ' . substr($ph, 7);
    $base = rtrim((string)setting_value($pdo, 'site_url', 'https://hview.in'), '/'); $url = $base . '/' . $S['slug'] . '/';
    $wa = 'https://wa.me/' . $ph . '?text=' . rawurlencode('Hi H View 👋 I need help with: ' . $S['wa'] . ' (from: ' . $S['name'] . ' page) [' . $S['tag'] . ']');
    $th = $S['theme']; $price = '₹' . number_format($S['price']);
    $kb = []; foreach ($S['faq'] as [$q, $a, $kw]) $kb[] = ['q' => $q, 'a' => $a, 'k' => $kw];
    $cfg = ['svc' => $k, 'name' => $S['name'], 'short' => $S['short'], 'price' => $price, 'wa' => $wa, 'tel' => $tel, 'csrf' => csrf(), 'kb' => $kb, 'need' => $S['need'],
        'others' => array_values(array_map(function ($x) { return ['name' => $x['name'], 'url' => '/' . $x['slug'] . '/']; }, array_filter($all, function ($x) use ($S) { return $x['slug'] !== $S['slug']; })))];
    $ld = ['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'Service', 'name' => $S['name'], 'serviceType' => $S['name'], 'areaServed' => 'IN', 'url' => $url, 'description' => $S['desc'],
            'provider' => ['@type' => 'Organization', 'name' => 'H View', 'url' => $base . '/', 'telephone' => $tel],
            'offers' => ['@type' => 'Offer', 'priceCurrency' => 'INR', 'price' => (string)$S['price'], 'description' => 'Starting price']],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(function ($f) { return ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]]; }, $S['faq'])]]];
    header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
    $v = '?v=' . (is_file(dirname(__DIR__) . '/assets/lp/lp.js') ? filemtime(dirname(__DIR__) . '/assets/lp/lp.js') : '1');
    $vc = '?v=' . (is_file(dirname(__DIR__) . '/assets/lp/lp.css') ? filemtime(dirname(__DIR__) . '/assets/lp/lp.css') : '1');
?><!doctype html>
<html lang="en-IN" class="lp lp-<?=e($k)?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?=e($S['title'])?></title>
<meta name="description" content="<?=e($S['desc'])?>"><link rel="canonical" href="<?=e($url)?>">
<meta property="og:type" content="website"><meta property="og:title" content="<?=e($S['title'])?>"><meta property="og:description" content="<?=e($S['desc'])?>"><meta property="og:url" content="<?=e($url)?>"><meta property="og:site_name" content="H View">
<meta name="twitter:card" content="summary_large_image"><meta name="theme-color" content="#0a0f2c">
<link rel="icon" type="image/png" sizes="32x32" href="/uploads/2026/05/cropped-square-icon-32x32.png"><link rel="apple-touch-icon" href="/uploads/2026/05/cropped-square-icon-180x180.png">
<link rel="preload" href="/assets/fonts/dm-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<style>@font-face{font-family:'DM Sans';font-style:normal;font-display:swap;font-weight:100 1000;src:url(/assets/fonts/dm-sans-latin-wght-normal.woff2) format('woff2')}@font-face{font-family:'Inter';font-style:normal;font-display:swap;font-weight:100 900;src:url(/assets/fonts/inter-latin-wght-normal.woff2) format('woff2')}
:root{--a1:<?=e($th[0])?>;--a2:<?=e($th[1])?>;--a3:<?=e($th[2])?>}</style>
<link rel="stylesheet" href="/assets/lp/lp.css<?=$vc?>">
<script type="application/ld+json"><?=json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)?></script>
</head>
<body>
<a class="lp-skip" href="#main">Skip to content</a><div class="lp-progress" data-lp-progress aria-hidden="true"></div>
<header class="lp-top" data-lp-top>
  <a class="lp-logo" href="/" aria-label="H View home"><img class="lp-logo-mark" src="/uploads/2026/05/cropped-square-icon-180x180.png" alt="" width="36" height="36"><span><b>H View</b><small>Digital Solutions</small></span></a>
  <nav class="lp-nav" aria-label="Page sections"><a href="#features">Features</a><a href="#process">How it works</a><a href="#pricing">Pricing</a><a href="#faq">FAQ</a></nav>
  <div class="lp-top-cta"><a class="lp-call-link" href="tel:<?=e($tel)?>" data-lp-ev="call" data-x="top"><?=lp_icon('call')?><span><?=e($disp)?></span></a><a class="lp-btn lp-btn-sm" href="#quote" data-lp-ev="cta" data-x="top">Get free quote</a></div>
</header>
<main id="main">
<section class="lp-hero">
  <div class="lp-hero-bg" aria-hidden="true"><canvas data-lp-stars></canvas><span class="lp-spot" data-lp-spot></span><i class="b1"></i><i class="b2"></i><i class="b3"></i><span class="lp-grid"></span></div>
  <div class="lp-wrap lp-hero-in">
    <div class="lp-hero-copy">
      <p class="lp-pill" data-r><span class="lp-dot"></span><?=e($S['eyebrow'])?> · starting from <b><?=e($price)?></b></p>
      <h1 data-r><?php foreach ($S['h1'] as $i => $line): ?><span class="<?=$i === 1 ? 'lp-grad' : ''?>"><?=e($line)?></span><?php endforeach ?></h1>
      <p class="lp-sub" data-r><?=e($S['sub'])?></p>
      <ul class="lp-chips" data-r><?php foreach ($S['chips'] as $c): ?><li><?=lp_icon('check')?><?=e($c)?></li><?php endforeach ?></ul>
      <div class="lp-cta-row" data-r>
        <a class="lp-btn lp-btn-lg lp-shine" href="#quote" data-lp-ev="cta" data-x="hero">Get a free quote <?=lp_icon('arrow')?></a>
        <a class="lp-btn lp-btn-lg lp-btn-wa" href="<?=e($wa)?>" target="_blank" rel="noopener" data-lp-ev="wa" data-x="hero"><?=lp_icon('wa')?> WhatsApp us</a>
      </div>
      <p class="lp-trust" data-r><?=lp_icon('shield')?> Free consultation · Written quote before work starts · Mon–Sat, 10 am–7 pm</p>
    </div>
    <div class="lp-hero-art" data-r aria-hidden="true"><span class="lp-orbit"></span><?=lp_mock($S['mock'])?><?php foreach (lp_floats($k) as $i => $fl): ?><span class="lp-tag lp-tag-<?=$i?>"><?=e($fl)?></span><?php endforeach ?></div>
  </div>
  <div class="lp-marquee" aria-label="Industries we build for"><div class="lp-marquee-in"><?php for ($r = 0; $r < 2; $r++) foreach ($S['industries'] as $ind): ?><span><?=e($ind)?></span><?php endforeach ?></div></div>
</section>

<section class="lp-sec lp-pains"><div class="lp-wrap">
  <p class="lp-kicker" data-r>Sound familiar?</p><h2 data-r>Problems we solve every week</h2>
  <div class="lp-pain-grid"><?php foreach ($S['pains'] as $i => [$ic, $h, $t]): ?><article class="lp-pain" data-r style="--d:<?=$i * 90?>ms"><span class="lp-emoji" aria-hidden="true"><?=$ic?></span><h3><?=e($h)?></h3><p><?=e($t)?></p></article><?php endforeach ?></div>
</div></section>

<section class="lp-sec lp-dark" id="features"><div class="lp-wrap">
  <p class="lp-kicker" data-r>What you get</p><h2 data-r>Everything your business needs, <span class="lp-grad">built in</span></h2>
  <div class="lp-feat-grid"><?php foreach ($S['features'] as $i => [$ic, $h, $t]): ?><article class="lp-feat" data-r data-tilt style="--d:<?=($i % 3) * 90?>ms"><span class="lp-feat-ic" aria-hidden="true"><?=$ic?></span><h3><?=e($h)?></h3><p><?=e($t)?></p></article><?php endforeach ?></div>
</div></section>

<section class="lp-sec" id="process"><div class="lp-wrap">
  <p class="lp-kicker" data-r>How it works</p><h2 data-r>From first call to launch in <span class="lp-grad">4 clear steps</span></h2>
  <ol class="lp-steps" data-steps><?php foreach ($S['process'] as $i => [$h, $t]): ?><li data-r style="--d:<?=$i * 120?>ms"><span class="lp-step-n"><?=$i + 1?></span><h3><?=e($h)?></h3><p><?=e($t)?></p></li><?php endforeach ?></ol>
</div></section>

<section class="lp-sec lp-soft" id="pricing"><div class="lp-wrap">
  <p class="lp-kicker" data-r>Pricing</p><h2 data-r>Simple, honest pricing</h2><p class="lp-lead" data-r>Starting prices exclude domain, hosting and third-party fees. You get a written quote before any work starts.</p>
  <div class="lp-price-grid"><?php foreach ($S['packages'] as $i => [$h, $p, $per, $items, $best]): ?>
    <article class="lp-price<?=$best ? ' is-best' : ''?>" data-r style="--d:<?=$i * 90?>ms"><?php if ($best): ?><span class="lp-ribbon">Most popular</span><?php endif ?>
      <h3><?=e($h)?></h3><p class="lp-amt"><b><?=e($p)?></b><small><?=e($per)?></small></p>
      <ul><?php foreach ($items as $it): ?><li><?=lp_icon('check')?><?=e($it)?></li><?php endforeach ?></ul>
      <a class="lp-btn <?=$best ? 'lp-shine' : 'lp-btn-ghost'?>" href="#quote" data-lp-ev="cta" data-x="price-<?=$i?>" data-need="<?=e($h)?>">Get a quote</a></article>
  <?php endforeach ?></div>
  <p class="lp-proof" data-r><a href="<?=e($S['proof']['href'])?>" data-lp-ev="proof"><?=e($S['proof']['label'])?> <?=lp_icon('arrow')?></a></p>
</div></section>

<section class="lp-sec lp-dark lp-quote" id="quote"><div class="lp-wrap lp-quote-in">
  <div class="lp-quote-copy" data-r>
    <p class="lp-kicker">Free consultation</p><h2>Tell us what you need. <span class="lp-grad">Get a clear quote.</span></h2>
    <ul class="lp-ticks"><li><?=lp_icon('check')?>A real person calls you, Mon–Sat, 10 am–7 pm</li><li><?=lp_icon('check')?>Written scope, timeline and price</li><li><?=lp_icon('check')?>No obligation, no spam</li></ul>
    <div class="lp-alt"><a class="lp-btn lp-btn-wa" href="<?=e($wa)?>" target="_blank" rel="noopener" data-lp-ev="wa" data-x="form-side"><?=lp_icon('wa')?> Prefer WhatsApp?</a><a class="lp-btn lp-btn-ghost lp-on-dark" href="tel:<?=e($tel)?>" data-lp-ev="call" data-x="form-side"><?=lp_icon('call')?> Call <?=e($disp)?></a></div>
  </div>
  <form class="lp-form" data-lp-form novalidate data-r>
    <h3><?=e($S['short'])?> enquiry</h3>
    <div class="lp-f2"><label>Your name *<input name="name" autocomplete="name" required maxlength="80"></label><label>Mobile number *<input name="phone" type="tel" inputmode="numeric" autocomplete="tel" required maxlength="14" placeholder="10-digit number"></label></div>
    <div class="lp-f2"><label>Business name<input name="business" autocomplete="organization" maxlength="120"></label><label>City<input name="city" autocomplete="address-level2" maxlength="80"></label></div>
    <label>What do you need?<select name="need"><option value="">Choose one</option><?php foreach ($S['need'] as $n): ?><option><?=e($n)?></option><?php endforeach ?></select></label>
    <label>Budget (optional)<select name="budget"><option value="">Not sure yet</option><option>Up to ₹<?=number_format($S['price'])?></option><option>₹<?=number_format($S['price'])?>–₹<?=number_format($S['price'] * 3)?></option><option>Above ₹<?=number_format($S['price'] * 3)?></option></select></label>
    <label>Anything else? (optional)<textarea name="message" rows="3" maxlength="2000" placeholder="Pages, features, deadline, reference websites…"></textarea></label>
    <label class="lp-hp" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
    <button class="lp-btn lp-btn-lg lp-shine lp-block" type="submit">Get my free quote <?=lp_icon('arrow')?></button>
    <p class="lp-form-note">By sending, you agree that H View may contact you by phone or WhatsApp about this enquiry.</p>
    <p class="lp-form-msg" role="status" aria-live="polite"></p>
  </form>
</div></section>

<section class="lp-sec" id="faq"><div class="lp-wrap lp-narrow">
  <p class="lp-kicker" data-r>Questions</p><h2 data-r>Frequently asked questions</h2>
  <div class="lp-faq"><?php foreach ($S['faq'] as $i => [$q, $a]): ?><details data-r<?=$i === 0 ? ' open' : ''?>><summary data-lp-ev="faq" data-x="<?=e(mb_substr($q, 0, 60))?>"><?=e($q)?><span aria-hidden="true">+</span></summary><p><?=e($a)?></p></details><?php endforeach ?></div>
  <p class="lp-center" data-r>Still have a question? <button type="button" class="lp-link" data-lp-agent-open>Ask our assistant</button></p>
</div></section>

<section class="lp-final"><div class="lp-wrap lp-final-in" data-r>
  <h2>Ready to grow with <span class="lp-grad"><?=e($S['short'])?></span> that works?</h2><p>Starting from <b><?=e($price)?></b>. Free consultation, written quote.</p>
  <div class="lp-cta-row lp-center-row"><a class="lp-btn lp-btn-lg lp-shine" href="#quote" data-lp-ev="cta" data-x="final">Get a free quote</a><a class="lp-btn lp-btn-lg lp-btn-wa" href="<?=e($wa)?>" target="_blank" rel="noopener" data-lp-ev="wa" data-x="final"><?=lp_icon('wa')?> WhatsApp us</a></div>
</div></section>
</main>
<footer class="lp-foot"><div class="lp-wrap lp-foot-in">
  <p><b>H View</b> · Digital Solutions · <a href="tel:<?=e($tel)?>"><?=e($disp)?></a> · Mon–Sat, 10 am–7 pm</p>
  <nav aria-label="Our services"><?php foreach ($all as $x): ?><a href="/<?=e($x['slug'])?>/"<?=$x['slug'] === $S['slug'] ? ' aria-current="page"' : ''?>><?=e($x['name'])?></a><?php endforeach ?><a href="/digital-solutions/">All services</a><a href="/privacy-policy/">Privacy</a><a href="/">hview.in</a></nav>
  <p class="lp-small">© <?=date('Y')?> H View. Prices are starting prices in INR and exclude third-party fees.</p>
</div></footer>

<div class="lp-float"><button type="button" class="lp-fab lp-fab-agent" data-lp-agent-open aria-label="Ask the H View assistant"><span aria-hidden="true">✦</span><em>Ask us anything</em></button>
<a class="lp-fab lp-fab-wa" href="<?=e($wa)?>" target="_blank" rel="noopener" data-lp-ev="wa" data-x="float" aria-label="WhatsApp us about <?=e($S['short'])?>"><?=lp_icon('wa')?><em>WhatsApp about <?=e($S['short'])?></em></a></div>
<nav class="lp-mbar" aria-label="Quick actions"><a href="tel:<?=e($tel)?>" data-lp-ev="call" data-x="mbar"><?=lp_icon('call')?>Call</a><a href="<?=e($wa)?>" target="_blank" rel="noopener" data-lp-ev="wa" data-x="mbar"><?=lp_icon('wa')?>WhatsApp</a><a href="#quote" class="is-pri" data-lp-ev="cta" data-x="mbar">Free quote</a></nav>
<script>window.LP=<?=json_encode($cfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)?>;</script>
<script src="/assets/lp/lp.js<?=$v?>" defer></script>
</body></html><?php
}

function lp_floats($k){
    $m = ['web' => ['⚡ Speed-optimised', '📱 Mobile-first design', '🔍 SEO-ready pages'], 'crm' => ['🔔 Follow-up due today', '🏆 Deal won', '📊 Pipeline updated'], 'erp' => ['🧾 GST invoice ready', '📦 Low-stock alert', '💰 Payment received']];
    return $m[$k] ?? [];
}
function lp_icon($n){
    $p = ['check' => '<path d="M5 12.5 10 17 19 7"/>', 'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>', 'shield' => '<path d="M12 3 4 6v6c0 4.4 3.4 8.3 8 9 4.6-.7 8-4.6 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'call' => '<path d="M6.6 10.8a15.2 15.2 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z" fill="currentColor" stroke="none"/>'];
    if ($n === 'wa') return '<svg class="lp-i" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.9 11.9 0 0 0 4.6 4c1.7.7 2.4.8 3.2.6a2.8 2.8 0 0 0 1.8-1.3 2.3 2.3 0 0 0 .2-1.3c-.1-.1-.3-.2-.5-.3z"/></svg>';
    return '<svg class="lp-i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}
/* animated product illustrations (sample data, marked as such) */
function lp_mock($m){
    if ($m === 'web') return '<div class="mk mk-web"><div class="mk-win"><div class="mk-bar"><i></i><i></i><i></i><span>yourbusiness.in</span></div>
        <div class="mk-page"><div class="mk-nav"><b></b><span></span><span></span><span></span><em>Enquire</em></div>
        <div class="mk-hero"><div><b class="w80"></b><b class="w60"></b><span class="w90"></span><span class="w70"></span><em class="mk-cta">Book on WhatsApp</em></div><div class="mk-img"></div></div>
        <div class="mk-cards"><i></i><i></i><i></i></div></div><span class="mk-cursor"></span></div>
        <div class="mk-phone"><div class="mk-phone-in"><b></b><span></span><span></span><i></i><em>WhatsApp</em></div></div>
        <div class="mk-toast"><span>💬</span><div><b>New enquiry</b><small>Priya · “Do you deliver?”</small></div></div>
        <div class="mk-badge mk-speed"><b>98</b><small>Speed</small></div><p class="mk-note">Illustration</p></div>';
    if ($m === 'crm') return '<div class="mk mk-crm"><div class="mk-win"><div class="mk-bar"><i></i><i></i><i></i><span>Sales pipeline</span></div>
        <div class="mk-kpis"><div><small>New leads</small><b data-count="24">0</b></div><div><small>Follow-ups today</small><b data-count="9">0</b></div><div><small>Won this month</small><b data-count="12">0</b></div></div>
        <div class="mk-board"><div class="mk-col"><h4>New</h4><div class="mk-card c1"><b>Rahul S.</b><small>Website form</small></div><div class="mk-card"><b>Meena K.</b><small>WhatsApp</small></div><div class="mk-card"><b>Arjun P.</b><small>Call</small></div></div>
        <div class="mk-col"><h4>Contacted</h4><div class="mk-card"><b>Sneha R.</b><small>Quote sent</small></div><div class="mk-card c2"><b>Vikram T.</b><small>Call at 4 pm</small></div></div>
        <div class="mk-col mk-won"><h4>Won</h4><div class="mk-card"><b>Anita M.</b><small>₹48,000</small></div></div></div></div>
        <div class="mk-toast"><span>🔔</span><div><b>Follow-up due</b><small>Call Vikram T. at 4:00 pm</small></div></div><p class="mk-note">Illustration · sample data</p></div>';
    return '<div class="mk mk-erp"><div class="mk-win"><div class="mk-bar"><i></i><i></i><i></i><span>Owner dashboard</span></div>
        <div class="mk-kpis"><div><small>Today\'s sales</small><b>₹<span data-count="84250">0</span></b></div><div><small>Due from customers</small><b>₹<span data-count="126400">0</span></b></div><div><small>Low stock items</small><b data-count="3">0</b></div></div>
        <div class="mk-erp-grid"><div class="mk-inv"><h4>Tax invoice <small>INV-0482</small></h4><p><span>Steel pipe 2"</span><b>₹18,400</b></p><p><span>Elbow joints ×40</span><b>₹3,200</b></p><p><span>PVC fittings</span><b>₹5,600</b></p><p class="mk-gst"><span>CGST 9% + SGST 9%</span><b>₹4,896</b></p><p class="mk-tot"><span>Total</span><b>₹32,096</b></p></div>
        <div class="mk-stock"><h4>Stock</h4><p><span>Pipes</span><i style="--w:82%"></i></p><p><span>Joints</span><i style="--w:56%"></i></p><p class="low"><span>Fittings</span><i style="--w:14%"></i></p><p><span>Valves</span><i style="--w:68%"></i></p></div></div></div>
        <div class="mk-toast"><span>🧾</span><div><b>Invoice shared</b><small>on WhatsApp · ₹32,096</small></div></div><p class="mk-note">Illustration · sample data</p></div>';
}

/* r114: "Tue 8 Dec, 11 am – 12 pm" */
function lp_slot_label($slot){
    $t = strtotime((string)$slot); if (!$t) return '';
    $h = function ($x) { $x = (int)$x % 24; return ($x % 12 ?: 12) . ($x < 12 ? ' am' : ' pm'); };
    return date('D j M', $t) . ', ' . $h(date('G', $t)) . ' – ' . $h((int)date('G', $t) + 1);
}
/* r114: confirmation email to the person who booked the call */
function lp_booking_mail(PDO $pdo, $email, $name, $phone, array $S, $slot, $id, $whenText = ''){
    $f = dirname(__DIR__) . '/admin-core/mailer.php'; if (!is_file($f)) return; require_once $f;
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    $first = trim(strtok(trim((string)$name), ' ') ?: (string)$name); $when = $whenText !== '' ? $whenText : lp_slot_label($slot);
    $what = ['web' => 'a website for your business', 'crm' => 'CRM software', 'erp' => 'ERP and billing software'][$S['key'] ?? ''] ?? 'our digital services';
    $tel = '+91 ' . substr($phone, 0, 5) . ' ' . substr($phone, 5);
    $inner = '<p>Hello ' . e($first) . ',</p>'
        . '<p>Thank you for booking a call with H View Digital Solutions about ' . e($what) . '.</p>'
        . '<p style="padding:14px 16px;border-radius:12px;background:#f4f5fb"><b>Your call:</b> ' . e($when) . '<br><b>We will call you on:</b> ' . e($tel) . '<br><b>Reference:</b> #L' . (int)$id . '</p>'
        . '<p>On the call we will understand your requirement, and then share a clear, written quote. There is no charge for the call.</p>'
        . '<p>If you need another time, reply to this email or WhatsApp us on +91 70751 46751 (Monday to Saturday, 10 am to 7 pm).</p>'
        . '<p>Regards,<br>Harika<br>H View Digital Solutions</p>';
    $subject = 'Your call with H View is booked: ' . $when;
    $html = function_exists('hv_email_layout') ? hv_email_layout($pdo, $subject, $inner, null, 'member') : $inner;
    hv_send_now($pdo, $email, $subject, $html, trim(strip_tags(str_replace(['<br>', '</p>'], "\n", $inner))));
}
