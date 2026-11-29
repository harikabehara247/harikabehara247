<?php
/* =====================================================================
 * P0-01  Provider-independent AI layer (staging: bzs_ settings, hv_bzs_ tables)
 * - provider, model, encrypted key, timeout, token limits, prices, spend ceilings, fallback
 * - "Allow paid AI requests" switch: OFF by default; while off, no request that can be
 *   billed is ever sent (the free "check key" call only lists models).
 * - every billed call records input/output tokens and cost (milli-paise) per business,
 *   per conversation, plus a global monthly ceiling.
 * ===================================================================== */

function bz_ai_providers(){
    /* defaults only: owner can change model and prices in the console. Prices USD per 1M tokens
       (official pricing pages, checked 29 Nov 2026; see the provider comparison). */
    return [
        'none'      => ['label' => 'Off (built-in answer engine only)', 'model' => '', 'in' => 0, 'out' => 0],
        'openai'    => ['label' => 'OpenAI', 'model' => 'gpt-6-luna', 'in' => 0.10, 'out' => 0.50],
        'gemini'    => ['label' => 'Google Gemini', 'model' => 'gemini-2.5-flash-lite', 'in' => 0.10, 'out' => 0.40],
        'anthropic' => ['label' => 'Anthropic Claude', 'model' => 'claude-haiku-5-5', 'in' => 0.10, 'out' => 0.50],
    ];
}
function bz_ai_cfg(PDO $pdo){
    if (isset($GLOBALS['bzs_ai_cfg'])) return $GLOBALS['bzs_ai_cfg'];
    $d = ['bzs_ai_provider' => 'none', 'bzs_ai_model' => '', 'bzs_ai_timeout' => '20', 'bzs_ai_max_out' => '400', 'bzs_ai_kb_chars' => '12000',
        'bzs_ai_conv_cap' => '3', 'bzs_ai_ceiling_inr' => '500', 'bzs_ai_ws_pct' => '15', 'bzs_ai_trial_inr' => '50', 'bzs_ai_fallback' => 'rules',
        'bzs_ai_paid_ok' => '0', 'bzs_ai_price_in' => '', 'bzs_ai_price_out' => '', 'bzs_ai_fx' => '116', 'bzs_ai_key_saved' => ''];
    $c = [];
    foreach ($d as $k => $v) $c[substr($k, 7)] = (string)setting_value($pdo, $k, $v);
    $p = bz_ai_providers()[$c['provider']] ?? bz_ai_providers()['none'];
    if (!isset(bz_ai_providers()[$c['provider']])) $c['provider'] = 'none';
    if ($c['model'] === '') $c['model'] = $p['model'];
    if ($c['price_in'] === '') $c['price_in'] = (string)$p['in'];
    if ($c['price_out'] === '') $c['price_out'] = (string)$p['out'];
    return $GLOBALS['bzs_ai_cfg'] = $c;
}
function bz_ai_cfg_reset(){ unset($GLOBALS['bzs_ai_cfg']); }
function bz_ai_key(PDO $pdo){
    $k = (string)setting_value($pdo, 'bzs_ai_key', ''); if ($k === '') return '';
    if (!function_exists('hv_secret_dec')) { $f = BZ_ROOT . '/admin-core/mailer.php'; if (is_file($f)) require_once $f; }
    return function_exists('hv_secret_dec') ? (string)hv_secret_dec($k) : '';
}
function bz_ai_default_model($prov){ return bz_ai_providers()[$prov]['model'] ?? ''; }
function bz_ai_on(PDO $pdo){ $c = bz_ai_cfg($pdo); return $c['provider'] !== 'none' && $c['paid_ok'] === '1' && bz_ai_key($pdo) !== ''; }

