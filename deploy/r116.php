<?php
/* r116 deploy: requirement notes + call me now. php /tmp/r116.php (from public_html) */
$root = getcwd(); $bk = $root . '/_hv_export_c3cafe373629b93c/backup-r106/'; $st = '/tmp/r116/';
$want = ['assets/lp/promo.js' => '4359a81180f4139c168c0ab8df9a2889', 'lp-core/lp.php' => '57f357fd87e20d5ad73e63e6ae3dedf7'];
foreach ($want as $f => $m) { $h = md5_file($root . '/' . $f); if ($h !== $m) { echo "CHANGED since check: $f ($h), stop\n"; exit(1); } }
if (strpos(file_get_contents($root . '/assets/lp/promo.css'), 'r115b') === false) { echo "promo.css changed, stop\n"; exit(1); }
foreach (['assets/lp/promo.js', 'lp-core/lp.php', 'r116-promo.css'] as $f) if (!is_file($st . $f) || filesize($st . $f) < 100) { echo "missing staged $f\n"; exit(1); }
foreach (['assets/lp/promo.js', 'lp-core/lp.php', 'assets/lp/promo.css'] as $f) copy($root . '/' . $f, $bk . basename($f) . '.before-r116');
copy($st . 'assets/lp/promo.js', $root . '/assets/lp/promo.js'); copy($st . 'lp-core/lp.php', $root . '/lp-core/lp.php');
file_put_contents($root . '/assets/lp/promo.css', file_get_contents($st . 'r116-promo.css'), FILE_APPEND);
foreach (['assets/lp/promo.js', 'lp-core/lp.php', 'assets/lp/promo.css'] as $f) echo "live $f ", md5_file($root . '/' . $f), "\n";
