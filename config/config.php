<?php
// Core application config — edit DB credentials and BASE_URL to match your setup.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', 'localhost');
define('DB_NAME', 'evstore');
define('DB_USER', 'root');
define('DB_PASS', '');

// Web path to the project root, as seen in the browser.
// e.g. if you access the app at http://localhost/evstore/, this stays '/evstore'.
// If you placed it directly in htdocs root (http://localhost/), set this to ''.
define('BASE_URL', '/evstore');

define('ROOT_PATH', dirname(__DIR__));

require_once ROOT_PATH . '/includes/lang.php';

// Business rules (see README for how these are used)
define('ALLOWED_PAID_LEAVES_PER_MONTH', 2);
define('SALARY_DAY_DIVISOR', 30);

date_default_timezone_set('Asia/Karachi');
