<?php

session_start();

include("config.php");


/* CHECK VOTER LOGIN */

if (!isset($_SESSION["voter_id"])) {

    header(
        "Location: voter_login.php?error=Please login first"
    );

    exit();

}


/* CHECK OTP SESSION */

if (!isset($_SESSION["voter_otp"])) {

    header(
        "Location: voter_login.php?error=OTP not found. Please login again"
    );

    exit();

}


$error = "";
$otp_message =

$_SESSION["otp_message"]

?? "";


unset(

$_SESSION["otp_message"]

);


/* CHECK OTP EXPIRY */

if (
    isset($_SESSION["otp_expiry"])
    &&
    time() > $_SESSION["otp_expiry"]
) {

    unset($_SESSION["voter_otp"]);

    unset($_SESSION["otp_expiry"]);

    $error =
    "OTP expired. Please login again.";

}


/* OTP VERIFY */

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $entered_otp = trim(

        $_POST["otp"] ?? ""

    );


    if ($entered_otp == "") {

        $error =
        "Please enter the OTP.";

    }

    elseif (

        !isset($_SESSION["voter_otp"])

    ) {

        $error =
        "OTP expired. Please login again.";

    }

    elseif (

        time() >
        $_SESSION["otp_expiry"]

    ) {

        unset($_SESSION["voter_otp"]);

        unset($_SESSION["otp_expiry"]);

        $error =
        "OTP expired. Please login again.";

    }

    elseif (

        $entered_otp ==
        $_SESSION["voter_otp"]

    ) {

        /* OTP VERIFIED */

        $_SESSION["otp_verified"] = true;


        /* REMOVE OTP */

        unset(
            $_SESSION["voter_otp"]
        );

        unset(
            $_SESSION["otp_expiry"]
        );


        /* GO TO VOTE PAGE */

        header(
            "Location: vote.php"
        );

        exit();

    }

    else {

        $error =
        "Incorrect OTP. Please try again.";

    }

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width, initial-scale=1.0">

<title>
OTP Verification - Election 360
</title>

<link
rel="stylesheet"
href="style.css">

</head>


<body>


<div
class="cursor-glow"
id="cursorGlow">

</div>


<nav class="navbar">


<a
href="index.php"
class="logo">


<span class="logo-icon">

✦

</span>


ELECTION


<span>

360

</span>


</a>


<div class="nav-links">


<a href="index.php">

Home

</a>


<a href="about.php">

About Us

</a>


<a href="help.php">

Help

</a>


</div>


</nav>


<main class="container">


<section class="hero">


<div class="hero-content">


<p class="hero-tag">

● SECURITY VERIFICATION

</p>


<h1>

Verify Your

<span>

OTP</span>

</h1>


<p class="hero-description">

Enter the 6-digit OTP to
securely access the voting portal.

</p>


<div class="login-box glass-box">
<a href="voter_login.php"
   style="
   display:inline-block;
   margin-bottom:18px;
   padding:9px 16px;
   border:1px solid rgba(255,255,255,0.25);
   border-radius:8px;
   color:#ffffff;
   text-decoration:none;
   font-size:14px;
   ">
   ← Back to Voter Login
</a>

<h2>

OTP Verification

</h2>
<?php if ($otp_message != "") { ?>

<div class="success-box">

<?php

echo htmlspecialchars(

$otp_message

);

?>

</div>

<?php } ?>

<?php if ($error != "") { ?>


<div class="error-box">


<?php

echo htmlspecialchars(
$error
);

?>


</div>


<?php } ?>


<div
style="
margin:20px 0;
padding:15px;
border-radius:12px;
text-align:center;
background:rgba(108,99,255,0.12);
border:1px solid rgba(108,99,255,0.35);
">


<p
style="
margin:0 0 8px;
color:#bfc5d5;
">


Demo OTP


</p>


<strong
style="
font-size:28px;
letter-spacing:7px;
color:#ffffff;
">


<?php

echo
htmlspecialchars(
$_SESSION["voter_otp"]
?? "------"
);

?>


</strong>


<p
style="
margin:10px 0 0;
font-size:13px;
color:#9da6bb;
">


OTP is valid for 5 minutes

</p>


</div>


<form
method="POST"
action="">


<div class="input-group">


<label>

Enter 6-Digit OTP

</label>


<input

type="text"

name="otp"

placeholder="Enter OTP"

maxlength="6"

inputmode="numeric"

required

>


</div>


<button

type="submit"

class="btn btn-primary">


Verify OTP →

</button>


</form>
<a

href="resend_otp.php"

class="inline-link"

style="
display:block;
margin-top:18px;
">

↻ Resend OTP

</a>

<a

href="voter_logout.php"

class="inline-link">


← Cancel and Logout


</a>


</div>


</div>


<div class="election-card">


<div class="status-top">


<div>


<p class="small-text">

SECURE ACCESS

</p>


<h3>

OTP Verification

</h3>


</div>


<span class="status-dot">

</span>


</div>


<div class="status-line">

</div>


<div class="status-grid">


<div>


<strong>

✓

</strong>


<span>

Voter Login

</span>


</div>


<div>


<strong>

2

</strong>


<span>

Step Verification

</span>


</div>


<div>


<strong>

🔒

</strong>


<span>

Protected Access

</span>


</div>


</div>


</div>


</section>


</main>


<footer>


© 2026 Election 360


<span>

• Secure

• Transparent

• Reliable

</span>


</footer>


<script>


const glow =

document.getElementById(

"cursorGlow"

);


document.addEventListener(

"mousemove",

function(e) {


if (glow) {


glow.style.left =

e.clientX + "px";


glow.style.top =

e.clientY + "px";


}


}


);


</script>


</body>

</html>