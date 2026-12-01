<?php
/* r98 (1 Dec 2026): no WhatsApp and no business offers on /interactive/ pages; the wish helper is the only assistant there.
 * Run from public_html: php /tmp/r98.php   (backups in _hv_export_c3cafe373629b93c/backup-r98/) */
if (!is_file('ix-core/public.php')) exit("run from public_html\n");
$B = '_hv_export_c3cafe373629b93c/backup-r98'; @mkdir($B, 0755, true);
$P = [
 'wa-core/widget.php' => [["if (strpos(\$path, '/admin') === 0) return '';", "if (strpos(\$path, '/admin') === 0) return '';\n    if (strpos(\$path, '/interactive') === 0) return '';   /* r98: wish pages use the wish helper, not WhatsApp or business offers */"]],
 'ix-core/public.php' => [
   ["function ix_wa_float(PDO \$pdo, \$slug = ''){", "function ix_wa_float(PDO \$pdo, \$slug = ''){ return ''; /* r98: no WhatsApp button on wish pages */"],
   ['function ix_biz_band($where){', "function ix_biz_band(\$where){ return ''; /* r98: no website/CRM offers on wish pages */"],
   ['function ix_biz_line($where){', "function ix_biz_line(\$where){ return ''; /* r98 */"],
   ['/assets/interactive/ix-hub-helper.js?v=r97', '/assets/interactive/ix-hub-helper.js?v=r98']],
 'assets/interactive/ix.js' => [["waNum = (C.wa || '').replace(/\\D/g, '');", "waNum = ''; /* r98: no WhatsApp on wish pages; the helper saves a lead instead */"]],
];
$out = []; $bad = [];
foreach ($P as $f => $list) {
    $s = file_get_contents($f);
    if (strpos($s, 'r98') !== false) { $bad[] = "$f already patched"; continue; }
    foreach ($list as [$a, $b]) { $c = substr_count($s, $a); if ($c !== 1) { $bad[] = "$f: found $c: " . substr($a, 0, 60); continue; } $s = str_replace($a, $b, $s); }
    $out[$f] = $s;
}
if ($bad) exit("NOT APPLIED\n" . implode("\n", $bad) . "\n");
foreach ($out as $f => $s) { copy($f, $B . '/' . str_replace('/', '__', $f)); file_put_contents($f, $s); }
copy('assets/interactive/ix-hub-helper.js', $B . '/ix-hub-helper.js.r97');
echo "applied: " . implode(', ', array_keys($out)) . "\n";
