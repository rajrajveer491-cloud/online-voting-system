
<?php
include("db.php");
date_default_timezone_set("Asia/Kolkata");

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// All elections
$elections = mysqli_query($conn, "
    SELECT id, election_name, state, district, city, ward,
           result_date, result_time
    FROM election_settings
    ORDER BY id DESC
");

// Selected election
$election_id = isset($_GET['election_id'])
    ? (int)$_GET['election_id']
    : 0;

$election = null;
$resultDeclared = false;
$resultDateTime = null;
$error = "";

if ($election_id > 0) {
    $stmt = mysqli_prepare($conn, "
        SELECT *
        FROM election_settings
        WHERE id = ?
        LIMIT 1
    ");

    mysqli_stmt_bind_param($stmt, "i", $election_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $election = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$election) {
        $error = "Election not found.";
    } else {
        if (!empty($election['result_date']) &&
            !empty($election['result_time'])) {

            $resultDateTime = $election['result_date'] . " " .
                              $election['result_time'];

            $currentDateTime = date("Y-m-d H:i:s");
            $resultDeclared = ($currentDateTime >= $resultDateTime);
        }
    }
}

// Load positions and candidate-wise votes after declaration
$positionResults = [];

if ($election && $resultDeclared) {

    $positionStmt = mysqli_prepare($conn, "
        SELECT p.id, p.position_name
        FROM election_positions ep
        JOIN positions p ON p.id = ep.position_id
        WHERE ep.election_id = ?
        ORDER BY p.id ASC
    ");

    mysqli_stmt_bind_param($positionStmt, "i", $election_id);
    mysqli_stmt_execute($positionStmt);
    $positionsResult = mysqli_stmt_get_result($positionStmt);

    while ($position = mysqli_fetch_assoc($positionsResult)) {

        $position_id = (int)$position['id'];

        $candidateStmt = mysqli_prepare($conn, "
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

        mysqli_stmt_bind_param(
            $candidateStmt,
            "ii",
            $election_id,
            $position_id
        );

        mysqli_stmt_execute($candidateStmt);
        $candidateResult = mysqli_stmt_get_result($candidateStmt);

        $candidates = [];

        while ($candidate = mysqli_fetch_assoc($candidateResult)) {
            $candidates[] = $candidate;
        }

        mysqli_stmt_close($candidateStmt);

        $winner = null;

        if (!empty($candidates)) {
            $highestVotes = (int)$candidates[0]['total_votes'];
            $tieCount = 0;

            foreach ($candidates as $candidate) {
                if ((int)$candidate['total_votes'] === $highestVotes) {
                    $tieCount++;
                }
            }

            // A tie should not be declared as a single winner.
            if ($tieCount === 1) {
                $winner = $candidates[0];
            }
        }

        $positionResults[] = [
            'position_name' => $position['position_name'],
            'candidates' => $candidates,
            'winner' => $winner
        ];
    }

    mysqli_stmt_close($positionStmt);
}

$locationParts = [];

if ($election) {
    foreach (['city', 'district', 'state', 'ward'] as $field) {
        if (!empty($election[$field])) {
            $locationParts[] = ucfirst($field) . ": " . $election[$field];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Results - Election 360</title>

    <link rel="stylesheet" href="style.css">

    <style>
        /* Result page buttons */
        a.btn {
            display: inline-block;
            padding: 12px 25px;
            background: linear-gradient(135deg, #00c6ff, #0072ff);
            color: #ffffff !important;
            text-decoration: none !important;
            font-weight: 600;
            border: 1px solid rgba(0, 198, 255, 0.5);
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 114, 255, 0.25);
            transition: 0.3s ease;
            cursor: pointer;
        }

        a.btn:hover {
            background: linear-gradient(135deg, #0072ff, #00c6ff);
            color: #ffffff !important;
            transform: translateY(-3px);
            box-shadow: 0 6px 22px rgba(0, 198, 255, 0.4);
        }
    </style>
</head>

<body>

<div class="cursor-glow" id="cursorGlow"></div>

<div class="navbar">
    <div class="logo">ELECTION <span>360</span></div>

    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="about.php">About</a>
        <a href="vote.php">Vote</a>
        <a href="admin_login.php">Admin</a>
    </div>
</div>

<div class="container">

    <div class="hero">
        <h1>Election Results</h1>
        <p>Official Election 360 Results</p>
    </div>

    <div style="text-align:center; margin-bottom:25px;">
        <a href="index.php" class="btn">← Back to Home</a>
    </div>

    <?php if ($error !== "") { ?>

        <div class="glass-box" style="padding:30px; text-align:center;">
            <h2><?php echo e($error); ?></h2>
        </div>

    <?php } elseif ($election_id === 0) { ?>

        <div class="glass-box" style="padding:25px;">

            <h2 style="margin-bottom:20px;">Select an Election</h2>

            <?php if ($elections && mysqli_num_rows($elections) > 0) { ?>

                <?php while ($item = mysqli_fetch_assoc($elections)) { ?>

                    <div class="winner-box" style="margin:15px 0;">

                        <h3><?php echo e($item['election_name']); ?></h3>

                        <p style="margin:10px 0;">
                            <?php
                            $parts = [];

                            foreach (['city', 'district', 'state', 'ward'] as $field) {
                                if (!empty($item[$field])) {
                                    $parts[] = ucfirst($field) . ": " . $item[$field];
                                }
                            }

                            echo e(implode(" | ", $parts));
                            ?>
                        </p>

                        <a
                            href="result.php?election_id=<?php echo (int)$item['id']; ?>"
                            class="btn"
                        >
                            View Result
                        </a>

                    </div>

                <?php } ?>

            <?php } else { ?>

                <p>No elections available.</p>

            <?php } ?>

        </div>

    <?php } else { ?>

        <div class="hero">
            <h2><?php echo e($election['election_name']); ?></h2>

            <p>
                <?php echo e(implode(" | ", $locationParts)); ?>
            </p>
        </div>

        <?php if (!$resultDeclared) { ?>

            <div class="glass-box" style="padding:45px 20px; text-align:center;">

                <h2 style="margin-bottom:15px;">
                    📢 Results Not Declared Yet
                </h2>

                <p style="font-size:17px; line-height:1.8;">
                    The official election results will be declared on:
                </p>

                <div class="winner-box" style="margin-top:25px;">

                    <?php if ($resultDateTime) { ?>

                        <strong>
                            <?php echo date(
                                "d F Y",
                                strtotime($election['result_date'])
                            ); ?>
                        </strong>

                        <br>

                        at

                        <strong>
                            <?php echo date(
                                "h:i A",
                                strtotime($election['result_time'])
                            ); ?>
                        </strong>

                    <?php } else { ?>

                        <strong>Result date and time not announced yet.</strong>

                    <?php } ?>

                </div>

                <p style="margin-top:25px; color:#aeb7c8;">
                    Please check back after the official result declaration time.
                </p>

            </div>

        <?php } else { ?>

            <?php if (empty($positionResults)) { ?>

                <div class="glass-box" style="padding:30px; text-align:center;">
                    <h2>No positions or results found for this election.</h2>
                </div>

            <?php } else { ?>

                <?php foreach ($positionResults as $position) { ?>

                    <div class="glass-box" style="padding:25px; margin-bottom:25px;">

                        <h2 style="margin-bottom:20px;">
                            <?php echo e($position['position_name']); ?> Results
                        </h2>

                        <?php if ($position['winner']) { ?>

                            <div class="winner-box" style="margin-bottom:20px;">

                                🏆 Winner:
                                <strong>
                                    <?php echo e($position['winner']['name']); ?>
                                </strong>

                                (<?php echo (int)$position['winner']['total_votes']; ?> votes)

                            </div>

                        <?php } elseif (!empty($position['candidates'])) { ?>

                            <div class="winner-box" style="margin-bottom:20px;">
                                Result is tied. No single winner can be declared.
                            </div>

                        <?php } else { ?>

                            <p style="margin-bottom:20px;">
                                No candidates found for this position.
                            </p>

                        <?php } ?>

                        <div style="overflow-x:auto;">

                            <table class="result-table">

                                <tr>
                                    <th>ID</th>
                                    <th>Candidate Name</th>
                                    <th>Slogan</th>
                                    <th>Total Votes</th>
                                </tr>

                                <?php if (!empty($position['candidates'])) { ?>

                                    <?php foreach ($position['candidates'] as $candidate) { ?>

                                        <tr>

                                            <td><?php echo (int)$candidate['id']; ?></td>

                                            <td><?php echo e($candidate['name']); ?></td>

                                            <td><?php echo e($candidate['slogan']); ?></td>

                                            <td><?php echo (int)$candidate['total_votes']; ?></td>

                                        </tr>

                                    <?php } ?>

                                <?php } else { ?>

                                    <tr>
                                        <td colspan="4">No candidates found.</td>
                                    </tr>

                                <?php } ?>

                            </table>

                        </div>

                    </div>

                <?php } ?>

            <?php } ?>

        <?php } ?>

        <div style="text-align:center; margin:25px 0;">
            <a href="result.php" class="btn">← Back to All Elections</a>
        </div>

    <?php } ?>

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
