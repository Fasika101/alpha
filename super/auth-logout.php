<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'include/auth.php';

// Use enhanced logout
$superAuth->logout();
?>
<script language="javascript">
document.location="auth-login.php";
</script>
