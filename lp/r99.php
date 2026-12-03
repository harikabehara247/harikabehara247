<?php
/* r99 (3 Dec 2026): service landing pages (website / CRM / ERP), tracking, leads, dashboard, footer links.
 * Run from public_html after copying lp-core/ and assets/lp/:  php /tmp/r99.php   (backups in _hv_export_c3cafe373629b93c/backup-r99/) */
if (!is_file('index.php')) exit("run from public_html\n");
foreach (['lp-core/lp.php', 'lp-core/content.php', 'lp-core/dashboard.php', 'lp-core/.htaccess', 'assets/lp/lp.css', 'assets/lp/lp.js'] as $f) if (!is_file($f)) exit("missing $f\n");
$B = '_hv_export_c3cafe373629b93c/backup-r99'; @mkdir($B, 0755, true);
$P = [
 'index.php' => [["require __DIR__ . '/pages/router.php';\nif (hvp_route(\$pdo)) exit;",
   "/* r99: service landing pages, short links, tracking and dashboard (lp-core) */\nif (preg_match('#^/(?:(?:website|crm|erp)-development|web|crm|erp|lp/api/(?:ev|lead)|lp/dashboard)/?\$#', \$requestPath)) { require __DIR__ . '/lp-core/lp.php'; if (lp_route(\$pdo, \$requestPath) !== false) exit; }\nrequire __DIR__ . '/pages/router.php';\nif (hvp_route(\$pdo)) exit;"]],
 'app.php' => [["\$groups['H View']=[['About us','/about/']", "\$groups['Our services']=[['Website development','/website-development/'],['CRM development','/crm-development/'],['ERP & billing software','/erp-development/']]; /* r99 */\n\$groups['H View']=[['About us','/about/']"]],
];
$out = []; $bad = [];
foreach ($P as $f => $list) { $s = file_get_contents($f); if (strpos($s, 'r99') !== false) { $bad[] = "$f already patched"; continue; }
    foreach ($list as [$a, $b]) { $c = substr_count($s, $a); if ($c !== 1) { $bad[] = "$f: found $c: " . substr($a, 0, 60); continue; } $s = str_replace($a, $b, $s); } $out[$f] = $s; }
if ($bad) exit("NOT APPLIED\n" . implode("\n", $bad) . "\n");
foreach ($out as $f => $s) { copy($f, "$B/" . str_replace('/', '__', $f)); file_put_contents($f, $s); }
echo 'applied: ' . implode(', ', array_keys($out)) . "\n";