/* cost of one call in milli-paise (1 rupee = 100,000 milli-paise), including forex + GST via fx */
function bz_ai_cost_mp(array $cfg, $in, $out){
    $usd = ((int)$in * (float)$cfg['price_in'] + (int)$out * (float)$cfg['price_out']) / 1000000;
    return (int)ceil(round($usd * (float)$cfg['fx'] * 100000, 6));
}
function bz_ai_month_cost_mp(PDO $pdo, $wsId = null){
    if ($wsId === null) return (int)$pdo->query("SELECT COALESCE(SUM(ai_cost_mp),0) FROM hv_bzs_usage WHERE month = '" . date('Y-m') . "'")->fetchColumn();
    $q = $pdo->prepare('SELECT COALESCE(ai_cost_mp,0) FROM hv_bzs_usage WHERE ws_id = ? AND month = ?'); $q->execute([(int)$wsId, date('Y-m')]); return (int)$q->fetchColumn();
}
/* monthly AI budget for one business, in milli-paise */
function bz_ai_ws_ceiling_mp(PDO $pdo, array $w){
    $c = bz_ai_cfg($pdo);
    if (!empty($w['is_demo']) || bz_plan_of($pdo, $w) === 'trial') return (int)round((float)$c['trial_inr'] * 100000);
    $p = bz_plans($pdo)[bz_plan_of($pdo, $w)] ?? null; if (!$p) return 0;
    return (int)round($p['price'] * (float)$c['ws_pct'] / 100 * 100000);
}
/* may this conversation use AI right now? → [bool, reason] */
function bz_ai_allowed(PDO $pdo, array $w, array $c){
    if ((string)($w['cfg']['ai_mode'] ?? 'native') !== 'external') return [false, 'External AI is not enabled for this business'];
    $cfg = bz_ai_cfg($pdo);
    if ($cfg['provider'] === 'none') return [false, 'AI is off'];
    if ($cfg['paid_ok'] !== '1') return [false, 'Paid AI requests are switched off'];
    if (bz_ai_key($pdo) === '') return [false, 'No API key saved'];
    if ((int)($c['ai_calls'] ?? 0) >= max(1, (int)$cfg['conv_cap'])) return [false, 'Per-conversation AI limit reached'];
    $wsCap = bz_ai_ws_ceiling_mp($pdo, $w);
    if ($wsCap > 0 && bz_ai_month_cost_mp($pdo, $w['id']) >= $wsCap) return [false, 'Business monthly AI budget used up'];
    $g = (int)round((float)$cfg['ceiling_inr'] * 100000);
    if ($g > 0 && bz_ai_month_cost_mp($pdo) >= $g) return [false, 'H View monthly AI ceiling reached'];
    return [true, ''];
}

