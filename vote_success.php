<?php
session_start();
include("config.php");
if (!isset($_SESSION['voter_id'])) {
    header("Location: index.php?error=Please login first");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>

<title>Vote Submitted | Election 360</title>

<link rel="stylesheet" href="style.css">

<style>

.success-page{
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    padding:40px 20px;
}

.success-card{
    width:100%;
    max-width:650px;
    text-align:center;
    padding:55px 35px;
    border-radius:25px;
    background:rgba(20,25,40,0.92);
    border:1px solid rgba(255,255,255,0.12);
    box-shadow:0 20px 60px rgba(0,0,0,0.45);
}

.success-icon{
    width:95px;
    height:95px;
    margin:0 auto 25px;
    display:flex;
    align-items:center;
    justify-content:center;
    border-radius:50%;
    font-size:48px;
    color:white;
    background:linear-gradient(135deg,#00c853,#00e676);
    box-shadow:0 0 35px rgba(0,230,118,0.45);
}

.success-card h1{
    margin:0;
    font-size:38px;
    color:white;
}

.success-card h1 span{
    color:#00e676;
}

.success-card p{
    max-width:500px;
    margin:20px auto;
    font-size:17px;
    line-height:1.8;
    color:#b8c0d0;
}

.success-message{
    margin:25px 0;
    padding:16px;
    border-radius:14px;
    color:#bfffd5;
    background:rgba(0,230,118,0.08);
    border:1px solid rgba(0,230,118,0.25);
}
.result-date-box{
    margin:25px auto;
    padding:18px;
    max-width:450px;
    border-radius:14px;
    color:#ffffff;
    background:rgba(108,99,255,0.10);
    border:1px solid rgba(108,99,255,0.35);
    line-height:1.7;
    font-size:16px;
    box-shadow:0 0 25px rgba(108,99,255,0.12);
}
.success-buttons{
    display:flex;
    justify-content:center;
    gap:15px;
    flex-wrap:wrap;
    margin-top:30px;
}

.success-btn{
    display:inline-block;
    padding:14px 28px;
    border-radius:12px;
    text-decoration:none;
    font-weight:bold;
    transition:0.3s;
}

.results-btn{
    color:white;
    background:linear-gradient(135deg,#6c63ff,#8b5cf6);
}

.logout-btn{
    color:white;
    background:rgba(255,255,255,0.08);
    border:1px solid rgba(255,255,255,0.18);
}

.success-btn:hover{
    transform:translateY(-4px);
    box-shadow:0 10px 25px rgba(0,0,0,0.3);
}

.security-text{
    margin-top:35px;
    font-size:14px;
    letter-spacing:1px;
    color:#7f8aa3;
}

.brand{
    margin-top:25px;
    font-size:20px;
    font-weight:bold;
    color:white;
}

.brand span{
    color:#6c63ff;
}

@media(max-width:600px){

    .success-card{
        padding:40px 20px;
    }

    .success-card h1{
        font-size:30px;
    }

}

</style>

</head>

<body>

<div class="cursor-glow" id="cursorGlow"></div>

<div class="success-page">

    <div class="success-card">

        <div class="success-icon">
            ✓
        </div>

        <h1>
            Vote Submitted
            <span>Successfully!</span>
        </h1>

        <p>
            Your vote has been securely recorded in the
            Election 360 voting system.
        </p>

        <div class="success-message">

            Thank you for participating and making your voice count.
<div class="result-date-box">

    <strong>📢 Results will be declared on:</strong>

    <br><br>

    <?php echo date("d F Y", strtotime(RESULT_DATE)); ?>

    at

    <?php echo date("h:i A", strtotime(RESULT_TIME)); ?>

</div>
        </div>

        <div class="success-buttons">

           

            <a href="voter_logout.php" class="success-btn logout-btn">

                Logout

            </a>

        </div>

        <div class="security-text">

            🔒 SECURE • TRANSPARENT • RELIABLE

        </div>

        <div class="brand">

            ELECTION <span>360</span>

        </div>

    </div>

</div>

<script>

const glow = document.getElementById("cursorGlow");

document.addEventListener("mousemove", function(e){

    if(glow){

        glow.style.left = e.clientX + "px";

        glow.style.top = e.clientY + "px";

    }

});

</script>

</body>
</html>