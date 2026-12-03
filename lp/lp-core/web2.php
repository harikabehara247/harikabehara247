<?php
/* =====================================================================
 * Website development page, light design (r101, 3 Dec 2026).
 * The body is a normal page in Admin › Pages (slug website-development) and can be edited there in source mode.
 * This file wraps it with the header, footer, icons, SEO and the form/assistant/tracking config used by assets/lp/lp.js.
 * Published page → live at /website-development/. Draft → admins can preview at /website-development/?preview=1
 * ===================================================================== */

function lp2_page(PDO $pdo, $slug){
    try { $q = $pdo->prepare('SELECT * FROM hv_pages WHERE slug = ? LIMIT 1'); $q->execute([$slug]); return $q->fetch(PDO::FETCH_ASSOC) ?: null; } catch (Throwable $e) { return null; }
}
/* Which pages use the new design: returns the hv_pages row to render, or null for the classic design */
function lp2_pick(PDO $pdo, array $S){
    if (!in_array($S['key'], ['web', 'crm', 'erp'], true)) return null;
    $row = lp2_page($pdo, $S['slug']); if (!$row || trim((string)$row['content']) === '') return null;
    if ($row['status'] === 'published') return $row;
    if (isset($_GET['preview']) && function_exists('is_admin') && is_admin()) return $row;
    return null;
}

