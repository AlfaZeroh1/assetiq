<?php
define('NY_APP', 'portal');
require __DIR__ . '/core/bootstrap.php';
unset($_SESSION['portal_account_id']); session_regenerate_id(true);
redirect(url('login.php'));
