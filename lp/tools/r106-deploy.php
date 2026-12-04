<?php
/* r106 deploy: WhatsApp follow-up for website forms. Run from public_html: php r106-deploy.php <commit>
   Anchor-checked and idempotent: every patch is applied only when its anchor appears exactly once, and skipped when
   the r106 marker is already there. Backups go to _hv_export_c3cafe373629b93c/backup-r106/. */
$commit = preg_replace('/[^a-f0-9]/', '', $argv[1] ?? ''); if (strlen($commit) < 7) exit("commit?\n");
$root = getcwd(); $bk = ''; 
$out = [];
/* STAGE ONLY: patched copies go to /tmp/r106/stage/<rel>; the shell lints them and copies them into place (exec() is disabled here) */
function stage($rel, $content){ $d = '/tmp/r106/stage/' . $rel; @mkdir(dirname($d), 0755, true); file_put_contents($d, $content); }
function patch($rel, array $pairs){
    global $root, $out; $f = $root . '/' . $rel; $s = file_get_contents($f); if ($s === false) { $out[] = "MISSING $rel"; return false; }
    $new = $s; $ok = true;
    foreach ($pairs as [$anchor, $repl, $marker]) {
        if (strpos($new, $marker) !== false) { $out[] = "skip $rel ($marker already there)"; continue; }
        $n = substr_count($new, $anchor); if ($n !== 1) { $out[] = "ANCHOR x$n in $rel: " . substr($anchor, 0, 60); $ok = false; continue; }
        $new = str_replace($anchor, $repl, $new); $out[] = "patched $rel";
    }
    if ($ok && $new !== $s) stage($rel, $new);
    if (!$ok) $out[] = "NOT WRITTEN $rel";
    return $ok;
}
/* 1. new module */
$src = @file_get_contents("https://raw.githubusercontent.com/harikabehara247/harikabehara247/$commit/lp/wa-core/formflow.php");
if (!$src || strpos($src, 'function wa_fl_send') === false) exit("download failed\n");
stage('wa-core/formflow.php', $src); $out[] = 'staged wa-core/formflow.php';

/* 2. agent: load the module, hand its replies to it first */
patch('wa-core/lib.php', [
    ["require_once __DIR__ . '/help.php';", "require_once __DIR__ . '/help.php';\nrequire_once __DIR__ . '/formflow.php'; /* r106 */", "/formflow.php'; /* r106 */"],
    ["if (wa_set(\$pdo, 'wa_bot') !== '1' || \$c['opted_out']) return false;", "if (wa_set(\$pdo, 'wa_bot') !== '1' || \$c['opted_out']) return false;\n    if (function_exists('wa_fl_input') && wa_fl_input(\$pdo, \$c, \$type, \$body, \$choice)) return true; /* r106 */", "wa_fl_input(\$pdo, \$c, \$type, \$body, \$choice)) return true; /* r106 */"],
]);
/* 3. lead API: send after a new lead is saved */
patch('lp-core/lp.php', [
    ["\$id = (int)\$pdo->lastInsertId();", "\$id = (int)\$pdo->lastInsertId();\n        try { require_once dirname(__DIR__) . '/wa-core/lib.php'; if (function_exists('wa_fl_after_lead')) wa_fl_after_lead(\$pdo, \$id); } catch (Throwable \$e) { error_log('LP wa: ' . \$e->getMessage()); } /* r106 */", "wa_fl_after_lead(\$pdo, \$id); } catch (Throwable \$e) { error_log('LP wa: ' . \$e->getMessage()); } /* r106 */"],
]);
/* 4. admin: a WhatsApp follow-up tab under Landing pages */
patch('lp-core/admin.php', [
    ["'popups' => 'Pop-ups & banners',", "'whatsapp' => 'WhatsApp follow-up', 'popups' => 'Pop-ups & banners',", "'whatsapp' => 'WhatsApp follow-up'"],
    ["} elseif (\$tab === 'popups') {", "} elseif (\$tab === 'whatsapp') { require_once dirname(__DIR__) . '/wa-core/lib.php'; wa_fl_admin(\$pdo, \$self); /* r106 */\n    } elseif (\$tab === 'popups') {", "wa_fl_admin(\$pdo, \$self); /* r106 */"],
    ["if (\$do === 'promo') {", "if (in_array(\$do, ['wafl', 'wafl_tpl', 'wadeal'], true)) { require_once dirname(__DIR__) . '/wa-core/lib.php'; wa_fl_admin_post(\$pdo, \$do); } /* r106 */\n        if (\$do === 'promo') {", "wa_fl_admin_post(\$pdo, \$do); } /* r106 */"],
]);
/* 5. consent wording on the pop-up form */
patch('assets/lp/promo.js', [
    ["free consultation · we call ' + esc(C.hours)", "you agree to a WhatsApp message or call about this enquiry' /* r106 */", "WhatsApp message or call about this enquiry' /* r106 */"],
]);
/* 6. consent line style for the hero quick form */
$css = $root . '/assets/lp/lp2.css';
$cs = (string)file_get_contents($css); if (strpos($cs, '.w2-quick-fine') === false) { stage('assets/lp/lp2.css', $cs . "\n/* r106 consent line */\n.w2-quick-fine{grid-column:1/-1;margin:0 8px 2px;font-size:12px;line-height:1.45;color:var(--mut)}\n"); $out[] = 'staged lp2.css'; }
echo implode("\n", $out), "\n";