function lp2_icons(){
    $p = [
        'mobile' => '<rect x="7" y="2.5" width="10" height="19" rx="2.2"/><path d="M11 18.2h2"/>',
        'users' => '<circle cx="9" cy="8" r="3.3"/><path d="M3.2 20c0-3.3 2.6-5.8 5.8-5.8s5.8 2.5 5.8 5.8"/><circle cx="17.2" cy="9" r="2.4"/><path d="M16.4 14.3c2.6.3 4.4 2.4 4.4 5.2"/>',
        'bars' => '<path d="M3.5 20.5h17"/><path d="M7 16.5v-4"/><path d="M12 16.5V8"/><path d="M17 16.5V4.5"/>',
        'arrow' => '<path d="M5 12h14"/><path d="M13 6l6 6-6 6"/>',
        'wa' => '<path fill="currentColor" stroke="none" d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/>',
        'devices' => '<rect x="2.5" y="4.5" width="14" height="10" rx="1.6"/><path d="M6 18h7"/><path d="M9.5 14.5V18"/><rect x="16.5" y="9" width="5" height="10.5" rx="1.3"/>',
        'link' => '<path d="M10 14a4.5 4.5 0 0 0 6.4 0l3-3a4.5 4.5 0 0 0-6.4-6.4l-1 1"/><path d="M14 10a4.5 4.5 0 0 0-6.4 0l-3 3a4.5 4.5 0 0 0 6.4 6.4l1-1"/>',
        'search' => '<circle cx="11" cy="11" r="6.8"/><path d="M20.5 20.5l-4.6-4.6"/>',
        'check' => '<path d="M5 12.6l4.4 4.4L19.2 7.2"/>',
        'store' => '<path d="M3.5 9.5l1.6-5h13.8l1.6 5"/><path d="M3.5 9.5h17a2.8 2.8 0 0 1-5.6 0 2.8 2.8 0 0 1-5.8 0 2.8 2.8 0 0 1-5.6 0z"/><path d="M5 12.5V20h14v-7.5"/><path d="M10 20v-4.5h4V20"/>',
        'cross' => '<path d="M9.3 3.5h5.4v5.8h5.8v5.4h-5.8v5.8H9.3v-5.8H3.5V9.3h5.8z"/>',
        'cap' => '<path d="M2.5 9.3L12 4.5l9.5 4.8-9.5 4.8z"/><path d="M6.3 11.3v4.6c0 1.5 2.6 3 5.7 3s5.7-1.5 5.7-3v-4.6"/><path d="M21.5 9.3v4.7"/>',
        'food' => '<path d="M7 3v8"/><path d="M4.2 3v4.8a2.8 2.8 0 0 0 5.6 0V3"/><path d="M7 11v10"/><path d="M17.5 3c-2 1.1-3 3.6-3 6.6V14h3v7"/>',
        'rocket' => '<path d="M5.5 15.5c-1.5 1-2 3.6-2 5 1.4 0 4-.5 5-2"/><path d="M9.3 15.2L8.8 14.7C9.5 9.6 13 5 20.6 3.4c.4 1.9-.1 9.5-6 11.8z"/><circle cx="15.3" cy="8.7" r="1.6"/><path d="M8.8 14.7l-3-3 3.2-1.9M14.7 15.2l-1.9 3.2-3-3"/>',
        'building' => '<path d="M4 21V5.5l8-3V21"/><path d="M12 8.5h8V21"/><path d="M7 8h2M7 12h2M7 16h2M15 12h2M15 16h2"/><path d="M2.5 21h19"/>',
        'scissors' => '<circle cx="6" cy="6.5" r="2.8"/><circle cx="6" cy="17.5" r="2.8"/><path d="M8.3 8.2L20 19M8.3 15.8L20 5"/>',
        'book' => '<path d="M4 4.5h5.5A2.5 2.5 0 0 1 12 7v13a2.2 2.2 0 0 0-2.2-2.2H4z"/><path d="M20 4.5h-5.5A2.5 2.5 0 0 0 12 7v13a2.2 2.2 0 0 1 2.2-2.2H20z"/>',
        'factory' => '<path d="M3 21V10.5l5.5 3.5v-3.5L14 14V6.5l7 3V21z"/><path d="M7 17.5h2M12 17.5h2M17 17.5h1"/>',
        'plane' => '<path d="M21 4.5L3 11.3l6.7 2.4 2.4 6.8z"/><path d="M9.7 13.7L21 4.5"/>',
        'monitor' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8.5 20h7"/><path d="M12 16v4"/>',
        'cart' => '<circle cx="9.5" cy="19.5" r="1.4"/><circle cx="17.5" cy="19.5" r="1.4"/><path d="M2.5 3.5h2.8l2.4 11.5h11.1l1.9-7.8H6.3"/>',
        'layers' => '<path d="M12 3.5l9 4.8-9 4.8-9-4.8z"/><path d="M3 12.3l9 4.8 9-4.8"/><path d="M3 16.2l9 4.8 9-4.8"/>',
        'calendar' => '<rect x="3.5" y="5" width="17" height="15.5" rx="2.2"/><path d="M3.5 10h17"/><path d="M8 3v4M16 3v4"/><path d="M8 14h2M14 14h2M8 17h2"/>',
        'refresh' => '<path d="M19.8 11a7.9 7.9 0 0 0-14.3-4.3L3.5 9"/><path d="M3.5 4v5h5"/><path d="M4.2 13a7.9 7.9 0 0 0 14.3 4.3l2-2.3"/><path d="M20.5 20v-5h-5"/>',
        'plug' => '<path d="M9 7.5V3M15 7.5V3"/><path d="M6.5 7.5h11v3.8a5.5 5.5 0 0 1-11 0z"/><path d="M12 16.8V21"/>',
        'left' => '<path d="M15 5l-7 7 7 7"/>', 'right' => '<path d="M9 5l7 7-7 7"/>',
        'chat' => '<path d="M4 5h16v11H9.5L4 20z"/><path d="M8.5 10.5h.01M12 10.5h.01M15.5 10.5h.01"/>',
        'layout' => '<rect x="3.5" y="3.5" width="17" height="17" rx="2.2"/><path d="M3.5 9h17"/><path d="M9.5 20.5V9"/>',
        'code' => '<path d="M8 7l-5 5 5 5"/><path d="M16 7l5 5-5 5"/><path d="M13.5 4.5l-3 15"/>',
        'bolt' => '<path d="M13.3 2.5L4.5 13.6h6.8l-1 7.9 8.8-11.1h-6.8z"/>',
        'edit' => '<path d="M4 20h4.2L19.5 8.7l-4.2-4.2L4 15.8z"/><path d="M13.5 6.3l4.2 4.2"/>',
        'headset' => '<path d="M4 14.5v-2a8 8 0 0 1 16 0v2"/><path d="M4 14h3.3v6H5.2A1.2 1.2 0 0 1 4 18.8z"/><path d="M20 14h-3.3v6h2.1a1.2 1.2 0 0 0 1.2-1.2z"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.4 8.1-8 9.2C7.4 20.1 4 17 4 12V6z"/><path d="M8.8 12.2l2.2 2.2 4.3-4.4"/>',
        'phone' => '<path d="M5 3.5h3.5l1.8 4.5-2.3 1.4a11 11 0 0 0 6.6 6.6l1.4-2.3 4.5 1.8V19a1.6 1.6 0 0 1-1.7 1.6C11 20.1 3.9 13 3.4 5.2A1.6 1.6 0 0 1 5 3.5z"/>',
        'clock' => '<circle cx="12" cy="12" r="8.8"/><path d="M12 7v5.2l3.3 2"/>',
        'lock' => '<rect x="4.5" y="10.5" width="15" height="10" rx="2"/><path d="M8 10.5V7.8a4 4 0 0 1 8 0v2.7"/>',
        'spark' => '<path d="M12 3l1.9 5.6L19.5 10.5l-5.6 1.9L12 18l-1.9-5.6L4.5 10.5l5.6-1.9z"/><path d="M19 16.5l.8 2.2 2.2.8-2.2.8-.8 2.2-.8-2.2-2.2-.8 2.2-.8z"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>', 'close' => '<path d="M6 6l12 12M18 6L6 18"/>', 'chev' => '<path d="M6 9l6 6 6-6"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3.5 6.5l8.5 6.5 8.5-6.5"/>',
        'tag' => '<path d="M3.5 12.2V4.5a1 1 0 0 1 1-1h7.7l8.3 8.3a1.4 1.4 0 0 1 0 2l-6.7 6.7a1.4 1.4 0 0 1-2 0z"/><circle cx="8" cy="8" r="1.5"/>',
        'doc' => '<path d="M6 2.5h8.5l4 4V21.5H6z"/><path d="M14.5 2.5v4h4"/><path d="M9 11h7M9 14.5h7M9 18h4"/>',
        'box' => '<path d="M3.5 7.5L12 3l8.5 4.5v9L12 21l-8.5-4.5z"/><path d="M3.5 7.5L12 12l8.5-4.5"/><path d="M12 12v9"/>',
        'truck' => '<path d="M2.5 6h11v10h-11z"/><path d="M13.5 9.5h4l3 3.5V16h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
        'rupee' => '<path d="M7 4.5h10M7 9h10"/><path d="M9 4.5c3.5 0 5 1.8 5 4.5s-2 4.5-5 4.5H7l7.5 7"/>',
        'chart' => '<path d="M3.5 20.5h17"/><path d="M5 16l4.5-5 3.5 3 6-7"/><path d="M15 7h4v4"/>',
        'branch' => '<rect x="3" y="3" width="7" height="6" rx="1.5"/><rect x="14" y="15" width="7" height="6" rx="1.5"/><rect x="3" y="15" width="7" height="6" rx="1.5"/><path d="M6.5 9v6M6.5 12h11v3"/>',
        'bell' => '<path d="M6 16.5V11a6 6 0 0 1 12 0v5.5l1.5 2h-15z"/><path d="M10 20.5a2 2 0 0 0 4 0"/>',
        'trophy' => '<path d="M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M7 6H4v1.5A3.5 3.5 0 0 0 7.5 11M17 6h3v1.5a3.5 3.5 0 0 1-3.5 3.5"/><path d="M12 14v3.5M8.5 20.5h7M9.5 17.5h5v3h-5z"/>',
        'download' => '<path d="M12 3.5v11"/><path d="M7.5 10l4.5 4.5 4.5-4.5"/><path d="M4 16.5v3h16v-3"/>',
        'pin' => '<path d="M12 21s-6.5-6.2-6.5-11.2a6.5 6.5 0 0 1 13 0C18.5 14.8 12 21 12 21z"/><circle cx="12" cy="9.8" r="2.3"/>',
    ];
    $o = '<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>';
    foreach ($p as $k => $d) $o .= '<symbol id="i-' . $k . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $d . '</symbol>';
    return $o . '</defs></svg>';
}
function lp2_ic($n, $c = 'ic'){ return '<svg class="' . $c . '" aria-hidden="true"><use href="#i-' . $n . '"/></svg>'; }

