<?php

session_start();

include("db.php");


/* CHECK ADMIN LOGIN */

if (!isset($_SESSION['admin_logged_in'])) {

    header(
        "Location: admin_login.php?error=Please login first"
    );

    exit();

}


/* CHECK VOTER ID */

if (!isset($_GET['id'])) {

    header(
        "Location: admin_dashboard.php?message=Invalid voter"
    );

    exit();

}


$id = (int) $_GET['id'];


/* CHECK VOTER STATUS */

$check = mysqli_query(

    $conn,

    "SELECT status FROM users WHERE id = $id"

);


if (

    !$check ||

    mysqli_num_rows($check) == 0

) {

    header(

        "Location: admin_dashboard.php?message=Voter not found"

    );

    exit();

}


$voter = mysqli_fetch_assoc($check);


/* PROTECT VOTED VOTER */

if ($voter['status'] == 1) {

    header(

        "Location: admin_dashboard.php?message=Voted voter cannot be deleted. Vote record is locked."

    );

    exit();

}


/* DELETE ONLY NOT-VOTED VOTER */

$delete = mysqli_query(

    $conn,

    "DELETE FROM users WHERE id = $id AND status = 0"

);


if ($delete) {

    header(

        "Location: admin_dashboard.php?message=Voter deleted successfully"

    );

    exit();

}


header(

    "Location: admin_dashboard.php?message=Unable to delete voter"

);

exit();

?>