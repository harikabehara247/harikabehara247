<?php
/* =====================================================================
 * STAGING console for the AI Receptionist: /business-staging/hq/
 * H View admins only (checked by the front controller and again here).
 * AI provider settings (encrypted key, never shown back), free key check,
 * paid test reply (only when "Allow paid AI requests" is on), spend ceilings,
 * payment decisions (idempotent), workspace domain lists, usage, audit log.
 * ===================================================================== */
if (!function_exists('is_admin') || !is_admin()) { http_response_code(404); exit('Not found'); }
bzp_migrate($pdo);
if (!function_exists('hv_secret_enc')) require_once BZ_ROOT . '/admin-core/mailer.php';
$tok = $_SESSION['bzs_hq_csrf'] ?? ($_SESSION['bzs_hq_csrf'] = bin2hex(random_bytes(20)));
$actor = 'admin:' . (string)($_SESSION['hv_user']['login'] ?? $_SESSION['hv_user']['user_login'] ?? $_SESSION['hv_user']['email'] ?? 'admin');
$tab = preg_replace('/[^a-z]/', '', (string)($_GET['tab'] ?? 'ai')) ?: 'ai';
$self = '/business-staging/hq/';
$go = function ($tab, $msg = '', $type = 'ok') use ($self) { if ($msg !== '') $_SESSION['bzs_hq_flash'] = [$type, $msg]; header('Location: ' . $self . '?tab=' . $tab); exit; };
$flash = $_SESSION['bzs_hq_flash'] ?? null; unset($_SESSION['bzs_hq_flash']);
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($tok, (string)($_POST['csrf'] ?? ''))) { http_response_code(419); exit('Session expired. Go back and reload the page.'); }
    $do = (string)($_POST['do'] ?? '');
    if ($do === 'ai_save') {
        $prov = (string)($_POST['provider'] ?? 'none'); if (!isset(bz_ai_providers()[$prov])) $prov = 'none';
        $model = trim((string)($_POST['model'] ?? '')); if ($model !== '' && !preg_match('/^[A-Za-z0-9._:\/-]{2,80}$/', $model)) $go('ai', 'That model ID does not look right.', 'err');
        $num = function ($k, $min, $max, $def) { $v = $_POST[$k] ?? $def; return (string)max($min, min($max, is_numeric($v) ? 0 + $v : $def)); };
        $kv = ['bzs_ai_provider' => $prov, 'bzs_ai_model' => $model, 'bzs_ai_timeout' => $num('timeout', 5, 60, 20), 'bzs_ai_max_out' => $num('max_out', 100, 1500, 400),
            'bzs_ai_kb_chars' => $num('kb_chars', 2000, 40000, 12000), 'bzs_ai_conv_cap' => $num('conv_cap', 1, 20, 3), 'bzs_ai_ceiling_inr' => $num('ceiling_inr', 0, 100000, 500),
            'bzs_ai_ws_pct' => $num('ws_pct', 0, 100, 15), 'bzs_ai_trial_inr' => $num('trial_inr', 0, 5000, 50), 'bzs_ai_fx' => $num('fx', 50, 200, 116),
            'bzs_ai_price_in' => $num('price_in', 0, 100, bz_ai_providers()[$prov]['in']), 'bzs_ai_price_out' => $num('price_out', 0, 400, bz_ai_providers()[$prov]['out']),
            'bzs_ai_fallback' => in_array($_POST['fallback'] ?? '', ['rules', 'handoff'], true) ? $_POST['fallback'] : 'rules',
            'bzs_ai_paid_ok' => !empty($_POST['paid_ok']) ? '1' : '0'];
        $newKey = trim((string)($_POST['api_key'] ?? ''));
        if ($newKey !== '') {
            if (!preg_match('/^[\x21-\x7e]{20,300}$/', $newKey)) $go('ai', 'That API key does not look right (no spaces, 20+ characters).', 'err');
            $kv['bzs_ai_key'] = hv_secret_enc($newKey); $kv['bzs_ai_key_saved'] = date('Y-m-d H:i') . ' by ' . $actor;
        }
        if (!empty($_POST['forget_key'])) { $kv['bzs_ai_key'] = ''; $kv['bzs_ai_key_saved'] = ''; }
        $before = bz_ai_cfg($pdo);
        site_settings_save($pdo, $kv); bz_ai_cfg_reset();
        $chg = []; foreach ($kv as $k => $v) if ($k !== 'bzs_ai_key' && (string)($before[substr($k, 7)] ?? '') !== (string)$v) $chg[substr($k, 7)] = $v;
        if (isset($kv['bzs_ai_key'])) $chg['key'] = $kv['bzs_ai_key'] === '' ? 'removed' : 'replaced';
        bzp_audit($pdo, null, $actor, 'ai_settings', null, $chg);
        $go('ai', 'AI settings saved.' . ($newKey !== '' ? ' The key is stored encrypted and will not be shown again.' : ''));
    }
    if ($do === 'ai_check') {
        $c = bz_ai_cfg($pdo); $key = bz_ai_key($pdo);
        $result = $key === '' ? ['ok' => false, 'error' => 'Save an API key first.', 'models' => []] : bz_ai_check_key($c['provider'], $key, $c['model']);
        bzp_audit($pdo, null, $actor, 'ai_key_check', $c['provider'], ['ok' => $result['ok'], 'has_model' => $result['has_model'] ?? false, 'error' => $result['error'] ?? '']);
        $tab = 'ai';
    }
    if ($do === 'ai_test') {
        $c = bz_ai_cfg($pdo); $tab = 'ai';
        if ($c['paid_ok'] !== '1') $result = ['ok' => false, 'error' => 'Paid AI requests are switched off. Turn on "Allow paid AI requests" only after approving the test budget.', 'models' => []];
        else {
            $lang = (string)($_POST['lang'] ?? 'en');
            $q = ['en' => 'What is the price of a men\'s haircut and are you open on Sunday?', 'hi' => 'पुरुषों के हेयरकट की कीमत क्या है और क्या आप रविवार को खुले हैं?',
                'te' => 'మగవారి హెయిర్ కట్ ధర ఎంత? ఆదివారం తెరిచి ఉంటారా?', 'hinglish' => 'Bhai haircut kitne ka hai aur Sunday ko open ho kya?'][$lang] ?? 'Hello';
            $sys = "You are the receptionist of Glow Studio (test). Facts: Haircut (men) Rs 299, 30 min. Open Mon-Sat 10 AM-7 PM, closed Sunday. Reply in the customer's language and script, 1-2 sentences, as JSON {\"reply\":\"...\"}.";
            try { $r = bz_ai_call($pdo, $sys, [['role' => 'user', 'content' => $q]], 200);
                $result = ['ok' => true, 'question' => $q, 'reply' => $r['text'], 'in' => $r['in'], 'out' => $r['out'], 'cost' => $r['cost_mp'] / 100000, 'ms' => $r['ms'], 'models' => []];
            } catch (Throwable $e) { $result = ['ok' => false, 'error' => $e->getMessage(), 'models' => []]; }
            bzp_audit($pdo, null, $actor, 'ai_test_reply', $c['provider'] . '/' . $c['model'], ['ok' => $result['ok'], 'lang' => $lang, 'in' => $result['in'] ?? 0, 'out' => $result['out'] ?? 0, 'cost_inr' => $result['cost'] ?? 0, 'ms' => $result['ms'] ?? 0, 'error' => $result['error'] ?? '']);
            if (!empty($result['ok'])) $pdo->prepare("INSERT INTO hv_bzs_usage (ws_id, month, ai_in, ai_out, ai_cost_mp) VALUES (0,?,?,?,?) ON DUPLICATE KEY UPDATE ai_in = ai_in + VALUES(ai_in), ai_out = ai_out + VALUES(ai_out), ai_cost_mp = ai_cost_mp + VALUES(ai_cost_mp)")->execute([date('Y-m'), $r['in'], $r['out'], $r['cost_mp']]);
        }
    }
    if ($do === 'pay') { [$ok, $msg] = bzp_pay_decide($pdo, (int)($_POST['id'] ?? 0), (string)($_POST['decision'] ?? ''), $actor, (string)($_POST['note'] ?? '')); $go('pay', $msg, $ok ? 'ok' : 'err'); }
    if ($do === 'domains') {
        $w = bz_ws($pdo, (int)($_POST['ws'] ?? 0)); if (!$w) $go('ws', 'Business not found.', 'err');
        $d = []; foreach (preg_split('/[\s,]+/', strtolower((string)($_POST['domains'] ?? ''))) as $x) { $x = preg_replace('#^https?://#', '', rtrim(trim($x), '/')); if ($x !== '' && preg_match('/^(\*\.)?[a-z0-9.-]+\.[a-z]{2,}$/', $x)) $d[] = $x; }
        bz_ws_save_cfg($pdo, $w, ['domains' => implode(', ', array_unique($d))]);
        bzp_audit($pdo, $w['id'], $actor, 'ws_domains', null, ['domains' => $d]);
        $go('ws', 'Allowed websites saved for ' . $w['name'] . '.');
    }
    if ($do === 'theme') {
        $w = bz_ws($pdo, (int)($_POST['ws'] ?? 0)); if (!$w) $go('ws', 'Business not found.', 'err');
        $t = bz_theme_clean($_POST['t'] ?? []); bz_ws_save_cfg($pdo, $w, ['theme' => $t]);
        bzp_audit($pdo, $w['id'], $actor, 'ws_theme', null, $t);
        $_SESSION['bzs_hq_flash'] = ['ok', 'Theme saved for ' . $w['name'] . '.']; header('Location: ' . $self . '?tab=theme&ws=' . (int)$w['id']); exit;
    }
    if ($do === 'testers') {
        $em = []; foreach (preg_split('/[\s,]+/', strtolower((string)($_POST['testers'] ?? ''))) as $x) if (filter_var($x, FILTER_VALIDATE_EMAIL)) $em[] = $x;
        site_settings_save($pdo, ['bzs_testers' => implode(',', array_unique($em))]); bzp_audit($pdo, null, $actor, 'testers', null, ['count' => count($em)]);
        $go('ws', 'Test accounts saved.');
    }
}

