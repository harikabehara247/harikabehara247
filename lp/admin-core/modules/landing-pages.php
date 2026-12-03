<?php
/* Admin › Landing pages (r100). Opens at /admin/?m=dashboard&go=landing-pages. Screen lives in /lp-core/admin.php */
adm_require('landing-pages');
require_once HV_ROOT . '/lp-core/admin.php';
lp_admin_page($pdo);
