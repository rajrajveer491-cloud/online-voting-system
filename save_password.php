<?php
session_start();
include("db.php");

if (!isset($_SESSION['temp_voter_id'])) {
    header("Location: index.php?error=Session expired");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $voter_id = $_SESSION['temp_voter_id'];

    if ($password === "" || $confirm_password === "") {
        header("Location: set_password.php?error=All fields are required");
        exit();
    }

    if ($password !== $confirm_password) {
        header("Location: set_password.php?error=Passwords do not match");
        exit();
    }

    $password = mysqli_real_escape_string($conn, $password);

    $update = mysqli_query($conn, "UPDATE users SET password='$password' WHERE voter_id='$voter_id'");

    if ($update) {
        unset($_SESSION['temp_voter_id']);
        header("Location: index.php?success=Password set successfully. Now login.");
        exit();
    } else {
        header("Location: set_password.php?error=Unable to save password");
        exit();
    }
}

header("Location: set_password.php");
exit();
?>