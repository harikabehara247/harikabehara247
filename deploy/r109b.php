<?php
/* r109b: ix_scripts_lazy() drops scene files that the scene map needs but that are not named after the product
   (they are neither printed nor left for lazy loading). Print them before ix.js. Run from public_html. */
$f = getcwd() . '/ix-core/public.php'; $s = file_get_contents($f);
if (strpos($s, '/* r109b */') !== false) { echo "already\n"; exit(0); }
$a = "return '<script>window.IXLazy=' . json_encode(['files' => \$files";
if (substr_count($s, $a) !== 1) { echo "anchor missing\n"; exit(1); }
$add = "\$extra = ''; foreach (\$need as \$nf => \$_) if (strpos(\$html, '/assets/interactive/' . \$nf) === false && is_file(\$dir . \$nf)) \$extra .= '<script src=\"/assets/interactive/' . \$nf . '?v=' . filemtime(\$dir . \$nf) . '\" defer></script>'; if (\$extra !== '') { \$p = strpos(\$html, '<script src=\"/assets/interactive/ix.js'); \$html = \$p === false ? \$html . \$extra : substr(\$html, 0, \$p) . \$extra . substr(\$html, \$p); } /* r109b */\n    ";
$s = str_replace($a, $add . $a, $s);
copy($f, getcwd() . '/_hv_export_c3cafe373629b93c/backup-r106/public.php.before-r109b');
file_put_contents('/tmp/r109b-public.php', $s); echo "staged ", md5($s), "\n";
