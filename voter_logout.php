<?php

session_start();

/* VOTER SESSION REMOVE */

unset($_SESSION['voter_id']);

unset($_SESSION['voter_name']);

unset($_SESSION['temp_voter_id']);

/* SESSION DESTROY */

session_destroy();

/* BACK TO HOME PAGE */

header("Location: index.php?message=Voter logged out successfully");

exit();

?>