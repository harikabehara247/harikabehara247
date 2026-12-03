<?php
/* /lp/dashboard — landing page analytics for H View admins (r99). */
function lp_dashboard(PDO $pdo){
    if (!function_exists('is_admin') || !is_admin()) { header('Location: /admin/?next=' . rawurlencode('/lp/dashboard')); exit; }
    $S = lp_services(); $tab = preg_replace('/[^a-z]/', '', (string)($_GET['tab'] ?? 'overview')) ?: 'overview';
    $days = in_array((int)($_GET['d'] ?? 30), [1, 7, 30, 90, 365], true) ? (int)$_GET['d'] : 30; $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
    $svcF = isset($S[$_GET['svc'] ?? '']) ? $_GET['svc'] : '';
    $ok = function () { return hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? '')); };
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ok()) {
        $do = (string)($_POST['do'] ?? '');
        if ($do === 'lead') $pdo->prepare('UPDATE hv_lp_leads SET status = ?, note = ?, updated_at = NOW() WHERE id = ?')->execute([in_array($_POST['status'] ?? '', ['new', 'contacted', 'quoted', 'won', 'lost', 'spam'], true) ? $_POST['status'] : 'new', mb_substr((string)($_POST['note'] ?? ''), 0, 1000), (int)($_POST['id'] ?? 0)]);
        if ($do === 'spend' && isset($S[$_POST['svc'] ?? '']) && (int)($_POST['amount'] ?? 0) > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['day'] ?? '')))
            $pdo->prepare('INSERT INTO hv_lp_spend (day, svc, src, amount, clicks, note, created_at) VALUES (?,?,?,?,?,?,NOW())')->execute([$_POST['day'], $_POST['svc'], strtolower(preg_replace('/[^a-z0-9_-]/i', '', (string)($_POST['src'] ?? 'facebook-ads'))) ?: 'ads', (int)$_POST['amount'], ($_POST['clicks'] ?? '') !== '' ? (int)$_POST['clicks'] : null, mb_substr((string)($_POST['note'] ?? ''), 0, 120)]);
        if ($do === 'unspend') $pdo->prepare('DELETE FROM hv_lp_spend WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        header('Location: /lp/dashboard?' . http_build_query(['tab' => $tab, 'd' => $days, 'svc' => $svcF])); exit;
    }
    if ($tab === 'csv') {
        header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="hview-landing-leads-' . date('Ymd') . '.csv"');
        $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); fputcsv($o, ['ID', 'Date', 'Service', 'Name', 'Phone', 'Business', 'City', 'Need', 'Budget', 'Message', 'Via', 'Source', 'Medium', 'Campaign', 'Status', 'Note']);
        $q = $pdo->prepare('SELECT * FROM hv_lp_leads WHERE created_at >= ? ORDER BY id DESC'); $q->execute([$from]);
        foreach ($q as $r) fputcsv($o, [$r['id'], $r['created_at'], $S[$r['svc']]['short'] ?? $r['svc'], $r['name'], $r['phone'], $r['business'], $r['city'], $r['need'], $r['budget'], $r['message'], $r['via'], $r['src'], $r['med'], $r['cmp'], $r['status'], $r['note']]);
        exit;
    }
    $w = 'day >= ?' . ($svcF ? ' AND svc = ?' : ''); $a = $svcF ? [$from, $svcF] : [$from];
    $agg = function ($sql, array $args) use ($pdo) { $q = $pdo->prepare($sql); $q->execute($args); return $q->fetchAll(PDO::FETCH_ASSOC); };
    /* per service funnel */
    $rows = $agg("SELECT svc, COUNT(DISTINCT CASE WHEN ev='view' THEN sid END) visits, COUNT(DISTINCT CASE WHEN ev='view' THEN vid END) visitors, COUNT(DISTINCT CASE WHEN ev='engaged' THEN sid END) engaged,
        SUM(ev='cta') cta, SUM(ev='wa') wa, SUM(ev='call') calls, COUNT(DISTINCT CASE WHEN ev='form_start' THEN sid END) fstart, COUNT(DISTINCT CASE WHEN ev='agent_open' THEN sid END) agent, SUM(ev='scroll' AND detail='90') deep
        FROM hv_lp_events WHERE $w GROUP BY svc", $a);
    $F = []; foreach ($S as $k => $s) $F[$k] = ['visits' => 0, 'visitors' => 0, 'engaged' => 0, 'cta' => 0, 'wa' => 0, 'calls' => 0, 'fstart' => 0, 'agent' => 0, 'deep' => 0, 'leads' => 0, 'spend' => 0];
    foreach ($rows as $r) if (isset($F[$r['svc']])) $F[$r['svc']] = array_merge($F[$r['svc']], array_map('intval', array_diff_key($r, ['svc' => 1])));
    foreach ($agg('SELECT svc, COUNT(*) n FROM hv_lp_leads WHERE created_at >= ?' . ($svcF ? ' AND svc = ?' : '') . " AND status <> 'spam' GROUP BY svc", $a) as $r) if (isset($F[$r['svc']])) $F[$r['svc']]['leads'] = (int)$r['n'];
    foreach ($agg('SELECT svc, SUM(amount) n FROM hv_lp_spend WHERE ' . $w . ' GROUP BY svc', $a) as $r) if (isset($F[$r['svc']])) $F[$r['svc']]['spend'] = (int)$r['n'];
    $T = array_fill_keys(array_keys(reset($F)), 0); foreach ($F as $k => $f) if (!$svcF || $k === $svcF) foreach ($f as $x => $v) $T[$x] += $v;
    /* by source */
    $src = $agg("SELECT src, COUNT(DISTINCT CASE WHEN ev='view' THEN sid END) visits, SUM(ev='wa') wa, SUM(ev='call') calls, SUM(ev='cta') cta FROM hv_lp_events WHERE $w GROUP BY src ORDER BY visits DESC LIMIT 25", $a);
    $sl = []; foreach ($agg("SELECT COALESCE(src,'direct') src, COUNT(*) n FROM hv_lp_leads WHERE created_at >= ?" . ($svcF ? ' AND svc = ?' : '') . " AND status <> 'spam' GROUP BY src", $a) as $r) $sl[$r['src']] = (int)$r['n'];
    $ss = []; $sc = []; foreach ($agg("SELECT src, SUM(amount) n, SUM(clicks) c FROM hv_lp_spend WHERE $w GROUP BY src", $a) as $r) { $ss[$r['src']] = (int)$r['n']; $sc[$r['src']] = (int)$r['c']; }
    /* daily */
    $daily = []; for ($i = $days - 1; $i >= 0 && $days <= 90; $i--) $daily[date('Y-m-d', strtotime("-$i days"))] = [0, 0];
    foreach ($agg("SELECT day, COUNT(DISTINCT CASE WHEN ev='view' THEN sid END) v FROM hv_lp_events WHERE $w GROUP BY day", $a) as $r) if (isset($daily[$r['day']])) $daily[$r['day']][0] = (int)$r['v'];
    foreach ($agg("SELECT DATE(created_at) day, COUNT(*) n FROM hv_lp_leads WHERE created_at >= ?" . ($svcF ? ' AND svc = ?' : '') . " AND status <> 'spam' GROUP BY DATE(created_at)", $a) as $r) if (isset($daily[$r['day']])) $daily[$r['day']][1] = (int)$r['n'];
    $pct = function ($a, $b) { return $b > 0 ? round($a * 100 / $b, 1) . '%' : '–'; }; $inr = function ($v) { return '₹' . number_format((float)$v, $v < 100 && $v != (int)$v ? 2 : 0); };
    $self = function (array $p = []) use ($tab, $days, $svcF) { return '/lp/dashboard?' . http_build_query($p + ['tab' => $tab, 'd' => $days, 'svc' => $svcF]); };
    header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Landing pages · H View</title>
<style>:root{--b:#5b4bff;--ink:#14162b;--mut:#61667f;--line:#e5e6ef;--bg:#f5f6fb}*{box-sizing:border-box}body{margin:0;font:14.5px/1.5 system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;background:var(--bg);color:var(--ink)}
header{display:flex;flex-wrap:wrap;gap:12px;align-items:center;padding:14px 22px;background:#0b0b1a;color:#fff}header b{font-size:17px}header a{color:#c9ccff;text-decoration:none}main{max-width:1200px;margin:0 auto;padding:20px}
nav.t{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:16px}nav.t a,.f a{padding:8px 14px;border-radius:999px;background:#fff;box-shadow:inset 0 0 0 1px var(--line);text-decoration:none;color:var(--ink);font-weight:600}nav.t a.on,.f a.on{background:var(--b);color:#fff;box-shadow:none}
.f{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:16px;align-items:center}.f span{color:var(--mut);margin:0 4px 0 10px}
section{background:#fff;border-radius:16px;box-shadow:0 0 0 1px var(--line);padding:18px;margin-bottom:16px;overflow:auto}h2{font-size:17px;margin:0 0 12px}
.kpi{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px}.kpi div{padding:12px;border-radius:12px;background:var(--bg)}.kpi small{display:block;color:var(--mut);font-size:12px}.kpi b{font-size:22px}
table{width:100%;border-collapse:collapse;font-size:14px}th,td{padding:8px 8px;border-bottom:1px solid var(--line);text-align:left;vertical-align:top;white-space:nowrap}td.w{white-space:normal;min-width:220px}th{color:var(--mut);font-size:12px;text-transform:uppercase;letter-spacing:.04em}
.bars{display:flex;align-items:flex-end;gap:3px;height:140px;padding-top:10px}.bars div{flex:1;display:flex;flex-direction:column;justify-content:flex-end;gap:2px;min-width:4px}.bars i{display:block;background:#c9c3ff;border-radius:3px 3px 0 0}.bars i.l{background:#1fb855}
.m{color:var(--mut);font-size:13px}input,select,textarea,button{font:inherit;padding:7px 10px;border-radius:8px;border:1px solid #d7d9e6}button{background:var(--b);color:#fff;border:0;font-weight:700;cursor:pointer}form.i{display:flex;gap:6px;flex-wrap:wrap;align-items:center}
.st{display:inline-block;padding:2px 9px;border-radius:999px;font-size:12px;font-weight:700;background:#eef0ff}.st.won{background:#e3f7ea;color:#0f7b39}.st.lost,.st.spam{background:#fdecec;color:#b42318}.st.new{background:#fff3df;color:#9a5b00}</style></head><body>
<header><b>Landing pages</b><span class="m" style="color:#aab">Website · CRM · ERP</span><a href="/website-development/" target="_blank">Website ↗</a><a href="/crm-development/" target="_blank">CRM ↗</a><a href="/erp-development/" target="_blank">ERP ↗</a><a href="/admin/" style="margin-left:auto">H View Admin</a></header>
<main>
<nav class="t"><?php foreach (['overview' => 'Overview', 'leads' => 'Leads', 'spend' => 'Ad spend & CPC', 'questions' => 'Assistant questions', 'links' => 'Links for ads & reels'] as $k => $l): ?><a class="<?=$tab === $k ? 'on' : ''?>" href="<?=e($self(['tab' => $k]))?>"><?=e($l)?></a><?php endforeach ?></nav>
<div class="f"><?php foreach ([1 => 'Today', 7 => '7 days', 30 => '30 days', 90 => '90 days', 365 => '1 year'] as $k => $l): ?><a class="<?=$days === $k ? 'on' : ''?>" href="<?=e($self(['d' => $k]))?>"><?=e($l)?></a><?php endforeach ?><span>Service</span><a class="<?=$svcF === '' ? 'on' : ''?>" href="<?=e($self(['svc' => '']))?>">All</a><?php foreach ($S as $k => $s): ?><a class="<?=$svcF === $k ? 'on' : ''?>" href="<?=e($self(['svc' => $k]))?>"><?=e($s['short'])?></a><?php endforeach ?></div>

<?php if ($tab === 'overview'): ?>
<section><h2>Funnel<?=$svcF ? ' · ' . e($S[$svcF]['short']) : ''?>, last <?=$days?> day<?=$days > 1 ? 's' : ''?></h2><div class="kpi">
<div><small>Visits (sessions)</small><b><?=number_format($T['visits'])?></b></div><div><small>Unique visitors</small><b><?=number_format($T['visitors'])?></b></div>
<div><small>Stayed 15 s+</small><b><?=$pct($T['engaged'], $T['visits'])?></b></div><div><small>Read to the end</small><b><?=$pct($T['deep'], $T['visits'])?></b></div>
<div><small>Quote button clicks</small><b><?=number_format($T['cta'])?></b></div><div><small>WhatsApp clicks</small><b><?=number_format($T['wa'])?></b></div><div><small>Call clicks</small><b><?=number_format($T['calls'])?></b></div>
<div><small>Started the form</small><b><?=number_format($T['fstart'])?></b></div><div><small>Assistant chats</small><b><?=number_format($T['agent'])?></b></div>
<div><small>Leads</small><b><?=number_format($T['leads'])?></b></div><div><small>Visit → lead</small><b><?=$pct($T['leads'], $T['visits'])?></b></div>
<div><small>Ad spend</small><b><?=$inr($T['spend'])?></b></div><div><small>Cost per visit</small><b><?=$T['spend'] && $T['visits'] ? $inr($T['spend'] / $T['visits']) : '–'?></b></div><div><small>Cost per lead</small><b><?=$T['spend'] && $T['leads'] ? $inr($T['spend'] / $T['leads']) : '–'?></b></div>
</div><p class="m">WhatsApp and call clicks show intent; the actual chats and calls happen in Live chat and on the phone. Bots and crawlers are not counted.</p></section>
<?php if ($daily && $days >= 7): $mx = max(1, max(array_map(function ($x) { return $x[0]; }, $daily))); ?><section><h2>Daily visits <span class="m">(purple)</span> and leads <span class="m">(green)</span></h2><div class="bars"><?php foreach ($daily as $dy => [$v, $l]): ?><div title="<?=e(date('j M', strtotime($dy)) . ': ' . $v . ' visits, ' . $l . ' leads')?>"><i style="height:<?=round($v / $mx * 120)?>px"></i><?php if ($l): ?><i class="l" style="height:<?=max(4, round($l / $mx * 120))?>px"></i><?php endif ?></div><?php endforeach ?></div></section><?php endif ?>
<?php if (!$svcF): ?><section><h2>By service</h2><table><tr><th>Service</th><th>Visits</th><th>Visitors</th><th>Quote clicks</th><th>WhatsApp</th><th>Calls</th><th>Form starts</th><th>Leads</th><th>Visit → lead</th><th>Spend</th><th>Cost/lead</th></tr>
<?php foreach ($F as $k => $f): ?><tr><td><b><?=e($S[$k]['short'])?></b></td><td><?=$f['visits']?></td><td><?=$f['visitors']?></td><td><?=$f['cta']?></td><td><?=$f['wa']?></td><td><?=$f['calls']?></td><td><?=$f['fstart']?></td><td><b><?=$f['leads']?></b></td><td><?=$pct($f['leads'], $f['visits'])?></td><td><?=$inr($f['spend'])?></td><td><?=$f['spend'] && $f['leads'] ? $inr($f['spend'] / $f['leads']) : '–'?></td></tr><?php endforeach ?></table></section><?php endif ?>
<section><h2>Where visitors come from</h2><table><tr><th>Source</th><th>Visits</th><th>Quote clicks</th><th>WhatsApp</th><th>Calls</th><th>Leads</th><th>Visit → lead</th><th>Spend</th><th>CPC</th><th>Cost/lead</th></tr>
<?php foreach ($src as $r): $sp = $ss[$r['src']] ?? 0; $ld = $sl[$r['src']] ?? 0; $clk = ($sc[$r['src']] ?? 0) ?: (int)$r['visits']; ?><tr><td><b><?=e($r['src'])?></b></td><td><?=(int)$r['visits']?></td><td><?=(int)$r['cta']?></td><td><?=(int)$r['wa']?></td><td><?=(int)$r['calls']?></td><td><?=$ld?></td><td><?=$pct($ld, (int)$r['visits'])?></td><td><?=$sp ? $inr($sp) : '–'?></td><td><?=$sp && $clk ? $inr($sp / $clk) : '–'?></td><td><?=$sp && $ld ? $inr($sp / $ld) : '–'?></td></tr><?php endforeach ?>
<?php if (!$src): ?><tr><td colspan="10" class="m">No visits yet in this period.</td></tr><?php endif ?></table><p class="m">CPC uses the clicks you enter from the ad platform; if you leave clicks empty, it uses landing visits from that source.</p></section>

<?php elseif ($tab === 'leads'): $q = $pdo->prepare('SELECT * FROM hv_lp_leads WHERE created_at >= ?' . ($svcF ? ' AND svc = ?' : '') . ' ORDER BY id DESC LIMIT 300'); $q->execute($a); $L = $q->fetchAll(PDO::FETCH_ASSOC); ?>
<section><h2>Leads (<?=count($L)?>) <a class="m" style="margin-left:10px" href="<?=e($self(['tab' => 'csv']))?>">Download CSV</a></h2><table><tr><th>When</th><th>Service</th><th>Name &amp; phone</th><th>Business</th><th>Need / message</th><th>Source</th><th>Status &amp; note</th></tr>
<?php foreach ($L as $r): $wa = 'https://wa.me/91' . $r['phone'] . '?text=' . rawurlencode('Hi ' . $r['name'] . ', this is H View. Thank you for your enquiry about ' . ($S[$r['svc']]['wa'] ?? 'our services') . '. '); ?><tr>
<td><?=e(date('j M, g:i A', strtotime($r['created_at'])))?><br><span class="m">#L<?=(int)$r['id']?> · <?=e($r['via'])?></span></td><td><?=e($S[$r['svc']]['short'] ?? $r['svc'])?></td>
<td><b><?=e($r['name'])?></b><br><a href="tel:+91<?=e($r['phone'])?>"><?=e($r['phone'])?></a> · <a href="<?=e($wa)?>" target="_blank" rel="noopener">WhatsApp</a></td><td class="w"><?=e(trim($r['business'] . ' ' . ($r['city'] ? '· ' . $r['city'] : '')))?></td>
<td class="w"><?=e((string)$r['need'])?><?=$r['budget'] ? ' · ' . e($r['budget']) : ''?><?php if ($r['message']): ?><br><span class="m"><?=nl2br(e(mb_substr($r['message'], 0, 400)))?></span><?php endif ?></td><td><?=e((string)($r['src'] ?: 'direct'))?><?=$r['cmp'] ? '<br><span class="m">' . e($r['cmp']) . '</span>' : ''?></td>
<td><form method="post" class="i"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="do" value="lead"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><span class="st <?=e($r['status'])?>"><?=e($r['status'])?></span>
<select name="status"><?php foreach (['new', 'contacted', 'quoted', 'won', 'lost', 'spam'] as $s): ?><option<?=$r['status'] === $s ? ' selected' : ''?>><?=$s?></option><?php endforeach ?></select><input name="note" value="<?=e((string)$r['note'])?>" placeholder="Note" style="width:150px"><button>Save</button></form></td></tr><?php endforeach ?>
<?php if (!$L): ?><tr><td colspan="7" class="m">No leads yet in this period.</td></tr><?php endif ?></table></section>

<?php elseif ($tab === 'spend'): $q = $pdo->prepare('SELECT * FROM hv_lp_spend WHERE ' . $w . ' ORDER BY day DESC, id DESC LIMIT 200'); $q->execute($a); ?>
<section><h2>Add ad spend</h2><p class="m">Enter what you spent from Meta Ads Manager or Google Ads (amount in ₹, and link clicks if you have them). CPC and cost per lead are then calculated per source.</p>
<form method="post" class="i"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="do" value="spend"><input type="date" name="day" value="<?=date('Y-m-d')?>" required><select name="svc"><?php foreach ($S as $k => $s): ?><option value="<?=e($k)?>"<?=$svcF === $k ? ' selected' : ''?>><?=e($s['short'])?></option><?php endforeach ?></select>
<select name="src"><option value="facebook-ads">Meta (Facebook/Instagram) ads</option><option value="google-ads">Google Ads</option><option value="youtube-ads">YouTube ads</option><option value="other-ads">Other ads</option></select><input type="number" name="amount" min="1" placeholder="Amount ₹" required style="width:120px"><input type="number" name="clicks" min="0" placeholder="Link clicks (optional)" style="width:170px"><input name="note" placeholder="Campaign / note" style="width:180px"><button>Add</button></form></section>
<section><h2>Spend entries</h2><table><tr><th>Date</th><th>Service</th><th>Source</th><th>Amount</th><th>Clicks</th><th>CPC</th><th>Note</th><th></th></tr><?php foreach ($q as $r): ?><tr><td><?=e($r['day'])?></td><td><?=e($S[$r['svc']]['short'] ?? $r['svc'])?></td><td><?=e($r['src'])?></td><td><?=$inr($r['amount'])?></td><td><?=$r['clicks'] === null ? '–' : (int)$r['clicks']?></td><td><?=$r['clicks'] ? $inr($r['amount'] / $r['clicks']) : '–'?></td><td><?=e((string)$r['note'])?></td>
<td><form method="post" onsubmit="return confirm('Remove this entry?')"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="do" value="unspend"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button style="background:#fdecec;color:#b42318">Remove</button></form></td></tr><?php endforeach ?></table></section>

<?php elseif ($tab === 'questions'): $miss = $agg("SELECT detail, COUNT(*) n FROM hv_lp_events WHERE $w AND ev = 'agent_miss' GROUP BY detail ORDER BY n DESC LIMIT 60", $a); $qs = $agg("SELECT detail, COUNT(*) n FROM hv_lp_events WHERE $w AND ev = 'agent_q' GROUP BY detail ORDER BY n DESC LIMIT 60", $a); $ans = $agg("SELECT detail, COUNT(*) n FROM hv_lp_events WHERE $w AND ev = 'agent_answer' GROUP BY detail ORDER BY n DESC LIMIT 20", $a); ?>
<section><h2>Questions the assistant could not answer</h2><p class="m">Add good answers for these to the page FAQ (lp-core/content.php) so the assistant learns them.</p><table><tr><th>Question</th><th>Times</th></tr><?php foreach ($miss as $r): ?><tr><td class="w"><?=e((string)$r['detail'])?></td><td><?=(int)$r['n']?></td></tr><?php endforeach ?><?php if (!$miss): ?><tr><td colspan="2" class="m">None yet.</td></tr><?php endif ?></table></section>
<section><h2>Most-used answers</h2><table><tr><th>Answer</th><th>Times</th></tr><?php foreach ($ans as $r): ?><tr><td class="w"><?=e((string)$r['detail'])?></td><td><?=(int)$r['n']?></td></tr><?php endforeach ?></table></section>
<section><h2>Everything people typed</h2><table><tr><th>Message</th><th>Times</th></tr><?php foreach ($qs as $r): ?><tr><td class="w"><?=e((string)$r['detail'])?></td><td><?=(int)$r['n']?></td></tr><?php endforeach ?></table></section>

<?php else: $base = rtrim((string)setting_value($pdo, 'site_url', 'https://hview.in'), '/'); ?>
<section><h2>Links to use in ads, posters and reels</h2><p class="m">Each link records where the visitor came from, so the dashboard can compare Instagram, Facebook, YouTube, posters and paid ads.</p><table><tr><th>Use for</th><?php foreach ($S as $s): ?><th><?=e($s['short'])?></th><?php endforeach ?></tr>
<?php foreach (['Instagram reels & bio' => 'instagram', 'Facebook posts' => 'facebook', 'YouTube shorts' => 'youtube', 'WhatsApp status' => 'whatsapp-status', 'Printed posters (QR code)' => 'poster', 'LinkedIn' => 'linkedin'] as $l => $sv): ?><tr><td><?=e($l)?></td><?php foreach ($S as $k => $s): ?><td><code><?=e(preg_replace('#^https?://#', '', $base))?>/<?=e($k)?>?s=<?=e($sv)?></code></td><?php endforeach ?></tr><?php endforeach ?>
<tr><td>Meta ads (paste in ad URL)</td><?php foreach ($S as $k => $s): ?><td><code><?=e($base . '/' . $s['slug'] . '/?utm_source=facebook-ads&utm_medium=cpc&utm_campaign=' . $k)?></code></td><?php endforeach ?></tr>
<tr><td>Google Ads (final URL)</td><?php foreach ($S as $k => $s): ?><td><code><?=e($base . '/' . $s['slug'] . '/?utm_source=google-ads&utm_medium=cpc&utm_campaign=' . $k)?></code></td><?php endforeach ?></tr></table></section>
<?php endif ?>
</main></body></html><?php
}
