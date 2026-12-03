<?php
/* =====================================================================
 * H View Admin › Landing pages (r100, 3 Dec 2026)
 * Opens at /admin/?m=dashboard&go=landing-pages (admin-core/modules/landing-pages.php).
 * lp_admin_widget() draws the "Service landing pages" block on the admin Overview.
 * Data: hv_lp_events (visits, clicks, pop-ups), hv_lp_leads, hv_lp_spend. Charts are plain SVG.
 * ===================================================================== */
require_once __DIR__ . '/lp.php';

function lp_colors(){ return ['web' => '#1E4CFF', 'crm' => '#D81B76', 'erp' => '#6553D9']; }
function lp_palette(){ return ['#1E4CFF', '#D81B76', '#6553D9', '#7C9BFF', '#F28AB9', '#A99BF0', '#3A3F8F', '#98A2B3']; }
function lp_promo_keys(){ return ['lp_pop_blog' => ['Blog articles', 'A small card slides in once the reader is halfway through. It offers the service that matches the article (website, CRM or GST billing).'],
    'lp_pop_ix' => ['Interactive & wish pages', 'A celebration-style card after people have spent time making a free wish. Clearly marked as a paid H View service.'],
    'lp_pop_page' => ['Other pages (home, categories, tools)', 'A centred offer with all three services after the visitor scrolls or is about to leave. A bottom sheet on phones.'],
    'lp_ad_inart' => ['Poster banner inside articles', 'A house-ad poster after the 4th paragraph of each article, linking to the matching landing page.']]; }
function lp_set(PDO $pdo, $k, $v){ $pdo->prepare('INSERT INTO hv_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)')->execute([$k, (string)$v]); }
function lp_rows(PDO $pdo, $sql, array $a = []){ try { $q = $pdo->prepare($sql); $q->execute($a); return $q->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) { return []; } }

