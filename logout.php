<?php
session_start();

// Determine redirect URL based on user type
$redirect_url = "admin_login.php";

// Clear all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to login page
header("Location: " . $redirect_url);
exit();
?>