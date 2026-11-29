<?php
/* TEMPORARY test fixture for P0-05 (removed after the run): a public URL that redirects to private addresses. Fixed targets only. */
$to = ['lo' => 'http://127.0.0.1/', 'meta' => 'http://169.254.169.254/latest/meta-data/', 'chain' => '/business-staging/p1-redirect-test.php?to=ten', 'ten' => 'http://10.0.0.1/'][$_GET['to'] ?? ''] ?? null;
if (!$to) { http_response_code(404); exit; }
header('X-Robots-Tag: noindex'); header('Location: ' . $to, true, 302);
