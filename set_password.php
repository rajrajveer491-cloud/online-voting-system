<?php
session_start();

if (!isset($_SESSION['temp_voter_id'])) {
    header("Location: index.php?error=Please login first");
    exit();
}

$error = $_GET['error'] ?? "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set Password</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="cursor-glow" id="cursorGlow"></div>

<div class="navbar">
    <div class="logo">Online <span>Voting</span> System</div>
    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="about.php">About</a>
    </div>
</div>

<div class="container">
    <div class="login-box glass-box">
        <h2>Set Your Password</h2>

        <?php if ($error != "") { ?>
            <div class="error-box"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>

        <form action="save_password.php" method="POST">
            <div class="input-group">
                <label>New Password</label>
                <input type="password" name="password" required>
            </div>

            <div class="input-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" required>
            </div>

            <button type="submit" class="btn btn-primary">Save Password</button>
        </form>
    </div>
</div>

<script>
const glow = document.getElementById("cursorGlow");
document.addEventListener("mousemove", (e) => {
    if (glow) {
        glow.style.left = e.clientX + "px";
        glow.style.top = e.clientY + "px";
    }
});
</script>

</body>
</html>