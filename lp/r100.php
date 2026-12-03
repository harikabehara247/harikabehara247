<?php
/* r100 (3 Dec 2026): Landing pages inside H View Admin (menu tab + Overview KPIs and charts), site-wide offers
 * (blog / interactive / page pop-ups + poster banner in articles), blue+pink landing theme.
 * Run from public_html after copying the new lp-core/ and assets/lp/ files:  php /tmp/r100.php [--dry]
 * Backups in _hv_export_c3cafe373629b93c/backup-r100/ */
if (!is_file('index.php')) exit("run from public_html\n");
$dry = in_array('--dry', $argv ?? [], true);
foreach (['lp-core/lp.php', 'lp-core/content.php', 'lp-core/admin.php', 'lp-core/promo.php', 'admin-core/modules/landing-pages.php', 'assets/lp/promo.js', 'assets/lp/promo.css'] as $f) if (!is_file($f)) exit("missing $f\n");
$B = '_hv_export_c3cafe373629b93c/backup-r100'; if (!$dry) @mkdir($B, 0755, true);
$P = [
 'index.php' => [["lp/api/(?:ev|lead)|lp/dashboard)/?\$#'", "lp/api/(?:ev|lead|tok)|lp/dashboard)/?\$#' /* r100 */"]],
 'admin-core/bootstrap.php' => [
   ["'leads-funnel', 'insights']; }", "'leads-funnel', 'insights', 'landing-pages']; } /* r100 */"],
   ['re:/(\'bf-tracker\'\s*=>\s*\[\'admin\',\s*\'marketing\'\],)/', "\$1\n    'landing-pages' => ['admin','marketing'], /* r100 */"]],
 'admin-core/layout.php' => [["'Content' => [", "'Services' => [ /* r100 */\n['landing-pages', 'Landing pages', 'chart', \$count(\"SELECT COUNT(*) FROM hv_lp_leads WHERE status='new'\") ?: null],\n],\n'Content' => ["]],
 'admin-core/modules/dashboard.php' => [["<div class=\"adm-grid adm-grid-2-1\">", "<?php if (is_file(HV_ROOT . '/lp-core/admin.php')) { require_once HV_ROOT . '/lp-core/admin.php'; lp_admin_widget(\$pdo); } /* r100 */ ?>\n<div class=\"adm-grid adm-grid-2-1\">"]],
 'app.php' => [["try { echo wa_widget(\$pdo); } catch (Throwable \$e) {} } ?>", "try { echo wa_widget(\$pdo); } catch (Throwable \$e) {} } ?><?php if (is_file(__DIR__ . '/lp-core/promo.php')) { require_once __DIR__ . '/lp-core/promo.php'; try { echo lp_promo_tag(\$pdo); } catch (Throwable \$e) {} } /* r100 */ ?>"]],
];
$out = []; $bad = [];
foreach ($P as $f => $list) { $s = file_get_contents($f); if (strpos($s, 'r100') !== false) { $bad[] = "$f already patched"; continue; }
    foreach ($list as [$a, $b]) { if (strpos($a, 're:') === 0) { $c = preg_match_all(substr($a, 3), $s); if ($c !== 1) { $bad[] = "$f: regex found $c"; continue; } $s = preg_replace(substr($a, 3), $b, $s, 1); continue; } $c = substr_count($s, $a); if ($c !== 1) { $bad[] = "$f: found $c: " . substr($a, 0, 70); continue; } $s = str_replace($a, $b, $s); } $out[$f] = $s; }
if ($bad) exit("NOT APPLIED\n" . implode("\n", $bad) . "\n");
if ($dry) exit("dry run OK: " . implode(', ', array_keys($out)) . "\n");
foreach ($out as $f => $s) { copy($f, "$B/" . str_replace('/', '__', $f)); file_put_contents($f, $s); }
if (is_file('lp-core/dashboard.php')) { copy('lp-core/dashboard.php', "$B/lp-core__dashboard.php"); unlink('lp-core/dashboard.php'); }
echo 'applied: ' . implode(', ', array_keys($out)) . "\n";
