```php
<?php
session_start();
require_once "config.php";

// Redirect helper
function redirectToVote($message, $electionId = 0) {
    $url = "vote.php?error=" . urlencode($message);

    if ($electionId > 0) {
        $url .= "&election_id=" . (int)$electionId;
    }

    header("Location: " . $url);
    exit();
}

// Normalize location values
function normalizeAreaValue($value) {
    return strtolower(
        preg_replace('/[^a-z0-9]/i', '', trim((string)$value))
    );
}

// Login check
if (!isset($_SESSION['voter_id'])) {
    header("Location: voter_login.php?error=Please login first");
    exit();
}

// OTP verification
if (
    !isset($_SESSION['otp_verified']) ||
    $_SESSION['otp_verified'] !== true
) {
    header("Location: voter_login.php?error=Please verify OTP first");
    exit();
}

// Only POST requests allowed
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirectToVote("Invalid request");
}

// Validate submitted values
$voter_id = $_SESSION['voter_id'];

$candidate_id = isset($_POST['candidate_id'])
    ? (int)$_POST['candidate_id']
    : 0;

$election_id = isset($_POST['election_id'])
    ? (int)$_POST['election_id']
    : 0;

if ($candidate_id <= 0 || $election_id <= 0) {
    redirectToVote("Candidate or election not selected");
}

// Current date and time
$currentDate = date("Y-m-d");
$currentTime = date("H:i:s");

// Get voter details
$userStmt = mysqli_prepare(
    $conn,
    "SELECT state, district, city, ward
     FROM users
     WHERE voter_id = ?"
);

mysqli_stmt_bind_param($userStmt, "s", $voter_id);
mysqli_stmt_execute($userStmt);

$userResult = mysqli_stmt_get_result($userStmt);
$user = mysqli_fetch_assoc($userResult);

if (!$user) {
    header("Location: voter_login.php?error=Voter not found");
    exit();
}

// Get selected election
$electionStmt = mysqli_prepare(
    $conn,
    "SELECT *
     FROM election_settings
     WHERE id = ?"
);

mysqli_stmt_bind_param($electionStmt, "i", $election_id);
mysqli_stmt_execute($electionStmt);

$electionResult = mysqli_stmt_get_result($electionStmt);
$settings = mysqli_fetch_assoc($electionResult);

if (!$settings) {
    redirectToVote("Election not found");
}

// Verify voter location
$areaFields = ['state', 'district', 'city', 'ward'];

foreach ($areaFields as $field) {

    $electionArea = normalizeAreaValue($settings[$field] ?? '');
    $voterArea = normalizeAreaValue($user[$field] ?? '');

    // Empty election location means all areas
    if ($electionArea !== '') {

        if (
            $voterArea === '' ||
            $voterArea !== $electionArea
        ) {
            redirectToVote(
                "You are not eligible for this election area",
                $election_id
            );
        }
    }
}

// Check election schedule
if (
    empty($settings['start_date']) ||
    empty($settings['start_time']) ||
    empty($settings['end_date']) ||
    empty($settings['end_time'])
) {
    redirectToVote(
        "Election schedule has not been announced",
        $election_id
    );
}

$now = strtotime(date("Y-m-d H:i:s"));

$start = strtotime(
    $settings['start_date'] . " " . $settings['start_time']
);

$end = strtotime(
    $settings['end_date'] . " " . $settings['end_time']
);

if ($start === false || $end === false) {
    redirectToVote("Invalid election schedule", $election_id);
}

if ($now < $start || $now > $end) {
    redirectToVote(
        "Voting is not currently open",
        $election_id
    );
}

// Verify candidate belongs to selected election
// Also verify that the candidate's position is assigned to that election
$candidateStmt = mysqli_prepare(
    $conn,
    "SELECT c.id, c.position_id
     FROM candidates c
     INNER JOIN election_positions ep
         ON ep.position_id = c.position_id
        AND ep.election_id = c.election_id
     WHERE c.id = ?
       AND c.election_id = ?"
);

mysqli_stmt_bind_param(
    $candidateStmt,
    "ii",
    $candidate_id,
    $election_id
);

mysqli_stmt_execute($candidateStmt);

$candidateResult = mysqli_stmt_get_result($candidateStmt);
$candidate = mysqli_fetch_assoc($candidateResult);

if (!$candidate) {
    redirectToVote(
        "Invalid candidate for this election",
        $election_id
    );
}

$position_id = (int)$candidate['position_id'];

// Start database transaction
mysqli_begin_transaction($conn);

try {

    // Save vote with election ID
    $voteStmt = mysqli_prepare(
        $conn,
        "INSERT INTO votes
         (voter_id, candidate_id, vote_date, vote_time, position_id, election_id)
         VALUES (?, ?, ?, ?, ?, ?)"
    );

    if (!$voteStmt) {
        throw new Exception("Vote query could not be prepared.");
    }

    mysqli_stmt_bind_param(
        $voteStmt,
        "sissii",
        $voter_id,
        $candidate_id,
        $currentDate,
        $currentTime,
        $position_id,
        $election_id
    );

    if (!mysqli_stmt_execute($voteStmt)) {
        $errorCode = mysqli_stmt_errno($voteStmt);

        if ($errorCode == 1062) {
            throw new Exception(
                "You have already voted for this position",
                1062
            );
        }

        throw new Exception(
            "Vote could not be recorded",
            $errorCode
        );
    }

    // Update candidate vote count
    $updateStmt = mysqli_prepare(
        $conn,
        "UPDATE candidates
         SET votes = votes + 1
         WHERE id = ? AND election_id = ?"
    );

    if (!$updateStmt) {
        throw new Exception("Vote count query could not be prepared.");
    }

    mysqli_stmt_bind_param(
        $updateStmt,
        "ii",
        $candidate_id,
        $election_id
    );

    if (!mysqli_stmt_execute($updateStmt)) {
        throw new Exception(
            "Candidate vote count could not be updated.",
            mysqli_stmt_errno($updateStmt)
        );
    }

    // Confirm transaction
    mysqli_commit($conn);

    // Redirect after successful vote
    header(
        "Location: vote_success.php?election_id=" . $election_id
    );
    exit();

} catch (Exception $e) {

    mysqli_rollback($conn);

    if ($e->getCode() == 1062) {

        redirectToVote(
            "You have already voted for this position",
            $election_id
        );
    }

    redirectToVote(
        "Vote submission failed. Please try again.",
        $election_id
    );
}
?>
```