function lp2_render(PDO $pdo, array $S, array $page){
    $k = $S['key']; $all = lp_services(); $ph = lp_phone($pdo); $tel = '+' . $ph; $disp = '+' . substr($ph, 0, 2) . ' ' . substr($ph, 2, 5) . ' ' . substr($ph, 7);
    $base = rtrim((string)setting_value($pdo, 'site_url', 'https://hview.in'), '/'); $url = $base . '/' . $S['slug'] . '/';
    $wa = 'https://wa.me/' . $ph . '?text=' . rawurlencode('Hi H View 👋 I need help with: ' . $S['wa'] . ' (from: ' . $S['name'] . ' page) [' . $S['tag'] . ']');
    $title = trim((string)($page['seo_title'] ?? '')) ?: $S['title']; $desc = trim((string)($page['seo_description'] ?? '')) ?: $S['desc'];
    $kb = []; foreach ($S['faq'] as [$q, $a, $kw]) $kb[] = ['q' => $q, 'a' => $a, 'k' => $kw];
    $cfg = ['svc' => $k, 'name' => $S['name'], 'short' => $S['short'], 'price' => '₹' . number_format($S['price']), 'wa' => $wa, 'tel' => $tel, 'csrf' => csrf(), 'kb' => $kb, 'need' => $S['need'],
        'others' => array_values(array_map(function ($x) { return ['name' => $x['name'], 'url' => '/' . $x['slug'] . '/']; }, array_filter($all, function ($x) use ($S) { return $x['slug'] !== $S['slug']; })))];
    $ld = ['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'Service', 'name' => $S['name'], 'serviceType' => $S['name'], 'areaServed' => 'IN', 'url' => $url, 'description' => $desc, 'image' => $base . '/uploads/lp/web/hero.webp',
            'provider' => ['@type' => 'Organization', 'name' => 'H View', 'url' => $base . '/', 'telephone' => $tel],
            'offers' => ['@type' => 'Offer', 'priceCurrency' => 'INR', 'price' => (string)$S['price'], 'description' => 'Starting price']],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $base . '/'], ['@type' => 'ListItem', 'position' => 2, 'name' => 'Digital solutions', 'item' => $base . '/digital-solutions/'], ['@type' => 'ListItem', 'position' => 3, 'name' => $S['name'], 'item' => $url]]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(function ($f) { return ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]]; }, $S['faq'])]]];
    $draft = ($page['status'] ?? '') !== 'published';
    $ver = function ($f) { $p = dirname(__DIR__) . '/assets/lp/' . $f; return '/assets/lp/' . $f . '?v=' . (is_file($p) ? filemtime($p) : 1); };
    header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
    if ($draft) header('X-Robots-Tag: noindex');
    $svcLinks = ['web' => ['monitor', 'Website development', 'Business sites, stores & landing pages'], 'crm' => ['users', 'CRM development', 'Leads, follow-ups & sales pipeline'], 'erp' => ['layers', 'ERP & billing software', 'GST billing, stock & accounts']];
