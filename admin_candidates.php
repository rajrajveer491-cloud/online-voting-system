
<?php
session_start();
require_once "db.php";

if (empty($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit;
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$success = "";
$error = "";

$selectedElection = (int)($_POST['election_id'] ?? $_GET['election_id'] ?? 0);

// Add candidate
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_candidate'])) {

    $election_id = (int)($_POST['election_id'] ?? 0);
    $position_id = (int)($_POST['position_id'] ?? 0);
    $name = trim($_POST['name'] ?? "");
    $slogan = trim($_POST['slogan'] ?? "");

    if ($election_id <= 0 || $position_id <= 0 || $name === "") {
        $error = "Please fill all required fields.";
    } else {
        // Confirm election exists and position belongs to it
        $check = $conn->prepare("
            SELECT ep.position_id
            FROM election_positions ep
            JOIN election_settings e ON e.id = ep.election_id
            WHERE ep.election_id = ? AND ep.position_id = ?
        ");
        $check->bind_param("ii", $election_id, $position_id);
        $check->execute();
        $valid = $check->get_result()->num_rows > 0;
        $check->close();

        if (!$valid) {
            $error = "Selected position is not assigned to this election.";
        } else {
            $stmt = $conn->prepare("
                INSERT INTO candidates (name, slogan, position_id, election_id)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->bind_param("ssii", $name, $slogan, $position_id, $election_id);

            if ($stmt->execute()) {
                $success = "Candidate added successfully!";
                $selectedElection = $election_id;
            } else {
                $error = "Unable to add candidate: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Delete candidate only if no votes exist
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_candidate'])) {

    $candidate_id = (int)($_POST['candidate_id'] ?? 0);
    $election_id = (int)($_POST['election_id'] ?? 0);

    $check = $conn->prepare("
        SELECT c.id
        FROM candidates c
        LEFT JOIN votes v ON v.candidate_id = c.id
        WHERE c.id = ? AND c.election_id = ?
        GROUP BY c.id
        HAVING COUNT(v.id) = 0
    ");
    $check->bind_param("ii", $candidate_id, $election_id);
    $check->execute();
    $canDelete = $check->get_result()->num_rows > 0;
    $check->close();

    if ($canDelete) {
        $stmt = $conn->prepare("
            DELETE FROM candidates
            WHERE id = ? AND election_id = ?
        ");
        $stmt->bind_param("ii", $candidate_id, $election_id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $success = "Candidate deleted successfully.";
        } else {
            $error = "Candidate could not be deleted.";
        }
        $stmt->close();
    } else {
        $error = "This candidate has already received votes or does not exist. Cannot delete.";
    }

    $selectedElection = $election_id;
}

// Fetch elections
$elections = $conn->query("
    SELECT id, election_name
    FROM election_settings
    ORDER BY id DESC
");

// Fetch positions for selected election
$positions = [];

if ($selectedElection > 0) {
    $stmt = $conn->prepare("
        SELECT p.id, p.position_name
        FROM positions p
        JOIN election_positions ep ON ep.position_id = p.id
        WHERE ep.election_id = ?
        ORDER BY p.id
    ");
    $stmt->bind_param("i", $selectedElection);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $positions[] = $row;
    }
    $stmt->close();
}

// Fetch candidates
$candidates = [];

if ($selectedElection > 0) {
    $stmt = $conn->prepare("
        SELECT c.id, c.name, c.slogan, p.position_name
        FROM candidates c
        JOIN positions p ON p.id = c.position_id
        WHERE c.election_id = ?
        ORDER BY p.id, c.id DESC
    ");
    $stmt->bind_param("i", $selectedElection);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $candidates[] = $row;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Candidate Management | Election 360</title>
<link rel="stylesheet" href="style.css">

<style>
body {
    background: #080d12;
    color: #edf7f2;
    font-family: Arial, sans-serif;
}
.container {
    max-width: 1100px;
    width: 92%;
    margin: 35px auto;
}
.panel {
    background: rgba(18,29,34,.95);
    border: 1px solid rgba(182,255,69,.15);
    border-radius: 14px;
    padding: 24px;
    margin-bottom: 22px;
}
h2 {
    color: #42e8dc;
    margin-bottom: 18px;
}
.field {
    margin-bottom: 16px;
}
label {
    display: block;
    color: #c3d2cd;
    margin-bottom: 7px;
}
input, select {
    width: 100%;
    padding: 12px;
    box-sizing: border-box;
    background: #101b20;
    color: white;
    border: 1px solid rgba(255,255,255,.15);
    border-radius: 8px;
}
.btn {
    background: #b6ff45;
    color: #101810;
    border: none;
    padding: 12px 20px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
}
.delete-btn {
    background: #a8323e;
    color: white;
    border: none;
    padding: 8px 12px;
    border-radius: 6px;
    cursor: pointer;
}
.message {
    background: rgba(35,180,100,.13);
    color: #72efa8;
    border: 1px solid rgba(35,180,100,.3);
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 15px;
}
.error {
    background: rgba(255,70,80,.12);
    color: #ff9299;
    border: 1px solid rgba(255,70,80,.3);
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 15px;
}
.table-wrap { overflow-x: auto; }
table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}
th, td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid rgba(255,255,255,.1);
}
th { color: #b6ff45; }
a { color: #42e8dc; }
</style>
</head>

<body>
<div class="container">

    <p style="margin-bottom:20px">
        <a href="admin_dashboard.php">← Back to Dashboard</a>
        &nbsp; | &nbsp;
        <a href="admin_elections.php">Manage Elections</a>
    </p>

    <div class="panel">
        <h2>Candidate Management</h2>

        <?php if ($success): ?>
            <div class="message"><?= h($success) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="GET">
            <div class="field">
                <label>Select Election</label>
                <select name="election_id" onchange="this.form.submit()" required>
                    <option value="">Choose Election</option>
                    <?php if ($elections): ?>
                        <?php while ($e = $elections->fetch_assoc()): ?>
                            <option value="<?= (int)$e['id'] ?>"
                                <?= $selectedElection === (int)$e['id'] ? 'selected' : '' ?>>
                                <?= h($e['election_name']) ?> (ID: <?= (int)$e['id'] ?>)
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>
        </form>
    </div>

    <?php if ($selectedElection > 0): ?>

    <div class="panel">
        <h2>Add New Candidate</h2>

        <?php if (count($positions) > 0): ?>
        <form method="POST">
            <input type="hidden" name="election_id" value="<?= $selectedElection ?>">

            <div class="field">
                <label>Position</label>
                <select name="position_id" required>
                    <option value="">Select Position</option>
                    <?php foreach ($positions as $position): ?>
                        <option value="<?= (int)$position['id'] ?>">
                            <?= h($position['position_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label>Candidate Name</label>
                <input type="text" name="name" maxlength="150"
                       placeholder="Enter candidate name" required>
            </div>

            <div class="field">
                <label>Candidate Slogan</label>
                <input type="text" name="slogan" maxlength="255"
                       placeholder="Enter candidate slogan">
            </div>

            <button type="submit" name="add_candidate" class="btn">
                Add Candidate
            </button>
        </form>
        <?php else: ?>
            <p>No positions are assigned to this election. Please assign positions first in Manage Elections.</p>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2>Candidate List</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Candidate Name</th>
                        <th>Slogan</th>
                        <th>Position</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (count($candidates) > 0): ?>
                    <?php foreach ($candidates as $candidate): ?>
                    <tr>
                        <td><?= (int)$candidate['id'] ?></td>
                        <td><?= h($candidate['name']) ?></td>
                        <td><?= h($candidate['slogan']) ?></td>
                        <td><?= h($candidate['position_name']) ?></td>
                        <td>
                            <form method="POST"
                                  onsubmit="return confirm('Are you sure you want to delete this candidate?');">
                                <input type="hidden" name="candidate_id"
                                       value="<?= (int)$candidate['id'] ?>">
                                <input type="hidden" name="election_id"
                                       value="<?= $selectedElection ?>">
                                <button type="submit" name="delete_candidate"
                                        class="delete-btn">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5">No candidates added to this election yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php endif; ?>

</div>
</body>
</html>
