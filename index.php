
<?php
include 'config.php';

date_default_timezone_set("Asia/Kolkata");

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Get all elections
$elections = [];

$electionQuery = mysqli_query(
    $conn,
    "SELECT * FROM election_settings ORDER BY id DESC"
);

if ($electionQuery) {
    while ($row = mysqli_fetch_assoc($electionQuery)) {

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

        $electionId = (int)$row['id'];

        mysqli_stmt_bind_param($positionStmt, "i", $electionId);
        mysqli_stmt_execute($positionStmt);

        $positionResult = mysqli_stmt_get_result($positionStmt);

        $positions = [];

        while ($position = mysqli_fetch_assoc($positionResult)) {
            $positions[] = $position;
        }

        mysqli_stmt_close($positionStmt);

        $row['positions'] = $positions;

        // Election area
        $areaParts = [];

        foreach (['state', 'district', 'city', 'ward'] as $field) {
            if (!empty($row[$field])) {
                $areaParts[] = $row[$field];
            }
        }

        $row['area_text'] = !empty($areaParts)
            ? implode(' → ', $areaParts)
            : 'All Areas';

        // Election status
        $row['status'] = 'Schedule Not Announced';
        $row['status_class'] = 'home-status-pending';

        if (
            !empty($row['start_date']) &&
            !empty($row['start_time']) &&
            !empty($row['end_date']) &&
            !empty($row['end_time'])
        ) {
            $now = new DateTime();

            $start = new DateTime(
                $row['start_date'] . ' ' . $row['start_time']
            );

            $end = new DateTime(
                $row['end_date'] . ' ' . $row['end_time']
            );

            if ($now < $start) {
                $row['status'] = 'Upcoming Election';
                $row['status_class'] = 'home-status-upcoming';
            } elseif ($now <= $end) {
                $row['status'] = 'Voting In Progress';
                $row['status_class'] = 'home-status-live';
            } else {
                $row['status'] = 'Voting Closed';
                $row['status_class'] = 'home-status-closed';
            }
        }

        // Result declaration status
        $row['results_available'] = false;

        if (!empty($row['result_date']) && !empty($row['result_time'])) {
            $resultDateTime = new DateTime(
                $row['result_date'] . ' ' . $row['result_time']
            );

            $row['results_available'] = (new DateTime()) >= $resultDateTime;
        }

        $elections[] = $row;
    }
}

// Get unique cities for filter
$cities = [];

foreach ($elections as $election) {
    if (!empty($election['city'])) {
        $cities[] = trim($election['city']);
    }
}

$cities = array_values(array_unique($cities));
sort($cities);

// Selected city filter
$selectedCity = trim($_GET['city'] ?? '');

// Filter elections by selected city
$displayElections = [];

foreach ($elections as $election) {

    if (
        $selectedCity === '' ||
        strcasecmp(trim($election['city'] ?? ''), $selectedCity) === 0
    ) {
        $displayElections[] = $election;
    }
}

// Current election for hero section
$settings = $elections[0] ?? null;

$electionName = $settings['election_name'] ?? 'Election 360';
$electionArea = $settings['area_text'] ?? 'Election area will be announced';
$electionStatus = $settings['status'] ?? 'No Election Available';
$statusClass = $settings['status_class'] ?? 'home-status-pending';
$positions = $settings['positions'] ?? [];
$resultsAvailable = $settings['results_available'] ?? false;

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Election 360 | Secure Digital Voting</title>

    <link rel="stylesheet" href="style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet">
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar">

    <a href="index.php" class="logo">
        <span class="logo-icon">✦</span>
        ELECTION <span>360</span>
    </a>

    <div class="nav-links">
        <a href="index.php" class="active">Home</a>
        <a href="about.php">About Us</a>
        <a href="result.php">Results</a>
        <a href="help.php">Help</a>
        <a href="feedback.php">Feedback</a>
        <a href="admin_login.php" class="admin-nav-btn">Admin Login</a>
    </div>

</nav>

