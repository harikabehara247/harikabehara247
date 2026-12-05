<?php
/* r113 deploy (lead tracker, pop-up form wording, landing form checks). Run from public_html:
   php /tmp/r113.php stage   -> checks live md5s, writes staged files to /tmp/r113/
   php /tmp/r113.php go      -> backs up live files and copies the staged files in */
$mode = $argv[1] ?? 'stage'; $root = getcwd(); $bk = $root . '/_hv_export_c3cafe373629b93c/backup-r106/'; $st = '/tmp/r113/';
$want = ['assets/lp/promo.js' => '890f4019c5b4bd591f906a0b2124548c', 'lp-core/promo.php' => 'cd40c99f211c5bad030bd78c01b73a64', 'lp-core/lp.php' => '5ba121674f546ff22ab0e592e42cafea',
         'assets/lp/lp.js' => '325a1b559bcec346bd11a0ac8ee9a3d2', 'assets/lp/lp2.js' => '8bf18310aa5f5c91533fabfe92b79fdc', 'lp-core/admin.php' => 'e3f25868204b63de3d85e56d0320b22f'];
foreach ($want as $f => $m) { $h = md5_file($root . '/' . $f); if ($h !== $m) { echo "CHANGED since check: $f ($h), stop\n"; exit(1); } }
if ($mode === 'stage') {
    $s = file_get_contents($root . '/lp-core/admin.php');
    $rep = function ($a, $b) use (&$s) { if (substr_count($s, $a) !== 1) { echo 'anchor not unique/missing: ' . substr($a, 0, 60) . "\n"; exit(1); } $s = str_replace($a, $b, $s); };
    $rep("        if (\$do === 'lead') {", "        if (\$do === 'leadlog') { require_once __DIR__ . '/leads.php'; lp_leads_post(\$pdo); } /* r113 */\n        if (\$do === 'lead') {");
    $a = strpos($s, "    } elseif (\$tab === 'leads') {"); $b = strpos($s, "    } elseif (\$tab === 'whatsapp') {");
    if ($a === false || $b === false || $b < $a) { echo "leads block anchors missing\n"; exit(1); }
    $s = substr($s, 0, $a) . "    } elseif (\$tab === 'leads') { require_once __DIR__ . '/leads.php'; lp_leads_tab(\$pdo, \$days, \$from, \$svcF); /* r113 lead tracker */\n" . substr($s, $b);
    $rep("'Status', 'Note']);", "'Status', 'Note', 'Quality', 'Calls', 'First call', 'Last result', 'Next follow-up', 'Page']); /* r113 */");
    $rep("\$r['status'], \$r['note']]);", "\$r['status'], \$r['note'], \$r['quality'] ?? '', \$r['calls'] ?? '', \$r['first_call_at'] ?? '', \$r['last_result'] ?? '', \$r['next_at'] ?? '', \$r['page'] ?? '']);");
    file_put_contents($st . 'lp-core/admin.php', $s);
    echo "staged admin.php ", md5($s), "\n"; exit(0);
}
if ($mode === 'go') {
    foreach (array_merge(array_keys($want), ['lp-core/leads.php']) as $f) {
        if (!is_file($st . $f)) { echo "missing staged $f, stop\n"; exit(1); }
        if (is_file($root . '/' . $f)) copy($root . '/' . $f, $bk . basename($f) . '.before-r113');
    }
    foreach (array_merge(array_keys($want), ['lp-core/leads.php']) as $f) { copy($st . $f, $root . '/' . $f); echo "live $f ", md5_file($root . '/' . $f), "\n"; }
}