?><!doctype html>
<html lang="en-IN" class="w2">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?=e($title)?></title>
<meta name="description" content="<?=e($desc)?>"><link rel="canonical" href="<?=e($url)?>"><?php if ($draft): ?><meta name="robots" content="noindex"><?php endif ?>
<meta property="og:type" content="website"><meta property="og:title" content="<?=e($title)?>"><meta property="og:description" content="<?=e($desc)?>"><meta property="og:url" content="<?=e($url)?>"><meta property="og:image" content="<?=e($base)?>/uploads/lp/web/hero.webp"><meta property="og:site_name" content="H View">
<meta name="twitter:card" content="summary_large_image"><meta name="theme-color" content="#ffffff">
<link rel="icon" type="image/png" sizes="32x32" href="/uploads/2026/05/cropped-square-icon-32x32.png"><link rel="apple-touch-icon" href="/uploads/2026/05/cropped-square-icon-180x180.png">
<link rel="preload" href="/assets/fonts/dm-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin><link rel="preload" href="/assets/fonts/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<?php if ($k === 'web'): ?><link rel="preload" href="/uploads/lp/web/hero.webp" as="image"><?php endif ?>
<link rel="stylesheet" href="<?=e($ver('lp2.css'))?>">
<script type="application/ld+json"><?=json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)?></script>
</head>
<body>
<?=lp2_icons()?>
<a class="w2-skip" href="#main">Skip to content</a>
<?php if ($draft): ?><div class="w2-draft">Draft preview, only admins can see this. Publish it in <a href="/admin/?m=pages">Admin › Pages</a> to make it live.</div><?php endif ?>
<header class="w2-top" data-lp-top>
  <div class="w2-wrap w2-top-in">
    <a class="w2-logo" href="/" aria-label="H View home"><img src="/assets/img-cache/3d2312badff9991a-320.webp" srcset="/assets/img-cache/3d2312badff9991a-320.webp 1x, /assets/img-cache/3d2312badff9991a-640.webp 2x" alt="H View — Her View, His Insight" width="300" height="100"></a>
    <nav class="w2-nav" id="w2-nav" aria-label="Main">
      <div class="w2-dd"><button type="button" class="w2-dd-btn" aria-expanded="false" aria-controls="w2-dd-menu">Services <?=lp2_ic('chev', 'ic sm')?></button>
        <div class="w2-dd-menu" id="w2-dd-menu"><?php foreach ($svcLinks as $sk => [$si, $sn, $sd]): $sl = '/' . $all[$sk]['slug'] . '/'; ?><a href="<?=e($sl)?>"<?=$sk === $k ? ' aria-current="page"' : ''?>><span class="w2-ic-box sm"><?=lp2_ic($si)?></span><span><b><?=e($sn)?></b><small><?=e($sd)?> · from ₹<?=number_format($all[$sk]['price'])?></small></span></a><?php endforeach ?><a class="w2-dd-all" href="/digital-solutions/">All digital solutions <?=lp2_ic('arrow', 'ic sm')?></a></div></div>
      <a href="#work">Work</a><a href="#process">Process</a><a href="#pricing">Pricing</a><a href="#faq">FAQ</a><a href="#quote">Contact</a>
      <div class="w2-nav-m"><a class="w2-btn w2-btn-block" href="#quote" data-lp-ev="cta" data-x="menu">Get a free quote <?=lp2_ic('arrow')?></a><a class="w2-btn w2-btn-ghost w2-btn-block" href="tel:<?=e($tel)?>" data-lp-ev="call" data-x="menu"><?=lp2_ic('phone')?> <?=e($disp)?></a></div>
    </nav>
    <div class="w2-top-r">
      <a class="w2-top-call" href="tel:<?=e($tel)?>" data-lp-ev="call" data-x="top"><?=lp2_ic('phone')?><span><small>Call us</small><?=e($disp)?></span></a>
      <a class="w2-btn w2-btn-sm" href="#quote" data-lp-ev="cta" data-x="top">Get a quote <?=lp2_ic('arrow')?></a>
      <button type="button" class="w2-burger" aria-label="Open menu" aria-expanded="false" aria-controls="w2-nav"><?=lp2_ic('menu')?></button>
    </div>
  </div>
  <div class="w2-progress" data-w2-progress aria-hidden="true"></div>
