<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Unset all of the session variables
$_SESSION = array();

// Destroy the session cookie safely
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session execution context
session_destroy();

header("Location: login.php");
exit;
?>