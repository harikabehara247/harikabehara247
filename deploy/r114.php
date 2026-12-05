<?php
/* r114 deploy: pop-up call booking. php /tmp/r114.php go (from public_html) */
$root = getcwd(); $bk = $root . '/_hv_export_c3cafe373629b93c/backup-r106/'; $st = '/tmp/r114/';
$want = ['assets/lp/promo.js' => '89383e333996bbbb98e37ec0f675315f', 'lp-core/lp.php' => '6c2e297a07f6c6126aaba503da4023ba', 'lp-core/leads.php' => '3c665a71745e5e0b055add0a3ca7582f',
         'wa-core/formflow.php' => '2532042829e6a3ab30f02f5b71a0566c', 'assets/lp/promo.css' => '85fe68daf6f441003bc7497cf7716acf'];
foreach ($want as $f => $m) { $h = md5_file($root . '/' . $f); if ($h !== $m) { echo "CHANGED since check: $f ($h), stop\n"; exit(1); } }
foreach (['assets/lp/promo.js', 'lp-core/lp.php', 'lp-core/leads.php', 'wa-core/formflow.php', 'r114-promo.css'] as $f) if (!is_file($st . $f)) { echo "missing staged $f\n"; exit(1); }
foreach (array_keys($want) as $f) copy($root . '/' . $f, $bk . basename($f) . '.before-r114');
foreach (['assets/lp/promo.js', 'lp-core/lp.php', 'lp-core/leads.php', 'wa-core/formflow.php'] as $f) copy($st . $f, $root . '/' . $f);
file_put_contents($root . '/assets/lp/promo.css', file_get_contents($st . 'r114-promo.css'), FILE_APPEND);
foreach (array_keys($want) as $f) echo "live $f ", md5_file($root . '/' . $f), "\n";
