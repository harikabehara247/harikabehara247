<?php
/* ===================================================================
 * r106 (4 Dec 2026): WhatsApp follow-up for website forms
 * - When someone sends a landing-page form, pop-up or hero form (hv_lp_leads), H View's WhatsApp number sends
 *   one message at once: a thank-you and "Which language do you prefer for the call?" [English] [Telugu] [Hindi].
 * - Then a list: when should we call (as soon as possible / this evening / next working day morning or
 *   afternoon), "I will call you" (our number) or "Chat here instead". The answer is saved on the lead, the
 *   team is alerted and the chat goes to the WhatsApp inbox for a person (the agent pauses for 24 hours).
 * - Outside the 24-hour window Meta only allows an approved template (charged per delivered message), so a
 *   monthly cap (setting fl_cap, default ₹500) stops sending once the estimate reaches it.
 * - English only, no emojis (owner's request). Calls in Telugu or Hindi are handled by the team.
 * Admin: Landing pages > WhatsApp follow-up (wa_fl_admin).
 * =================================================================== */

const WA_FL_AUTHOR = 'Form follow-up';

function wa_fl_defaults(){
    return ['fl_enabled' => '1', 'fl_tpl' => 'hv_enquiry_call', 'fl_cap' => '500', 'fl_caller' => 'Harika', 'fl_channel' => '',
        'fl_tpl_status' => '', 'fl_tpl_cat' => '', 'fl_tpl_checked' => '0'];
}
function wa_fl_set(PDO $pdo, $k){ $d = wa_fl_defaults(); return (string)setting_value($pdo, $k, $d[$k] ?? ''); }
function wa_fl_save(PDO $pdo, array $kv){
    $q = $pdo->prepare('INSERT INTO hv_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    foreach ($kv as $k => $v) $q->execute([$k, (string)$v]);
}
function wa_fl_migrate(PDO $pdo){
    static $done = false; if ($done) return; $done = true;
    $want = ['wa_state' => "VARCHAR(20) NULL", 'wa_lang' => "VARCHAR(8) NULL", 'wa_slot' => "VARCHAR(90) NULL", 'wa_cid' => "INT UNSIGNED NULL",
        'wa_msg' => "INT UNSIGNED NULL", 'wa_at' => "DATETIME NULL", 'deal_value' => "INT UNSIGNED NULL"];
    try {
        $have = []; foreach ($pdo->query('SHOW COLUMNS FROM hv_lp_leads')->fetchAll(PDO::FETCH_ASSOC) as $r) $have[$r['Field']] = 1;
        foreach ($want as $col => $def) if (empty($have[$col])) $pdo->exec("ALTER TABLE hv_lp_leads ADD $col $def");
    } catch (Throwable $e) { error_log('[wa-fl] migrate ' . $e->getMessage()); }
}
function wa_fl_svc_phrase($svc){ return ['web' => 'a website', 'crm' => 'CRM software', 'erp' => 'ERP and billing software'][$svc] ?? 'our services'; }
function wa_fl_lang_name($l){ return ['en' => 'English', 'te' => 'Telugu', 'hi' => 'Hindi'][$l] ?? 'English'; }
function wa_fl_first($name){ $n = trim(preg_replace('/\s+/', ' ', (string)$name)); $f = $n === '' ? '' : (strtok($n, ' ') ?: $n); return mb_substr(mb_convert_case($f, MB_CASE_TITLE, 'UTF-8'), 0, 40); }
function wa_fl_lead(PDO $pdo, $id){ $q = $pdo->prepare('SELECT * FROM hv_lp_leads WHERE id = ?'); $q->execute([(int)$id]); return $q->fetch(PDO::FETCH_ASSOC) ?: null; }
function wa_fl_lead_set(PDO $pdo, $id, array $kv){
    if (!$kv) return; $sets = []; $vals = [];
    foreach ($kv as $k => $v) { if (!preg_match('/^[a-z_]+$/', $k)) continue; $sets[] = "$k = ?"; $vals[] = $v; }
    $vals[] = (int)$id; $pdo->prepare('UPDATE hv_lp_leads SET ' . implode(', ', $sets) . ', updated_at = NOW() WHERE id = ?')->execute($vals);
}

/* ---------- the template (created once through the API, reviewed by Meta) ---------- */
function wa_fl_tpl_body(){
    return "Hello {{1}}, thank you for your enquiry about {{2}} on the H View website. I am Harika from H View, and I would like to call you to understand your requirement.\n\nWhich language do you prefer for the call?";
}
function wa_fl_tpl_create(PDO $pdo){
    $waba = wa_set($pdo, 'wa_waba_id'); if ($waba === '') return ['ok' => false, 'error' => 'The WhatsApp Business Account ID is missing in WhatsApp settings.'];
    $r = wa_api($pdo, 'POST', rawurlencode($waba) . '/message_templates', [
        'name' => wa_fl_set($pdo, 'fl_tpl'), 'language' => 'en', 'category' => 'UTILITY',
        'components' => [
            ['type' => 'BODY', 'text' => wa_fl_tpl_body(), 'example' => ['body_text' => [['Priya', 'a website']]]],
            ['type' => 'FOOTER', 'text' => 'H View, Mon to Sat, 10 am to 7 pm'],
            ['type' => 'BUTTONS', 'buttons' => [['type' => 'QUICK_REPLY', 'text' => 'English'], ['type' => 'QUICK_REPLY', 'text' => 'Telugu'], ['type' => 'QUICK_REPLY', 'text' => 'Hindi']]],
        ]], 20);
    if ($r['ok']) wa_fl_save($pdo, ['fl_tpl_status' => (string)($r['data']['status'] ?? 'PENDING'), 'fl_tpl_cat' => (string)($r['data']['category'] ?? 'UTILITY'), 'fl_tpl_checked' => time()]);
    return $r;
}
/* reads the template's review status from Meta (at most every 10 minutes unless forced) */
function wa_fl_tpl_sync(PDO $pdo, $force = false){
    if (!$force && (int)wa_fl_set($pdo, 'fl_tpl_checked') > time() - 600) return wa_fl_set($pdo, 'fl_tpl_status');
    $waba = wa_set($pdo, 'wa_waba_id'); if ($waba === '' || !wa_ready($pdo)) return wa_fl_set($pdo, 'fl_tpl_status');
    $r = wa_api($pdo, 'GET', rawurlencode($waba) . '/message_templates?name=' . rawurlencode(wa_fl_set($pdo, 'fl_tpl')) . '&fields=name,status,category,language', null, 10);
    $st = ''; $cat = '';
    if ($r['ok']) foreach (($r['data']['data'] ?? []) as $t) if (($t['name'] ?? '') === wa_fl_set($pdo, 'fl_tpl') && ($t['language'] ?? '') === 'en') { $st = (string)($t['status'] ?? ''); $cat = (string)($t['category'] ?? ''); }
    if ($r['ok']) wa_fl_save($pdo, ['fl_tpl_status' => $st, 'fl_tpl_cat' => $cat, 'fl_tpl_checked' => time()]);
    return $st;
}

/* ---------- r106d: professional template set (English, no emojis) ----------
 * hv_enquiry_welcome  sent automatically after a form (replaces hv_enquiry_call once approved)
 * hv_missed_call      sent by hand from the WhatsApp inbox after an unanswered call
 * hv_enquiry_reminder sent by hand from the inbox when someone has not replied
 * Replies to their buttons are handled in wa_fl_input(). */
function wa_fl_sign(){ return "\n\nRegards,\nHarika\nH View Digital Solutions"; }
function wa_fl_tpls(){
    $foot = 'Mon to Sat, 10 am to 7 pm. Reply STOP to opt out.';
    $qr = function (array $t) { return array_map(function ($x) { return ['type' => 'QUICK_REPLY', 'text' => $x]; }, $t); };
    return [
        'hv_call_booked' => ['use' => 'Sent automatically when someone books a call in the pop-up (r114)', 'header' => 'Your call with H View is booked',
            'body' => "Hello {{1}},\n\nThank you for booking a call with H View Digital Solutions about {{2}}.\n\nYour call is scheduled for {{3}}. Our team will call you on this number at that time.\n\nIf you need a different time, please reply to this message." . wa_fl_sign(),
            'example' => ['Priya', 'a website', 'Tue 8 Dec, 11 am – 12 pm'], 'footer' => $foot, 'buttons' => []],
        'hv_enquiry_intro' => ['use' => 'Sent automatically after a website form (no buttons)', 'header' => 'Your enquiry with H View',
            'body' => "Hello {{1}},\n\nThank you for your enquiry about {{2}}. We have received your details and would be glad to help.\n\nThe next step is a short call of about 10 minutes to understand your requirements, after which we share a clear, written quote.\n\nPlease reply with a convenient time for the call, or call us on +91 70751 46751, Monday to Saturday, 10 am to 7 pm." . wa_fl_sign(),
            'example' => ['Priya', 'a website'], 'footer' => $foot, 'buttons' => []],
        'hv_enquiry_welcome' => ['use' => 'Previous first message with buttons (used only until the one above is approved)', 'header' => 'Your enquiry with H View',
            'body' => "Hello {{1}},\n\nThank you for your enquiry about {{2}}. We have received your details and would be glad to help.\n\nThe next step is a short call of about 10 minutes to understand your requirements, after which we share a clear, written quote.\n\nPlease choose the language you prefer for the call." . wa_fl_sign(),
            'example' => ['Priya', 'a website'], 'footer' => $foot,
            'buttons' => array_merge($qr(['English', 'Telugu', 'Hindi']), [
                ['type' => 'URL', 'text' => 'View plans and pricing', 'url' => 'https://hview.in/{{1}}', 'example' => ['https://hview.in/website-development/']],
                ['type' => 'URL', 'text' => 'See sample designs', 'url' => 'https://hview.in/digital-solutions/showcase/']])],
        'hv_missed_call' => ['use' => 'Send from the inbox after a call nobody answered', 'header' => 'Missed call from H View',
            'body' => "Hello {{1}},\n\nThis is Harika from H View. I tried calling you today about your enquiry for {{2}}, but could not reach you.\n\nPlease choose a convenient time below, or call us on +91 70751 46751, Monday to Saturday, 10 am to 7 pm." . wa_fl_sign(),
            'example' => ['Priya', 'a website'], 'footer' => $foot, 'buttons' => $qr(['Call me today', 'Call me tomorrow', 'Not interested'])],
        'hv_enquiry_reminder' => ['use' => 'Send from the inbox when someone has not replied', 'header' => 'Following up on your enquiry',
            'body' => "Hello {{1}},\n\nI am following up on your recent enquiry about {{2}} with H View. Are you still planning this for your business?\n\nIf yes, I will share sample designs and a written quote after a short call. If now is not the right time, just let me know and we will not disturb you." . wa_fl_sign(),
            'example' => ['Priya', 'a website'], 'footer' => $foot, 'buttons' => $qr(['Yes, please call me', 'Maybe later', 'Not interested'])],
    ];
}
function wa_fl_tpl_submit(PDO $pdo, $name){
    $d = wa_fl_tpls()[$name] ?? null; $waba = wa_set($pdo, 'wa_waba_id'); if (!$d || $waba === '') return ['ok' => false, 'error' => 'Missing template or WhatsApp Business Account ID.'];
    $comp = [['type' => 'HEADER', 'format' => 'TEXT', 'text' => $d['header']], ['type' => 'BODY', 'text' => $d['body'], 'example' => ['body_text' => [$d['example']]]], ['type' => 'FOOTER', 'text' => $d['footer']]]; if ($d['buttons']) $comp[] = ['type' => 'BUTTONS', 'buttons' => $d['buttons']];
    return wa_api($pdo, 'POST', rawurlencode($waba) . '/message_templates', ['name' => $name, 'language' => 'en', 'category' => 'UTILITY', 'components' => $comp], 20);
}
/* status of every template on the account: [name => ['status' => …, 'cat' => …]] (cached 10 minutes) */
function wa_fl_tpl_all(PDO $pdo, $force = false){
    $c = json_decode((string)setting_value($pdo, 'fl_tpls_json', ''), true);
    if (!$force && is_array($c) && ($c['_t'] ?? 0) > time() - 600) { unset($c['_t']); return $c; }
    $waba = wa_set($pdo, 'wa_waba_id'); if ($waba === '' || !wa_ready($pdo)) { unset($c['_t']); return is_array($c) ? $c : []; }
    $r = wa_api($pdo, 'GET', rawurlencode($waba) . '/message_templates?fields=name,status,category,language&limit=200', null, 12);
    if (!$r['ok']) { if (is_array($c)) unset($c['_t']); return is_array($c) ? $c : []; }
    $o = []; foreach (($r['data']['data'] ?? []) as $t) if (($t['language'] ?? '') === 'en') $o[(string)$t['name']] = ['status' => (string)($t['status'] ?? ''), 'cat' => (string)($t['category'] ?? '')];
    wa_fl_save($pdo, ['fl_tpls_json' => json_encode($o + ['_t' => time()])]);
    return $o;
}

/* ---------- cost (estimate from Meta's billing reports on each message) ---------- */
function wa_fl_rates(){ return ['utility' => 0.115, 'marketing' => 0.8631, 'service' => 0.115, 'authentication' => 0.115]; } /* INR per delivered message before GST, India, Oct 2026 rate card */
function wa_fl_month(PDO $pdo, $month = null){
    $m = $month ?: date('Y-m'); $R = wa_fl_rates();
    $q = $pdo->prepare("SELECT status, billable, price_cat FROM hv_wa_messages WHERE author = ? AND type = 'template' AND created_at >= ? AND created_at < ? + INTERVAL 1 MONTH");
    $q->execute([WA_FL_AUTHOR, $m . '-01', $m . '-01']);
    $o = ['sent' => 0, 'delivered' => 0, 'read' => 0, 'failed' => 0, 'cost' => 0.0];
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if ($r['status'] === 'failed') { $o['failed']++; continue; }
        $o['sent']++; if (in_array($r['status'], ['delivered', 'read'], true)) $o['delivered']++; if ($r['status'] === 'read') $o['read']++;
        if ($r['billable'] === '0' || $r['billable'] === 0) continue;
        $o['cost'] += $R[strtolower((string)$r['price_cat'])] ?? $R['marketing']; /* unknown category: assume the higher rate */
    }
    $o['cost'] = round($o['cost'] * 1.18, 2); /* + 18% GST */
    return $o;
}

