<?php

date_default_timezone_set("Asia/Kolkata");

/* DATABASE CONNECTION */

$host = "localhost";

$db_username = "root";

$db_password = "";

$db_name = "voting_system";


$conn = mysqli_connect(
    $host,
    $db_username,
    $db_password,
    $db_name
);


if (!$conn) {

    die(
        "Database connection failed: "
        . mysqli_connect_error()
    );

}


/* VOTING SETTINGS */

define(
    "VOTING_DATE",
    date("Y-m-d")
);

define(
    "VOTING_START",
    "00:00:00"
);

define(
    "VOTING_END",
    "23:59:59"
);

define(
    "ELECTION_CITY",
    "Chatra"
);

define(
    "ELECTION_POSITION",
    "President"
);
/* RESULT DECLARATION SETTINGS */

define(
    "RESULT_DATE",
    "2026-08-10"
);

define(
    "RESULT_TIME",
    "18:00:00"
);


/* ADMIN LOGIN */

define(
    "ADMIN_USERNAME",
    "admin"
);

define(
    "ADMIN_PASSWORD",
    "admin123"
);

?>