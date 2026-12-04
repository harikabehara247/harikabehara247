<?php
/* r109 deploy: registry block + scene-map entries. Run from public_html. Idempotent. */
$root = getcwd(); $bk = $root . '/_hv_export_c3cafe373629b93c/backup-r106/';
$reg = $root . '/ix-core/registry.php'; $s = file_get_contents($reg);
if (strpos($s, '/* r109 (5 Dec 2026)') !== false) { echo "registry: already patched\n"; }
else {
  $anchor = "\nreturn $R;"; $p = strrpos($s, $anchor);
  if ($p === false || trim(substr($s, $p)) !== 'return $R;') { echo "registry: anchor not found, stop\n"; exit(1); }
  copy($reg, $bk . 'registry.php.before-r109');
  $block = file_get_contents('/tmp/r109-block.txt');
  file_put_contents('/tmp/r109-registry.php', substr($s, 0, $p) . "\n" . $block . substr($s, $p));
  echo "registry: staged /tmp/r109-registry.php md5 before ", md5($s), "\n";
}
$mf = $root . '/assets/interactive/scene-map.json'; $m = json_decode(file_get_contents($mf), true);
if (!is_array($m)) { echo "scene-map: unreadable, stop\n"; exit(1); }
$add = 0;
foreach (['wedding-invitation','birthday-invitation','housewarming','baby-ceremony','anniversary','business-invitation','eid','new-year','birthday','congratulations','thank-you-card'] as $p) {
  if (!isset($m[$p])) $m[$p] = [];
  if (!in_array('ix-prem-agentpack.js', $m[$p], true)) { $m[$p][] = 'ix-prem-agentpack.js'; $add++; }
}
if ($add) { copy($mf, $bk . 'scene-map.json.before-r109'); file_put_contents($mf, json_encode($m, JSON_UNESCAPED_SLASHES)); }
echo "scene-map: added $add\n";
