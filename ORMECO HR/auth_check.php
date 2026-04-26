<?php
// auth_check.php
session_start();

if (!isset($_SESSION['username'])) {
    // Optional: store current page for redirect after login
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];

    header("Location: login.php");
    exit();
}
?>
