```php
<?php
session_start();
require_once "config.php";

// Login check
if (!isset($_SESSION['voter_id'])) {
    header("Location: voter_login.php?error=Please login first");
    exit();
}

// OTP verification check
if (
    !isset($_SESSION['otp_verified']) ||
    $_SESSION['otp_verified'] !== true
) {
    header("Location: voter_login.php?error=Please verify OTP first");
    exit();
}

$voter_id = $_SESSION['voter_id'];

// Get voter details
$userStmt = mysqli_prepare(
    $conn,
    "SELECT * FROM users WHERE voter_id = ?"
);

mysqli_stmt_bind_param($userStmt, "s", $voter_id);
mysqli_stmt_execute($userStmt);

$userResult = mysqli_stmt_get_result($userStmt);
$user = mysqli_fetch_assoc($userResult);

if (!$user) {
    header("Location: voter_login.php?error=User not found");
    exit();
}

// Normalize location values
function normalizeAreaValue($value) {
    return strtolower(
        preg_replace('/[^a-z0-9]/i', '', trim((string)$value))
    );
}

// Check election eligibility
$areaFields = ['state', 'district', 'city', 'ward'];

function checkElectionEligibility($election, $user, $areaFields) {

    foreach ($areaFields as $field) {

        $electionArea = normalizeAreaValue($election[$field] ?? '');
        $voterArea = normalizeAreaValue($user[$field] ?? '');

        // Empty election location means all areas
        if ($electionArea !== '') {

            if (
                $voterArea === '' ||
                $voterArea !== $electionArea
            ) {
                return false;
            }
        }
    }

    return true;
}

// Get all elections
$electionQuery = mysqli_query(
    $conn,
    "SELECT * FROM election_settings ORDER BY id DESC"
);

if (!$electionQuery) {
    die("Unable to load elections: " . mysqli_error($conn));
}

$eligibleElections = [];

while ($election = mysqli_fetch_assoc($electionQuery)) {

    if (checkElectionEligibility($election, $user, $areaFields)) {
        $eligibleElections[] = $election;
    }
}

$success = $_GET['success'] ?? "";
$error = $_GET['error'] ?? "";

// Selected election
$selectedElectionId = isset($_GET['election_id'])
    ? (int)$_GET['election_id']
    : 0;

$settings = null;
$eligible = false;
$votingAllowed = false;
$statusMessage = "";
$electionAreaText = "";

$positions = [];
$candidatesByPosition = [];
$votedPositions = [];

// Validate selected election
if ($selectedElectionId > 0) {

    foreach ($eligibleElections as $election) {

        if ((int)$election['id'] === $selectedElectionId) {

            $settings = $election;
            $eligible = true;
            break;
        }
    }

    if (!$eligible) {
        $error = "You are not eligible for this election.";
        $selectedElectionId = 0;
    }
}

// Load selected election data
if ($eligible && $settings) {

    // Check voting schedule
    if (
        empty($settings['start_date']) ||
        empty($settings['start_time']) ||
        empty($settings['end_date']) ||
        empty($settings['end_time'])
    ) {

        $statusMessage = "Election schedule has not been announced.";

    } else {

        $now = date("Y-m-d H:i:s");

        $start = $settings['start_date'] . " " . $settings['start_time'];
        $end = $settings['end_date'] . " " . $settings['end_time'];

        if ($now < $start) {

            $statusMessage = "Voting has not started yet.";

        } elseif ($now > $end) {

            $statusMessage = "Voting is closed.";

        } else {

            $votingAllowed = true;
            $statusMessage = "Voting is LIVE.";
        }
    }

    // Get positions assigned to this election
    $positionStmt = mysqli_prepare(
        $conn,
        "SELECT p.*
         FROM positions p
         INNER JOIN election_positions ep
             ON ep.position_id = p.id
         WHERE ep.election_id = ?
         ORDER BY p.id ASC"
    );

    mysqli_stmt_bind_param(
        $positionStmt,
        "i",
        $selectedElectionId
    );

    mysqli_stmt_execute($positionStmt);

    $positionResult = mysqli_stmt_get_result($positionStmt);

    while ($position = mysqli_fetch_assoc($positionResult)) {
        $positions[] = $position;
    }

    // Get candidates belonging only to selected election
    $candidateStmt = mysqli_prepare(
        $conn,
        "SELECT c.*, p.position_name
         FROM candidates c
         INNER JOIN positions p
             ON c.position_id = p.id
         INNER JOIN election_positions ep
             ON ep.position_id = c.position_id
            AND ep.election_id = c.election_id
         WHERE c.election_id = ?
         ORDER BY p.id ASC, c.id ASC"
    );

    mysqli_stmt_bind_param(
        $candidateStmt,
        "i",
        $selectedElectionId
    );

    mysqli_stmt_execute($candidateStmt);

    $candidateResult = mysqli_stmt_get_result($candidateStmt);

    while ($candidate = mysqli_fetch_assoc($candidateResult)) {

        $positionId = (int)$candidate['position_id'];

        if (!isset($candidatesByPosition[$positionId])) {
            $candidatesByPosition[$positionId] = [];
        }

        $candidatesByPosition[$positionId][] = $candidate;
    }

    // Find positions already voted in this election
    $voteStmt = mysqli_prepare(
        $conn,
        "SELECT position_id
         FROM votes
         WHERE voter_id = ? AND election_id = ?"
    );

    mysqli_stmt_bind_param(
        $voteStmt,
        "si",
        $voter_id,
        $selectedElectionId
    );

    mysqli_stmt_execute($voteStmt);

    $voteResult = mysqli_stmt_get_result($voteStmt);

    while ($vote = mysqli_fetch_assoc($voteResult)) {
        $votedPositions[] = (int)$vote['position_id'];
    }

    // Prepare election area display
    $areaParts = [];

    foreach ($areaFields as $field) {

        if (!empty($settings[$field])) {
            $areaParts[] = $settings[$field];
        }
    }

    $electionAreaText = !empty($areaParts)
        ? implode(", ", $areaParts)
        : "All Areas";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cast Your Vote - Election 360</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<div class="cursor-glow" id="cursorGlow"></div>

<nav class="navbar">

    <a href="index.php" class="logo">
        ELECTION <span>360</span>
    </a>

    <div class="nav-links">

        <a href="index.php">Home</a>

        <a href="about.php">About</a>

        <a href="result.php">Results</a>

        <a href="voter_logout.php">Logout</a>

    </div>

</nav>

<div class="container">

    <div style="margin: 20px 0;">

        <a href="index.php" class="back-btn">
            ← Back to Home
        </a>

    </div>

    <div class="hero">

        <h1>Cast Your Vote</h1>

        <p>
            Welcome,
            <?php echo htmlspecialchars($user['full_name']); ?>
        </p>

    </div>

    <?php if ($success !== "") { ?>

        <div class="success-box">
            <?php echo htmlspecialchars($success); ?>
        </div>

    <?php } ?>

    <?php if ($error !== "") { ?>

        <div class="error-box">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php } ?>

    <?php if (empty($eligibleElections)) { ?>

        <div class="error-box">

            <h2>No Eligible Elections</h2>

            <p>
                Currently, there are no elections available
                for your registered location.
                Please contact the election administrator.
            </p>

        </div>

    <?php } elseif (!$eligible) { ?>

        <div class="notice-box">

            <h2>Select Your Election</h2>

            <p>
                The following elections are available
                for your registered location.
            </p>

        </div>

        <div class="card-grid">

            <?php foreach ($eligibleElections as $election) { ?>

                <?php

                $areaParts = [];

                foreach ($areaFields as $field) {

                    if (!empty($election[$field])) {
                        $areaParts[] = $election[$field];
                    }
                }

                $areaText = !empty($areaParts)
                    ? implode(", ", $areaParts)
                    : "All Areas";

                ?>

                <div class="card">

                    <div class="avatar">E</div>

                    <h2>
                        <?php echo htmlspecialchars($election['election_name']); ?>
                    </h2>

                    <p>
                        Area:
                        <?php echo htmlspecialchars($areaText); ?>
                    </p>

                    <a
                        href="vote.php?election_id=<?php echo (int)$election['id']; ?>"
                        class="btn btn-primary"
                    >
                        Select Election
                    </a>

                </div>

            <?php } ?>

        </div>

    <?php } else { ?>

        <div class="hero">

            <h2>
                <?php echo htmlspecialchars($settings['election_name']); ?>
            </h2>

            <div class="top-info">

                <div class="info-chip">

                    Election:
                    <?php echo htmlspecialchars($settings['election_name']); ?>

                </div>

                <div class="info-chip">

                    Area:
                    <?php echo htmlspecialchars($electionAreaText); ?>

                </div>

                <div class="info-chip">

                    Voting:
                    <?php echo htmlspecialchars($statusMessage); ?>

                </div>

            </div>

        </div>

        <div style="margin: 20px 0;">

            <a href="vote.php" class="back-btn">
                ← Back to Election List
            </a>

        </div>

        <div class="<?php echo $votingAllowed ? 'success-box' : 'error-box'; ?>">

            <?php echo htmlspecialchars($statusMessage); ?>

        </div>

        <div class="notice-box">

            You can vote once for each position in this election.
            After voting for a position, only that position will be locked.

        </div>

        <?php if (empty($positions)) { ?>

            <div class="notice-box">

                No positions have been assigned to this election yet.

            </div>

        <?php } ?>

        <?php foreach ($positions as $position) { ?>

            <?php

            $positionId = (int)$position['id'];

            $alreadyVoted = in_array(
                $positionId,
                $votedPositions,
                true
            );

            $positionCandidates =
                $candidatesByPosition[$positionId] ?? [];

            ?>

            <section style="margin-top:35px;">

                <h2>
                    <?php echo htmlspecialchars($position['position_name']); ?>
                </h2>

                <?php if ($alreadyVoted) { ?>

                    <div class="success-box">

                        You have already voted for
                        <?php echo htmlspecialchars($position['position_name']); ?>.

                    </div>

                <?php } ?>

                <?php if (empty($positionCandidates)) { ?>

                    <div class="notice-box">

                        No candidates available for this position yet.

                    </div>

                <?php } else { ?>

                    <div class="card-grid">

                        <?php foreach ($positionCandidates as $row) { ?>

                            <div class="card">

                                <div class="avatar">

                                    <?php

                                    echo htmlspecialchars(
                                        strtoupper(substr($row['name'], 0, 1))
                                    );

                                    ?>

                                </div>

                                <h2>
                                    <?php echo htmlspecialchars($row['name']); ?>
                                </h2>

                                <p>
                                    <?php echo htmlspecialchars($row['slogan']); ?>
                                </p>

                                <?php if ($alreadyVoted) { ?>

                                    <button class="btn btn-muted" disabled>
                                        Already Voted
                                    </button>

                                <?php } elseif ($votingAllowed) { ?>

                                    <form action="submit_vote.php" method="POST">

                                        <input
                                            type="hidden"
                                            name="candidate_id"
                                            value="<?php echo (int)$row['id']; ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="election_id"
                                            value="<?php echo $selectedElectionId; ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-primary"
                                            onclick="return confirm('Are you sure you want to vote for this candidate?');"
                                        >
                                            Vote Now
                                        </button>

                                    </form>

                                <?php } else { ?>

                                    <button class="btn btn-muted" disabled>
                                        Voting Locked
                                    </button>

                                <?php } ?>

                            </div>

                        <?php } ?>

                    </div>

                <?php } ?>

            </section>

        <?php } ?>

    <?php } ?>

</div>

<script>

const glow = document.getElementById("cursorGlow");

document.addEventListener("mousemove", function(e) {

    if (glow) {

        glow.style.left = e.clientX + "px";
        glow.style.top = e.clientY + "px";

    }

});

</script>

</body>
</html>
```