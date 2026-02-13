<?php
// author_logout.php - Handles logging out an author

// Start the session to access session variables
session_start();

// Unset all session variables
$_SESSION = array();

// Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to the author login page or homepage
// It's generally good practice to redirect to the login page after logout
header("Location: authorslogin.php?message=" . urlencode("You have been successfully logged out."));
exit(); // Ensure no further code is executed after redirection
?>