<?php
/* =====================================================================
 * r113 (5 Dec 2026): lead tracker for Admin › Landing pages › Leads.
 * Every lead: what they filled in, how long they have waited, every call
 * (result + their reply), lead quality (genuine or not), stage and the
 * next follow-up. Goal: call each new lead within 30 minutes.
 * Tables: hv_lp_leads (+ page, quality, calls, first_call_at, last_call_at,
 * last_result, next_at) and hv_lp_lead_log (one row per call or update).
 * ===================================================================== */

function lp_leads_migrate(PDO $pdo){
    static $done = false; if ($done) return; $done = true;
    if ((string)setting_value($pdo, 'lp_schema2', '') === '1') return;
    foreach (['page VARCHAR(160) NULL', "quality VARCHAR(12) NOT NULL DEFAULT ''", 'calls INT NOT NULL DEFAULT 0', 'first_call_at DATETIME NULL', 'last_call_at DATETIME NULL', 'last_result VARCHAR(20) NULL', 'next_at DATETIME NULL'] as $col) {
        try { $pdo->exec('ALTER TABLE hv_lp_leads ADD COLUMN ' . $col); } catch (Throwable $e) { /* already there */ }
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS hv_lp_lead_log (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, lead_id INT UNSIGNED NOT NULL, result VARCHAR(20) NOT NULL DEFAULT '', reply TEXT NULL,
        quality VARCHAR(12) NULL, status VARCHAR(12) NULL, next_at DATETIME NULL, created_at DATETIME NOT NULL, INDEX(lead_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    site_settings_save($pdo, ['lp_schema2' => '1']);
}

function lp_leads_results(){ return ['answered' => 'Answered', 'no_answer' => 'No answer', 'busy' => 'Busy / cut the call', 'not_reachable' => 'Switched off / not reachable', 'wrong_number' => 'Wrong number', 'call_later' => 'Asked to call later', 'whatsapp' => 'Chatted on WhatsApp', 'note' => 'Note only (no call)']; }
function lp_leads_quality(){ return ['' => 'Not checked yet', 'genuine' => 'Genuine: needs our service', 'maybe' => 'Not sure yet', 'fake' => 'Not genuine: no requirement']; }
function lp_leads_stages(){ return ['new' => 'New', 'contacted' => 'Contacted', 'quoted' => 'Quote sent', 'won' => 'Won', 'lost' => 'Lost', 'spam' => 'Spam / fake']; }

/* minutes as "12 min" / "2 h 5 min" / "3 days" */
function lp_leads_ago($min){
    $min = max(0, (int)$min);
    if ($min < 60) return $min . ' min';
    if ($min < 1440) return floor($min / 60) . ' h' . ($min % 60 ? ' ' . ($min % 60) . ' min' : '');
    $d = floor($min / 1440); return $d . ' day' . ($d == 1 ? '' : 's');
}

/* POST do=leadlog: log a call or update a lead */
function lp_leads_post(PDO $pdo){
    lp_leads_migrate($pdo);
    $id = (int)($_POST['id'] ?? 0); $R = lp_leads_results(); $Q = lp_leads_quality(); $ST = lp_leads_stages();
    $q = $pdo->prepare('SELECT * FROM hv_lp_leads WHERE id = ?'); $q->execute([$id]); $L = $q->fetch(PDO::FETCH_ASSOC);
    $back = adm_url('landing-pages', array_filter(['tab' => 'leads', 'd' => (int)($_POST['d'] ?? 30), 'f' => preg_replace('/[^a-z]/', '', (string)($_POST['f'] ?? ''))]));
    if (!$L) { adm_flash('error', 'Lead not found.'); adm_redirect($back); }
    $res = isset($R[$_POST['result'] ?? '']) ? (string)$_POST['result'] : 'note';
    $reply = mb_substr(trim((string)($_POST['reply'] ?? '')), 0, 2000);
    $qual = array_key_exists((string)($_POST['quality'] ?? ''), $Q) ? (string)$_POST['quality'] : (string)$L['quality'];
    $st = isset($ST[$_POST['status'] ?? '']) ? (string)$_POST['status'] : (string)$L['status'];
    if ($st === 'new' && $res !== 'note') $st = 'contacted';
    $next = null; $nv = trim((string)($_POST['next_at'] ?? ''));
    if ($nv !== '' && ($t = strtotime($nv)) !== false) $next = date('Y-m-d H:i:s', $t);
    if ($res === 'note' && $reply === '' && $qual === (string)$L['quality'] && $st === (string)$L['status'] && $next === $L['next_at']) { adm_flash('error', 'Nothing to save: choose a call result or write their reply.'); adm_redirect($back . '#lead-' . $id); }
    $pdo->prepare('INSERT INTO hv_lp_lead_log (lead_id, result, reply, quality, status, next_at, created_at) VALUES (?,?,?,?,?,?,NOW())')->execute([$id, $res, $reply !== '' ? $reply : null, $qual, $st, $next]);
    $isCall = !in_array($res, ['note', 'whatsapp'], true);
    $pdo->prepare('UPDATE hv_lp_leads SET quality = ?, status = ?, next_at = ?, calls = calls + ?, first_call_at = CASE WHEN ? = 1 AND first_call_at IS NULL THEN NOW() ELSE first_call_at END,
        last_call_at = CASE WHEN ? = 1 THEN NOW() ELSE last_call_at END, last_result = CASE WHEN ? <> \'note\' THEN ? ELSE last_result END, updated_at = NOW() WHERE id = ?')
        ->execute([$qual, $st, $next, $isCall ? 1 : 0, $isCall ? 1 : 0, ($isCall || $res === 'whatsapp') ? 1 : 0, $res, $res, $id]);
    adm_log($pdo, 'logged lead call', 'lp_lead', $id, $res . ' · ' . $st);
    adm_flash('success', 'Lead #L' . $id . ' updated.');
    adm_redirect($back . '#lead-' . $id);
}

/* the Leads tab */
function lp_leads_tab(PDO $pdo, $days, $from, $svcF){
    lp_leads_migrate($pdo);
    $S = lp_services(); $c = lp_colors(); $R = lp_leads_results(); $Q = lp_leads_quality(); $ST = lp_leads_stages();
    $f = preg_replace('/[^a-z]/', '', (string)($_GET['f'] ?? '')) ?: 'all';
    $F = ['waiting' => ['Waiting for a call', "status = 'new' AND calls = 0 AND quality <> 'fake'"], 'followup' => ['Follow-ups due', "next_at IS NOT NULL AND next_at < DATE_ADD(NOW(), INTERVAL 1 DAY) AND status NOT IN ('won','lost','spam')"],
        'genuine' => ['Genuine', "quality = 'genuine'"], 'fake' => ['Not genuine', "(quality = 'fake' OR status = 'spam')"], 'all' => ['All leads', '1=1']];
    if (!isset($F[$f])) $f = 'all';
    $base = 'created_at >= ?' . ($svcF ? ' AND svc = ?' : ''); $a = $svcF ? [$from, $svcF] : [$from];
    $cnt = []; foreach ($F as $k => [$l, $w]) $cnt[$k] = (int)(lp_rows($pdo, "SELECT COUNT(*) n FROM hv_lp_leads WHERE $base AND $w", $a)[0]['n'] ?? 0);
    $L = lp_rows($pdo, "SELECT *, TIMESTAMPDIFF(MINUTE, created_at, NOW()) age, TIMESTAMPDIFF(MINUTE, created_at, first_call_at) took FROM hv_lp_leads WHERE $base AND " . $F[$f][1] . ' ORDER BY (status = \'new\' AND calls = 0) DESC, id DESC LIMIT 300', $a);
    $logs = []; if ($L) foreach (lp_rows($pdo, 'SELECT * FROM hv_lp_lead_log WHERE lead_id IN (' . implode(',', array_map('intval', array_column($L, 'id'))) . ') ORDER BY id DESC') as $g) $logs[(int)$g['lead_id']][] = $g;
    /* numbers for the period */
    $k1 = lp_rows($pdo, "SELECT COUNT(*) n, SUM(first_call_at IS NOT NULL) called, SUM(first_call_at IS NOT NULL AND TIMESTAMPDIFF(MINUTE, created_at, first_call_at) <= 30) fast, SUM(quality = 'genuine') gen, SUM(quality IN ('genuine','fake','maybe')) chk, SUM(status = 'won') won FROM hv_lp_leads WHERE $base", $a)[0] ?? [];
    $n = (int)($k1['n'] ?? 0); $called = (int)($k1['called'] ?? 0);
    echo '<style>
.lpt-filter{display:flex;gap:6px;flex-wrap:wrap;margin:0 0 14px}
.lpt-filter a{display:inline-flex;gap:6px;align-items:center;padding:7px 12px;border-radius:999px;background:#EEF0F6;color:var(--ink-2);text-decoration:none;font-size:13px;font-weight:600}
.lpt-filter a.is-active{background:var(--blue);color:#fff}.lpt-filter a b{font-weight:700;opacity:.85}
.lpt td{vertical-align:top}.lpt .w{white-space:normal;min-width:200px}
.lpt-wait{display:inline-block;margin-top:4px;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:700}
.lpt-wait.ok{background:var(--soft-green);color:var(--good)}.lpt-wait.warn{background:#FFF4E5;color:#B54708}.lpt-wait.late{background:#FEE4E2;color:#B42318}
.lpt-q{display:inline-block;padding:2px 9px;border-radius:999px;font-size:12px;font-weight:600;background:#F2F4F7;color:#667085;margin:0 4px 4px 0}
.lpt-q.genuine{background:var(--soft-green);color:var(--good)}.lpt-q.fake{background:#FEE4E2;color:#B42318}.lpt-q.maybe{background:#FFF4E5;color:#B54708}
.lpt-small{display:block;color:var(--muted);font-size:12.5px;margin-top:3px}
.lpt-edit td{background:#F8F9FC;padding:16px 18px!important}.lpt-edit[hidden]{display:none}
.lpt-hist{list-style:none;margin:14px 0 0;padding:0;border-top:1px solid var(--line-2)}
.lpt-hist li{padding:9px 0;border-bottom:1px solid var(--line-2);font-size:13px}.lpt-hist li:last-child{border:0}
.lpt-hist time{color:var(--muted);font-size:12px;margin-right:8px}
tr.lpt-row.is-open td{background:#F8F9FC}
</style>';
    echo '<div class="adm-kpis">'
        . adm_kpi('Leads', number_format($n), 'in this period', 'phone', null, 'blue')
        . adm_kpi('Waiting for a call', number_format($cnt['waiting']), 'call within 30 minutes', 'bell', adm_url('landing-pages', ['tab' => 'leads', 'd' => $days, 'f' => 'waiting']), $cnt['waiting'] ? 'pink' : 'green')
        . adm_kpi('Called within 30 min', $called ? lp_pct((int)$k1['fast'], $called) : '–', $called . ' of ' . $n . ' leads called', 'live', null, 'violet')
        . adm_kpi('Genuine leads', number_format((int)($k1['gen'] ?? 0)), (int)($k1['chk'] ?? 0) ? lp_pct((int)$k1['gen'], (int)$k1['chk']) . ' of checked leads · ' . (int)$k1['won'] . ' won' : 'mark each lead after the call', 'check', null, 'green')
        . '</div>';
    echo '<nav class="lpt-filter" aria-label="Filter leads">'; foreach ($F as $k => [$l]) echo '<a class="' . ($f === $k ? 'is-active' : '') . '" href="' . e(adm_url('landing-pages', array_filter(['tab' => 'leads', 'd' => $days, 'svc' => $svcF, 'f' => $k]))) . '">' . e($l) . ' <b>' . $cnt[$k] . '</b></a>'; echo '</nav>';
    echo '<section class="adm-card adm-card-flush"><div class="adm-card-head" style="padding:16px 18px 0"><div><h2>' . e($F[$f][0]) . ' (' . count($L) . ')</h2><p>Call every new lead within 30 minutes. After each call, press <b>Log call</b> and write what they said, so every lead has a clear history.</p></div>'
        . '<div style="display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="adm-btn adm-btn-ghost" data-lpt-alerts>Turn on desktop alerts</button><a class="adm-btn adm-btn-ghost" href="' . e(adm_url('landing-pages', array_filter(['tab' => 'csv', 'd' => $days, 'svc' => $svcF]))) . '">Download CSV</a></div></div>';
    echo '<div class="adm-table-wrap"><table class="adm-table lpt"><thead><tr><th>Lead</th><th>What they filled in</th><th>Calls</th><th>Their reply</th><th>Quality &amp; stage</th><th></th></tr></thead><tbody>';
    foreach ($L as $r) {
        $id = (int)$r['id']; $age = (int)$r['age']; $waiting = $r['status'] === 'new' && (int)$r['calls'] === 0 && $r['quality'] !== 'fake';
        $wa = 'https://wa.me/91' . $r['phone'] . '?text=' . rawurlencode('Hello ' . $r['name'] . ',' . "\n\n" . 'This is Harika from H View Digital Solutions. Thank you for your enquiry about ' . ($S[$r['svc']]['wa'] ?? 'our services') . '.');
        $lg = $logs[$id] ?? []; $lastReply = ''; foreach ($lg as $g) if ((string)$g['reply'] !== '') { $lastReply = (string)$g['reply']; break; }
        if ($lastReply === '' && (string)$r['note'] !== '') $lastReply = (string)$r['note'];
        echo '<tr class="lpt-row" id="lead-' . $id . '"><td><b>#L' . $id . '</b><span class="lpt-small">' . e(date('j M, g:i A', strtotime($r['created_at']))) . '</span>';
        if ($waiting && $r['next_at']) { $dm = (int)round((time() - strtotime($r['next_at'])) / 60); /* r114: call booked in the pop-up */
            echo '<span class="lpt-wait ' . ($dm < 0 ? 'ok' : ($dm <= 30 ? 'warn' : 'late')) . '">' . ($dm > 30 ? 'Booked call missed: ' : 'Call booked: ') . e(date('D j M, g:i A', strtotime($r['next_at']))) . '</span>'; }
        elseif ($waiting) echo '<span class="lpt-wait ' . ($age <= 10 ? 'ok' : ($age <= 30 ? 'warn' : 'late')) . '">Waiting ' . e(lp_leads_ago($age)) . '</span>';
        elseif ($r['took'] !== null) echo '<span class="lpt-small">First call after ' . e(lp_leads_ago((int)$r['took'])) . '</span>';
        echo '</td><td class="w"><b style="color:' . ($c[$r['svc']] ?? '#667085') . '">●</b> <b>' . e($S[$r['svc']]['short'] ?? $r['svc']) . '</b> · ' . e($r['name']) . '<br><a href="tel:+91' . e($r['phone']) . '">' . e($r['phone']) . '</a> · <a href="' . e($wa) . '" target="_blank" rel="noopener">WhatsApp</a>';
        $biz = trim(($r['business'] ?? '') . ($r['city'] ? ' · ' . $r['city'] : '')); if ($biz !== '') echo '<span class="lpt-small">Business: ' . e($biz) . '</span>'; if ($r['email']) echo '<span class="lpt-small">Email: <a href="mailto:' . e($r['email']) . '">' . e($r['email']) . '</a></span>';
        $need = trim(($r['need'] ?? '') . ($r['budget'] ? ' · ' . $r['budget'] : '')); if ($need !== '') echo '<span class="lpt-small">Need: ' . e($need) . '</span>';
        if ($r['message']) echo '<span class="lpt-small">' . nl2br(e(mb_substr((string)$r['message'], 0, 300))) . '</span>';
        $from = ['popup' => 'Pop-up', 'form' => 'Landing page form', 'assistant' => 'Landing page assistant', 'banner' => 'Article banner'][$r['via']] ?? $r['via'];
        echo '<span class="lpt-small">From: ' . e($from) . ($r['page'] ? ' · ' . e($r['page']) : '') . ($r['src'] ? ' · ' . e($r['src']) : '') . '</span></td>';
        echo '<td>' . ((int)$r['calls'] ? '<b>' . (int)$r['calls'] . ' call' . ((int)$r['calls'] === 1 ? '' : 's') . '</b>' : '<span class="adm-muted">Not called</span>')
            . ($r['last_result'] ? '<span class="lpt-small">' . e($R[$r['last_result']] ?? $r['last_result']) . ($r['last_call_at'] ? ', ' . e(date('j M, g:i A', strtotime($r['last_call_at']))) : '') . '</span>' : '') . '</td>';
        echo '<td class="w">' . ($lastReply !== '' ? e(mb_substr($lastReply, 0, 220)) : '<span class="adm-muted">–</span>')
            . ($r['next_at'] ? '<span class="lpt-small"><b>Follow up:</b> ' . e(date('D j M, g:i A', strtotime($r['next_at']))) . '</span>' : '') . '</td>';
        echo '<td><span class="lpt-q ' . e($r['quality']) . '">' . e($r['quality'] === '' ? 'Not checked' : explode(':', $Q[$r['quality']] ?? $r['quality'])[0]) . '</span><span class="lpa-st ' . e($r['status']) . '">' . e($ST[$r['status']] ?? $r['status']) . '</span></td>';
        echo '<td><button type="button" class="adm-btn adm-btn-primary" data-lpt-open="' . $id . '" aria-expanded="false" aria-controls="lead-edit-' . $id . '">Log call</button></td></tr>';
        /* the update form */
        $nextV = $r['next_at'] ? date('Y-m-d\TH:i', strtotime($r['next_at'])) : '';
        echo '<tr class="lpt-edit" id="lead-edit-' . $id . '" hidden><td colspan="6"><form method="post"><input type="hidden" name="csrf" value="' . e(csrf()) . '"><input type="hidden" name="do" value="leadlog"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="d" value="' . (int)$days . '"><input type="hidden" name="f" value="' . e($f) . '">'
            . '<div class="adm-form-grid">'
            . '<label class="adm-field"><span>Call result</span><select name="result">'; foreach ($R as $k => $l) echo '<option value="' . e($k) . '"' . ($k === 'answered' ? ' selected' : '') . '>' . e($l) . '</option>'; echo '</select></label>'
            . '<label class="adm-field"><span>Lead quality</span><select name="quality">'; foreach ($Q as $k => $l) echo '<option value="' . e($k) . '"' . ($k === (string)$r['quality'] ? ' selected' : '') . '>' . e($l) . '</option>'; echo '</select></label>'
            . '<label class="adm-field"><span>Stage</span><select name="status">'; foreach ($ST as $k => $l) echo '<option value="' . e($k) . '"' . ($k === $r['status'] ? ' selected' : '') . '>' . e($l) . '</option>'; echo '</select></label>'
            . '<label class="adm-field"><span>Next follow-up <small>Optional</small></span><input type="datetime-local" name="next_at" value="' . e($nextV) . '"></label>'
            . '<label class="adm-field" style="grid-column:1/-1"><span>What they said <small>Their reply, requirement, budget, objections</small></span><textarea name="reply" rows="3" maxlength="2000" placeholder="e.g. Needs a 5-page website for his clinic, budget about ₹15,000, wants a quote on WhatsApp"></textarea></label>'
            . '</div><div style="display:flex;gap:8px;justify-content:flex-end"><button type="button" class="adm-btn adm-btn-ghost" data-lpt-open="' . $id . '">Cancel</button><button class="adm-btn adm-btn-primary">Save</button></div></form>';
        if ($lg || (string)$r['note'] !== '') {
            echo '<ul class="lpt-hist" aria-label="History">';
            foreach ($lg as $g) echo '<li><time>' . e(date('j M, g:i A', strtotime($g['created_at']))) . '</time><b>' . e($R[$g['result']] ?? $g['result']) . '</b>' . ($g['quality'] ? ' · ' . e(explode(':', $Q[$g['quality']] ?? $g['quality'])[0]) : '') . ($g['status'] ? ' · ' . e($ST[$g['status']] ?? $g['status']) : '') . ($g['reply'] ? '<span class="lpt-small">' . nl2br(e((string)$g['reply'])) . '</span>' : '') . '</li>';
            if ((string)$r['note'] !== '') echo '<li><time>Earlier note</time><span class="lpt-small">' . e((string)$r['note']) . '</span></li>';
            echo '</ul>';
        }
        echo '</td></tr>';
    }
    if (!$L) echo '<tr><td colspan="6" class="adm-muted">No leads here in this period.</td></tr>';
    echo '</tbody></table></div></section>';
    $newest = lp_rows($pdo, 'SELECT id, name, svc FROM hv_lp_leads ORDER BY id DESC LIMIT 1')[0] ?? null;
    echo '<script>(function(){
var d=document;d.addEventListener("click",function(e){var b=e.target.closest("[data-lpt-open]");if(!b)return;var id=b.getAttribute("data-lpt-open"),row=d.getElementById("lead-edit-"+id),main=d.getElementById("lead-"+id),open=row.hidden;row.hidden=!open;main.classList.toggle("is-open",open);var o=main.querySelector("[aria-expanded]");if(o)o.setAttribute("aria-expanded",open?"true":"false");if(open){var t=row.querySelector("textarea");if(t)t.focus();}});
var nb=d.querySelector("[data-lpt-alerts]");function lbl(){if(!nb)return;if(!("Notification" in window)){nb.hidden=true;return;}nb.textContent=Notification.permission==="granted"?"Desktop alerts on":"Turn on desktop alerts";nb.disabled=Notification.permission==="granted";}lbl();
if(nb)nb.addEventListener("click",function(){Notification.requestPermission().then(lbl);});
var newest=' . json_encode($newest ? ['id' => (int)$newest['id'], 'name' => (string)$newest['name'], 'svc' => (string)($S[$newest['svc']]['short'] ?? '')] : null, JSON_HEX_TAG | JSON_HEX_AMP) . ',seen=0;try{seen=+localStorage.getItem("lpt_seen")||0;}catch(e){}
if(newest){if(seen&&newest.id>seen&&"Notification" in window&&Notification.permission==="granted"){try{new Notification("New "+newest.svc+" lead: "+newest.name,{body:"Call within 30 minutes."});}catch(e){}}try{localStorage.setItem("lpt_seen",String(Math.max(seen,newest.id)));}catch(e){}}
/* refresh every 90 seconds while nothing is open or being typed */
setInterval(function(){if(d.querySelector(".lpt-edit:not([hidden])"))return;var a=d.activeElement;if(a&&/^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName))return;location.reload();},90000);
})();</script>';
}