</header>
<main id="main">
<div class="w2-bg" aria-hidden="true"><i class="g1"></i><i class="g2"></i><i class="g3"></i><i class="g4"></i><i class="g5"></i><i class="g6"></i><i class="g7"></i><i class="r1"></i><i class="r2"></i><i class="r3"></i><i class="d1"></i><i class="d2"></i><i class="d3"></i></div>
<?=$page['content']?>

</main>
<footer class="w2-foot">
  <div class="w2-wrap w2-foot-grid">
    <div class="w2-foot-brand">
      <a class="w2-logo" href="/" aria-label="H View home"><img src="/assets/img-cache/3d2312badff9991a-320.webp" srcset="/assets/img-cache/3d2312badff9991a-320.webp 1x, /assets/img-cache/3d2312badff9991a-640.webp 2x" alt="H View — Her View, His Insight" width="300" height="100" loading="lazy"></a>
      <p><b>Vision Before Mission.</b> Website design &amp; development, CRM and billing software for Indian businesses: simple, modern and built to bring real customers.</p>
      <a class="w2-btn w2-btn-sm" href="#quote" data-lp-ev="cta" data-x="footer">Get a free quote <?=lp2_ic('arrow')?></a>
    </div>
    <div><h4>Services</h4><ul><?php foreach ($svcLinks as $sk => [$si, $sn]): ?><li><a href="/<?=e($all[$sk]['slug'])?>/"><?=e($sn)?></a></li><?php endforeach ?><li><a href="/digital-solutions/">All digital solutions</a></li><li><a href="/digital-solutions/showcase/">Website demos</a></li></ul></div>
    <div><h4>Useful links</h4><ul><li><a href="#work">Work (examples)</a></li><li><a href="#process">Process</a></li><li><a href="#pricing">Pricing</a></li><li><a href="#faq">FAQ</a></li><li><a href="/">H View magazine</a></li></ul></div>
    <div><h4>Get in touch</h4><ul class="w2-foot-contact"><li><?=lp2_ic('wa')?><a href="<?=e($wa)?>" target="_blank" rel="noopener" data-lp-ev="wa" data-x="footer">WhatsApp: <?=e($disp)?></a></li><li><?=lp2_ic('phone')?><a href="tel:<?=e($tel)?>" data-lp-ev="call" data-x="footer">Call: <?=e($disp)?></a></li><li><?=lp2_ic('link')?><a href="/">hview.in</a></li></ul></div>
    <div><h4>Business hours</h4><ul class="w2-foot-contact"><li><?=lp2_ic('clock')?><span>Mon–Sat: 10:00 am – 7:00 pm<br>Sunday: closed</span></li></ul></div>
  </div>
  <div class="w2-wrap w2-foot-bar"><span>© <?=date('Y')?> H View Digital Solutions. All rights reserved.</span><span><a href="/privacy-policy/">Privacy policy</a><a href="/terms-and-conditions/">Terms of service</a></span></div>
</footer>
<div class="w2-fabs"><button type="button" class="w2-fab w2-fab-ag" data-lp-agent-open aria-label="Ask the H View assistant"><?=lp2_ic('spark')?><em>Ask us anything</em></button><a class="w2-fab w2-fab-wa" href="<?=e($wa)?>" target="_blank" rel="noopener" data-lp-ev="wa" data-x="float" aria-label="Chat on WhatsApp"><?=lp2_ic('wa')?></a></div>
<nav class="w2-mbar" aria-label="Quick actions"><a href="tel:<?=e($tel)?>" data-lp-ev="call" data-x="mbar"><?=lp2_ic('phone')?>Call</a><a href="<?=e($wa)?>" target="_blank" rel="noopener" data-lp-ev="wa" data-x="mbar"><?=lp2_ic('wa')?>WhatsApp</a><a class="pri" href="#quote" data-lp-ev="cta" data-x="mbar"><?=lp2_ic('arrow')?>Free quote</a></nav>
<script>window.LP=<?=json_encode($cfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)?>;</script>
<script src="<?=e($ver('lp.js'))?>" defer></script><script src="<?=e($ver('lp2.js'))?>" defer></script>
</body></html><?php
}