/* ------------------------------------------------ numbers */
function lp_stats(PDO $pdo, $from, $to = null, $svcF = ''){
    $S = lp_services(); $to = $to ?: date('Y-m-d');
    $w = 'day BETWEEN ? AND ?' . ($svcF ? ' AND svc = ?' : ''); $a = $svcF ? [$from, $to, $svcF] : [$from, $to];
    $lw = 'created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)' . ($svcF ? ' AND svc = ?' : '') . " AND status <> 'spam'";
    $F = []; foreach ($S as $k => $s) $F[$k] = ['visits' => 0, 'visitors' => 0, 'engaged' => 0, 'cta' => 0, 'wa' => 0, 'calls' => 0, 'fstart' => 0, 'agent' => 0, 'deep' => 0, 'leads' => 0, 'spend' => 0, 'pview' => 0, 'pclick' => 0];
    foreach (lp_rows($pdo, "SELECT svc, COUNT(DISTINCT CASE WHEN ev='view' THEN sid END) visits, COUNT(DISTINCT CASE WHEN ev='view' THEN vid END) visitors, COUNT(DISTINCT CASE WHEN ev='engaged' THEN sid END) engaged,
        SUM(ev='cta') cta, SUM(ev='wa') wa, SUM(ev='call') calls, COUNT(DISTINCT CASE WHEN ev='form_start' THEN sid END) fstart, COUNT(DISTINCT CASE WHEN ev='agent_open' THEN sid END) agent, SUM(ev='scroll' AND detail='90') deep,
        SUM(ev IN ('pop_view','ad_view')) pview, SUM(ev IN ('pop_click','ad_click')) pclick FROM hv_lp_events WHERE $w GROUP BY svc", $a) as $r)
        if (isset($F[$r['svc']])) foreach ($r as $x => $v) if ($x !== 'svc') $F[$r['svc']][$x] = (int)$v;
    foreach (lp_rows($pdo, "SELECT svc, COUNT(*) n FROM hv_lp_leads WHERE $lw GROUP BY svc", $a) as $r) if (isset($F[$r['svc']])) $F[$r['svc']]['leads'] = (int)$r['n'];
    foreach (lp_rows($pdo, "SELECT svc, SUM(amount) n FROM hv_lp_spend WHERE $w GROUP BY svc", $a) as $r) if (isset($F[$r['svc']])) $F[$r['svc']]['spend'] = (int)$r['n'];
    $T = array_fill_keys(array_keys(reset($F)), 0); foreach ($F as $k => $f) if (!$svcF || $k === $svcF) foreach ($f as $x => $v) $T[$x] += $v;
    $daily = []; for ($t = strtotime($from); $t <= strtotime($to) && count($daily) < 400; $t += 86400) $daily[date('Y-m-d', $t)] = [0, 0];
    foreach (lp_rows($pdo, "SELECT day, COUNT(DISTINCT CASE WHEN ev='view' THEN sid END) v FROM hv_lp_events WHERE $w GROUP BY day", $a) as $r) if (isset($daily[$r['day']])) $daily[$r['day']][0] = (int)$r['v'];
    foreach (lp_rows($pdo, "SELECT DATE(created_at) day, COUNT(*) n FROM hv_lp_leads WHERE $lw GROUP BY DATE(created_at)", $a) as $r) if (isset($daily[$r['day']])) $daily[$r['day']][1] = (int)$r['n'];
    $src = lp_rows($pdo, "SELECT src, COUNT(DISTINCT CASE WHEN ev='view' THEN sid END) visits, SUM(ev='wa') wa, SUM(ev='call') calls, SUM(ev='cta') cta FROM hv_lp_events WHERE $w GROUP BY src HAVING visits > 0 OR wa > 0 OR cta > 0 ORDER BY visits DESC LIMIT 25", $a);
    $sl = []; foreach (lp_rows($pdo, "SELECT COALESCE(src,'direct') src, COUNT(*) n FROM hv_lp_leads WHERE $lw GROUP BY src", $a) as $r) $sl[$r['src']] = (int)$r['n'];
    $ss = []; $sc = []; foreach (lp_rows($pdo, "SELECT src, SUM(amount) n, SUM(clicks) c FROM hv_lp_spend WHERE $w GROUP BY src", $a) as $r) { $ss[$r['src']] = (int)$r['n']; $sc[$r['src']] = (int)$r['c']; }
    $place = []; foreach (lp_rows($pdo, "SELECT detail p, SUM(ev IN ('pop_view','ad_view')) v, SUM(ev IN ('pop_click','ad_click')) c, SUM(ev='pop_close') x FROM hv_lp_events WHERE $w AND ev IN ('pop_view','ad_view','pop_click','ad_click','pop_close') GROUP BY detail", $a) as $r) $place[(string)$r['p']] = ['v' => (int)$r['v'], 'c' => (int)$r['c'], 'x' => (int)$r['x'], 'l' => 0];
    foreach (lp_rows($pdo, "SELECT COALESCE(med,'') p, COUNT(*) n FROM hv_lp_leads WHERE $lw AND via IN ('popup','banner') GROUP BY med", $a) as $r) { $place[$r['p']] = $place[$r['p']] ?? ['v' => 0, 'c' => 0, 'x' => 0, 'l' => 0]; $place[$r['p']]['l'] = (int)$r['n']; }
    $new = (int)(lp_rows($pdo, "SELECT COUNT(*) n FROM hv_lp_leads WHERE status = 'new'")[0]['n'] ?? 0);
    return compact('F', 'T', 'daily', 'src', 'sl', 'ss', 'sc', 'place', 'new');
}
function lp_pct($a, $b){ return $b > 0 ? round($a * 100 / $b, 1) . '%' : '–'; }
function lp_inr($v){ return '₹' . number_format((float)$v, $v < 100 && $v != (int)$v ? 2 : 0); }

/* ------------------------------------------------ SVG charts */
function lp_svg_trend(array $daily, $h = 240){
    $W = 720; $L = 44; $R = 44; $T = 16; $B = 30; $iw = $W - $L - $R; $ih = $h - $T - $B; $n = max(1, count($daily));
    $vs = array_column($daily, 0); $ls = array_column($daily, 1);
    $mv = max(4, max($vs ?: [0])); $mv = (int)ceil($mv / 4) * 4; $ml = max(2, max($ls ?: [0])); $ml = (int)ceil($ml / 2) * 2;
    $x = function ($i) use ($L, $iw, $n) { return round($L + ($n === 1 ? $iw / 2 : $i * $iw / ($n - 1)), 1); };
    $yv = function ($v) use ($T, $ih, $mv) { return round($T + $ih - $v / $mv * $ih, 1); }; $yl = function ($v) use ($T, $ih, $ml) { return round($T + $ih - $v / $ml * $ih, 1); };
    $o = '<svg class="lpa-svg" viewBox="0 0 ' . $W . ' ' . $h . '" role="img" aria-label="Daily landing page visits and leads"><defs><linearGradient id="lpaG" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1E4CFF" stop-opacity=".28"/><stop offset="1" stop-color="#1E4CFF" stop-opacity="0"/></linearGradient><linearGradient id="lpaL" x1="0" x2="1"><stop offset="0" stop-color="#6553D9"/><stop offset="1" stop-color="#D81B76"/></linearGradient></defs>';
    for ($g = 0; $g <= 4; $g++) { $yy = round($T + $ih * $g / 4, 1); $o .= '<line x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $yy . '" y2="' . $yy . '" stroke="#EEF0F5"/><text x="' . ($L - 8) . '" y="' . ($yy + 4) . '" text-anchor="end" class="lpa-ax">' . ($mv - $mv * $g / 4) . '</text><text x="' . ($W - $R + 8) . '" y="' . ($yy + 4) . '" class="lpa-ax lpa-ax-p">' . rtrim(rtrim(number_format($ml - $ml * $g / 4, 1), '0'), '.') . '</text>'; }
    $pv = []; $pl = []; $i = 0; $keys = array_keys($daily);
    foreach ($daily as $dy => [$v, $l]) { $pv[] = $x($i) . ',' . $yv($v); $pl[] = $x($i) . ',' . $yl($l); $i++; }
    $o .= '<path d="M' . $x(0) . ',' . ($T + $ih) . ' L' . implode(' L', $pv) . ' L' . $x($n - 1) . ',' . ($T + $ih) . ' Z" fill="url(#lpaG)" class="lpa-area"/>';
    $o .= '<polyline points="' . implode(' ', $pv) . '" fill="none" stroke="#1E4CFF" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" class="lpa-line"/>';
    $o .= '<polyline points="' . implode(' ', $pl) . '" fill="none" stroke="url(#lpaL)" stroke-width="2.5" stroke-dasharray="6 5" stroke-linejoin="round" class="lpa-line lpa-line-2"/>';
    $step = max(1, (int)ceil($n / 8)); $i = 0;
    foreach ($daily as $dy => [$v, $l]) {
        $cx = $x($i); if ($l) $o .= '<circle cx="' . $cx . '" cy="' . $yl($l) . '" r="4.5" fill="#D81B76" stroke="#fff" stroke-width="2"/>';
        if ($i % $step === 0 || $i === $n - 1) $o .= '<text x="' . $cx . '" y="' . ($h - 8) . '" text-anchor="middle" class="lpa-ax">' . date('j M', strtotime($dy)) . '</text>';
        $bw = $iw / $n; $o .= '<rect x="' . round($cx - $bw / 2, 1) . '" y="' . $T . '" width="' . round($bw, 1) . '" height="' . $ih . '" fill="transparent" class="lpa-hit"><title>' . date('D j M', strtotime($dy)) . ': ' . $v . ' visit' . ($v === 1 ? '' : 's') . ', ' . $l . ' lead' . ($l === 1 ? '' : 's') . '</title></rect>';
        $i++;
    }
    return $o . '</svg>';
}
function lp_svg_donut(array $parts, $center, $sub){
    $tot = array_sum(array_column($parts, 0)); $r = 62; $c = 2 * M_PI * $r; $off = 0;
    $o = '<div class="lpa-donut"><svg viewBox="0 0 160 160" role="img" aria-label="' . e($sub) . '"><circle cx="80" cy="80" r="' . $r . '" fill="none" stroke="#EEF0F5" stroke-width="22"/>';
    if ($tot > 0) foreach ($parts as $lbl => [$v, $col]) { if ($v <= 0) continue; $len = $v / $tot * $c; $o .= '<circle cx="80" cy="80" r="' . $r . '" fill="none" stroke="' . e($col) . '" stroke-width="22" stroke-dasharray="' . round(max(0, $len - 2), 2) . ' ' . round($c, 2) . '" stroke-dashoffset="' . round(-$off, 2) . '" transform="rotate(-90 80 80)" class="lpa-seg"><title>' . e($lbl) . ': ' . $v . ' (' . lp_pct($v, $tot) . ')</title></circle>'; $off += $len; }
    $o .= '<text x="80" y="78" text-anchor="middle" class="lpa-dn">' . e($center) . '</text><text x="80" y="98" text-anchor="middle" class="lpa-ds">' . e($sub) . '</text></svg><ul>';
    foreach ($parts as $lbl => [$v, $col]) $o .= '<li><i style="background:' . e($col) . '"></i><span>' . e($lbl) . '</span><b>' . number_format($v) . '</b><small>' . lp_pct($v, $tot) . '</small></li>';
    return $o . '</ul></div>';
}
function lp_admin_css(){
    return '<style>
.lpa-svg{width:100%;height:auto;display:block}.lpa-ax{font:11px var(--font);fill:#98A2B3}.lpa-ax-p{fill:#D81B76}.lpa-hit:hover{fill:rgba(30,76,255,.06)}
.lpa-line{stroke-dasharray:1400;stroke-dashoffset:1400;animation:lpa-draw 1.4s cubic-bezier(.2,.7,.2,1) forwards}.lpa-line-2{stroke-dasharray:6 5;stroke-dashoffset:0;animation:lpa-fade 1.2s .4s both}.lpa-area{animation:lpa-fade 1s .3s both}
@keyframes lpa-draw{to{stroke-dashoffset:0}}@keyframes lpa-fade{from{opacity:0}}
.lpa-legend{display:flex;gap:16px;flex-wrap:wrap;font-size:12.5px;color:var(--muted);margin:2px 0 8px}.lpa-legend i{display:inline-block;width:18px;height:3px;border-radius:2px;margin-right:6px;vertical-align:middle;background:#1E4CFF}.lpa-legend i.p{background:linear-gradient(90deg,#6553D9,#D81B76)}
.lpa-donut{display:flex;gap:18px;align-items:center;flex-wrap:wrap}.lpa-donut svg{width:160px;height:160px;flex:none}.lpa-seg{transition:stroke-width .2s;animation:lpa-fade .9s both}.lpa-seg:hover{stroke-width:28}
.lpa-dn{font:700 24px var(--font);fill:#101828}.lpa-ds{font:11px var(--font);fill:#667085}
.lpa-donut ul{list-style:none;margin:0;padding:0;flex:1;min-width:150px}.lpa-donut li{display:grid;grid-template-columns:12px 1fr auto 48px;gap:8px;align-items:center;padding:6px 0;border-bottom:1px solid var(--line-2);font-size:13px}.lpa-donut li:last-child{border:0}.lpa-donut li i{width:10px;height:10px;border-radius:3px}.lpa-donut li small{color:var(--muted);text-align:right}
.lpa-hero{position:relative;overflow:hidden;padding:20px 22px;border-radius:var(--r-lg);margin-bottom:16px;color:#fff;background:radial-gradient(600px 240px at 100% 0,rgba(216,27,118,.45),transparent 60%),radial-gradient(500px 260px at 0 100%,rgba(30,76,255,.55),transparent 60%),#0d1438;display:flex;gap:18px;flex-wrap:wrap;align-items:center;justify-content:space-between}
.lpa-hero h2{margin:0;font-size:18px;color:#fff}.lpa-hero p{margin:4px 0 0;color:rgba(255,255,255,.72);font-size:13px}.lpa-hero::after{content:"";position:absolute;inset:0;background:linear-gradient(110deg,transparent 30%,rgba(255,255,255,.08) 45%,transparent 60%);background-size:250% 100%;animation:lpa-sheen 6s linear infinite;pointer-events:none}@keyframes lpa-sheen{from{background-position:150% 0}to{background-position:-100% 0}}
.lpa-svcs{display:flex;gap:8px;flex-wrap:wrap;position:relative;z-index:1}.lpa-svcs a{display:inline-flex;gap:8px;align-items:center;padding:8px 12px;border-radius:999px;background:rgba(255,255,255,.1);color:#fff;text-decoration:none;font-size:13px;font-weight:600;box-shadow:inset 0 0 0 1px rgba(255,255,255,.16);transition:background .2s,transform .2s}.lpa-svcs a:hover{background:rgba(255,255,255,.2);transform:translateY(-1px)}.lpa-svcs i{width:8px;height:8px;border-radius:50%}
.lpa-delta{font-style:normal;font-weight:600}.lpa-up{color:var(--good)}.lpa-down{color:var(--bad)}
.lpa-funnel{list-style:none;margin:0;padding:0}.lpa-funnel li{display:grid;grid-template-columns:150px 1fr 60px;gap:12px;align-items:center;padding:7px 0;font-size:13px}.lpa-funnel .bar{height:26px;border-radius:8px;background:#F2F4FA;overflow:hidden;position:relative}.lpa-funnel .bar i{position:absolute;inset:0 auto 0 0;border-radius:8px;background:linear-gradient(90deg,#1E4CFF,#6553D9 60%,#D81B76);animation:lpa-grow 1.1s cubic-bezier(.2,.7,.2,1) both;transform-origin:left}.lpa-funnel .bar span{position:relative;z-index:1;padding:0 10px;line-height:26px;font-weight:600;color:#fff;mix-blend-mode:normal;text-shadow:0 1px 2px rgba(0,0,0,.25)}.lpa-funnel em{font-style:normal;color:var(--muted);text-align:right}
@keyframes lpa-grow{from{transform:scaleX(0)}}
.lpa-bar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:0 0 14px}.lpa-bar span{color:var(--muted);font-size:12.5px;margin:0 2px 0 8px}
.lpa-mini{display:inline-flex;gap:4px;padding:3px;border-radius:10px;background:#EEF0F6}.lpa-mini a{padding:6px 11px;border-radius:8px;text-decoration:none;color:var(--ink-2);font-size:13px;font-weight:500}.lpa-mini a.is-active{background:#fff;color:var(--blue);box-shadow:0 1px 2px rgba(16,24,40,.08)}
.lpa-note{color:var(--muted);font-size:12.5px;margin:10px 0 0}.lpa-wrap td.w{white-space:normal;min-width:220px}
.lpa-toggle{display:flex;gap:14px;align-items:flex-start;padding:14px 0;border-bottom:1px solid var(--line-2)}.lpa-toggle:last-of-type{border:0}.lpa-toggle input{width:20px;height:20px;margin-top:2px;accent-color:#D81B76}.lpa-toggle b{display:block}.lpa-toggle small{color:var(--muted)}
.lpa-st{display:inline-block;padding:2px 9px;border-radius:999px;font-size:12px;font-weight:600;background:var(--soft-blue);color:var(--blue)}.lpa-st.new{background:var(--soft-pink);color:var(--pink)}.lpa-st.won{background:var(--soft-green);color:var(--good)}.lpa-st.lost,.lpa-st.spam{background:#F2F4F7;color:#667085}
@media (prefers-reduced-motion:reduce){.lpa-line,.lpa-area,.lpa-seg,.lpa-funnel .bar i,.lpa-hero::after{animation:none;stroke-dashoffset:0}}
</style>';
}
function lp_svc_parts(array $F, $field){ $S = lp_services(); $c = lp_colors(); $o = []; foreach ($F as $k => $f) $o[$S[$k]['short']] = [(int)$f[$field], $c[$k]]; return $o; }
function lp_src_parts(array $src){ $p = lp_palette(); $o = []; $i = 0; $rest = 0; foreach ($src as $r) { if ($i < 6) $o[$r['src'] ?: 'direct'] = [(int)$r['visits'], $p[$i++]]; else $rest += (int)$r['visits']; } if ($rest) $o['other'] = [$rest, $p[7]]; return $o; }

/* ------------------------------------------------ Overview widget */
function lp_admin_widget(PDO $pdo){
    if (!function_exists('adm_can') || !adm_can('landing-pages')) return;
    try {
        lp_migrate($pdo);
        $S = lp_services(); $c = lp_colors();
        $cur = lp_stats($pdo, date('Y-m-d', strtotime('-6 days'))); $prev = lp_stats($pdo, date('Y-m-d', strtotime('-13 days')), date('Y-m-d', strtotime('-7 days')));
        $tr = lp_stats($pdo, date('Y-m-d', strtotime('-13 days')));
    } catch (Throwable $e) { error_log('LP widget: ' . $e->getMessage()); return; }
    $T = $cur['T']; $P = $prev['T'];
    $dl = function ($a, $b) { if (!$b) return $a ? 'new this week' : 'vs 0 last week'; $d = round(($a - $b) * 100 / $b); return ($d >= 0 ? '▲ ' : '▼ ') . abs($d) . '% vs last week'; };
    $leadParts = lp_svc_parts($cur['F'], 'leads'); $useLeads = array_sum(array_column($leadParts, 0)) > 0;
    echo lp_admin_css();
    echo '<section class="lpa-hero"><div style="position:relative;z-index:1"><h2>Service landing pages</h2><p>Last 7 days · Websites from ₹9,999 · CRM from ₹19,999 · ERP from ₹29,999</p></div><div class="lpa-svcs">';
    foreach ($S as $k => $s) echo '<a href="/' . e($s['slug']) . '/" target="_blank" rel="noopener"><i style="background:' . $c[$k] . '"></i>' . e($s['short']) . ' ↗</a>';
    echo '<a href="' . e(adm_url('landing-pages')) . '" style="background:#fff;color:#0d1438">Open dashboard →</a></div></section>';
    echo '<div class="adm-kpis">'
        . adm_kpi('Landing page visits', number_format($T['visits']), $dl($T['visits'], $P['visits']), 'eye', adm_url('landing-pages'), 'blue')
        . adm_kpi('Leads', number_format($T['leads']), $cur['new'] . ' new waiting for a call', 'phone', adm_url('landing-pages', ['tab' => 'leads']), 'pink')
        . adm_kpi('Visit → lead', lp_pct($T['leads'], $T['visits']), number_format($T['wa'] + $T['calls']) . ' WhatsApp & call taps', 'chart', adm_url('landing-pages'), 'violet')
        . adm_kpi('Pop-up & banner clicks', number_format($T['pclick']), lp_pct($T['pclick'], $T['pview']) . ' of ' . number_format($T['pview']) . ' shown', 'live', adm_url('landing-pages', ['tab' => 'popups']), 'green')
        . '</div>';
    echo '<div class="adm-grid adm-grid-2-1"><section class="adm-card"><div class="adm-card-head"><div><h2>Landing visits and leads, last 14 days</h2><p>Hover a day for its numbers.</p></div><a class="adm-link" href="' . e(adm_url('landing-pages')) . '">Details</a></div>'
        . '<div class="lpa-legend"><span><i></i>Visits (left)</span><span><i class="p"></i>Leads (right)</span></div>' . lp_svg_trend($tr['daily'], 230) . '</section>';
    echo '<section class="adm-card"><div class="adm-card-head"><div><h2>' . ($useLeads ? 'Leads by service' : 'Visits by service') . '</h2><p>Last 7 days.</p></div></div>'
        . lp_svg_donut($useLeads ? $leadParts : lp_svc_parts($cur['F'], 'visits'), number_format($useLeads ? $T['leads'] : $T['visits']), $useLeads ? 'leads' : 'visits') . '</section></div>';
}

/* ------------------------------------------------ Landing pages screen */
function lp_admin_page(PDO $pdo){
    lp_migrate($pdo);
    $S = lp_services(); $c = lp_colors();
    $tab = preg_replace('/[^a-z]/', '', (string)($_GET['tab'] ?? 'overview')) ?: 'overview';
    $dv = (int)($_GET['d'] ?? 30); $days = in_array($dv, [1, 7, 30, 90, 365], true) ? $dv : 30; $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
    $svcF = isset($S[$_GET['svc'] ?? '']) ? (string)$_GET['svc'] : '';
    $self = function (array $p = []) use ($tab, $days, $svcF) { return adm_url('landing-pages', array_filter($p + ['tab' => $tab, 'd' => $days, 'svc' => $svcF], function ($v) { return $v !== '' && $v !== null; })); };
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $do = (string)($_POST['do'] ?? '');
        if ($do === 'lead') { $id = (int)($_POST['id'] ?? 0); $st = in_array($_POST['status'] ?? '', ['new', 'contacted', 'quoted', 'won', 'lost', 'spam'], true) ? $_POST['status'] : 'new';
            $pdo->prepare('UPDATE hv_lp_leads SET status = ?, note = ?, updated_at = NOW() WHERE id = ?')->execute([$st, mb_substr((string)($_POST['note'] ?? ''), 0, 1000), $id]); adm_log($pdo, 'updated landing lead', 'lp_lead', $id, $st); adm_flash('success', 'Lead #L' . $id . ' saved.'); }
        if ($do === 'spend' && isset($S[$_POST['svc'] ?? '']) && (int)($_POST['amount'] ?? 0) > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['day'] ?? ''))) {
            $pdo->prepare('INSERT INTO hv_lp_spend (day, svc, src, amount, clicks, note, created_at) VALUES (?,?,?,?,?,?,NOW())')->execute([$_POST['day'], $_POST['svc'], strtolower(preg_replace('/[^a-z0-9_-]/i', '', (string)($_POST['src'] ?? 'facebook-ads'))) ?: 'ads', (int)$_POST['amount'], ($_POST['clicks'] ?? '') !== '' ? (int)$_POST['clicks'] : null, mb_substr((string)($_POST['note'] ?? ''), 0, 120)]);
            adm_log($pdo, 'added ad spend', 'lp_spend', null, $_POST['svc'] . ' ₹' . (int)$_POST['amount']); adm_flash('success', 'Spend added.'); }
        if ($do === 'unspend') { $pdo->prepare('DELETE FROM hv_lp_spend WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]); adm_log($pdo, 'removed ad spend', 'lp_spend', (int)($_POST['id'] ?? 0)); adm_flash('success', 'Spend entry removed.'); }
        if ($do === 'promo') { foreach (lp_promo_keys() as $k => $x) lp_set($pdo, $k, empty($_POST[$k]) ? '0' : '1'); adm_log($pdo, 'updated landing pop-ups', 'settings'); adm_flash('success', 'Pop-up and banner settings saved.'); }
        adm_redirect($self());
    }
    if ($tab === 'csv') {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="hview-landing-leads-' . date('Ymd') . '.csv"');
        $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); fputcsv($o, ['ID', 'Date', 'Service', 'Name', 'Phone', 'Business', 'City', 'Need', 'Budget', 'Message', 'Via', 'Source', 'Medium', 'Campaign', 'Status', 'Note']);
        foreach (lp_rows($pdo, 'SELECT * FROM hv_lp_leads WHERE created_at >= ?' . ($svcF ? ' AND svc = ?' : '') . ' ORDER BY id DESC', $svcF ? [$from, $svcF] : [$from]) as $r) fputcsv($o, [$r['id'], $r['created_at'], $S[$r['svc']]['short'] ?? $r['svc'], $r['name'], $r['phone'], $r['business'], $r['city'], $r['need'], $r['budget'], $r['message'], $r['via'], $r['src'], $r['med'], $r['cmp'], $r['status'], $r['note']]);
        exit;
    }
    $X = lp_stats($pdo, $from, null, $svcF); $T = $X['T']; $F = $X['F'];
    adm_head($pdo, 'landing-pages', 'Landing pages');
    $wpId = (int)($pdo->query("SELECT id FROM hv_pages WHERE slug='website-development' LIMIT 1")->fetchColumn() ?: 0);
    adm_page_head('Landing pages', 'Website, CRM and ERP pages: visits, clicks, pop-ups, leads and ad spend in one place.', [
        $wpId ? '<a class="adm-btn adm-btn-primary" href="' . e(adm_url('pages', ['a' => 'edit', 'id' => $wpId])) . '">Edit website page</a>' : '',
        '<a class="adm-btn adm-btn-ghost" href="' . e(adm_url('developer', ['file' => 'assets/lp/lp2.css'])) . '">Edit design (CSS)</a>',
        '<a class="adm-btn adm-btn-ghost" href="' . e(adm_url('developer', ['file' => 'lp-core/web2.php'])) . '">Edit header &amp; footer</a>',
        '<a class="adm-btn adm-btn-ghost" href="/website-development/" target="_blank" rel="noopener">Website ↗</a>', '<a class="adm-btn adm-btn-ghost" href="/crm-development/" target="_blank" rel="noopener">CRM ↗</a>', '<a class="adm-btn adm-btn-ghost" href="/erp-development/" target="_blank" rel="noopener">ERP ↗</a>']);
    echo lp_admin_css();
    $tabs = ['overview' => 'Overview', 'leads' => 'Leads' . ($X['new'] ? ' (' . $X['new'] . ' new)' : ''), 'popups' => 'Pop-ups & banners', 'spend' => 'Ad spend & CPC', 'questions' => 'Assistant questions', 'links' => 'Links for ads & reels'];
    echo '<nav class="adm-tabs" style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px">'; foreach ($tabs as $k => $l) echo '<a class="adm-btn ' . ($tab === $k ? 'adm-btn-primary' : 'adm-btn-ghost') . '" href="' . e($self(['tab' => $k])) . '">' . e($l) . '</a>'; echo '</nav>';
    if ($tab !== 'links') {
        echo '<div class="lpa-bar"><span>Period</span><nav class="lpa-mini">'; foreach ([1 => 'Today', 7 => '7 days', 30 => '30 days', 90 => '90 days', 365 => '1 year'] as $k => $l) echo '<a class="' . ($days === $k ? 'is-active' : '') . '" href="' . e($self(['d' => $k])) . '">' . $l . '</a>'; echo '</nav>';
        echo '<span>Service</span><nav class="lpa-mini"><a class="' . ($svcF === '' ? 'is-active' : '') . '" href="' . e($self(['svc' => ''])) . '">All</a>'; foreach ($S as $k => $s) echo '<a class="' . ($svcF === $k ? 'is-active' : '') . '" href="' . e($self(['svc' => $k])) . '">' . e($s['short']) . '</a>'; echo '</nav></div>';
    }
    $period = $days === 1 ? 'today' : 'last ' . $days . ' days';

    if ($tab === 'overview') {
        echo '<div class="adm-kpis">'
            . adm_kpi('Visits', number_format($T['visits']), number_format($T['visitors']) . ' unique visitors', 'eye', null, 'blue')
            . adm_kpi('Leads', number_format($T['leads']), lp_pct($T['leads'], $T['visits']) . ' of visits', 'phone', $self(['tab' => 'leads']), 'pink')
            . adm_kpi('WhatsApp + call taps', number_format($T['wa'] + $T['calls']), number_format($T['cta']) . ' quote-button clicks', 'live', null, 'violet')
            . adm_kpi('Cost per lead', $T['spend'] && $T['leads'] ? lp_inr($T['spend'] / $T['leads']) : '–', $T['spend'] ? lp_inr($T['spend']) . ' spent' : 'No ad spend entered', 'chart', $self(['tab' => 'spend']), 'green') . '</div>';
        echo '<div class="adm-grid adm-grid-2-1"><section class="adm-card"><div class="adm-card-head"><div><h2>Visits and leads, ' . ($days < 7 ? 'last 7 days' : $period) . '</h2><p>Hover a day for its numbers.</p></div></div><div class="lpa-legend"><span><i></i>Visits (left)</span><span><i class="p"></i>Leads (right)</span></div>' . lp_svg_trend($days < 7 ? lp_stats($pdo, date('Y-m-d', strtotime('-6 days')), null, $svcF)['daily'] : $X['daily']) . '</section>';
        echo '<section class="adm-card"><div class="adm-card-head"><div><h2>Visits by source</h2><p>' . e(ucfirst($period)) . '.</p></div></div>' . lp_svg_donut(lp_src_parts($X['src']), number_format($T['visits']), 'visits') . '</section></div>';
        $fun = [['Visits', $T['visits']], ['Stayed 15 s+', $T['engaged']], ['Read to the end', $T['deep']], ['Started the form', $T['fstart']], ['Chatted with assistant', $T['agent']], ['Became a lead', $T['leads']]]; $mx = max(1, $T['visits']);
        echo '<div class="adm-grid adm-grid-2-1"><section class="adm-card"><div class="adm-card-head"><div><h2>Funnel</h2><p>Share of visits that reached each step.</p></div></div><ol class="lpa-funnel">';
        foreach ($fun as $i => [$l, $v]) echo '<li><b>' . e($l) . '</b><div class="bar"><i style="width:' . max(1.5, round($v / $mx * 100, 1)) . '%;animation-delay:' . ($i * 90) . 'ms"></i><span>' . number_format($v) . '</span></div><em>' . lp_pct($v, $T['visits']) . '</em></li>';
        echo '</ol></section><section class="adm-card"><div class="adm-card-head"><div><h2>Leads by service</h2><p>' . e(ucfirst($period)) . '.</p></div></div>' . lp_svg_donut(lp_svc_parts($F, 'leads'), number_format($T['leads']), 'leads') . '</section></div>';
        if (!$svcF) { echo '<section class="adm-card adm-card-flush"><div class="adm-card-head" style="padding:16px 18px 0"><div><h2>By service</h2></div></div><div class="adm-table-wrap"><table class="adm-table"><thead><tr><th>Service</th><th>Visits</th><th>Visitors</th><th>Quote clicks</th><th>WhatsApp</th><th>Calls</th><th>Form starts</th><th>Leads</th><th>Visit → lead</th><th>Pop-up clicks</th><th>Spend</th><th>Cost/lead</th></tr></thead><tbody>';
            foreach ($F as $k => $f) echo '<tr><td><b style="color:' . $c[$k] . '">● </b><b>' . e($S[$k]['short']) . '</b></td><td>' . $f['visits'] . '</td><td>' . $f['visitors'] . '</td><td>' . $f['cta'] . '</td><td>' . $f['wa'] . '</td><td>' . $f['calls'] . '</td><td>' . $f['fstart'] . '</td><td><b>' . $f['leads'] . '</b></td><td>' . lp_pct($f['leads'], $f['visits']) . '</td><td>' . $f['pclick'] . '</td><td>' . lp_inr($f['spend']) . '</td><td>' . ($f['spend'] && $f['leads'] ? lp_inr($f['spend'] / $f['leads']) : '–') . '</td></tr>';
            echo '</tbody></table></div></section>'; }
        echo '<section class="adm-card adm-card-flush"><div class="adm-card-head" style="padding:16px 18px 0"><div><h2>Where visitors come from</h2><p>CPC uses the link clicks you enter from the ad platform; without them it uses landing visits from that source.</p></div></div><div class="adm-table-wrap"><table class="adm-table"><thead><tr><th>Source</th><th>Visits</th><th>Quote clicks</th><th>WhatsApp</th><th>Calls</th><th>Leads</th><th>Visit → lead</th><th>Spend</th><th>CPC</th><th>Cost/lead</th></tr></thead><tbody>';
        foreach ($X['src'] as $r) { $sp = $X['ss'][$r['src']] ?? 0; $ld = $X['sl'][$r['src']] ?? 0; $clk = ($X['sc'][$r['src']] ?? 0) ?: (int)$r['visits'];
            echo '<tr><td><b>' . e($r['src']) . '</b></td><td>' . (int)$r['visits'] . '</td><td>' . (int)$r['cta'] . '</td><td>' . (int)$r['wa'] . '</td><td>' . (int)$r['calls'] . '</td><td>' . $ld . '</td><td>' . lp_pct($ld, (int)$r['visits']) . '</td><td>' . ($sp ? lp_inr($sp) : '–') . '</td><td>' . ($sp && $clk ? lp_inr($sp / $clk) : '–') . '</td><td>' . ($sp && $ld ? lp_inr($sp / $ld) : '–') . '</td></tr>'; }
        if (!$X['src']) echo '<tr><td colspan="10" class="adm-muted">No visits yet in this period.</td></tr>';
        echo '</tbody></table></div></section><p class="lpa-note">WhatsApp and call taps show intent; the chats happen in WhatsApp inbox and on the phone. Bots and crawlers are not counted.</p>';

    } elseif ($tab === 'leads') {
        $L = lp_rows($pdo, 'SELECT * FROM hv_lp_leads WHERE created_at >= ?' . ($svcF ? ' AND svc = ?' : '') . ' ORDER BY id DESC LIMIT 300', $svcF ? [$from, $svcF] : [$from]);
        echo '<section class="adm-card adm-card-flush lpa-wrap"><div class="adm-card-head" style="padding:16px 18px 0"><div><h2>Leads (' . count($L) . ')</h2><p>From the landing forms, the assistant, pop-ups and banners.</p></div><a class="adm-btn adm-btn-ghost" href="' . e($self(['tab' => 'csv'])) . '">Download CSV</a></div><div class="adm-table-wrap"><table class="adm-table"><thead><tr><th>When</th><th>Service</th><th>Name &amp; phone</th><th>Business</th><th>Need / message</th><th>Came from</th><th>Status &amp; note</th></tr></thead><tbody>';
        foreach ($L as $r) { $wa = 'https://wa.me/91' . $r['phone'] . '?text=' . rawurlencode('Hi ' . $r['name'] . ', this is H View. Thank you for your enquiry about ' . ($S[$r['svc']]['wa'] ?? 'our services') . '. ');
            echo '<tr><td>' . e(date('j M, g:i A', strtotime($r['created_at']))) . '<br><small class="adm-muted">#L' . (int)$r['id'] . ' · ' . e($r['via']) . '</small></td><td><b style="color:' . ($c[$r['svc']] ?? '#667085') . '">●</b> ' . e($S[$r['svc']]['short'] ?? $r['svc']) . '</td>'
                . '<td><b>' . e($r['name']) . '</b><br><a href="tel:+91' . e($r['phone']) . '">' . e($r['phone']) . '</a> · <a href="' . e($wa) . '" target="_blank" rel="noopener">WhatsApp</a></td><td class="w">' . e(trim($r['business'] . ($r['city'] ? ' · ' . $r['city'] : ''))) . '</td>'
                . '<td class="w">' . e((string)$r['need']) . ($r['budget'] ? ' · ' . e($r['budget']) : '') . ($r['message'] ? '<br><small class="adm-muted">' . nl2br(e(mb_substr($r['message'], 0, 400))) . '</small>' : '') . '</td>'
                . '<td>' . e((string)($r['src'] ?: 'direct')) . ($r['med'] ? '<br><small class="adm-muted">' . e($r['med']) . '</small>' : '') . '</td>'
                . '<td><form method="post" class="adm-inline" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap"><input type="hidden" name="csrf" value="' . e(csrf()) . '"><input type="hidden" name="do" value="lead"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><span class="lpa-st ' . e($r['status']) . '">' . e($r['status']) . '</span><select name="status">';
            foreach (['new', 'contacted', 'quoted', 'won', 'lost', 'spam'] as $s) echo '<option' . ($r['status'] === $s ? ' selected' : '') . '>' . $s . '</option>';
            echo '</select><input name="note" value="' . e((string)$r['note']) . '" placeholder="Note" style="width:150px"><button class="adm-btn adm-btn-soft">Save</button></form></td></tr>'; }
        if (!$L) echo '<tr><td colspan="7" class="adm-muted">No leads yet in this period.</td></tr>';
        echo '</tbody></table></div></section>';

    } elseif ($tab === 'popups') {
        $names = ['blog' => 'Blog pop-up', 'ix' => 'Interactive pop-up', 'page' => 'Pages pop-up', 'inart' => 'Poster banner in articles']; $pv = 0; $pc = 0; $pl = 0; foreach ($X['place'] as $p) { $pv += $p['v']; $pc += $p['c']; $pl += $p['l']; }
        echo '<div class="adm-kpis">' . adm_kpi('Times shown', number_format($pv), ucfirst($period), 'eye', null, 'blue') . adm_kpi('Clicks', number_format($pc), lp_pct($pc, $pv) . ' click rate', 'live', null, 'violet') . adm_kpi('Leads from pop-ups', number_format($pl), lp_pct($pl, $pv) . ' of views', 'phone', null, 'pink') . adm_kpi('Closed', number_format(array_sum(array_column($X['place'], 'x'))), 'dismissed by visitor', 'check', null, 'green') . '</div>';
        echo '<div class="adm-grid adm-grid-2-1"><section class="adm-card adm-card-flush"><div class="adm-card-head" style="padding:16px 18px 0"><div><h2>Performance by placement</h2><p>Shown, clicked through to a landing page, closed, and leads sent from the pop-up form.</p></div></div><div class="adm-table-wrap"><table class="adm-table"><thead><tr><th>Placement</th><th>Shown</th><th>Clicks</th><th>Click rate</th><th>Closed</th><th>Leads</th></tr></thead><tbody>';
        foreach ($names as $k => $l) { $p = $X['place'][$k] ?? ['v' => 0, 'c' => 0, 'x' => 0, 'l' => 0]; echo '<tr><td><b>' . e($l) . '</b></td><td>' . $p['v'] . '</td><td>' . $p['c'] . '</td><td>' . lp_pct($p['c'], $p['v']) . '</td><td>' . $p['x'] . '</td><td><b>' . $p['l'] . '</b></td></tr>'; }
        echo '</tbody></table></div></section>';
        $pp = []; $i = 0; foreach ($names as $k => $l) $pp[$l] = [($X['place'][$k]['c'] ?? 0), lp_palette()[$i++]];
        echo '<section class="adm-card"><div class="adm-card-head"><div><h2>Clicks by placement</h2></div></div>' . lp_svg_donut($pp, number_format($pc), 'clicks') . '</section></div>';
        echo '<section class="adm-card"><div class="adm-card-head"><div><h2>Where pop-ups and banners show</h2><p>Each visitor sees at most one pop-up per visit. After closing it, they are not shown another for 2 days; after sending their details, for 30 days. Phones get a small bottom sheet, never a full-screen block.</p></div></div><form method="post"><input type="hidden" name="csrf" value="' . e(csrf()) . '"><input type="hidden" name="do" value="promo">';
        foreach (lp_promo_keys() as $k => [$l, $d]) echo '<label class="lpa-toggle"><input type="checkbox" name="' . e($k) . '" value="1"' . ((string)setting_value($pdo, $k, '1') !== '0' ? ' checked' : '') . '><span><b>' . e($l) . '</b><small>' . e($d) . '</small></span></label>';
        echo '<button class="adm-btn adm-btn-primary" style="margin-top:12px">Save</button></form><p class="lpa-note">Not shown on: admin, sign-in and account pages, checkout and payment pages, wish pages opened by the person receiving a wish, and the landing pages themselves.</p></section>';

    } elseif ($tab === 'spend') {
        $Q = lp_rows($pdo, 'SELECT * FROM hv_lp_spend WHERE day >= ?' . ($svcF ? ' AND svc = ?' : '') . ' ORDER BY day DESC, id DESC LIMIT 200', $svcF ? [$from, $svcF] : [$from]);
        echo '<section class="adm-card"><div class="adm-card-head"><div><h2>Add ad spend</h2><p>Enter what you spent in Meta Ads Manager or Google Ads (₹), and link clicks if you have them. CPC and cost per lead are then worked out per source.</p></div></div>'
            . '<form method="post" class="adm-form-inline" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end"><input type="hidden" name="csrf" value="' . e(csrf()) . '"><input type="hidden" name="do" value="spend">'
            . '<label class="adm-field"><span>Date</span><input type="date" name="day" value="' . date('Y-m-d') . '" required></label><label class="adm-field"><span>Service</span><select name="svc">';
        foreach ($S as $k => $s) echo '<option value="' . e($k) . '"' . ($svcF === $k ? ' selected' : '') . '>' . e($s['short']) . '</option>';
        echo '</select></label><label class="adm-field"><span>Platform</span><select name="src"><option value="facebook-ads">Meta (Facebook/Instagram) ads</option><option value="google-ads">Google Ads</option><option value="youtube-ads">YouTube ads</option><option value="other-ads">Other ads</option></select></label>'
            . '<label class="adm-field"><span>Amount ₹</span><input type="number" name="amount" min="1" required style="width:120px"></label><label class="adm-field"><span>Link clicks</span><input type="number" name="clicks" min="0" placeholder="optional" style="width:120px"></label><label class="adm-field"><span>Campaign / note</span><input name="note" style="width:180px"></label><button class="adm-btn adm-btn-primary">Add</button></form></section>';
        echo '<section class="adm-card adm-card-flush"><div class="adm-table-wrap"><table class="adm-table"><thead><tr><th>Date</th><th>Service</th><th>Platform</th><th>Amount</th><th>Clicks</th><th>CPC</th><th>Note</th><th></th></tr></thead><tbody>';
        foreach ($Q as $r) echo '<tr><td>' . e($r['day']) . '</td><td>' . e($S[$r['svc']]['short'] ?? $r['svc']) . '</td><td>' . e($r['src']) . '</td><td>' . lp_inr($r['amount']) . '</td><td>' . ($r['clicks'] === null ? '–' : (int)$r['clicks']) . '</td><td>' . ($r['clicks'] ? lp_inr($r['amount'] / $r['clicks']) : '–') . '</td><td>' . e((string)$r['note']) . '</td><td>' . adm_act_post('Remove', 'trash', 'unspend', ['id' => (int)$r['id']], 'Remove this spend entry?', true) . '</td></tr>';
        if (!$Q) echo '<tr><td colspan="8" class="adm-muted">No spend entered. Free posts and reels need nothing here.</td></tr>';
        echo '</tbody></table></div></section>';

    } elseif ($tab === 'questions') {
        $w = 'day >= ?' . ($svcF ? ' AND svc = ?' : ''); $a = $svcF ? [$from, $svcF] : [$from];
        foreach ([['agent_miss', 'Questions the assistant could not answer', 'Add good answers for these to the page FAQ so the assistant learns them.'], ['agent_answer', 'Most-used answers', ''], ['agent_q', 'Everything people typed', '']] as [$ev, $h, $p]) {
            $R = lp_rows($pdo, "SELECT detail, COUNT(*) n FROM hv_lp_events WHERE $w AND ev = ? GROUP BY detail ORDER BY n DESC LIMIT 60", array_merge($a, [$ev]));
            echo '<section class="adm-card adm-card-flush lpa-wrap"><div class="adm-card-head" style="padding:16px 18px 0"><div><h2>' . e($h) . '</h2>' . ($p ? '<p>' . e($p) . '</p>' : '') . '</div></div><div class="adm-table-wrap"><table class="adm-table"><thead><tr><th>Text</th><th>Times</th></tr></thead><tbody>';
            foreach ($R as $r) echo '<tr><td class="w">' . e((string)$r['detail']) . '</td><td>' . (int)$r['n'] . '</td></tr>';
            if (!$R) echo '<tr><td colspan="2" class="adm-muted">None yet.</td></tr>';
            echo '</tbody></table></div></section>';
        }

    } else {
        $base = rtrim((string)setting_value($pdo, 'site_url', 'https://hview.in'), '/'); $host = preg_replace('#^https?://#', '', $base);
        echo '<section class="adm-card adm-card-flush lpa-wrap"><div class="adm-card-head" style="padding:16px 18px 0"><div><h2>Links to use in ads, posters and reels</h2><p>Each link records where the visitor came from, so you can compare Instagram, Facebook, YouTube, posters and paid ads.</p></div></div><div class="adm-table-wrap"><table class="adm-table"><thead><tr><th>Use for</th>';
        foreach ($S as $s) echo '<th>' . e($s['short']) . '</th>'; echo '</tr></thead><tbody>';
        foreach (['Instagram reels & bio' => 'instagram', 'Facebook posts' => 'facebook', 'YouTube shorts' => 'youtube', 'WhatsApp status' => 'whatsapp-status', 'Printed posters (QR code)' => 'poster', 'LinkedIn' => 'linkedin'] as $l => $sv) { echo '<tr><td>' . e($l) . '</td>'; foreach ($S as $k => $s) echo '<td><code>' . e($host . '/' . $k . '?s=' . $sv) . '</code></td>'; echo '</tr>'; }
        foreach (['Meta ads (paste in ad URL)' => 'facebook-ads', 'Google Ads (final URL)' => 'google-ads'] as $l => $sv) { echo '<tr><td>' . e($l) . '</td>'; foreach ($S as $k => $s) echo '<td class="w"><code>' . e($base . '/' . $s['slug'] . '/?utm_source=' . $sv . '&utm_medium=cpc&utm_campaign=' . $k) . '</code></td>'; echo '</tr>'; }
        echo '</tbody></table></div></section>';
    }
    adm_foot();
}
