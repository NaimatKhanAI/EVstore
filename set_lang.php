<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$lang = $_GET['lang'] ?? 'en';
$_SESSION['lang'] = $lang === 'ur' ? 'ur' : 'en';

$back = $_SERVER['HTTP_REFERER'] ?? '';
if ($back === '' || strpos($back, BASE_URL) === false) {
    $back = BASE_URL . '/modules/dashboard/index.php';
}
header('Location: ' . $back);
exit;
