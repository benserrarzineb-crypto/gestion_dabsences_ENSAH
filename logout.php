<?php
ini_set('session.gc_maxlifetime', 7200);
ini_set('session.cookie_lifetime', 0);
session_start();
session_destroy();

setcookie('remember_token', '', time() - 3600, '/');
setcookie('remember_user',  '', time() - 3600, '/');

require_once __DIR__ . '/config.php';
header('Location: ' . BASE_URL . 'login/index.php');
exit;