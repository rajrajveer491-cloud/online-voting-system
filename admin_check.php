<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = isset($_POST['username']) ? trim($_POST['username']) : "";
    $password = isset($_POST['password']) ? trim($_POST['password']) : "";

    // Direct fixed admin login
    if ($username === "admin" && $password === "admin123") {
        $_SESSION['admin_logged_in'] = true;
        header("Location: admin_dashboard.php");
        exit();
    } else {
        header("Location: admin_login.php?error=Invalid admin credentials");
        exit();
    }
}

header("Location: admin_login.php");
exit();
?>