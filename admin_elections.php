
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}

$message = "";
$error = "";

// Create new election
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['create_election'])) {

    $name = trim($_POST['election_name'] ?? "");
    $state = trim($_POST['state'] ?? "");
    $district = trim($_POST['district'] ?? "");
    $city = trim($_POST['city'] ?? "");
    $ward = trim($_POST['ward'] ?? "");

    $start_date = $_POST['start_date'] ?? "";
    $start_time = $_POST['start_time'] ?? "";
    $end_date = $_POST['end_date'] ?? "";
    $end_time = $_POST['end_time'] ?? "";
    $result_date = $_POST['result_date'] ?? "";
    $result_time = $_POST['result_time'] ?? "";

    $positions = $_POST['positions'] ?? [];

    if ($name === "" || empty($positions)) {
        $error = "Election name and at least one position are required.";
    } elseif (
        $start_date === "" || $start_time === "" ||
        $end_date === "" || $end_time === ""
    ) {
        $error = "Please enter voting start and end date/time.";
    } elseif (strtotime("$end_date $end_time") <= strtotime("$start_date $start_time")) {
        $error = "Voting end date/time must be after start date/time.";
    } else {
        mysqli_begin_transaction($conn);

        try {
            $stmt = mysqli_prepare($conn, "
                INSERT INTO election_settings
                (election_name, state, district, city, ward,
                 start_date, start_time, end_date, end_time,
                 result_date, result_time)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            mysqli_stmt_bind_param(
                $stmt,
                "sssssssssss",
                $name, $state, $district, $city, $ward,
                $start_date, $start_time, $end_date, $end_time,
                $result_date, $result_time
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }

            $election_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            $position_stmt = mysqli_prepare($conn, "
                INSERT INTO election_positions (election_id, position_id)
                VALUES (?, ?)
            ");

            foreach ($positions as $position_id) {
                $position_id = (int)$position_id;

                $check = mysqli_prepare($conn, "SELECT id FROM positions WHERE id = ?");
                mysqli_stmt_bind_param($check, "i", $position_id);
                mysqli_stmt_execute($check);
                $result = mysqli_stmt_get_result($check);
                $valid = mysqli_fetch_assoc($result);
                mysqli_stmt_close($check);

                if (!$valid) {
                    throw new Exception("Invalid position selected.");
                }

                mysqli_stmt_bind_param($position_stmt, "ii", $election_id, $position_id);

                if (!mysqli_stmt_execute($position_stmt)) {
                    throw new Exception(mysqli_stmt_error($position_stmt));
                }
            }

            mysqli_stmt_close($position_stmt);
            mysqli_commit($conn);

            $message = "Election created successfully! Election ID: " . $election_id;

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Fetch positions
$positions_result = mysqli_query($conn, "SELECT * FROM positions ORDER BY id ASC");

// Fetch elections
$elections_result = mysqli_query($conn, "SELECT * FROM election_settings ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Elections | Election 360</title>
<link rel="stylesheet" href="style.css">

<style>
body {
    background: #080d18;
    color: #fff;
    font-family: Arial, sans-serif;
}
.container {
    width: 92%;
    max-width: 1100px;
    margin: 35px auto;
}
.panel {
    background: #111b2d;
    border: 1px solid #263852;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 25px;
}
h2 { color: #39c6ff; margin-top: 0; }
.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}
.form-group label {
    display: block;
    margin-bottom: 7px;
    color: #cbd5e1;
}
.form-group input {
    width: 100%;
    padding: 11px;
    box-sizing: border-box;
    background: #080d18;
    color: white;
    border: 1px solid #34445c;
    border-radius: 7px;
}
.full { grid-column: 1 / -1; }
.position-list {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
}
.position-list label {
    background: #17263b;
    padding: 10px 14px;
    border-radius: 7px;
}
.btn {
    background: #08a9df;
    color: white;
    padding: 12px 22px;
    border: 0;
    border-radius: 7px;
    cursor: pointer;
    font-weight: bold;
}
.btn:hover { background: #0786b5; }
.message {
    padding: 12px;
    background: #123b2b;
    color: #7df5ae;
    border-radius: 7px;
    margin-bottom: 15px;
}
.error {
    padding: 12px;
    background: #451e25;
    color: #ffaaaa;
    border-radius: 7px;
    margin-bottom: 15px;
}
.table-wrap { overflow-x: auto; }
table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}
th, td {
    padding: 13px;
    border-bottom: 1px solid #2b3b52;
    text-align: left;
}
th { color: #39c6ff; }
a { color: #39c6ff; }
@media(max-width:650px) {
    .form-grid { grid-template-columns: 1fr; }
    .full { grid-column: auto; }
    .panel { padding: 16px; }
}
</style>
</head>

<body>

<div class="container">

    <p><a href="admin_dashboard.php">← Back to Admin Dashboard</a></p>

    <div class="panel">
        <h2>Create New Election</h2>

        <?php if ($message): ?>
            <div class="message"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-grid">

                <div class="form-group full">
                    <label>Election Name</label>
                    <input type="text" name="election_name"
                           placeholder="Example: Municipal Election 2026" required>
                </div>

                <div class="form-group">
                    <label>State</label>
                    <input type="text" name="state" placeholder="State">
                </div>

                <div class="form-group">
                    <label>District</label>
                    <input type="text" name="district" placeholder="District">
                </div>

                <div class="form-group">
                    <label>City</label>
                    <input type="text" name="city" placeholder="City">
                </div>

                <div class="form-group">
                    <label>Ward</label>
                    <input type="text" name="ward" placeholder="Ward">
                </div>

                <div class="form-group">
                    <label>Voting Start Date</label>
                    <input type="date" name="start_date" required>
                </div>

                <div class="form-group">
                    <label>Voting Start Time</label>
                    <input type="time" name="start_time" required>
                </div>

                <div class="form-group">
                    <label>Voting End Date</label>
                    <input type="date" name="end_date" required>
                </div>

                <div class="form-group">
                    <label>Voting End Time</label>
                    <input type="time" name="end_time" required>
                </div>

                <div class="form-group">
                    <label>Result Declaration Date</label>
                    <input type="date" name="result_date">
                </div>

                <div class="form-group">
                    <label>Result Declaration Time</label>
                    <input type="time" name="result_time">
                </div>

                <div class="form-group full">
                    <label>Select Election Positions</label>
                    <div class="position-list">
                        <?php if ($positions_result && mysqli_num_rows($positions_result) > 0): ?>
                            <?php while ($position = mysqli_fetch_assoc($positions_result)): ?>
                                <label>
                                    <input type="checkbox" name="positions[]"
                                           value="<?= (int)$position['id'] ?>">
                                    <?= htmlspecialchars($position['position_name']) ?>
                                </label>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p>No positions found. Please add positions first.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="full">
                    <button type="submit" name="create_election" class="btn">
                        Create Election
                    </button>
                </div>

            </div>
        </form>
    </div>

    <div class="panel">
        <h2>All Elections</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Election Name</th>
                        <th>Location</th>
                        <th>Voting Start</th>
                        <th>Voting End</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($elections_result && mysqli_num_rows($elections_result) > 0): ?>
                    <?php while ($election = mysqli_fetch_assoc($elections_result)): ?>
                        <tr>
                            <td><?= (int)$election['id'] ?></td>
                            <td><?= htmlspecialchars($election['election_name']) ?></td>
                            <td>
                                <?= htmlspecialchars(implode(", ", array_filter([
                                    $election['state'],
                                    $election['district'],
                                    $election['city'],
                                    $election['ward']
                                ]))) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars(($election['start_date'] ?? '') . " " . ($election['start_time'] ?? '')) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars(($election['end_date'] ?? '') . " " . ($election['end_time'] ?? '')) ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5">No elections found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</body>
</html>