/* ---------- 1. a form was sent: one message on WhatsApp ---------- */
function wa_fl_send(PDO $pdo, $leadId){
    wa_fl_migrate($pdo);
    $L = wa_fl_lead($pdo, $leadId); if (!$L) return 'no-lead';
    $done = function ($state, $extra = []) use ($pdo, $L) { wa_fl_lead_set($pdo, $L['id'], ['wa_state' => $state, 'wa_at' => date('Y-m-d H:i:s')] + $extra); return $state; };
    if (wa_fl_set($pdo, 'fl_enabled') !== '1') return $done('off');
    if (!wa_ready($pdo)) return $done('not-connected');
    if (!preg_match('/^[6-9]\d{9}$/', (string)$L['phone'])) return $done('bad-phone');
    $c = wa_contact_by_wa($pdo, '91' . $L['phone']); if (!$c) return $done('bad-phone');
    if (!empty($c['opted_out'])) return $done('opted-out', ['wa_cid' => $c['id']]);
    if ($c['name'] === '' && trim((string)$L['name']) !== '') { $pdo->prepare('UPDATE hv_wa_contacts SET name = ? WHERE id = ?')->execute([mb_substr(trim($L['name']), 0, 120), $c['id']]); $c['name'] = trim($L['name']); }
    /* at most one follow-up per person every 3 days */
    $q = $pdo->prepare("SELECT COUNT(*) FROM hv_wa_messages WHERE contact_id = ? AND author = ? AND status <> 'failed' AND created_at > NOW() - INTERVAL 3 DAY"); $q->execute([$c['id'], WA_FL_AUTHOR]);
    if ((int)$q->fetchColumn() > 0) return $done('recent', ['wa_cid' => $c['id']]);
    $first = wa_fl_first($L['name']) ?: 'there'; $svc = wa_fl_svc_phrase($L['svc']); $id = (int)$L['id'];
    $GLOBALS['wa_lang'] = '';
    $booked = !empty($L['next_at']) && strtotime((string)$L['next_at']) > time() - 3600; /* r114: a call was booked in the pop-up: confirm the time, do not ask for one */
    if ($booked) {
        $when = function_exists('lp_slot_label') ? lp_slot_label($L['next_at']) : date('D j M, g:i A', strtotime((string)$L['next_at']));
        $W = wa_fl_tpls()['hv_call_booked']; $log = '*' . $W['header'] . "*\n\n" . str_replace(['{{1}}', '{{2}}', '{{3}}'], [$first, $svc, $when], $W['body']);
        if (wa_window_left($c) > 120) $r = wa_text($pdo, $c, $log, WA_FL_AUTHOR);
        else {
            $all = wa_fl_tpl_all($pdo); if (($all['hv_call_booked']['status'] ?? '') !== 'APPROVED') return $done('waiting-template', ['wa_cid' => $c['id']]);
            $m = wa_fl_month($pdo); $cap = (float)wa_fl_set($pdo, 'fl_cap'); if ($cap > 0 && $m['cost'] >= $cap) return $done('cap-reached', ['wa_cid' => $c['id']]);
            $r = wa_send($pdo, $c, ['type' => 'template', 'template' => ['name' => 'hv_call_booked', 'language' => ['code' => 'en'], 'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $first], ['type' => 'text', 'text' => $svc], ['type' => 'text', 'text' => $when]]]]]], WA_FL_AUTHOR, $log, 'template');
        }
        goto sent;
    }
    if (wa_window_left($c) > 120) {
        /* they wrote to us in the last 24 hours: a normal message is free, no template needed */
        $W = wa_fl_tpls()['hv_enquiry_intro'];
        $text = '*' . $W['header'] . "*\n\n" . str_replace(['{{1}}', '{{2}}', 'Harika'], [$first, $svc, wa_fl_set($pdo, 'fl_caller')], $W['body']);
        $r = wa_text($pdo, $c, $text, WA_FL_AUTHOR);
    } else {
        $all = wa_fl_tpl_all($pdo); $new = ($all['hv_enquiry_welcome']['status'] ?? '') === 'APPROVED';
        if (!$new && wa_fl_tpl_sync($pdo) !== 'APPROVED') return $done('waiting-template', ['wa_cid' => $c['id']]);
        $m = wa_fl_month($pdo); $cap = (float)wa_fl_set($pdo, 'fl_cap');
        if ($cap > 0 && $m['cost'] >= $cap) return $done('cap-reached', ['wa_cid' => $c['id']]);
        /* r106g: plain first message, no buttons (owner's request), once Meta approves it */
        if (($all['hv_enquiry_intro']['status'] ?? '') === 'APPROVED') {
            $W = wa_fl_tpls()['hv_enquiry_intro'];
            $r = wa_send($pdo, $c, ['type' => 'template', 'template' => ['name' => 'hv_enquiry_intro', 'language' => ['code' => 'en'], 'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $first], ['type' => 'text', 'text' => $svc]]]]]],
                WA_FL_AUTHOR, '*' . $W['header'] . "*\n\n" . str_replace(['{{1}}', '{{2}}'], [$first, $svc], $W['body']), 'template');
            goto sent;
        }
        $btn = function ($i, $l) use ($id) { return ['type' => 'button', 'sub_type' => 'quick_reply', 'index' => (string)$i, 'parameters' => [['type' => 'payload', 'payload' => "fl:$id:l:$l"]]]; };
        $comp = [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $first], ['type' => 'text', 'text' => $svc]]], $btn(0, 'en'), $btn(1, 'te'), $btn(2, 'hi')];
        if ($new) {
            $comp[] = ['type' => 'button', 'sub_type' => 'url', 'index' => '3', 'parameters' => [['type' => 'text', 'text' => wa_fl_slug($L['svc'])]]];
            $W = wa_fl_tpls()['hv_enquiry_welcome'];
            $log = '*' . $W['header'] . "*\n\n" . str_replace(['{{1}}', '{{2}}'], [$first, $svc], $W['body']) . "\n[English] [Telugu] [Hindi] [View plans and pricing] [See sample designs]";
        } else $log = str_replace(['{{1}}', '{{2}}'], [$first, $svc], wa_fl_tpl_body()) . "\n[English] [Telugu] [Hindi]";
        $tpl = ['name' => $new ? 'hv_enquiry_welcome' : wa_fl_set($pdo, 'fl_tpl'), 'language' => ['code' => 'en'], 'components' => $comp];
        $r = wa_send($pdo, $c, ['type' => 'template', 'template' => $tpl], WA_FL_AUTHOR, $log, 'template');
    }
    sent:
    $mid =(int)$pdo->query('SELECT MAX(id) FROM hv_wa_messages WHERE contact_id = ' . (int)$c['id'])->fetchColumn();
    if (empty($r['ok'])) return $done('failed', ['wa_cid' => $c['id'], 'wa_msg' => $mid ?: null]);
    if (empty($booked)) wa_bot_save($pdo, $c, 'fl', ['lead' => $id]);
    return $done('sent', ['wa_cid' => $c['id'], 'wa_msg' => $mid ?: null]);
}
/* called by lp-core/lp.php after a new lead is saved: answer the visitor first, then send */
function wa_fl_after_lead(PDO $pdo, $leadId){
    register_shutdown_function(function () use ($pdo, $leadId) {
        if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
        ignore_user_abort(true); @set_time_limit(40);
        try { wa_fl_send($pdo, $leadId); } catch (Throwable $e) { error_log('[wa-fl] send ' . $e->getMessage()); }
    });
}

/* ---------- 2. their replies ---------- */
function wa_fl_slots(){
    $tz = new DateTimeZone('Asia/Kolkata'); $now = new DateTime('now', $tz); $h = (int)$now->format('G'); $dow = (int)$now->format('N');
    $work = $dow <= 6 && $h >= 10 && $h < 19;
    $next = (clone $now)->modify('+1 day'); if ((int)$next->format('N') === 7) $next->modify('+1 day');
    $nd = $next->format('Y-m-d') === (clone $now)->modify('+1 day')->format('Y-m-d') ? 'Tomorrow' : $next->format('l');
    $ndFull = $next->format('D j M');
    $rows = [];
    $rows['asap'] = ['As soon as possible', $work ? 'Within the next hour' : $nd . ' from 10 am', $work ? 'as soon as possible today' : strtolower($nd) . ' (' . $ndFull . ') from 10 am'];
    if ($dow <= 6 && $h < 16) $rows['eve'] = ['This evening', 'Today, 4 pm to 7 pm', 'this evening (' . $now->format('D j M') . '), between 4 pm and 7 pm'];
    $rows['nm'] = [$nd . ' morning', '10 am to 1 pm', strtolower($nd) === 'tomorrow' ? 'tomorrow morning (' . $ndFull . '), between 10 am and 1 pm' : 'on ' . $ndFull . ' morning, between 10 am and 1 pm'];
    $rows['na'] = [$nd . ' afternoon', '2 pm to 7 pm', strtolower($nd) === 'tomorrow' ? 'tomorrow afternoon (' . $ndFull . '), between 2 pm and 7 pm' : 'on ' . $ndFull . ' afternoon, between 2 pm and 7 pm'];
    $rows['self'] = ['I will call you', '+91 70751 46751, Mon to Sat, 10 am to 7 pm', ''];
    $rows['chat'] = ['Chat here instead', 'Continue on WhatsApp', ''];
    return $rows;
}
function wa_fl_slug($svc){ return ['web' => 'website-development/', 'crm' => 'crm-development/', 'erp' => 'erp-development/'][$svc] ?? 'digital-solutions/'; }
/* answers from the inbox templates' buttons ("Call me today" / "Call me tomorrow") */
function wa_fl_slot_extra(){
    $tz = new DateTimeZone('Asia/Kolkata'); $now = new DateTime('now', $tz); $h = (int)$now->format('G'); $dow = (int)$now->format('N');
    $next = (clone $now)->modify('+1 day'); if ((int)$next->format('N') === 7) $next->modify('+1 day');
    $today = ($dow <= 6 && $h < 19) ? ['Today', '10 am to 7 pm', 'today (' . $now->format('D j M') . ') during working hours'] : ['Next working day', '10 am to 7 pm', 'on ' . $next->format('D j M') . ' during working hours'];
    return ['today' => $today, 'tmr' => ['Next working day', '10 am to 7 pm', ($next->format('Y-m-d') === (clone $now)->modify('+1 day')->format('Y-m-d') ? 'tomorrow (' . $next->format('D j M') . ')' : 'on ' . $next->format('D j M')) . ' during working hours']];
}
function wa_fl_lead_for(PDO $pdo, array $c){
    $q = $pdo->prepare('SELECT id FROM hv_lp_leads WHERE wa_cid = ? OR phone = ? ORDER BY id DESC LIMIT 1'); $q->execute([(int)$c['id'], substr(wa_digits($c['wa_id']), -10)]);
    return (int)$q->fetchColumn();
}
function wa_fl_ask_time(PDO $pdo, array &$c, $id, $lang){
    $rows = []; foreach (wa_fl_slots() as $k => $s) $rows[] = ["fl:$id:t:$k", $s[0], $s[1]];
    wa_list($pdo, $c, 'Thank you.' . ($lang !== '' ? ' We will speak in ' . wa_fl_lang_name($lang) . '.' : '') . "\n\nWhen would you like us to call you? You can also call us yourself, or continue here on WhatsApp.", 'Choose a time', $rows, WA_FL_AUTHOR);
    wa_bot_save($pdo, $c, 'fl_t', ['lead' => (int)$id, 'lang' => $lang]);
}
function wa_fl_finish(PDO $pdo, array &$c, $id, $slot){
    $L = wa_fl_lead($pdo, $id); $d = wa_bot_data($c); $lang = $L['wa_lang'] ?? ($d['lang'] ?? 'en'); $ln = wa_fl_lang_name($lang ?: 'en');
    $first = wa_fl_first($L['name'] ?? '') ?: wa_fl_first(wa_name($c)); $svc = wa_fl_svc_phrase($L['svc'] ?? ''); $caller = wa_fl_set($pdo, 'fl_caller'); $S = wa_fl_slots() + wa_fl_slot_extra();
    $hi = 'Thank you' . ($first !== '' ? ', ' . $first : '') . '.';
    if ($slot === 'self') { $msg = $hi . " You can call us on +91 70751 46751, Monday to Saturday, 10 am to 7 pm. Please mention your enquiry about $svc. We are happy to speak in $ln."; $label = 'Will call us'; }
    elseif ($slot === 'chat') { $msg = $hi . " Please tell me about your requirement here, for example your type of business and what you would like $svc to do for you. I will reply during working hours, Monday to Saturday, 10 am to 7 pm."; $label = 'Chat on WhatsApp'; }
    else { $when = $S[$slot][2] ?? 'soon'; $msg = $hi . " $caller from H View will call you $when, in $ln.\n\nThe call will come from +91 70751 46751. Please save this number as H View so you recognise it. If you need a different time, just reply here."; $label = 'Call ' . ($S[$slot][0] ?? $slot) . ' (' . ($S[$slot][1] ?? '') . ')'; }
    $ch = trim(wa_fl_set($pdo, 'fl_channel')); if ($ch !== '' && preg_match('~^https://~', $ch)) $msg .= "\n\nFor tips and updates for small businesses, you can also follow our WhatsApp channel: " . $ch;
    wa_text($pdo, $c, $msg, WA_FL_AUTHOR);
    if ($L) wa_fl_lead_set($pdo, $id, ['wa_state' => $slot === 'self' ? 'will-call' : ($slot === 'chat' ? 'chat' : 'call-booked'), 'wa_slot' => mb_substr($label, 0, 90)]);
    $pdo->prepare('UPDATE hv_wa_contacts SET bot_paused_until = ?, needs_reply = 1 WHERE id = ?')->execute([date('Y-m-d H:i:s', time() + 24 * 3600), $c['id']]);
    wa_bot_save($pdo, $c, '', []);
    wa_notify($pdo, $c, ($slot === 'self' ? 'Will call us: ' : ($slot === 'chat' ? 'Wants to chat: ' : 'Call request: ')) . ($L['name'] ?? wa_name($c)),
        trim(($L ? ucfirst($svc) . ' · ' : '') . $ln . ' · ' . $label . "\nPhone: " . wa_pretty($c['wa_id']) . ($L ? "\nLead #L" . (int)$id : '')));
}
/* hooked at the start of wa_bot(); returns true when this flow handled the message */
function wa_fl_input(PDO $pdo, array &$c, $type, $body, $choice){
    $step = (string)($c['bot_step'] ?? '');
    $GLOBALS['wa_lang'] = '';
    if (preg_match('/^fl:(\d+):(l|t):([a-z]+)$/', (string)$choice, $m)) {
        $id = (int)$m[1];
        if ($m[2] === 'l') {
            $lang = in_array($m[3], ['en', 'te', 'hi'], true) ? $m[3] : 'en';
            if (wa_fl_lead($pdo, $id)) wa_fl_lead_set($pdo, $id, ['wa_lang' => $lang, 'wa_state' => 'replied']);
            wa_fl_ask_time($pdo, $c, $id, $lang); return true;
        }
        if (isset(wa_fl_slots()[$m[3]]) || in_array($m[3], ['eve', 'asap', 'nm', 'na', 'self', 'chat'], true)) { wa_fl_finish($pdo, $c, $id, $m[3]); return true; }
        return false;
    }
    /* buttons of templates sent by hand from the inbox come back as their text */
    if ($type === 'button') {
        $kw = strtolower(preg_replace('/[^a-z]/i', '', (string)$body)); $id = wa_fl_lead_for($pdo, $c);
        $first = wa_fl_first(($id ? (wa_fl_lead($pdo, $id)['name'] ?? '') : '') ?: wa_name($c)); $hi = 'Thank you' . ($first !== '' ? ', ' . $first : '') . '.';
        $quiet = function ($state, $title) use ($pdo, &$c, $id, $body) {
            if ($id) wa_fl_lead_set($pdo, $id, ['wa_state' => $state] + ($state === 'not-interested' ? ['status' => 'lost'] : []));
            $pdo->prepare('UPDATE hv_wa_contacts SET bot_paused_until = ?, needs_reply = 1 WHERE id = ?')->execute([date('Y-m-d H:i:s', time() + 72 * 3600), $c['id']]);
            wa_bot_save($pdo, $c, '', []);
            wa_notify($pdo, $c, $title . ': ' . wa_name($c), 'Tapped "' . mb_substr((string)$body, 0, 40) . '"' . "\nPhone: " . wa_pretty($c['wa_id']) . ($id ? "\nLead #L" . $id : ''));
        };
        if (in_array($kw, ['english', 'telugu', 'hindi'], true)) { $lang = ['english' => 'en', 'telugu' => 'te', 'hindi' => 'hi'][$kw]; if ($id) wa_fl_lead_set($pdo, $id, ['wa_lang' => $lang, 'wa_state' => 'replied']); wa_fl_ask_time($pdo, $c, $id, $lang); return true; }
        if ($kw === 'callmetoday') { wa_fl_finish($pdo, $c, $id, 'today'); return true; }
        if ($kw === 'callmetomorrow') { wa_fl_finish($pdo, $c, $id, 'tmr'); return true; }
        if ($kw === 'yespleasecallme') { if ($id) wa_fl_lead_set($pdo, $id, ['wa_state' => 'replied']); wa_fl_ask_time($pdo, $c, $id, ''); return true; }
        if ($kw === 'maybelater') { wa_text($pdo, $c, $hi . ' No problem at all. Whenever you are ready, just reply here or call us on +91 70751 46751, Monday to Saturday, 10 am to 7 pm.', WA_FL_AUTHOR); $quiet('later', 'Maybe later'); return true; }
        if ($kw === 'notinterested') { wa_text($pdo, $c, $hi . ' We will not message you about this enquiry again. If you need a website, CRM or billing software in the future, just reply here.', WA_FL_AUTHOR); $quiet('not-interested', 'Not interested'); return true; }
    }
    /* quick-reply taps whose payload was lost come back as the button text */
    if (in_array($step, ['fl', 'fl_t'], true)) {
        $d = wa_bot_data($c); $id = (int)($d['lead'] ?? 0); $kw = strtolower(preg_replace('/[^a-z]/i', '', (string)$body));
        if ($step === 'fl' && in_array($kw, ['english', 'telugu', 'hindi'], true)) {
            $lang = ['english' => 'en', 'telugu' => 'te', 'hindi' => 'hi'][$kw];
            if ($id && wa_fl_lead($pdo, $id)) wa_fl_lead_set($pdo, $id, ['wa_lang' => $lang, 'wa_state' => 'replied']);
            wa_fl_ask_time($pdo, $c, $id, $lang); return true;
        }
        if ($choice === '' && in_array($type, ['text', 'audio', 'image', 'document'], true)) {
            /* they wrote something instead of tapping: a person takes over */
            if ($id) wa_fl_lead_set($pdo, $id, ['wa_state' => 'replied']);
            $pdo->prepare('UPDATE hv_wa_contacts SET bot_paused_until = ?, needs_reply = 1 WHERE id = ?')->execute([date('Y-m-d H:i:s', time() + 24 * 3600), $c['id']]);
            wa_bot_save($pdo, $c, '', []);
            $fn = $id ? wa_fl_first(wa_fl_lead($pdo, $id)['name'] ?? '') : ''; wa_text($pdo, $c, 'Thank you' . ($fn !== '' ? ', ' . $fn : '') . ". I have received your message and will get back to you shortly during working hours, Monday to Saturday, 10 am to 7 pm.\n\nRegards,\nHarika\nH View Digital Solutions", WA_FL_AUTHOR);
            wa_notify($pdo, $c, 'WhatsApp reply from ' . wa_name($c), mb_substr((string)$body, 0, 300) . ($id ? "\nLead #L" . $id : ''));
            return true;
        }
    }
    return false;
}

/* ---------- 3. admin: Landing pages > WhatsApp follow-up ---------- */
function wa_fl_admin_post(PDO $pdo, $do){
    wa_fl_migrate($pdo);
    if ($do === 'wafl') {
        $cap = max(0, min(100000, (int)($_POST['fl_cap'] ?? 500)));
        $ch = trim((string)($_POST['fl_channel'] ?? '')); if ($ch !== '' && !preg_match('~^https://(www\.)?whatsapp\.com/channel/[A-Za-z0-9_-]+/?$~', $ch)) { adm_flash('error', 'The channel link should look like https://whatsapp.com/channel/...'); return; }
        wa_fl_save($pdo, ['fl_enabled' => empty($_POST['fl_enabled']) ? '0' : '1', 'fl_cap' => $cap, 'fl_caller' => mb_substr(trim(preg_replace('/[^\p{L} .]/u', '', (string)($_POST['fl_caller'] ?? 'Harika'))) ?: 'Harika', 0, 30), 'fl_channel' => $ch]);
        adm_log($pdo, 'updated WhatsApp follow-up settings', 'settings'); adm_flash('success', 'WhatsApp follow-up settings saved.');
    } elseif ($do === 'wafl_tpl') {
        $all = wa_fl_tpl_all($pdo, true); $sent = []; $err = [];
        foreach (array_keys(wa_fl_tpls()) as $n) if (!isset($all[$n])) { $r = wa_fl_tpl_submit($pdo, $n); if ($r['ok']) $sent[] = $n; else $err[] = $n . ': ' . $r['error']; }
        if ($sent) wa_fl_tpl_all($pdo, true);
        if ($err) adm_flash('error', 'Meta did not accept: ' . implode(' | ', $err));
        adm_flash('success', $sent ? 'Sent to Meta for review: ' . implode(', ', $sent) . '. Reviews usually take minutes, sometimes up to a day.' : 'Template status refreshed.');
    } elseif ($do === 'wadeal') {
        $id = (int)($_POST['id'] ?? 0); $v = max(0, (int)preg_replace('/\D/', '', (string)($_POST['deal_value'] ?? '')));
        wa_fl_lead_set($pdo, $id, ['deal_value' => $v ?: null] + ($v > 0 ? ['status' => 'won'] : []));
        adm_log($pdo, 'set won value', 'lp_lead', $id, (string)$v); adm_flash('success', 'Lead #L' . $id . ($v ? ' marked won: ₹' . number_format($v) : ' value cleared') . '.');
    }
}
function wa_fl_admin_tpls(PDO $pdo, $csrf){
    $all = wa_fl_tpl_all($pdo); $T = wa_fl_tpls(); $missing = false;
    $badge = function ($st) { $m = ['APPROVED' => ['Approved', '#0f7b3f', '#e7f6ee'], 'PENDING' => ['In review', '#9a6700', '#fff5d6'], 'REJECTED' => ['Rejected', '#b42318', '#fdecea'], 'PAUSED' => ['Paused', '#b42318', '#fdecea'], 'DISABLED' => ['Disabled', '#b42318', '#fdecea']][$st] ?? ['Not submitted', '#475467', '#f2f4f7'];
        return '<span style="display:inline-block;padding:2px 9px;border-radius:999px;font-size:12px;font-weight:600;color:' . $m[1] . ';background:' . $m[2] . '">' . $m[0] . '</span>'; };
    $h = '<section class="adm-card"><div class="adm-card-head"><div><h2>Message templates</h2><p>English, no emojis. The first one is sent automatically; the other two are in the inbox under "Choose an approved template".</p></div></div><div style="display:flex;flex-direction:column;gap:10px">';
    foreach ($T as $n => $d) {
        $st = $all[$n]['status'] ?? ''; if ($st === '') $missing = true; $cat = $all[$n]['cat'] ?? '';
        $btns = implode(' ', array_map(function ($b) { return '<span style="display:inline-block;margin:4px 4px 0 0;padding:3px 9px;border:1px solid #d0d5dd;border-radius:999px;font-size:11.5px;color:#1e4cff;background:#fff">' . e($b['text']) . '</span>'; }, $d['buttons']));
        $h .= '<details style="border:1px solid var(--line);border-radius:12px;padding:10px 12px"><summary style="cursor:pointer;display:flex;gap:8px;align-items:center;flex-wrap:wrap"><b style="font-size:13.5px">' . e($n) . '</b> ' . $badge($st) . ($cat ? ' <small class="adm-muted">' . e(ucfirst(strtolower($cat))) . '</small>' : '') . '<small class="adm-muted" style="flex-basis:100%">' . e($d['use']) . '</small></summary>'
            . '<div style="margin-top:10px;background:#f6f7fb;border-radius:10px;padding:10px 12px;font-size:13px;line-height:1.5"><b>' . e($d['header']) . '</b><div style="white-space:pre-line;margin-top:6px">' . e(str_replace(['{{1}}', '{{2}}'], ['Priya', 'a website'], $d['body'])) . '</div><small class="adm-muted" style="display:block;margin-top:6px">' . e($d['footer']) . '</small>' . $btns . '</div></details>';
    }
    $old = $all['hv_enquiry_call']['status'] ?? '';
    if ($old !== '') $h .= '<p class="adm-muted" style="margin:0;font-size:12.5px">Older first message <code>hv_enquiry_call</code> (' . e(strtolower($old)) . ') is only used until <code>hv_enquiry_welcome</code> is approved.</p>';
    return $h . '</div><form method="post" style="margin-top:12px">' . $csrf . '<input type="hidden" name="do" value="wafl_tpl"><button class="adm-btn adm-btn-soft">' . ($missing ? 'Submit templates to Meta' : 'Check status again') . '</button></form></section>';
}
function wa_fl_admin(PDO $pdo, callable $self){
    wa_fl_migrate($pdo);
    $st = wa_fl_tpl_sync($pdo); $cat = wa_fl_set($pdo, 'fl_tpl_cat'); $m = wa_fl_month($pdo); $cap = (float)wa_fl_set($pdo, 'fl_cap');
    $mon = date('Y-m');
    $cnt = function ($sql) use ($pdo, $mon) { $q = $pdo->prepare($sql); $q->execute([$mon . '-01']); return (int)$q->fetchColumn(); };
    $leads = $cnt("SELECT COUNT(*) FROM hv_lp_leads WHERE created_at >= ?");
    $replied = $cnt("SELECT COUNT(*) FROM hv_lp_leads WHERE created_at >= ? AND wa_state IN ('replied','call-booked','will-call','chat')");
    $booked = $cnt("SELECT COUNT(*) FROM hv_lp_leads WHERE created_at >= ? AND wa_state IN ('call-booked','will-call','chat')");
    $won = $cnt("SELECT COUNT(*) FROM hv_lp_leads WHERE created_at >= ? AND status = 'won'");
    $rev = $cnt("SELECT COALESCE(SUM(deal_value),0) FROM hv_lp_leads WHERE created_at >= ? AND status = 'won'");
    $csrf = '<input type="hidden" name="csrf" value="' . e(csrf()) . '">';
    $stTxt = ['APPROVED' => 'Approved', 'PENDING' => 'In review at Meta', 'REJECTED' => 'Rejected by Meta', 'PAUSED' => 'Paused by Meta', 'DISABLED' => 'Disabled by Meta', '' => 'Not submitted yet'][$st] ?? $st;
    echo '<div class="adm-kpis">'
        . adm_kpi('Messages sent', number_format($m['sent']), $m['delivered'] . ' delivered · ' . $m['read'] . ' read' . ($m['failed'] ? ' · ' . $m['failed'] . ' failed' : ''), 'live', null, 'blue')
        . adm_kpi('Replied', number_format($replied), lp_pct($replied, max(1, $m['sent'])) . ' of messages sent', 'phone', null, 'pink')
        . adm_kpi('Call booked or chat', number_format($booked), number_format($leads) . ' leads this month', 'phone', null, 'blue')
        . adm_kpi('Won', number_format($won), $rev ? '₹' . number_format($rev) . ' earned' : 'Enter the amount below when you win', 'chart', null, 'green')
        . adm_kpi('Meta cost this month', '₹' . number_format($m['cost'], 2), 'Cap ₹' . number_format($cap) . ($cap > 0 && $m['cost'] >= $cap ? ' · reached, sending stopped' : '') . ($m['sent'] && $rev ? ' · ₹' . number_format($m['cost'] / max(1, $won), 0) . ' per win' : ''), 'chart', null, 'pink')
        . '</div>';
    echo '<div class="adm-grid adm-grid-2-1" style="align-items:start"><section class="adm-card"><div class="adm-card-head"><div><h2>How it works</h2><p>Every new form lead (landing pages, hero quick form, pop-ups) gets one WhatsApp message from H View within seconds.</p></div></div>'
        . '<ol style="margin:0 0 12px 18px;line-height:1.7"><li><b>First message</b> (English, no emojis): thank-you for the enquiry, then "Which language do you prefer for the call?" with English, Telugu and Hindi buttons.</li>'
        . '<li><b>Call time</b>: as soon as possible, this evening, next working day morning or afternoon, "I will call you" (our number), or "Chat here instead".</li>'
        . '<li><b>Hand-over</b>: the answer is saved on the lead below, you get an alert, and the chat waits in the <a href="' . e(adm_url('dashboard', ['go' => 'wa-inbox'])) . '">WhatsApp inbox</a> for you (the agent stays quiet for 24 hours).</li></ol>'
        . '<p class="adm-muted" style="margin:0">One message per person every 3 days. People who wrote to us in the last 24 hours get a free normal message instead of the paid template. "STOP" always works.</p></section>'
        . wa_fl_admin_tpls($pdo, $csrf) . '</div>';
    echo '<section class="adm-card"><div class="adm-card-head"><div><h2>Settings</h2><p>Changes apply to the next form lead.</p></div></div>'
        . '<form method="post" style="display:flex;flex-direction:column;gap:16px">' . $csrf . '<input type="hidden" name="do" value="wafl">'
        . '<label class="adm-toggle-card"><span class="adm-switch"><input type="checkbox" name="fl_enabled" value="1"' . (wa_fl_set($pdo, 'fl_enabled') === '1' ? ' checked' : '') . '><i></i></span>'
        . '<span class="adm-toggle-text"><b>Send WhatsApp follow-ups</b><small>Every new form lead gets the first message within seconds. Turn off to pause all sending.</small></span></label>'
        . '<div class="adm-form-grid">'
        . '<label class="adm-field"><span>Monthly cap (₹) <small>0 = no cap</small></span><input name="fl_cap" type="number" min="0" step="50" value="' . e(wa_fl_set($pdo, 'fl_cap')) . '"></label>'
        . '<label class="adm-field"><span>Caller name <small>Shown in the confirmation message</small></span><input name="fl_caller" maxlength="30" value="' . e(wa_fl_set($pdo, 'fl_caller')) . '"></label>'
        . '<label class="adm-field" style="grid-column:1/-1"><span>WhatsApp channel link <small>Optional, added to the last message</small></span><input name="fl_channel" type="url" value="' . e(wa_fl_set($pdo, 'fl_channel')) . '" placeholder="https://whatsapp.com/channel/..."></label>'
        . '</div><div style="display:flex;justify-content:flex-end"><button class="adm-btn adm-btn-primary">Save settings</button></div></form></section>';
    $q = $pdo->query("SELECT * FROM hv_lp_leads WHERE wa_state IS NOT NULL ORDER BY id DESC LIMIT 60"); $L = $q ? $q->fetchAll(PDO::FETCH_ASSOC) : [];
    $ms = []; $ids = array_filter(array_map(function ($r) { return (int)$r['wa_msg']; }, $L));
    if ($ids) foreach ($pdo->query('SELECT id, status, error FROM hv_wa_messages WHERE id IN (' . implode(',', $ids) . ')')->fetchAll(PDO::FETCH_ASSOC) as $r) $ms[(int)$r['id']] = $r;
    $stateTxt = ['sent' => 'Sent', 'replied' => 'Replied', 'call-booked' => 'Call booked', 'will-call' => 'Will call us', 'chat' => 'Chat on WhatsApp', 'recent' => 'Skipped: messaged in last 3 days',
        'waiting-template' => 'Not sent: template not approved yet', 'cap-reached' => 'Not sent: monthly cap reached', 'failed' => 'Failed', 'opted-out' => 'Opted out', 'off' => 'Not sent: turned off', 'not-connected' => 'Not sent: WhatsApp not connected', 'bad-phone' => 'Not sent: invalid number'];
    echo '<section class="adm-card adm-card-flush"><div class="adm-card-head" style="padding:16px 18px 0"><div><h2>Follow-ups</h2><p>Latest 60. Enter the amount when a lead becomes a client, so the earnings above stay correct.</p></div></div><div class="adm-table-wrap"><table class="adm-table"><thead><tr><th>Lead</th><th>Service</th><th>WhatsApp</th><th>Language</th><th>Call</th><th>Status</th><th>Won (₹)</th></tr></thead><tbody>';
    foreach ($L as $r) {
        $msg = $ms[(int)$r['wa_msg']] ?? null; $dl = $msg ? ' · ' . ($msg['status'] === 'read' ? 'Read' : ucfirst($msg['status'])) : '';
        echo '<tr><td><b>' . e($r['name']) . '</b><br><small class="adm-muted">#L' . (int)$r['id'] . ' · ' . e(date('j M, g:i A', strtotime($r['created_at']))) . '</small></td><td>' . e(lp_services()[$r['svc']]['short'] ?? $r['svc']) . '</td>'
            . '<td>' . e($stateTxt[$r['wa_state']] ?? $r['wa_state']) . e($dl) . ($msg && $msg['error'] ? '<br><small class="adm-muted">' . (strpos($msg['error'], '131026') !== false ? 'Not delivered: the number may not use WhatsApp. Please call instead (no charge).' : e(mb_substr($msg['error'], 0, 90))) . '</small>' : '')
            . ($r['wa_cid'] ? '<br><a href="' . e(adm_url('dashboard', ['go' => 'wa-inbox', 'c' => (int)$r['wa_cid']])) . '">Open chat</a>' : '') . '</td>'
            . '<td>' . e($r['wa_lang'] ? wa_fl_lang_name($r['wa_lang']) : '–') . '</td><td>' . e($r['wa_slot'] ?: '–') . '</td><td><span class="lpa-st ' . e($r['status']) . '">' . e($r['status']) . '</span></td>'
            . '<td><form method="post" class="adm-inline-form">' . $csrf . '<input type="hidden" name="do" value="wadeal"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><input name="deal_value" inputmode="numeric" aria-label="Amount won in rupees" value="' . e($r['deal_value'] ? (string)$r['deal_value'] : '') . '" placeholder="Amount" style="width:96px"><button class="adm-btn adm-btn-soft">Save</button></form></td></tr>';
    }
    if (!$L) echo '<tr><td colspan="7" class="adm-muted">No follow-ups yet. They start with the next form lead once the template is approved.</td></tr>';
    echo '</tbody></table></div></section>';
}
