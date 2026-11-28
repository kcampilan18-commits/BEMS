
<?php

session_start();

// Remove all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Return to Admin Login
header("Location: login.php");
exit();

?>
