<?php
session_start();
require_once "db.php";

date_default_timezone_set("Asia/Kolkata");

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $voterId = trim($_POST['voter_id'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($voterId === '' || $password === '') {
        $error = "Please enter Voter ID and password.";
    } else {

        $stmt = $conn->prepare(
            "SELECT id, full_name, voter_id, password
             FROM users WHERE voter_id = ? LIMIT 1"
        );

        $stmt->bind_param("s", $voterId);
        $stmt->execute();

        $user = $stmt->get_result()->fetch_assoc();

        if (!$user || empty($user['password'])) {
            $error = "Invalid Voter ID or password.";
        } else {

            $storedPassword = $user['password'];
            $passwordInfo = password_get_info($storedPassword);

            if ($passwordInfo['algo'] !== null) {
                $passwordCorrect = password_verify($password, $storedPassword);
            } else {
                // Legacy plain-text password compatibility
                $passwordCorrect = hash_equals($storedPassword, $password);

                if ($passwordCorrect) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);

                    $update = $conn->prepare(
                        "UPDATE users SET password = ? WHERE id = ?"
                    );
                    $update->bind_param("si", $newHash, $user['id']);
                    $update->execute();
                }
            }

            if ($passwordCorrect) {
                session_regenerate_id(true);

                $_SESSION['voter_id'] = $user['voter_id'];
                $_SESSION['voter_name'] = $user['full_name'];
                $_SESSION['user_id'] = (int)$user['id'];

                // Demo OTP: shown on verification page, not sent by SMS/email.
                $_SESSION['voter_otp'] = (string)random_int(100000, 999999);
                $_SESSION['otp_expiry'] = time() + 300;
                $_SESSION['otp_verified'] = false;

                header("Location: verify_otp.php");
                exit;
            } else {
                $error = "Invalid Voter ID or password.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Voter Login | Election 360</title>
<style>
*{box-sizing:border-box}
body{margin:0;font-family:Arial,sans-serif;background:#edf3f9;min-height:100vh;display:grid;place-items:center;padding:20px}
.login-card{width:100%;max-width:420px;background:white;padding:32px;border-radius:17px;box-shadow:0 12px 40px #17365318}
h1{color:#15385c;margin:0 0 8px}
p{color:#748399;margin:0 0 22px}
label{display:block;font-weight:bold;font-size:14px;margin:15px 0 7px;color:#40516a}
input{width:100%;padding:13px;border:1px solid #d6e0eb;border-radius:8px;font-size:15px}
button{width:100%;padding:13px;border:0;border-radius:8px;background:#087da9;color:white;font-weight:bold;font-size:15px;margin-top:22px;cursor:pointer}
.error{background:#ffeded;color:#a32d35;padding:11px;border-radius:8px;margin-bottom:14px}
a{color:#087da9;text-decoration:none;display:inline-block;margin-top:18px}
</style>
</head>
<body>
<div class="login-card">
    <h1>Voter Login</h1>
    <p>Sign in to access your Election 360 voter account.</p>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="POST">
        <label>Voter ID</label>
        <input type="text" name="voter_id" required autocomplete="username">

        <label>Password</label>
        <input type="password" name="password" required autocomplete="current-password">

        <button type="submit">Continue to OTP Verification</button>
    </form>

    <a href="index.php">← Back to Home</a>
</div>
</body>
</html>