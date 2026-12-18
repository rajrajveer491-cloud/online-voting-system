
<?php
session_start();
$error = $_GET['error'] ?? "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login - Election 360</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="cursor-glow" id="cursorGlow"></div>

<div class="navbar">
    <a href="index.php" class="logo">
        ELECTION <span>360</span>
    </a>
</div>

<div class="container">

    <!-- BACK BUTTON -->
    <div style="margin: 20px 0;">
        <a href="index.php" class="btn btn-muted"
           style="display:inline-block; text-decoration:none;">
            ← Back to Home
        </a>
    </div>

    <div class="login-box glass-box">
        <h2>Admin Login</h2>

        <?php if ($error != "") { ?>
            <div class="error-box">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php } ?>

        <form action="admin_check.php" method="POST">

            <div class="input-group">
                <label>Username</label>
                <input type="text" name="username" required>
            </div>

            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>

            <button type="submit" class="btn btn-primary">
                Login
            </button>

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
