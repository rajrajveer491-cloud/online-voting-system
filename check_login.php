<?php
session_start();
include("db.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $voter_id = mysqli_real_escape_string($conn, trim($_POST['voter_id']));
    $password = trim($_POST['password']);

    $query = mysqli_query($conn, "SELECT * FROM users WHERE voter_id='$voter_id'");

    if (!$query) {
        die("Query Failed: " . mysqli_error($conn));
    }

    if (mysqli_num_rows($query) == 1) {
        $user = mysqli_fetch_assoc($query);

        if (empty($user['password'])) {
            $_SESSION['temp_voter_id'] = $user['voter_id'];
            header("Location: set_password.php");
            exit();
        }

        if ($user['password'] === $password) {
            $_SESSION['voter_id'] = $user['voter_id'];
            $_SESSION['name'] = $user['full_name'];
            header("Location: vote.php");
            exit();
        }
    }

    header("Location: index.php?error=Incorrect Voter ID or Password");
    exit();
}

header("Location: index.php");
exit();
?>