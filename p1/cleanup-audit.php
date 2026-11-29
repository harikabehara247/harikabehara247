<?php
/* Approved 29 Nov 2026 (owner): remove audit-generated test records from Glow Studio (ws 1) only.
 * Exports every row first, deletes inside one transaction, checks exact counts, corrects usage, logs.
 * Run from public_html:  php /tmp/cleanup.php        (dry run)
 *                        php /tmp/cleanup.php go     (execute) */
if (!is_file('app.php')) exit("run from public_html\n");
$_SERVER['REQUEST_URI'] = '/'; $_SERVER['HTTP_HOST'] = 'hview.in';
require 'app.php';
$go = ($argv[1] ?? '') === 'go';
$sel = [
    'hv_bz_convos'   => ['SELECT * FROM hv_bz_convos WHERE id=48 AND ws_id=1 AND page=\'audit-test\' AND phone=\'9000000000\'', 1],
    'hv_bz_msgs'     => ['SELECT * FROM hv_bz_msgs WHERE id BETWEEN 13 AND 34 AND convo_id=48', 22],
    'hv_bz_leads'    => ['SELECT * FROM hv_bz_leads WHERE id=1 AND ws_id=1 AND convo_id=48 AND phone=\'9000000000\'', 1],
    'hv_bz_bookings' => ['SELECT * FROM hv_bz_bookings WHERE id=1 AND ws_id=1 AND convo_id=48 AND lead_id=1 AND phone=\'9000000000\'', 1],
];
$dump = []; $ok = true;
foreach ($sel as $t => [$q, $want]) {
    $rows = $pdo->query($q)->fetchAll(PDO::FETCH_ASSOC); $dump[$t] = $rows;
    echo "$t: found " . count($rows) . " (expected $want)\n"; if (count($rows) !== $want) $ok = false;
}
$extra = (int)$pdo->query('SELECT COUNT(*) FROM hv_bz_msgs WHERE convo_id=48 AND id NOT BETWEEN 13 AND 34')->fetchColumn();
echo "other messages in convo 48: $extra (expected 0)\n"; if ($extra) $ok = false;
$u = $pdo->query("SELECT * FROM hv_bz_usage WHERE ws_id=1 AND month='2026-11'")->fetch(PDO::FETCH_ASSOC); $dump['hv_bz_usage_before'] = $u;
echo 'usage before: ' . json_encode($u) . "\n";
if (!$ok) exit("ABORT: records do not match the approved list; nothing changed\n");
if (!$go) exit("dry run only\n");
$dir = dirname(getcwd()) . '/hview-private/backups/p1-20261129'; @mkdir($dir, 0700, true);
$stamp = date('Ymd-His'); $file = "$dir/audit-cleanup-$stamp.json";
file_put_contents($file, json_encode($dump, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)); chmod($file, 0600);
$pdo->beginTransaction();
try {
    $n = [];
    $n['bookings'] = $pdo->exec('DELETE FROM hv_bz_bookings WHERE id=1 AND ws_id=1 AND convo_id=48');
    $n['leads']    = $pdo->exec('DELETE FROM hv_bz_leads WHERE id=1 AND ws_id=1 AND convo_id=48');
    $n['msgs']     = $pdo->exec('DELETE FROM hv_bz_msgs WHERE id BETWEEN 13 AND 34 AND convo_id=48');
    $n['convos']   = $pdo->exec('DELETE FROM hv_bz_convos WHERE id=48 AND ws_id=1');
    $n['usage']    = $pdo->exec("UPDATE hv_bz_usage SET convos=convos-1 WHERE ws_id=1 AND month='2026-11' AND convos>0");
    if ($n !== ['bookings' => 1, 'leads' => 1, 'msgs' => 22, 'convos' => 1, 'usage' => 1]) throw new RuntimeException('count mismatch ' . json_encode($n));
    $pdo->commit();
} catch (Throwable $e) { $pdo->rollBack(); exit('ROLLED BACK: ' . $e->getMessage() . "\n"); }
$after = $pdo->query("SELECT * FROM hv_bz_usage WHERE ws_id=1 AND month='2026-11'")->fetch(PDO::FETCH_ASSOC);
$line = date('c') . " audit-cleanup ws=1 deleted " . json_encode($n) . " usage " . $u['convos'] . '->' . $after['convos'] . " export=" . basename($file) . " approved-by=owner (chat 29 Nov 2026)\n";
file_put_contents(dirname(getcwd()) . '/hview-private/bz-cleanup.log', $line, FILE_APPEND); @chmod(dirname(getcwd()) . '/hview-private/bz-cleanup.log', 0600);
echo $line;
