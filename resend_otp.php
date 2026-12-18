<?php

session_start();


/* CHECK VOTER LOGIN */

if (!isset($_SESSION["voter_id"])) {

    header(
        "Location: voter_login.php?error=Please login first"
    );

    exit();

}


/* GENERATE NEW OTP */

$new_otp = rand(
    100000,
    999999
);


/* SAVE NEW OTP */

$_SESSION["voter_otp"] = $new_otp;


/* RESET OTP EXPIRY TO 5 MINUTES */

$_SESSION["otp_expiry"] = time() + 300;


/* SHOW SUCCESS MESSAGE */

$_SESSION["otp_message"] =
"New OTP generated successfully.";


/* BACK TO OTP PAGE */

header(
    "Location: verify_otp.php"
);

exit();

?>