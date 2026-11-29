<?php
/* Staging HTTP-test fixture. php bz-stage/fixture.php create   → prints slugs of two live test businesses
 *                             php bz-stage/fixture.php usage    → usage + counts for them
 *                             php bz-stage/fixture.php delete   → removes everything they created */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$_SERVER['REQUEST_URI'] = '/business-staging/'; $_SERVER['HTTP_HOST'] = 'hview.in';
require 'app.php'; define('BZ_ROOT', getcwd()); require 'bz-stage/lib.php'; bzp_migrate($pdo);
$act = $argv[1] ?? '';
$ids = array_map('intval', $pdo->query("SELECT id FROM hv_bzs_ws WHERE slug IN ('p1-http-a','p1-http-b')")->fetchAll(PDO::FETCH_COLUMN));
if ($act === 'create') {
    if ($ids) exit("exists: " . implode(',', $ids) . "\n");
    $hours = []; foreach (['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'] as $d) $hours[$d] = [['10:00', '19:00']];
    foreach (['p1-http-a' => 'P1 HTTP Salon A', 'p1-http-b' => 'P1 HTTP Salon B'] as $slug => $name) {
        $id = bz_create_ws($pdo, 0, ['name' => $name, 'slug' => $slug, 'industry' => 'general']);
        $pdo->prepare("DELETE FROM hv_bzs_kb WHERE ws_id = ? AND kind = 'service'")->execute([$id]);
        $pdo->prepare('UPDATE hv_bzs_ws SET settings = ? WHERE id = ?')->execute([json_encode(['hours' => $hours, 'slot' => 30, 'cap' => 1, 'notice' => 0, 'ahead' => 14, 'booking' => 1, 'auto_confirm' => 1, 'notify_email' => '']), $id]);
        $pdo->prepare("INSERT INTO hv_bzs_kb (ws_id, kind, title, body, price, duration, sort, updated_at) VALUES (?,'service','Haircut (men)','',299,30,10,NOW()),(?,'service','Hair Spa','',999,60,20,NOW())")->execute([$id, $id]);
        $svc = $pdo->query("SELECT id FROM hv_bzs_kb WHERE ws_id = $id AND kind = 'service' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
        echo json_encode(['slug' => bz_ws($pdo, $id)['slug'], 'id' => $id, 'svc' => array_map('intval', $svc)]) . "\n";
    }
    exit;
}
if (!$ids) exit("none\n");
$in = implode(',', $ids);
if ($act === 'usage') {
    foreach ($ids as $id) {
        $u = bz_usage($pdo, $id);
        echo json_encode(['ws' => $id, 'opens' => (int)$u['opens'], 'convos' => (int)$u['convos'], 'messages' => (int)$u['messages'], 'leads' => (int)$u['leads'], 'appt_requests' => (int)$u['appt_requests'], 'bookings' => (int)$u['bookings'],
            'convo_rows' => (int)$pdo->query("SELECT COUNT(*) FROM hv_bzs_convos WHERE ws_id = $id")->fetchColumn(), 'booking_rows' => (int)$pdo->query("SELECT COUNT(*) FROM hv_bzs_bookings WHERE ws_id = $id")->fetchColumn()]) . "\n";
    }
    exit;
}
if ($act === 'delete') {
    foreach (['hv_bzs_msgs' => 'ws_id', 'hv_bzs_convos' => 'ws_id', 'hv_bzs_leads' => 'ws_id', 'hv_bzs_bookings' => 'ws_id', 'hv_bzs_kb' => 'ws_id', 'hv_bzs_tpl' => 'ws_id', 'hv_bzs_team' => 'ws_id',
        'hv_bzs_usage' => 'ws_id', 'hv_bzs_pay' => 'ws_id', 'hv_bzs_audit' => 'ws_id', 'hv_bzs_ws' => 'id'] as $t => $col) $pdo->exec("DELETE FROM $t WHERE $col IN ($in)");
    echo "deleted $in\n";
}
