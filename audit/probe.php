<?php
/* AI Receptionist audit probe (read-only). Prints structure, counts and whether settings are set, never secret values. */
$config = require 'config.php';
$pdo = new PDO('mysql:host=' . $config['db_host'] . ';dbname=' . $config['db_name'] . ';charset=utf8mb4', $config['db_user'], $config['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
require_once 'ix-core/relay-hooks.php';
$what = $argv[1] ?? 'tables';
if ($what === 'tables') {
    foreach ($pdo->query("SHOW TABLES LIKE 'hv_bz%'")->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $cols = array_map(fn($c) => $c['Field'], $pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll());
        $n = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        echo "$t ($n rows): " . implode(',', $cols) . "\n";
    }
}
if ($what === 'settings') {
    $rows = $pdo->query("SELECT setting_key k, setting_value v FROM hv_settings WHERE setting_key LIKE 'bz%' OR setting_key LIKE '%openai%' OR setting_key LIKE '%gemini%' OR setting_key LIKE '%anthropic%' OR setting_key LIKE '%groq%' OR setting_key LIKE '%ai_%' ORDER BY setting_key")->fetchAll();
    foreach ($rows as $r) { $k = $r['k']; $v = (string)$r['v'];
        $secret = preg_match('/key|token|secret|pass/i', $k);
        echo $k . ' = ' . ($secret ? ($v === '' ? '(empty)' : '(set, ' . strlen($v) . ' chars)') : mb_substr(str_replace("\n", ' ', $v), 0, 80)) . "\n"; }
}
if ($what === 'usage') {
    $q = fn($s) => $pdo->query($s)->fetchAll();
    foreach ($q("SELECT id, slug, plan, status, industry, created_at FROM hv_bz_ws ORDER BY id") as $w) echo json_encode($w, JSON_UNESCAPED_UNICODE) . "\n";
}
if ($what === 'fn') {
    $file = $argv[2]; $name = $argv[3]; $src = file_get_contents($file);
    if (!preg_match('/\nfunction ' . preg_quote($name, '/') . '\s*\(/', $src, $m, PREG_OFFSET_CAPTURE)) exit("not found\n");
    $start = $m[0][1] + 1; $depth = 0; $i = strpos($src, '{', $start); $end = $i;
    for (; $end < strlen($src); $end++) { $ch = $src[$end]; if ($ch === '{') $depth++; elseif ($ch === '}') { $depth--; if ($depth === 0) break; } }
    echo substr($src, $start, $end - $start + 1), "\n";
}
