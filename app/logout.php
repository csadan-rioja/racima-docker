<?php
/**
 * Logout - Cierra la sesión del usuario
 */
require_once __DIR__ . '/classes/Auth.php';

$auth = new Auth();
$auth->logout();

header('Location: login.php?logout=1');
exit;
