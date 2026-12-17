<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

if (auth_user()) {
    audit('logout');
}
$_SESSION = [];
session_destroy();
setcookie(session_name(), '', time() - 3600, '/');
redirect('admin/login.php');
