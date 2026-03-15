<?php
/**
 * ComptaSaaS OHADA - Déconnexion
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once SRC_PATH . '/Core/Auth.php';

use ComptaSaaS\Core\Auth;

$auth = Auth::getInstance();
$auth->logout();

header('Location: ' . BASE_URL . '/pages/auth/login.php');
exit;