<main class="container home-page">

    <!-- HERO SECTION -->
    <section class="home-hero">

        <div class="home-hero-content">

            <div class="home-eyebrow">
                <span class="home-live-dot"></span>
                SECURE DIGITAL ELECTION PLATFORM
            </div>

            <h1>
                Your Vote.
                <span>Your Voice.</span>
                Your Future.
            </h1>

            <p class="home-hero-description">
                Welcome to Election 360, a digital voting platform designed
                to make the election process simple, accessible and organised.
            </p>

            <div class="home-hero-actions">

                <a href="voter_login.php" class="home-primary-btn">
                    Voter Login <span>→</span>
                </a>

                <a href="admin_login.php" class="home-secondary-btn">
                    Admin Login
                </a>

            </div>

            <div class="home-registration-note">
                <span>ℹ</span>
                New voter? Your registration must be completed by the Election Administrator.
            </div>

        </div>

        <!-- CURRENT ELECTION CARD -->
        <div class="home-election-card">

            <div class="home-card-heading">

                <div>
                    <span class="home-card-label">LATEST ELECTION</span>

                    <h2><?php echo e($electionName); ?></h2>
                </div>

                <span class="home-status <?php echo e($statusClass); ?>">
                    <?php echo e($electionStatus); ?>
                </span>

            </div>

            <div class="home-card-divider"></div>

            <div class="home-detail-row">
                <span>Election Area</span>
                <strong><?php echo e($electionArea); ?></strong>
            </div>

            <div class="home-detail-row">
                <span>Available Positions</span>
                <strong><?php echo count($positions); ?></strong>
            </div>

            <div class="home-detail-row">
                <span>Total Elections</span>
                <strong><?php echo count($elections); ?></strong>
            </div>

            <a href="#available-elections" class="home-card-link">
                Explore All Elections →
            </a>

        </div>

    </section>


    <!-- AVAILABLE ELECTIONS -->
    <section class="home-section" id="available-elections">

        <div class="home-section-heading">
            <span>FIND YOUR ELECTION</span>
            <h2>Available Elections & Cities</h2>
            <p>Select a city to explore elections organised in that area.</p>
        </div>

        <!-- CITY FILTER -->
        <div class="home-details-card">

            <form method="GET" action="index.php">

                <div class="home-detail-box">

                    <label for="city">
                        <strong>Select City</strong>
                    </label>

                    <select
                        name="city"
                        id="city"
                        onchange="this.form.submit()"
                        style="width:100%; padding:12px; margin-top:10px;"
                    >

                        <option value="">All Cities</option>

                        <?php foreach ($cities as $city) { ?>

                            <option
                                value="<?php echo e($city); ?>"
                                <?php echo strcasecmp($selectedCity, $city) === 0 ? 'selected' : ''; ?>
                            >
                                <?php echo e($city); ?>
                            </option>

                        <?php } ?>

                    </select>

                </div>

            </form>

        </div>

        <div class="home-access-grid">

            <?php if (!empty($displayElections)): ?>

                <?php foreach ($displayElections as $election): ?>

                    <div class="home-access-card">

                        <div class="home-access-icon">🗳️</div>

                        <span class="home-status <?php echo e($election['status_class']); ?>">
                            <?php echo e($election['status']); ?>
                        </span>

                        <h3>
                            <?php echo e($election['election_name']); ?>
                        </h3>

                        <p>
                            <strong>Location:</strong>
                            <?php echo e($election['area_text']); ?>
                        </p>

                        <p>
                            <strong>Positions:</strong>
                            <?php echo count($election['positions']); ?>
                        </p>

                        <p>
                            <strong>Voting Schedule:</strong>

                            <?php
                            if (
                                !empty($election['start_date']) &&
                                !empty($election['end_date'])
                            ) {
                                echo e($election['start_date']) . ' to ' .
                                     e($election['end_date']);
                            } else {
                                echo 'Not announced';
                            }
                            ?>
                        </p>

                        <a href="voter_login.php">
                            Login to Check Eligibility →
                        </a>

                        <a href="result.php?election_id=<?php echo (int)$election['id']; ?>"
                           class="home-primary-btn"
                           style="display:inline-block; margin-top:12px; text-align:center;">
                            View Election Result →
                        </a>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="home-empty-message">
                    No elections found for this city.
                </div>

            <?php endif; ?>

        </div>

        <p class="home-area-note">
            Note: Selecting a city only helps you explore elections.
            Voting access is verified using the location registered
            by the Election Administrator.
        </p>

    </section>


    <!-- QUICK ACCESS -->
    <section class="home-section">

        <div class="home-section-heading">
            <span>QUICK ACCESS</span>
            <h2>Choose Your Access</h2>
            <p>Access the platform using your registered account.</p>
        </div>

        <div class="home-access-grid">

            <a href="voter_login.php" class="home-access-card">
                <div class="home-access-icon">🔐</div>
                <h3>Voter Login</h3>
                <p>Login with your registered Voter ID and password to access your eligible elections.</p>
                <span>Login as Voter →</span>
            </a>

            <a href="admin_login.php" class="home-access-card">
                <div class="home-access-icon">⚙️</div>
                <h3>Admin Login</h3>
                <p>Manage voter registration, election positions, candidates and election settings.</p>
                <span>Login as Admin →</span>
            </a>

            <a href="help.php" class="home-access-card">
                <div class="home-access-icon">💬</div>
                <h3>Help & Support</h3>
                <p>Find guidance about voter login, eligibility and the voting process.</p>
                <span>Get Help →</span>
            </a>

        </div>

    </section>


    <!-- ELECTION POSITIONS -->
    <section class="home-section">

        <div class="home-section-heading">
            <span>ELECTION POSITIONS</span>
            <h2>Positions By Election</h2>
            <p>See which positions are included in each election.</p>
        </div>

        <?php if (!empty($displayElections)): ?>

            <?php foreach ($displayElections as $election): ?>

                <div style="margin-bottom:30px;">

                    <h3>
                        <?php echo e($election['election_name']); ?>
                    </h3>

                    <p>
                        <?php echo e($election['area_text']); ?>
                    </p>

                    <div class="home-position-grid">

                        <?php if (!empty($election['positions'])): ?>

                            <?php foreach ($election['positions'] as $position): ?>

                                <div class="home-position-card">

                                    <div class="home-position-icon">✦</div>

                                    <h3>
                                        <?php echo e($position['position_name']); ?>
                                    </h3>

                                    <p>
                                        <?php
                                        echo !empty($position['description'])
                                            ? e($position['description'])
                                            : 'Election position managed by the administrator.';
                                        ?>
                                    </p>

                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <div class="home-empty-message">
                                No positions assigned to this election yet.
                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="home-empty-message">
                No election positions available.
            </div>

        <?php endif; ?>

    </section>


    <!-- HOW IT WORKS -->
    <section class="home-section">

        <div class="home-section-heading">
            <span>SIMPLE PROCESS</span>
            <h2>How Election 360 Works</h2>
            <p>Follow these steps to participate in the election.</p>
        </div>

        <div class="home-steps-grid">

            <div class="home-step-card">
                <span>01</span>
                <h3>Get Registered</h3>
                <p>Contact the administrator to get your voter account registered with your location.</p>
            </div>

            <div class="home-step-card">
                <span>02</span>
                <h3>Login & Verify</h3>
                <p>Use your registered Voter ID and password, then complete OTP verification.</p>
            </div>

            <div class="home-step-card">
                <span>03</span>
                <h3>Check Your Election</h3>
                <p>Access elections matching your registered city, district and ward.</p>
            </div>

            <div class="home-step-card">
                <span>04</span>
                <h3>Submit Your Vote</h3>
                <p>Cast your vote once for each eligible position during the voting period.</p>
            </div>

        </div>

    </section>


    <!-- SECURITY -->
    <section class="home-security-card">

        <div class="home-security-icon">🛡️</div>

        <div>
            <span>VOTER AWARENESS</span>
            <h2>Vote Carefully. Keep Your Details Private.</h2>

            <p>
                Use your own registered account. Never share your password
                or verification code. Your election eligibility is checked
                using your registered location.
            </p>
        </div>

    </section>


    <!-- RESULTS -->
    <section class="home-results-card">

        <div>
            <span>ELECTION RESULTS</span>
            <h2>Check Election Results</h2>

            <p>
                Results are declared according to the schedule
                configured by the administrator.
            </p>
        </div>

        <a href="result.php" class="home-primary-btn">
            View Results →
        </a>

    </section>


    <!-- HELP -->
    <section class="home-help-card">

        <div>
            <span>NEED ASSISTANCE?</span>
            <h2>We're Here to Help</h2>

            <p>
                Facing a login issue or need information about voter eligibility?
                Visit our Help section for guidance.
            </p>
        </div>

        <a href="help.php" class="home-secondary-btn">
            Visit Help Centre →
        </a>

    </section>

</main>


<!-- FOOTER -->
<footer class="home-footer">

    <div>
        <strong>ELECTION <span>360</span></strong>
        <p>Digital Voting Platform</p>
    </div>

    <div class="home-footer-links">
        <a href="index.php">Home</a>
        <a href="about.php">About</a>
        <a href="result.php">Results</a>
        <a href="help.php">Help</a>
        <a href="feedback.php">Feedback</a>
    </div>

    <p class="home-copyright">
        © <?php echo date('Y'); ?> Election 360. All rights reserved.
    </p>

</footer>

</body>
</html>
