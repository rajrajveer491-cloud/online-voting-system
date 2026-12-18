<?php

include("config.php");

$currentDate = date("Y-m-d");

$currentTime = date("H:i:s");

$votingStatus = "";

if ($currentDate < VOTING_DATE) {

    $votingStatus = "Voting Not Started";

} elseif ($currentDate > VOTING_DATE) {

    $votingStatus = "Voting Closed";

} else {

    if ($currentTime < VOTING_START) {

        $votingStatus = "Voting Starts Soon";

    } elseif ($currentTime > VOTING_END) {

        $votingStatus = "Voting Closed";

    } else {

        $votingStatus = "Voting Live";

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
Cast Your Vote - Election 360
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


<!-- NAVBAR -->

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


<a
href="voter_login.php"
class="admin-nav-btn">

Voter Login

</a>


</div>


</nav>


<!-- CAST VOTE PAGE -->

<main class="container">


<section class="hero">


<div class="hero-content">


<p class="hero-tag">

● SECURE VOTING PORTAL

</p>


<h1>

Ready To

<span>

Cast Your Vote?</span>

</h1>


<p class="hero-description">

Review the election details below and securely
login to continue with the voting process.

</p>


<div
class="glass-box"
style="
padding:28px;
margin-top:25px;
">


<h2>

Election Details

</h2>


<div
style="
margin-top:20px;
line-height:2;
font-size:16px;
">


<p>

<strong>

City:

</strong>

<?php

echo htmlspecialchars(
ELECTION_CITY
);

?>

</p>


<p>

<strong>

Position:

</strong>

<?php

echo htmlspecialchars(
ELECTION_POSITION
);

?>

</p>


<p>

<strong>

Voting Date:

</strong>

<?php

echo date(
"d F Y",
strtotime(
VOTING_DATE
)
);

?>

</p>


<p>

<strong>

Voting Time:

</strong>

<?php

echo date(
"h:i A",
strtotime(
VOTING_START
)
);

?>

to

<?php

echo date(
"h:i A",
strtotime(
VOTING_END
)
);

?>

</p>


<p>

<strong>

Current Status:

</strong>

<?php

echo htmlspecialchars(
$votingStatus
);

?>

</p>


</div>


<a
href="voter_login.php"
class="btn btn-primary"
style="
display:inline-block;
margin-top:20px;
">

Login To Cast Vote →

</a>


</div>


</div>



<!-- SECURITY CARD -->

<div class="election-card">


<div class="status-top">


<div>


<p class="small-text">

SECURE ELECTION

</p>


<h3>

Voting Process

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

1

</strong>


<span>

Login Securely

</span>


</div>


<div>


<strong>

2

</strong>


<span>

Verify OTP

</span>


</div>


<div>


<strong>

3

</strong>


<span>

Cast One Vote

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