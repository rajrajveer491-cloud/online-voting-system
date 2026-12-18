
<?php
session_start();
require_once "db.php";

if (empty($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit;
}

date_default_timezone_set("Asia/Kolkata");

function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Fetch all elections
$elections = [];
$electionQuery = $conn->query("
    SELECT id, election_name, city, district, state, ward,
           result_date, result_time
    FROM election_settings
    ORDER BY id DESC
");

if ($electionQuery) {
    while ($row = $electionQuery->fetch_assoc()) {
        $elections[] = $row;
    }
}

$electionId = isset($_GET['election_id'])
    ? (int)$_GET['election_id']
    : 0;

$selectedElection = null;
$positionResults = [];
$error = "";

if ($electionId > 0) {

    $stmt = $conn->prepare("
        SELECT *
        FROM election_settings
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->bind_param("i", $electionId);
    $stmt->execute();

    $selectedElection = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$selectedElection) {
        $error = "Selected election was not found.";
    } else {

        $positionStmt = $conn->prepare("
            SELECT p.id, p.position_name
            FROM election_positions ep
            INNER JOIN positions p ON p.id = ep.position_id
            WHERE ep.election_id = ?
            ORDER BY p.id ASC
        ");

        $positionStmt->bind_param("i", $electionId);
        $positionStmt->execute();

        $positionsResult = $positionStmt->get_result();

        while ($position = $positionsResult->fetch_assoc()) {

            $positionId = (int)$position['id'];

            $candidateStmt = $conn->prepare("
                SELECT
                    c.id,
                    c.name,
                    c.slogan,
                    COUNT(v.id) AS total_votes
                FROM candidates c
                LEFT JOIN votes v
                    ON v.candidate_id = c.id
                    AND v.election_id = c.election_id
                WHERE c.election_id = ?
                  AND c.position_id = ?
                GROUP BY c.id, c.name, c.slogan
                ORDER BY total_votes DESC, c.id ASC
            ");

            $candidateStmt->bind_param(
                "ii",
                $electionId,
                $positionId
            );

            $candidateStmt->execute();

            $candidateResult = $candidateStmt->get_result();
            $candidates = [];

            while ($candidate = $candidateResult->fetch_assoc()) {
                $candidates[] = $candidate;
            }

            $candidateStmt->close();

            $winner = null;
            $isTie = false;

            if (!empty($candidates)) {

                $highestVotes = (int)$candidates[0]['total_votes'];
                $tieCount = 0;

                foreach ($candidates as $candidate) {
                    if ((int)$candidate['total_votes'] === $highestVotes) {
                        $tieCount++;
                    }
                }

                if ($tieCount === 1) {
                    $winner = $candidates[0];
                } else {
                    $isTie = true;
                }
            }

            $positionResults[] = [
                'position_name' => $position['position_name'],
                'candidates' => $candidates,
                'winner' => $winner,
                'is_tie' => $isTie
            ];
        }

        $positionStmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Result Management | Election 360</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #080d12;
    background-image:
        radial-gradient(circle at 80% 10%, rgba(66,232,220,.09), transparent 30%),
        radial-gradient(circle at 10% 90%, rgba(182,255,69,.07), transparent 30%);
    color: #edf7f2;
    min-height: 100vh;
}

.container {
    max-width: 1250px;
    margin: auto;
    padding: 30px 22px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 25px;
}

h1 {
    color: #b6ff45;
    font-size: 28px;
}

.subtitle {
    color: #91a6a0;
    margin-top: 8px;
}

.panel {
    background: rgba(18,29,34,.9);
    border: 1px solid rgba(182,255,69,.15);
    border-radius: 14px;
    padding: 22px;
    margin-bottom: 23px;
    box-shadow: 0 8px 25px rgba(0,0,0,.22);
}

.panel h2 {
    color: #42e8dc;
    font-size: 20px;
    margin-bottom: 18px;
}

select {
    width: 100%;
    max-width: 500px;
    padding: 13px;
    border-radius: 8px;
    border: 1px solid rgba(255,255,255,.15);
    background: #101b20;
    color: white;
    margin: 10px 0 15px;
}

.btn {
    display: inline-block;
    border: 0;
    background: #b6ff45;
    color: #101810;
    padding: 12px 20px;
    border-radius: 8px;
    font-weight: bold;
    text-decoration: none;
    cursor: pointer;
    transition: .2s;
}

.btn:hover {
    background: #42e8dc;
    box-shadow: 0 0 15px rgba(66,232,220,.25);
}

.back-btn {
    background: #26383d;
    color: white;
    border: 1px solid rgba(255,255,255,.15);
}

.back-btn:hover {
    background: #38545a;
    color: white;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(3,1fr);
    gap: 13px;
}

.info-box {
    background: rgba(27,43,47,.85);
    border: 1px solid rgba(182,255,69,.12);
    border-radius: 9px;
    padding: 14px;
}

.info-box small {
    display: block;
    color: #91a6a0;
    margin-bottom: 7px;
}

.info-box strong {
    color: #edf7f2;
}

.winner {
    background: rgba(182,255,69,.09);
    border: 1px solid rgba(182,255,69,.25);
    padding: 14px;
    border-radius: 9px;
    margin-bottom: 17px;
    color: #b6ff45;
}

.tie {
    background: rgba(255,190,50,.09);
    border: 1px solid rgba(255,190,50,.25);
    padding: 14px;
    border-radius: 9px;
    margin-bottom: 17px;
    color: #ffd36a;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

th, td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid rgba(255,255,255,.08);
}

th {
    color: #b6ff45;
    background: rgba(182,255,69,.08);
}

td {
    color: #d5e2dc;
}

.empty {
    color: #91a6a0;
    padding: 15px 0;
}

.alert {
    padding: 14px;
    border-radius: 9px;
    background: rgba(255,70,80,.12);
    border: 1px solid rgba(255,70,80,.3);
    color: #ff9299;
    margin-bottom: 20px;
}

.note {
    color: #91a6a0;
    font-size: 13px;
    line-height: 1.7;
    margin-top: 12px;
}

@media(max-width:700px) {
    .info-grid {
        grid-template-columns: 1fr;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }

    h1 {
        font-size: 23px;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="topbar">
        <div>
            <h1>Result Management</h1>
            <p class="subtitle">Election-wise and position-wise vote details</p>
        </div>

        <a href="admin_dashboard.php" class="btn back-btn">
            ← Back to Admin Dashboard
        </a>
    </div>

    <?php if ($error !== ""): ?>

        <div class="alert"><?php echo h($error); ?></div>

    <?php endif; ?>

    <section class="panel">
        <h2>Select Election</h2>

        <form method="GET" action="admin_results.php">

            <select name="election_id" required>
                <option value="">Choose an election</option>

                <?php foreach ($elections as $item): ?>
                    <option
                        value="<?php echo (int)$item['id']; ?>"
                        <?php echo $electionId === (int)$item['id'] ? 'selected' : ''; ?>
                    >
                        <?php echo h($item['election_name']); ?>
                        (ID: <?php echo (int)$item['id']; ?>)
                    </option>
                <?php endforeach; ?>

            </select>

            <br>

            <button type="submit" class="btn">View Election Results</button>

        </form>

        <p class="note">
            This is the private admin view. Vote counts are visible here even
            before the public result declaration schedule.
        </p>
    </section>

    <?php if ($selectedElection): ?>

        <section class="panel">

            <h2><?php echo h($selectedElection['election_name']); ?></h2>

            <div class="info-grid">

                <div class="info-box">
                    <small>State</small>
                    <strong><?php echo h($selectedElection['state'] ?: 'Not set'); ?></strong>
                </div>

                <div class="info-box">
                    <small>District</small>
                    <strong><?php echo h($selectedElection['district'] ?: 'Not set'); ?></strong>
                </div>

                <div class="info-box">
                    <small>City</small>
                    <strong><?php echo h($selectedElection['city'] ?: 'Not set'); ?></strong>
                </div>

                <div class="info-box">
                    <small>Ward</small>
                    <strong><?php echo h($selectedElection['ward'] ?: 'All / Not set'); ?></strong>
                </div>

                <div class="info-box">
                    <small>Result Date</small>
                    <strong><?php echo h($selectedElection['result_date'] ?: 'Not announced'); ?></strong>
                </div>

                <div class="info-box">
                    <small>Result Time</small>
                    <strong><?php echo h($selectedElection['result_time'] ?: 'Not announced'); ?></strong>
                </div>

            </div>

        </section>

        <?php if (empty($positionResults)): ?>

            <section class="panel">
                <p class="empty">No positions are assigned to this election yet.</p>
            </section>

        <?php else: ?>

            <?php foreach ($positionResults as $position): ?>

                <section class="panel">

                    <h2><?php echo h($position['position_name']); ?> — Vote Details</h2>

                    <?php if ($position['winner']): ?>

                        <div class="winner">
                            🏆 Current Leading Candidate:
                            <strong><?php echo h($position['winner']['name']); ?></strong>
                            — <?php echo (int)$position['winner']['total_votes']; ?> votes
                        </div>

                    <?php elseif ($position['is_tie']): ?>

                        <div class="tie">
                            Tie: Multiple candidates have the same highest vote count.
                        </div>

                    <?php elseif (!empty($position['candidates'])): ?>

                        <div class="winner">
                            No votes have been recorded for this position yet.
                        </div>

                    <?php endif; ?>

                    <div class="table-wrap">

                        <table>
                            <thead>
                                <tr>
                                    <th>Candidate ID</th>
                                    <th>Candidate Name</th>
                                    <th>Slogan</th>
                                    <th>Total Votes</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php if (!empty($position['candidates'])): ?>

                                <?php foreach ($position['candidates'] as $candidate): ?>

                                    <tr>
                                        <td><?php echo (int)$candidate['id']; ?></td>
                                        <td><?php echo h($candidate['name']); ?></td>
                                        <td><?php echo h($candidate['slogan']); ?></td>
                                        <td><?php echo (int)$candidate['total_votes']; ?></td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="4">No candidates added for this position.</td>
                                </tr>

                            <?php endif; ?>

                            </tbody>
                        </table>

                    </div>

                </section>

            <?php endforeach; ?>

        <?php endif; ?>

    <?php endif; ?>

</div>

</body>
</html>
