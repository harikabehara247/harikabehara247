<?php
/* r115 deploy: business tick box. php /tmp/r115.php (from public_html) */
$root = getcwd(); $bk = $root . '/_hv_export_c3cafe373629b93c/backup-r106/'; $st = '/tmp/r115/';
$want = ['assets/lp/promo.js' => '3417eb19aab8453515e14d9083684d72', 'lp-core/lp.php' => '67215ade3d414adde9cd494e9a591afc', 'assets/lp/promo.css' => '1a64d803d07c808a7f81adcfca55af3c'];
foreach ($want as $f => $m) { $h = md5_file($root . '/' . $f); if ($h !== $m) { echo "CHANGED since check: $f ($h), stop\n"; exit(1); } }
foreach (['assets/lp/promo.js', 'lp-core/lp.php', 'r115-promo.css'] as $f) if (!is_file($st . $f) || filesize($st . $f) < 100) { echo "missing staged $f\n"; exit(1); }
foreach (array_keys($want) as $f) copy($root . '/' . $f, $bk . basename($f) . '.before-r115');
copy($st . 'assets/lp/promo.js', $root . '/assets/lp/promo.js'); copy($st . 'lp-core/lp.php', $root . '/lp-core/lp.php');
file_put_contents($root . '/assets/lp/promo.css', file_get_contents($st . 'r115-promo.css'), FILE_APPEND);
foreach (array_keys($want) as $f) echo "live $f ", md5_file($root . '/' . $f), "\n";
