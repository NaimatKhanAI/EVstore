<?php
// Include this at the very top of every page under /modules.
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

if (empty($_SESSION['user_id'])) {
    redirect('/login.php');
}
