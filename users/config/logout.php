<?php
/**
 * MLM System Logout
 */

require_once 'auth.php';

$mlmAuth->logout();

header('Location: ../index.php');
exit();
?>