$c = bz_ai_cfg($pdo); $P = bz_ai_providers(); $hasKey = (string)setting_value($pdo, 'bzs_ai_key', '') !== '';
$m = date('Y-m'); $gCost = bz_ai_month_cost_mp($pdo) / 100000;
$rupee = function ($v, $d = 2) { return '₹' . number_format((float)$v, $d); };
header('Content-Type: text/html; charset=utf-8');
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>AI Receptionist staging console · H View</title>
<style>
:root{--b:#1E4CFF;--ink:#14161f;--mut:#5d6475;--line:#e3e6ee;--bg:#f6f7fb;--ok:#0a7a45;--err:#b42318;--warn:#9a5b00}
*{box-sizing:border-box}body{margin:0;font:15px/1.5 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:var(--ink);background:var(--bg)}
header{background:#14161f;color:#fff;padding:14px 20px;display:flex;gap:14px;align-items:center;flex-wrap:wrap}header b{font-size:16px}.stg{background:#ffb020;color:#14161f;font-weight:800;font-size:12px;padding:3px 8px;border-radius:6px}
header a{color:#c9d2ff;text-decoration:none;font-size:14px}nav{display:flex;gap:4px;padding:10px 20px;background:#fff;border-bottom:1px solid var(--line);overflow:auto}
nav a{padding:8px 12px;border-radius:8px;color:var(--mut);text-decoration:none;font-weight:600;white-space:nowrap}nav a.on{background:#eef2ff;color:var(--b)}
main{max-width:1060px;margin:0 auto;padding:20px}section{background:#fff;border:1px solid var(--line);border-radius:14px;padding:18px 20px;margin-bottom:16px}
h1{font-size:20px;margin:0 0 4px}h2{font-size:17px;margin:0 0 10px}p.m,.m{color:var(--mut);font-size:13.5px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px 16px}label{display:flex;flex-direction:column;gap:4px;font-weight:600;font-size:13.5px}
input,select,textarea{font:inherit;padding:9px 10px;border:1px solid #cfd4e0;border-radius:9px;background:#fff;font-weight:400}label small{font-weight:400;color:var(--mut)}
.chk{flex-direction:row;align-items:flex-start;gap:10px;padding:12px;border:1px solid #f1c27d;background:#fff8ec;border-radius:10px}.chk input{margin-top:4px}
button,.btn{font:inherit;font-weight:700;padding:9px 16px;border-radius:9px;border:0;background:var(--b);color:#fff;cursor:pointer}button.sec{background:#eef2ff;color:var(--b)}button.dan{background:#fdecea;color:var(--err)}
button:disabled{opacity:.45;cursor:not-allowed}.row{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:12px}
.fl{padding:10px 14px;border-radius:10px;margin-bottom:14px;font-weight:600}.fl.ok{background:#e7f6ee;color:var(--ok)}.fl.err{background:#fdecea;color:var(--err)}
table{width:100%;border-collapse:collapse;font-size:14px}th,td{text-align:left;padding:8px 6px;border-bottom:1px solid var(--line);vertical-align:top}th{color:var(--mut);font-weight:600;font-size:12.5px;text-transform:uppercase;letter-spacing:.03em}
.pill{display:inline-block;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:700;background:#eef0f5}.pill.ok{background:#e7f6ee;color:var(--ok)}.pill.err{background:#fdecea;color:var(--err)}.pill.warn{background:#fff3df;color:var(--warn)}
code{background:#f1f3f8;padding:1px 5px;border-radius:5px;font-size:13px}.kpi{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px}.kpi div{border:1px solid var(--line);border-radius:10px;padding:10px 12px}.kpi b{display:block;font-size:20px}
@media(max-width:640px){main{padding:12px}section{padding:14px}th:nth-child(n+5),td:nth-child(n+5){display:none}}
</style></head><body>
<header><b>AI Receptionist</b><span class="stg">STAGING</span><a href="/business-staging/">Staging site</a><a href="/business-staging/app/">Staging app</a><a href="/admin/">H View Admin</a></header>
<nav><?php foreach (['ai' => 'AI provider', 'pay' => 'Payments', 'ws' => 'Businesses', 'theme' => 'Theme', 'usage' => 'Usage & cost', 'audit' => 'Audit log'] as $k => $l): ?><a href="?tab=<?=$k?>" class="<?=$tab === $k ? 'on' : ''?>"><?=e($l)?></a><?php endforeach ?></nav>
<main>
<?php if ($flash): ?><div class="fl <?=e($flash[0])?>"><?=e($flash[1])?></div><?php endif ?>

<?php if ($tab === 'ai'): ?>
<section><h1>AI provider</h1>
<p class="m">One provider at a time. The key is stored encrypted on the server and is never shown again, not even partly. While <b>Allow paid AI requests</b> is off, nothing that can be billed is sent: chats use the built-in answer engine and only the free key check works.</p>
<div class="kpi" style="margin-top:12px">
<div><span class="m">Status</span><b><?=$c['provider'] === 'none' ? 'Off' : ($c['paid_ok'] === '1' && $hasKey ? 'Live' : 'Not live')?></b><span class="m"><?=e($P[$c['provider']]['label'])?></span></div>
<div><span class="m">API key</span><b><?=$hasKey ? 'Saved' : 'None'?></b><span class="m"><?=$hasKey ? e((string)$c['key_saved']) : 'Add below'?></span></div>
<div><span class="m">AI cost this month</span><b><?=$rupee($gCost)?></b><span class="m">of <?=$rupee($c['ceiling_inr'], 0)?> ceiling</span></div>
<div><span class="m">Paid requests</span><b><?=$c['paid_ok'] === '1' ? 'Allowed' : 'Blocked'?></b><span class="m"><?=$c['paid_ok'] === '1' ? 'Owner approved' : 'Waiting for approval'?></span></div>
</div></section>

<?php if ($result !== null): ?><section><h2><?=!empty($result['question']) || isset($result['reply']) ? 'Test reply' : 'Key check'?>: <span class="pill <?=!empty($result['ok']) ? 'ok' : 'err'?>"><?=!empty($result['ok']) ? 'OK' : 'Failed'?></span></h2>
<?php if (empty($result['ok'])): ?><p><?=e($result['error'] ?? 'Unknown error')?></p>
<?php elseif (isset($result['reply'])): ?><p><b>Question:</b> <?=e($result['question'])?></p><p><b>Reply:</b> <?=e($result['reply'])?></p><p class="m"><?=number_format($result['in'])?> input + <?=number_format($result['out'])?> output tokens · <?=$rupee($result['cost'], 4)?> · <?=number_format($result['ms'])?> ms</p>
<?php else: ?><p>The key works. <?=count($result['models'])?> models available. Selected model <code><?=e($c['model'])?></code>: <?=!empty($result['has_model']) ? '<span class="pill ok">available</span>' : '<span class="pill warn">not in the list</span> pick one below'?></p>
<details><summary>Models this key can use</summary><p class="m" style="column-width:240px"><?=implode('<br>', array_map('e', $result['models']))?></p></details><?php endif ?></section><?php endif ?>

<section><h2>Settings</h2>
<form method="post"><input type="hidden" name="csrf" value="<?=e($tok)?>"><input type="hidden" name="do" value="ai_save">
<div class="grid">
<label>Provider<select name="provider"><?php foreach ($P as $k => $p): ?><option value="<?=e($k)?>"<?=$c['provider'] === $k ? ' selected' : ''?>><?=e($p['label'])?></option><?php endforeach ?></select><small>Defaults: <?php foreach ($P as $k => $p) if ($p['model']) echo e($p['label']) . ' <code>' . e($p['model']) . '</code> '; ?></small></label>
<label>Model ID<input name="model" value="<?=e($c['model'])?>" placeholder="leave empty for the default" autocomplete="off"><small>Check the exact ID with "Check key".</small></label>
<label>API key<input type="password" name="api_key" value="" autocomplete="new-password" placeholder="<?=$hasKey ? 'Saved. Paste a new key to replace it' : 'Paste the API key here'?>"><small>Type or paste it here yourself. Never in chat.</small></label>
<label>Timeout (seconds)<input type="number" name="timeout" min="5" max="60" value="<?=e($c['timeout'])?>"></label>
<label>Max reply tokens<input type="number" name="max_out" min="100" max="1500" value="<?=e($c['max_out'])?>"><small>Caps output cost per reply.</small></label>
<label>Max knowledge characters<input type="number" name="kb_chars" min="2000" max="40000" value="<?=e($c['kb_chars'])?>"><small>About 4 characters = 1 token in English.</small></label>
<label>AI replies per conversation<input type="number" name="conv_cap" min="1" max="20" value="<?=e($c['conv_cap'])?>"><small>After this, the built-in engine answers.</small></label>
<label>Monthly ceiling, all businesses (₹)<input type="number" name="ceiling_inr" min="0" value="<?=e($c['ceiling_inr'])?>"><small>0 = no global ceiling.</small></label>
<label>Per business, % of plan price<input type="number" name="ws_pct" min="0" max="100" value="<?=e($c['ws_pct'])?>"></label>
<label>Per trial or demo business (₹ / month)<input type="number" name="trial_inr" min="0" value="<?=e($c['trial_inr'])?>"></label>
<label>Input price (USD per 1M tokens)<input type="number" step="0.001" name="price_in" value="<?=e($c['price_in'])?>"></label>
<label>Output price (USD per 1M tokens)<input type="number" step="0.001" name="price_out" value="<?=e($c['price_out'])?>"></label>
<label>₹ per USD billed<input type="number" step="0.1" name="fx" value="<?=e($c['fx'])?>"><small>Exchange rate + card forex fee + 18% GST.</small></label>
<label>When AI is unavailable<input value="Built-in answer engine (from your own data)" disabled><small>Used when AI is off, over a limit, slow or failing.</small></label>
</div>
<label class="chk" style="margin-top:14px"><input type="checkbox" name="paid_ok" value="1"<?=$c['paid_ok'] === '1' ? ' checked' : ''?>><span><b>Allow paid AI requests</b><br><span class="m">Turn on only after you have approved the test budget. Every request is then billed by the provider to your API account, within the ceilings above.</span></span></label>
<?php if ($hasKey): ?><label class="chk" style="border-color:#f3b8b2;background:#fff5f4;margin-top:10px"><input type="checkbox" name="forget_key" value="1"><span><b>Delete the saved key</b></span></label><?php endif ?>
<div class="row"><button>Save settings</button></div>
</form></section>

<section><h2>Test the connection</h2>
<div class="row">
<form method="post"><input type="hidden" name="csrf" value="<?=e($tok)?>"><input type="hidden" name="do" value="ai_check"><button class="sec"<?=$hasKey && $c['provider'] !== 'none' ? '' : ' disabled'?>>Check key (free)</button></form>
<form method="post" class="row" style="margin:0"><input type="hidden" name="csrf" value="<?=e($tok)?>"><input type="hidden" name="do" value="ai_test">
<select name="lang"><option value="en">English</option><option value="hi">Hindi</option><option value="te">Telugu</option><option value="hinglish">Hinglish</option></select>
<button<?=$hasKey && $c['paid_ok'] === '1' ? '' : ' disabled'?>>Send test reply (paid, about ₹0.01)</button></form>
</div><p class="m">"Check key" only lists the models your key can use, which providers do not charge for. "Send test reply" is one real, billed request and is disabled while paid requests are blocked.</p></section>

<?php elseif ($tab === 'pay'): $rows = $pdo->query("SELECT p.*, w.name wname FROM hv_bzs_pay p LEFT JOIN hv_bzs_ws w ON w.id = p.ws_id ORDER BY p.status = 'pending' DESC, p.id DESC LIMIT 100")->fetchAll(); $PL = bz_plans($pdo); ?>
<section><h1>Payments</h1><p class="m">A UTR typed by a customer only creates a pending row: it never extends a trial or activates a plan. Approve only after the money is seen in the bank account. Each decision is made once; repeating it changes nothing and is logged.</p>
<table><tr><th>When</th><th>Business</th><th>Plan</th><th>Amount</th><th>UTR</th><th>Status</th><th></th></tr>
<?php foreach ($rows as $p): ?><tr><td><?=e(date('j M, g:i A', strtotime($p['created_at'])))?></td><td><b><?=e($p['wname'] ?? '#' . $p['ws_id'])?></b></td><td><?=e(($PL[$p['plan']]['name'] ?? $p['plan']) . ' × ' . $p['months'])?></td><td><?=bz_money($p['amount'])?></td><td><code><?=e($p['utr'])?></code></td>
<td><span class="pill <?=$p['status'] === 'approved' ? 'ok' : ($p['status'] === 'rejected' ? 'err' : 'warn')?>"><?=e($p['status'])?></span><?php if ($p['decided_by']): ?><br><span class="m"><?=e($p['decided_by'])?></span><?php endif ?></td>
<td><?php if ($p['status'] === 'pending'): ?><form method="post" class="row" style="margin:0"><input type="hidden" name="csrf" value="<?=e($tok)?>"><input type="hidden" name="do" value="pay"><input type="hidden" name="id" value="<?=(int)$p['id']?>">
<button name="decision" value="approve" onclick="return confirm('Approve this payment? Confirm the money is in the bank first.')">Approve</button><input name="note" placeholder="Reason if rejecting" style="width:150px"><button class="dan" name="decision" value="reject">Reject</button></form><?php endif ?></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="7" class="m">No payments yet.</td></tr><?php endif ?></table></section>

<?php elseif ($tab === 'ws'): $rows = $pdo->query('SELECT * FROM hv_bzs_ws ORDER BY id DESC LIMIT 100')->fetchAll(); ?>
<section><h1>Businesses (staging)</h1><p class="m">Allowed websites: when set, the chat window can only be embedded on these sites (browser-enforced frame-ancestors). Empty = any site.</p>
<table><tr><th>Business</th><th>Plan</th><th>Until</th><th>Allowed websites</th></tr>
<?php foreach ($rows as $r): $w = bz_ws_prep($r); ?><tr><td><b><?=e($w['name'])?></b><br><span class="m">/bs/<?=e($w['slug'])?><?=$w['is_demo'] ? ' · demo' : ''?> · <a href="?tab=theme&amp;ws=<?=(int)$w['id']?>">Theme</a></span></td><td><?=e($w['status'] . ' · ' . $w['plan'])?></td><td><?=e((string)($w['status'] === 'active' ? $w['paid_until'] : $w['trial_until']))?></td>
<td><form method="post" class="row" style="margin:0"><input type="hidden" name="csrf" value="<?=e($tok)?>"><input type="hidden" name="do" value="domains"><input type="hidden" name="ws" value="<?=(int)$w['id']?>"><input name="domains" value="<?=e((string)($w['cfg']['domains'] ?? ''))?>" placeholder="example.com, www.example.com" style="min-width:220px"><button class="sec">Save</button></form></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="4" class="m">No businesses in staging yet.</td></tr><?php endif ?></table></section>
<section><h2>Test accounts</h2><p class="m">Member accounts (by email) that may open the staging site without being H View admins.</p>
<form method="post" class="row"><input type="hidden" name="csrf" value="<?=e($tok)?>"><input type="hidden" name="do" value="testers"><input name="testers" value="<?=e((string)setting_value($pdo, 'bzs_testers', ''))?>" placeholder="test@example.com" style="min-width:300px"><button class="sec">Save</button></form></section>

<?php elseif ($tab === 'theme'):
$all = $pdo->query('SELECT * FROM hv_bzs_ws ORDER BY id DESC LIMIT 100')->fetchAll(); $wid = (int)($_GET['ws'] ?? ($all[0]['id'] ?? 0)); $w = $wid ? bz_ws($pdo, $wid) : null;
if (!$w): ?><section><h1>Theme</h1><p class="m">Create a business in staging first.</p></section><?php else:
$R = bz_theme_resolve($w); $T = $R['theme']; $O = bz_theme_options(); $PR = bz_theme_presets(); $notes = array_unique(array_merge($R['light']['notes'], $T['mode'] !== 'light' ? $R['dark']['notes'] : [])); ?>
<style>.th{display:grid;grid-template-columns:minmax(280px,1fr) 400px;gap:16px;align-items:start}@media(max-width:900px){.th{grid-template-columns:1fr}}
.sw{display:flex;flex-wrap:wrap;gap:8px}.sw label{flex-direction:row;align-items:center;gap:8px;border:1px solid var(--line);border-radius:999px;padding:6px 12px 6px 6px;cursor:pointer;font-weight:600}
.sw input{position:absolute;opacity:0}.sw i{width:22px;height:22px;border-radius:50%;display:block}.sw label:has(input:checked){border-color:var(--ink);box-shadow:0 0 0 2px var(--ink) inset}
.seg{display:flex;flex-wrap:wrap;gap:6px}.seg label{flex-direction:row;font-weight:600;border:1px solid var(--line);border-radius:9px;padding:8px 12px;cursor:pointer}.seg input{position:absolute;opacity:0}.seg label:has(input:checked){background:#eef2ff;border-color:var(--b);color:var(--b)}
.phone{width:380px;max-width:100%;height:660px;border:10px solid #14161f;border-radius:34px;overflow:hidden;background:#fff;box-shadow:0 20px 50px rgba(0,0,0,.18);position:sticky;top:12px}.phone iframe{width:100%;height:100%;border:0}
.lock{display:grid;gap:4px;font-size:13px;color:var(--mut)}.lock b{color:var(--ink)}</style>
<section><h1>Theme · <?=e($w['name'])?></h1><p class="m">Change the brand and feel freely. Readability, tap sizes, spacing and accessibility are locked, and colours that would be hard to read are corrected automatically. The preview updates as you choose.</p>
<form method="get" class="row" style="margin:8px 0 0"><input type="hidden" name="tab" value="theme"><select name="ws" onchange="this.form.submit()"><?php foreach ($all as $x): ?><option value="<?=(int)$x['id']?>"<?=(int)$x['id'] === $wid ? ' selected' : ''?>><?=e($x['name'])?></option><?php endforeach ?></select></form></section>
<div class="th"><section><form method="post" id="thf"><input type="hidden" name="csrf" value="<?=e($tok)?>"><input type="hidden" name="do" value="theme"><input type="hidden" name="ws" value="<?=(int)$w['id']?>">
<h2>Colour</h2><div class="sw"><?php foreach ($PR as $k => [$lbl, $hex]): ?><label><input type="radio" name="t[preset]" value="<?=e($k)?>"<?=$T['preset'] === $k ? ' checked' : ''?>><i style="background:<?=e($hex)?>"></i><?=e($lbl)?></label><?php endforeach ?></div>
<div class="row"><label style="flex-direction:row;align-items:center;gap:10px">Or your own brand colour <input type="color" id="brandpick" value="<?=e($T['brand'] ?: $PR[$T['preset']][1])?>"><input type="hidden" name="t[brand]" id="brand" value="<?=e($T['brand'])?>"></label><button type="button" class="sec" id="brandclear">Use preset</button></div>
<?php foreach (['mode' => 'Appearance', 'header' => 'Header', 'radius' => 'Corners', 'density' => 'Spacing', 'font' => 'Font'] as $k => $lbl): ?><h2 style="margin-top:16px"><?=e($lbl)?></h2><div class="seg"><?php foreach ($O[$k] as $v => $l): ?><label><input type="radio" name="t[<?=$k?>]" value="<?=e($v)?>"<?=$T[$k] === $v ? ' checked' : ''?>><?=e($l)?></label><?php endforeach ?></div><?php endforeach ?>
<div class="row" style="margin-top:18px"><button>Save theme</button><a class="m" href="/bs/<?=e($w['slug'])?>/" target="_blank" rel="noopener">Open the chat page ↗</a></div>
<?php if ($notes): ?><p class="m" style="margin-top:12px"><b>Automatic readability fixes:</b><br><?=implode('<br>', array_map('e', $notes))?></p><?php endif ?>
<div class="lock" style="margin-top:14px"><b>Locked for every business</b><span>Text contrast of at least 4.5:1 and controls of at least 3:1 · 44px tap targets · visible keyboard focus · reduced motion respected · no external fonts or trackers · same layout on every phone.</span></div>
</form></section>
<div class="phone"><iframe id="pv" title="Chat preview" src="/bs/<?=e($w['slug'])?>/?embed=1&amp;nox=1"></iframe></div></div>
<script>(function(){var f=document.getElementById('thf'),pv=document.getElementById('pv'),base='/bs/<?=e($w['slug'])?>/?embed=1&nox=1&tp=',bp=document.getElementById('brandpick'),bh=document.getElementById('brand'),tm;
function data(){var o={};new FormData(f).forEach(function(v,k){var m=k.match(/^t\[(\w+)\]$/);if(m)o[m[1]]=v});return o}
function upd(){clearTimeout(tm);tm=setTimeout(function(){var j=btoa(unescape(encodeURIComponent(JSON.stringify(data())))).replace(/\+/g,'-').replace(/\//g,'_').replace(/=+$/,'');pv.src=base+j},250)}
bp.addEventListener('input',function(){bh.value=bp.value.toUpperCase();upd()});document.getElementById('brandclear').addEventListener('click',function(){bh.value='';upd()});
f.addEventListener('change',function(e){if(e.target.name==='t[preset]'){bh.value='';var i=e.target.parentNode.querySelector('i');if(i)bp.value=rgb(i.style.background)}upd()});
function rgb(s){var m=s.match(/\d+/g);return m?'#'+m.slice(0,3).map(function(x){return(+x).toString(16).padStart(2,'0')}).join(''):'#1e4cff'}})();</script>
<?php endif ?>

<?php elseif ($tab === 'usage'): $rows = $pdo->query("SELECT u.*, w.name wname FROM hv_bzs_usage u LEFT JOIN hv_bzs_ws w ON w.id = u.ws_id WHERE u.month = '" . $m . "' ORDER BY u.ai_cost_mp DESC, u.convos DESC")->fetchAll(); ?>
<section><h1>Usage &amp; cost, <?=e(date('F Y'))?></h1><p class="m">A conversation counts once, when the customer sends the first message. Opening or refreshing the chat counts as an "open" only. "Legacy" is the old count (every chat window opened) kept for comparison.</p>
<div style="overflow:auto"><table><tr><th>Business</th><th>Opens</th><th>Conversations</th><th>Messages</th><th>AI calls</th><th>Tokens in / out</th><th>AI cost</th><th>Leads</th><th>Booking requests</th><th>Bookings</th><th>Legacy</th></tr>
<?php foreach ($rows as $u): ?><tr><td><b><?=e($u['ws_id'] ? ($u['wname'] ?? '#' . $u['ws_id']) : 'Console tests')?></b></td><td><?=number_format($u['opens'])?></td><td><?=number_format($u['convos'])?></td><td><?=number_format($u['messages'])?></td><td><?=number_format($u['ai_calls'])?></td><td><?=number_format($u['ai_in'])?> / <?=number_format($u['ai_out'])?></td><td><?=$rupee($u['ai_cost_mp'] / 100000, 3)?></td><td><?=number_format($u['leads'])?></td><td><?=number_format($u['appt_requests'])?></td><td><?=number_format($u['bookings'])?></td><td class="m"><?=$u['legacy_convos'] === null ? '–' : number_format($u['legacy_convos'])?></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="11" class="m">No usage this month.</td></tr><?php endif ?></table></div></section>

<?php else: $rows = $pdo->query('SELECT a.*, w.name wname FROM hv_bzs_audit a LEFT JOIN hv_bzs_ws w ON w.id = a.ws_id ORDER BY a.id DESC LIMIT 200')->fetchAll(); ?>
<section><h1>Audit log</h1><p class="m">Settings changes, key checks, test replies, payment submissions and decisions, duplicate UTRs, AI errors. Keys are never logged.</p>
<div style="overflow:auto"><table><tr><th>When</th><th>Who</th><th>Action</th><th>Business</th><th>Ref</th><th>Detail</th></tr>
<?php foreach ($rows as $a): ?><tr><td class="m"><?=e(date('j M, g:i:s A', strtotime($a['created_at'])))?></td><td><?=e($a['actor'])?></td><td><code><?=e($a['action'])?></code></td><td><?=e((string)($a['wname'] ?? ''))?></td><td><?=e((string)$a['ref'])?></td><td class="m" style="max-width:320px;word-break:break-word"><?=e((string)$a['detail'])?></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="6" class="m">Nothing logged yet.</td></tr><?php endif ?></table></div></section>
<?php endif ?>
</main></body></html>
<?php exit;
