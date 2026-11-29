<?php
/* Priority 1 staging (29 Nov 2026): builds bz-stage/ from bz-core/ with separate tables (hv_bzs_*), settings and
 * session keys (bzs_*), and addresses (/business-staging/, /bs/). Adds two small front controllers. Edits no existing file.
 * Run from public_html: php /tmp/stage.php            (re-run = rebuild bz-stage from current bz-core) */
if (!is_dir('bz-core')) exit("run from public_html\n");
@mkdir('bz-stage', 0755);
$keys = ['bz_admin_email', 'bz_ai_key', 'bz_ai_model', 'bz_ai_provider', 'bz_flash', 'bz_live', 'bz_pay_name', 'bz_pay_upi', 'bz_plans', 'bz_schema', 'bz_trial_days', 'bz_ws'];
foreach (['lib.php', 'public.php', 'app.php'] as $f) {
    $s = file_get_contents("bz-core/$f");
    $s = str_replace('hv_bz_', 'hv_bzs_', $s);
    foreach ($keys as $k) $s = str_replace("'$k'", "'" . str_replace('bz_', 'bzs_', $k) . "'", $s);
    $s = str_replace('/business/', '/business-staging/', $s);
    $s = str_replace('/b/', '/bs/', $s);
    $s = str_replace("\$first === 'b'", "\$first === 'bs'", $s);
    $s = str_replace("\$first !== 'business'", "\$first !== 'business-staging'", $s);
    $s = str_replace('H View Business', 'H View Business (STAGING)', $s);
    file_put_contents("bz-stage/$f", $s);
    echo "bz-stage/$f written (lint separately)\n";
}
/* staging gets its own copy of the chat and app assets (bz_v points to /assets/business-staging/) */
@mkdir('assets/business-staging', 0755, true);
foreach (glob('assets/business/*') as $f) if (is_file($f)) copy($f, 'assets/business-staging/' . basename($f));
echo 'assets copied: ' . count(glob('assets/business-staging/*')) . "\n";
file_put_contents('bz-stage/.htaccess', "Require all denied\nDeny from all\n");
$front = <<<'PHPF'
<?php
/* STAGING front controller for the AI Receptionist (bz-stage). Not production. Only H View admins and approved
 * test members (setting bzs_testers, comma-separated emails) can open it; search engines are told to stay away. */
$root = dirname(__DIR__); chdir($root);
require $root . '/app.php';
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: private, no-store');
$ok = is_admin() || !empty($_SESSION['hv_user']);
if (!$ok && !empty($_COOKIE['hvm']) && is_file($root . '/ac-core/lib.php')) {
    require_once $root . '/ac-core/lib.php';
    try { $m = ac_current($pdo); } catch (Throwable $e) { $m = null; }
    $testers = array_filter(array_map('trim', explode(',', strtolower((string)setting_value($pdo, 'bzs_testers', '')))));
    if ($m && in_array(strtolower((string)($m['email'] ?? '')), $testers, true)) $ok = true;
}
$path = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/'); $parts = $path === '' ? [] : explode('/', $path);
/* the chat API and widget script are called without cookies (as on a client's website); they only reach staging test data and are rate-limited */
if (preg_match('#^business-staging/(api/[a-z]+|w\.js)$#', $path)) $ok = true;
if (!$ok) {
    /* the sign-in pages must stay reachable so a tester can sign in */
    http_response_code(404); header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta name="robots" content="noindex"><title>Not found</title><p style="font:15px system-ui;padding:40px">Not found.</p>'; exit;
}
require_once $root . '/pages/_lib.php';
if (!defined('BZ_ROOT')) define('BZ_ROOT', $root);
require $root . '/bz-stage/public.php';
if (!bz_route($pdo, $parts)) { http_response_code(404); echo 'Not found (staging)'; }
PHPF;
$ht = "RewriteEngine On\nRewriteCond %{REQUEST_FILENAME} !-f\nRewriteRule ^ index.php [L,QSA]\n";
foreach (['business-staging', 'bs'] as $d) { @mkdir($d, 0755); file_put_contents("$d/index.php", $front); file_put_contents("$d/.htaccess", $ht); echo "$d/ ready\n"; }
foreach (['lib.php','public.php','app.php'] as $f) { $t = file_get_contents("bz-stage/$f"); echo "$f leftovers: hv_bz_=" . substr_count($t,'hv_bz_') . " '/business'=" . substr_count($t,"/business'") . " /business\"=" . substr_count($t,'/business"') . "\n"; }
echo "done\n";
