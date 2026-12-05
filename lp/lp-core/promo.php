<?php
/* =====================================================================
 * Site-wide service offers (r100, 3 Dec 2026): three pop-up styles + a poster banner in articles.
 *   blog → slide-in card matched to the article topic   ix → celebration card on wish pages (paid service, no WhatsApp)
 *   page → centred offer with all three services        inart → house-ad poster after the 4th paragraph
 * Echoed once from footer_html() in app.php. Admin › Landing pages › Pop-ups & banners turns each one on or off.
 * ===================================================================== */
require_once __DIR__ . '/content.php';

function lp_promo_tag(PDO $pdo){
    static $done = false; if ($done) return ''; $done = true;
    $path = strtolower((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    if (preg_match('#^/(admin|account|login|signin|sign-in|register|checkout|pay|payment|order|orders|cart|my|wp-|lp/|business|business-staging|bs/)#', $path)) return '';
    if (preg_match('#^/interactive/[^/]+/(order|pay|payment|checkout|view|w|r|for)(/|$)#', $path)) return '';
    $on = []; foreach (['blog' => 'lp_pop_blog', 'ix' => 'lp_pop_ix', 'page' => 'lp_pop_page', 'inart' => 'lp_ad_inart'] as $k => $key) $on[$k] = (string)setting_value($pdo, $key, '1') !== '0';
    if (!array_filter($on)) return '';
    $pitch = [
        'web' => ['A Website That Brings You More Enquiries', 'For business owners: pick a service and we’ll call you with a clear quote.', ['Mobile-first design', 'Enquiry form + WhatsApp', 'Google-ready SEO basics']],
        'crm' => ['Turn More Enquiries Into Customers', 'For business owners: pick a service and we’ll call you with a clear quote.', ['Lead pipeline & reminders', 'WhatsApp & call log', 'Reports for your team']],
        'erp' => ['Billing And Stock, In One Place', 'For business owners: pick a service and we’ll call you with a clear quote.', ['GST invoices in seconds', 'Stock & low-stock alerts', 'Payments & daily reports']],
    ];
    $photos = [
        'web' => ['/uploads/lp/web/popup-website-work.jpg', '/uploads/lp/web/website-shop-owner-20261203-fe0699.jpg'],
        'crm' => ['/uploads/lp/web/popup-crm-team.jpg', '/uploads/lp/web/crm-team-20261203-da2685.jpg'],
        'erp' => ['/uploads/lp/web/popup-erp-stock.jpg', '/uploads/lp/web/erp-distributor-20261203-83ed80.jpg'],
    ];
    $svcs = []; foreach (lp_services() as $k => $s) $svcs[$k] = ['short' => $s['short'], 'name' => $s['name'], 'price' => '₹' . number_format($s['price']), 'url' => '/' . $s['slug'] . '/', 'h' => $pitch[$k][0], 'p' => $pitch[$k][1], 'pts' => $pitch[$k][2], 'photo' => $photos[$k][0] ?? '', 'fallback' => $photos[$k][1] ?? ''];
    $cfg = ['on' => $on, 'svcs' => $svcs, 'hours' => 'Mon–Sat, 10 am–7 pm'];
    $f = dirname(__DIR__) . '/assets/lp/promo.js'; $v = is_file($f) ? filemtime($f) : 1;
    $fc = dirname(__DIR__) . '/assets/lp/promo.css'; $vc = is_file($fc) ? filemtime($fc) : 1;
    return '<script>window.HVP=' . json_encode($cfg + ['css' => '/assets/lp/promo.css?v=' . $vc], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ';</script><script src="/assets/lp/promo.js?v=' . $v . '" defer></script>';
}
