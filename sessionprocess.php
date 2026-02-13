<?php
// sessionprocess.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get the current page name
$currentPage = basename($_SERVER['PHP_SELF']);

// Only redirect to login if the user is NOT logged in 
// AND they aren't already on the login page.
if (!isset($_SESSION['author_id']) && $currentPage !== 'authorslogin.php') {
    header("Location: authorslogin.php");
    exit();
}