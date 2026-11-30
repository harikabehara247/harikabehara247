<?php
/* r97 (30 Nov 2026): wish helper on /interactive/, WhatsApp "make it for me" intent, new Admin app icon.
 * Run from public_html: php /tmp/r97.php   (backups in _hv_export_c3cafe373629b93c/backup-r97/) */
if (!is_file('ix-core/public.php')) exit("run from public_html\n");
$B = '_hv_export_c3cafe373629b93c/backup-r97'; @mkdir($B, 0755, true);
$P = [
 'ix-core/public.php' => [["<?=ix_wa_float(\$pdo, '')?>\n<?php hvp_footer(\$pdo);", "<?=ix_wa_float(\$pdo, '')?>\n<script src=\"/assets/interactive/ix-hub-helper.js?v=r97\" defer></script>\n<?php hvp_footer(\$pdo);", 1]],
 'wa-core/lib.php' => [["if (preg_match('/greeting|wish|wishes|shubh|शुभकामना|मुबारकबाद|مبارکباد/u', \$t)) return ['ix' => ''];",
   "if (preg_match('/(bana ?ke ?do|bana ?do|banake|banao|bana dijiye|make (it|my|one)? ?for me|create (it )?for me|बना ?(दो|दीजिए|कर))/u', \$t) && preg_match('/link|wish|greeting|card|video|animation|लिंक|विश/u', \$t)) return ['ix' => ''];   /* r97: \"bana ke do mera link\" */\nif (preg_match('/greeting|wish|wishes|shubh|शुभकामना|मुबारकबाद|مبارکباد/u', \$t)) return ['ix' => ''];", 1]],
 'admin-app.webmanifest' => [['/assets/admin-app/icon-192.png', '/assets/admin-app/admin-icon-192.png', 5], ['/assets/admin-app/icon-512.png', '/assets/admin-app/admin-icon-512.png', 1], ['/assets/admin-app/maskable-512.png', '/assets/admin-app/admin-maskable-512.png', 1]],
 'admin-core/layout.php' => [['/admin-app.webmanifest?v=1', '/admin-app.webmanifest?v=2', 1],
   ['/uploads/2026/05/cropped-square-icon-32x32.png?v=20261022-admin', '/assets/admin-app/admin-favicon-32.png?v=r97', 1],
   ['/uploads/2026/05/cropped-square-icon-192x192.png?v=20261022-admin', '/assets/admin-app/admin-icon-192.png?v=r97', 1],
   ['/uploads/2026/05/cropped-square-icon-180x180.png?v=20261022-admin', '/assets/admin-app/admin-apple-180.png?v=r97', 1]],
 'admin.php' => [['/uploads/2026/05/cropped-square-icon-32x32.png?v=20261022-admin', '/assets/admin-app/admin-favicon-32.png?v=r97', 1],
   ['/uploads/2026/05/cropped-square-icon-192x192.png?v=20261022-admin', '/assets/admin-app/admin-icon-192.png?v=r97', 1],
   ['/uploads/2026/05/cropped-square-icon-180x180.png?v=20261022-admin', '/assets/admin-app/admin-apple-180.png?v=r97', 1]],
 'assets/admin-app/sw.js' => [["/assets/admin-app/icon-192.png', badge: '/assets/admin-app/icon-192.png'", "/assets/admin-app/admin-icon-192.png', badge: '/assets/admin-app/admin-icon-192.png'", 1]],
];
foreach (['assets/interactive/ix-hub-helper.js', 'assets/admin-app/admin-icon-192.png', 'assets/admin-app/admin-icon-512.png', 'assets/admin-app/admin-maskable-512.png', 'assets/admin-app/admin-apple-180.png', 'assets/admin-app/admin-favicon-32.png'] as $f)
    if (!is_file($f) || filesize($f) < 500) exit("missing new file $f\n");
$out = []; $bad = [];
foreach ($P as $f => $list) {
    $s = file_get_contents($f); if ($s === false) { $bad[] = "$f unreadable"; continue; }
    if (strpos($s, 'r97') !== false && $f !== 'admin-app.webmanifest') { $bad[] = "$f already has r97"; continue; }
    foreach ($list as [$a, $b, $n]) { $c = substr_count($s, $a); if ($c !== $n) { $bad[] = "$f: expected $n, found $c: " . substr($a, 0, 60); continue; } $s = str_replace($a, $b, $s); }
    $out[$f] = $s;
}
if ($bad) exit("NOT APPLIED\n" . implode("\n", $bad) . "\n");
foreach ($out as $f => $s) { copy($f, $B . '/' . str_replace('/', '__', $f)); file_put_contents($f, $s); }
echo "applied: " . implode(', ', array_keys($out)) . "\n";