/* the one place that sends billed requests. Context (business + conversation) for accounting: $GLOBALS['bzs_ai_ctx'] */
function bz_ai_call(PDO $pdo, $system, array $turns, $maxTokens = 600){
    $cfg = bz_ai_cfg($pdo);
    if ($cfg['provider'] === 'none') throw new RuntimeException('AI is not connected.');
    if ($cfg['paid_ok'] !== '1') throw new RuntimeException('Paid AI requests are switched off.');
    $key = bz_ai_key($pdo); if ($key === '') throw new RuntimeException('No API key saved.');
    $max = max(50, min((int)$maxTokens, (int)$cfg['max_out']));
    $t0 = microtime(true);
    $r = bz_ai_request($cfg['provider'], $cfg['model'], $key, (string)$system, $turns, $max, max(5, min(60, (int)$cfg['timeout'])));
    $ms = (int)round((microtime(true) - $t0) * 1000);
    $cost = bz_ai_cost_mp($cfg, $r['in'], $r['out']);
    $ctx = $GLOBALS['bzs_ai_ctx'] ?? null;
    if ($ctx && !empty($ctx['ws'])) {
        $pdo->prepare('INSERT INTO hv_bzs_usage (ws_id, month, ai_in, ai_out, ai_cost_mp) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE ai_in = ai_in + VALUES(ai_in), ai_out = ai_out + VALUES(ai_out), ai_cost_mp = ai_cost_mp + VALUES(ai_cost_mp)')
            ->execute([(int)$ctx['ws'], date('Y-m'), (int)$r['in'], (int)$r['out'], $cost]);
        if (!empty($ctx['convo'])) $pdo->prepare('UPDATE hv_bzs_convos SET ai_calls = ai_calls + 1 WHERE id = ?')->execute([(int)$ctx['convo']]);
    }
    $GLOBALS['bzs_ai_last'] = ['in' => $r['in'], 'out' => $r['out'], 'cost_mp' => $cost, 'ms' => $ms, 'model' => $cfg['model']];
    return ['text' => $r['text'], 'tokens' => $r['in'] + $r['out'], 'in' => $r['in'], 'out' => $r['out'], 'cost_mp' => $cost, 'ms' => $ms];
}
/* provider adapters → ['text','in','out'] */
function bz_ai_request($prov, $model, $key, $system, array $turns, $max, $timeout){
    if ($prov === 'anthropic') {
        $r = bz_http('https://api.anthropic.com/v1/messages', ['model' => $model, 'max_tokens' => $max, 'system' => $system, 'messages' => $turns, 'temperature' => 0.3],
            ['x-api-key: ' . $key, 'anthropic-version: 2023-06-01'], $timeout);
        $t = ''; foreach (($r['content'] ?? []) as $c) if (($c['type'] ?? '') === 'text') $t .= $c['text'];
        return ['text' => $t, 'in' => (int)($r['usage']['input_tokens'] ?? 0) + (int)($r['usage']['cache_read_input_tokens'] ?? 0), 'out' => (int)($r['usage']['output_tokens'] ?? 0)];
    }
    if ($prov === 'openai') {
        $body = ['model' => $model, 'max_completion_tokens' => $max, 'response_format' => ['type' => 'json_object'], 'messages' => array_merge([['role' => 'system', 'content' => $system]], $turns)];
        if (preg_match('/^gpt-4/', $model)) $body['temperature'] = 0.3;
        $r = bz_http('https://api.openai.com/v1/chat/completions', $body, ['Authorization: Bearer ' . $key], $timeout);
        return ['text' => (string)($r['choices'][0]['message']['content'] ?? ''), 'in' => (int)($r['usage']['prompt_tokens'] ?? 0), 'out' => (int)($r['usage']['completion_tokens'] ?? 0)];
    }
    if ($prov === 'gemini') {
        $c = []; foreach ($turns as $t) $c[] = ['role' => $t['role'] === 'assistant' ? 'model' : 'user', 'parts' => [['text' => $t['content']]]];
        $r = bz_http('https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent', ['systemInstruction' => ['parts' => [['text' => $system]]], 'contents' => $c,
            'generationConfig' => ['temperature' => 0.3, 'maxOutputTokens' => $max, 'responseMimeType' => 'application/json']], ['x-goog-api-key: ' . $key], $timeout);
        $t = ''; foreach (($r['candidates'][0]['content']['parts'] ?? []) as $p) $t .= $p['text'] ?? '';
        return ['text' => $t, 'in' => (int)($r['usageMetadata']['promptTokenCount'] ?? 0), 'out' => (int)($r['usageMetadata']['candidatesTokenCount'] ?? 0) + (int)($r['usageMetadata']['thoughtsTokenCount'] ?? 0)];
    }
    throw new RuntimeException('Unknown AI provider.');
}
function bz_http($url, array $body, array $headers, $timeout = 25){
    $GLOBALS['bz_net'][] = (string)parse_url($url, PHP_URL_HOST);
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $headers), CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    $raw = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
    if ($raw === false) throw new RuntimeException('AI connection failed: ' . $err);
    $j = json_decode((string)$raw, true);
    if ($code >= 400 || !is_array($j)) { $m = is_array($j) ? ($j['error']['message'] ?? ($j['error']['type'] ?? '')) : ''; throw new RuntimeException('AI service error ' . $code . ($m ? ': ' . mb_substr((string)$m, 0, 160) : '')); }
    return $j;
}
/* FREE key check: lists the models the key can use. No tokens, no charge. → ['ok'=>bool,'models'=>[], 'has_model'=>bool, 'error'=>''] */
function bz_ai_check_key($prov, $key, $model){
    $urls = ['anthropic' => ['https://api.anthropic.com/v1/models?limit=100', ['x-api-key: ' . $key, 'anthropic-version: 2023-06-01']],
        'openai' => ['https://api.openai.com/v1/models', ['Authorization: Bearer ' . $key]],
        'gemini' => ['https://generativelanguage.googleapis.com/v1beta/models?pageSize=200', ['x-goog-api-key: ' . $key]]];
    if (!isset($urls[$prov])) return ['ok' => false, 'models' => [], 'has_model' => false, 'error' => 'Choose a provider first.'];
    $GLOBALS['bz_net'][] = (string)parse_url($urls[$prov][0], PHP_URL_HOST);
    $ch = curl_init($urls[$prov][0]);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_HTTPHEADER => $urls[$prov][1], CURLOPT_FOLLOWLOCATION => false]);
    $raw = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
    if ($raw === false) return ['ok' => false, 'models' => [], 'has_model' => false, 'error' => 'Connection failed: ' . $err];
    $j = json_decode((string)$raw, true);
    if ($code >= 400 || !is_array($j)) return ['ok' => false, 'models' => [], 'has_model' => false, 'error' => 'HTTP ' . $code . ': ' . mb_substr((string)(is_array($j) ? ($j['error']['message'] ?? '') : ''), 0, 160)];
    $ids = [];
    foreach (($j['data'] ?? $j['models'] ?? []) as $m) { $id = (string)($m['id'] ?? $m['name'] ?? ''); if (strpos($id, 'models/') === 0) $id = substr($id, 7); if ($id !== '') $ids[] = $id; }
    sort($ids);
    return ['ok' => true, 'models' => $ids, 'has_model' => in_array($model, $ids, true), 'error' => ''];
}
