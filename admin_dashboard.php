
<?php
session_start();
require_once "db.php";

if (empty($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit;
}

date_default_timezone_set("Asia/Kolkata");

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$success = $_SESSION['success'] ?? "";
$error = $_SESSION['error'] ?? "";
unset($_SESSION['success'], $_SESSION['error']);

$totalVoters = 0;
$votedVoters = 0;
$pendingVoters = 0;
$totalCandidates = 0;

$result = $conn->query("SELECT COUNT(*) AS total FROM users");
if ($result) $totalVoters = (int)$result->fetch_assoc()['total'];

$result = $conn->query("SELECT COUNT(*) AS total FROM users WHERE status = 1");
if ($result) $votedVoters = (int)$result->fetch_assoc()['total'];

$pendingVoters = max(0, $totalVoters - $votedVoters);

$result = $conn->query("SELECT COUNT(*) AS total FROM candidates");
if ($result) $totalCandidates = (int)$result->fetch_assoc()['total'];

$positions = [];
$result = $conn->query("SELECT id, position_name, description FROM positions ORDER BY id");
if ($result) {
    while ($row = $result->fetch_assoc()) $positions[] = $row;
}

$settings = [];
$result = $conn->query("SELECT * FROM election_settings WHERE id = 1 LIMIT 1");
if ($result) $settings = $result->fetch_assoc() ?: [];

$search = trim($_GET['search'] ?? "");
$stateFilter = trim($_GET['state'] ?? "");
$districtFilter = trim($_GET['district'] ?? "");
$cityFilter = trim($_GET['city'] ?? "");
$wardFilter = trim($_GET['ward'] ?? "");

$sql = "SELECT id, full_name, voter_id, mobile, state, district, city, ward, status
        FROM users WHERE 1=1";

$params = [];
$types = "";

if ($search !== "") {
    $sql .= " AND (full_name LIKE ? OR voter_id LIKE ? OR mobile LIKE ?)";
    $term = "%".$search."%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $types .= "sss";
}

foreach ([
    'state' => $stateFilter,
    'district' => $districtFilter,
    'city' => $cityFilter,
    'ward' => $wardFilter
] as $column => $value) {
    if ($value !== "") {
        $sql .= " AND $column LIKE ?";
        $params[] = "%".$value."%";
        $types .= "s";
    }
}

$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$voters = $stmt->get_result();

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard | Election 360</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    --bg: #080d12;
    --panel: rgba(18, 29, 34, 0.88);
    --panel-light: rgba(27, 43, 47, 0.85);
    --green: #b6ff45;
    --cyan: #42e8dc;
    --text: #edf7f2;
    --muted: #91a6a0;
    --border: rgba(182, 255, 69, 0.15);
}

body {
    font-family: Arial, sans-serif;
    background: var(--bg);
    background-image:
        radial-gradient(circle at 80% 10%, rgba(66,232,220,.09), transparent 30%),
        radial-gradient(circle at 10% 90%, rgba(182,255,69,.07), transparent 30%);
    color: var(--text);
}

.sidebar {
    position: fixed;
    left: 0;
    top: 0;
    width: 245px;
    height: 100vh;
    background: rgba(10, 18, 22, .96);
    border-right: 1px solid var(--border);
    color: white;
    padding: 25px 18px;
    box-shadow: 5px 0 25px rgba(0,0,0,.3);
    overflow-y: auto;
}

.brand {
    font-size: 23px;
    font-weight: 800;
    margin-bottom: 8px;
    color: var(--text);
}

.brand span {
    color: var(--green);
}

.sidebar small {
    color: var(--muted);
}

.nav {
    margin-top: 38px;
}

.nav a {
    display: block;
    padding: 13px 14px;
    margin: 7px 0;
    color: #c3d2cd;
    text-decoration: none;
    border-radius: 9px;
    transition: .25s;
}

.nav a:hover,
.nav a.active {
    background: rgba(182,255,69,.12);
    color: var(--green);
    border: 1px solid var(--border);
    box-shadow: 0 0 14px rgba(182,255,69,.08);
}

.logout {
    position: absolute;
    bottom: 25px;
    left: 18px;
    right: 18px;
    background: #a8323e !important;
    text-align: center;
    color: white !important;
}

.main {
    margin-left: 245px;
    padding: 28px;
    max-width: 1600px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.topbar h1 {
    font-size: 27px;
    color: var(--text);
}

.topbar p {
    color: var(--muted);
    margin-top: 5px;
}

.admin-tag {
    background: var(--panel);
    border: 1px solid var(--border);
    color: var(--green);
    padding: 11px 16px;
    border-radius: 10px;
    box-shadow: 0 0 18px rgba(182,255,69,.06);
}

.stats {
    display: grid;
    grid-template-columns: repeat(4,1fr);
    gap: 17px;
    margin-bottom: 25px;
}

.stat,
.panel {
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 21px;
    box-shadow: 0 8px 25px rgba(0,0,0,.22);
    backdrop-filter: blur(12px);
}

.stat {
    transition: .25s;
}

.stat:hover {
    transform: translateY(-3px);
    border-color: rgba(66,232,220,.4);
    box-shadow: 0 0 20px rgba(66,232,220,.08);
}

.stat p {
    color: var(--muted);
    font-size: 13px;
    margin-bottom: 12px;
}

.stat h2 {
    font-size: 29px;
    color: var(--green);
}

.panel {
    margin-bottom: 23px;
}

.panel h2 {
    font-size: 19px;
    margin-bottom: 18px;
    color: var(--cyan);
}

.alert {
    padding: 13px 16px;
    border-radius: 9px;
    margin-bottom: 18px;
}

.success {
    background: rgba(35,180,100,.13);
    color: #72efa8;
    border: 1px solid rgba(35,180,100,.3);
}

.error {
    background: rgba(255,70,80,.12);
    color: #ff9299;
    border: 1px solid rgba(255,70,80,.3);
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(3,1fr);
    gap: 14px;
}

.field label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 7px;
    color: #c3d2cd;
}

.field input,
.field select {
    width: 100%;
    padding: 11px;
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 8px;
    background: #101b20;
    color: var(--text);
    font-size: 14px;
}

.field input:focus,
.field select:focus {
    outline: none;
    border-color: var(--green);
    box-shadow: 0 0 10px rgba(182,255,69,.12);
}

.field input::placeholder {
    color: #71847d;
}

.section-label {
    grid-column: 1/-1;
    font-weight: bold;
    color: var(--green);
    border-bottom: 1px solid var(--border);
    padding-bottom: 8px;
    margin-top: 5px;
}

.btn {
    border: 0;
    background: var(--green);
    color: #101810;
    padding: 12px 19px;
    border-radius: 8px;
    font-weight: bold;
    cursor: pointer;
    transition: .2s;
}

.btn:hover {
    background: var(--cyan);
    box-shadow: 0 0 15px rgba(66,232,220,.25);
}

.form-actions {
    grid-column: 1/-1;
    margin-top: 5px;
}

.position-grid {
    display: grid;
    grid-template-columns: repeat(4,1fr);
    gap: 12px;
}

.position {
    padding: 15px;
    border: 1px solid var(--border);
    border-radius: 10px;
    background: var(--panel-light);
}

.position strong {
    display: block;
    color: var(--green);
    margin-bottom: 5px;
}

.position small {
    color: var(--muted);
}

.filter-grid {
    display: grid;
    grid-template-columns: repeat(5,1fr);
    gap: 10px;
    margin-bottom: 14px;
}

.filter-grid input {
    min-width: 0;
    padding: 10px;
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 8px;
    background: #101b20;
    color: white;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th,
td {
    text-align: left;
    padding: 12px 10px;
    border-bottom: 1px solid rgba(255,255,255,.08);
    font-size: 13px;
}

th {
    background: rgba(182,255,69,.08);
    color: var(--green);
}

td {
    color: #d5e2dc;
}

.status {
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.status.yes {
    background: rgba(35,180,100,.15);
    color: #72efa8;
}

.status.no {
    background: rgba(255,190,50,.13);
    color: #ffd36a;
}

.muted {
    color: var(--muted);
}

.settings-grid {
    display: grid;
    grid-template-columns: repeat(3,1fr);
    gap: 14px;
}

.settings-grid div {
    background: var(--panel-light);
    border: 1px solid var(--border);
    padding: 13px;
    border-radius: 9px;
}

.settings-grid small {
    display: block;
    color: var(--muted);
    margin-bottom: 5px;
}

@media(max-width:1050px) {
    .stats {
        grid-template-columns: repeat(2,1fr);
    }

    .form-grid {
        grid-template-columns: repeat(2,1fr);
    }

    .position-grid {
        grid-template-columns: repeat(2,1fr);
    }

    .filter-grid {
        grid-template-columns: repeat(2,1fr);
    }
}

@media(max-width:700px) {
    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
        padding: 17px;
    }

    .nav {
        margin-top: 15px;
        display: flex;
        flex-wrap: wrap;
    }

    .nav a {
        padding: 9px;
        margin: 3px;
    }

    .logout {
        position: static;
        margin-top: 10px;
    }

    .main {
        margin: 0;
        padding: 15px;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .stats {
        grid-template-columns: repeat(2,1fr);
    }

    .form-grid,
    .settings-grid {
        grid-template-columns: 1fr;
    }

    .position-grid {
        grid-template-columns: 1fr 1fr;
    }
}
</style>
</head>

<body>

<aside class="sidebar">
    <div class="brand">ELECTION <span>360</span></div>
    <small>Administration Portal</small>

    <nav class="nav">
        <a class="active" href="admin_dashboard.php">Dashboard</a>
        <a href="#register">Register Voter</a>
        <a href="#voters">Voter Records</a>
        <a href="admin_elections.php">Manage Elections</a>
        <a href="#positions">Election Positions</a>
        <a href="#settings">Election Details</a>
        <a href="admin_candidates.php">Candidate Management</a>
        <a href="admin_results.php">Result Management</a>
        <a href="index.php">View Website</a>
    </nav>

    <a class="nav logout" href="admin_logout.php">Logout</a>
</aside>

<main class="main">

    <header class="topbar">

        <div>
            <a href="index.php"
               style="display:inline-block;padding:11px 20px;background:rgba(255,255,255,0.08);color:white;text-decoration:none;border:1px solid rgba(255,255,255,0.2);border-radius:8px;font-weight:bold;margin-bottom:15px;">
                ← Back to Home
            </a>

            <h1>Admin Dashboard</h1>
            <p>Manage voters and monitor your election system.</p>
        </div>

        <div class="admin-tag">
            Administrator &nbsp; | &nbsp; <?= date("d M Y") ?>
        </div>

    </header>

    <?php if ($success): ?>
        <div class="alert success"><?= h($success) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert error"><?= h($error) ?></div>
    <?php endif; ?>

    <section class="stats">
        <div class="stat">
            <p>Total Registered Voters</p>
            <h2><?= $totalVoters ?></h2>
        </div>

        <div class="stat">
            <p>Previously Marked Voted</p>
            <h2><?= $votedVoters ?></h2>
        </div>

        <div class="stat">
            <p>Pending / Not Marked</p>
            <h2><?= $pendingVoters ?></h2>
        </div>

        <div class="stat">
            <p>Total Candidates</p>
            <h2><?= $totalCandidates ?></h2>
        </div>
    </section>

    <section class="panel" id="register">
        <h2>Register New Voter</h2>

        <form action="save_register.php" method="POST" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">

            <div class="section-label">Personal Information</div>

            <div class="field">
                <label>Full Name *</label>
                <input name="full_name" required maxlength="100">
            </div>

            <div class="field">
                <label>Father's Name *</label>
                <input name="father_name" required maxlength="100">
            </div>

            <div class="field">
                <label>Mother's Name *</label>
                <input name="mother_name" required maxlength="100">
            </div>

            <div class="field">
                <label>Voter ID *</label>
                <input name="voter_id" required maxlength="50">
            </div>

            <div class="field">
                <label>Gender *</label>
                <select name="gender" required>
                    <option value="">Select gender</option>
                    <option>Male</option>
                    <option>Female</option>
                    <option>Other</option>
                </select>
            </div>

            <div class="field">
                <label>Date of Birth *</label>
                <input type="date" name="dob" required max="<?= date('Y-m-d') ?>">
            </div>

            <div class="field">
                <label>Mobile Number *</label>
                <input name="mobile" required maxlength="20">
            </div>

            <div class="field">
                <label>Document Type *</label>
                <select name="document_type" required>
                    <option value="">Select document</option>
                    <option>Aadhaar Card</option>
                    <option>Voter ID Card</option>
                    <option>Driving Licence</option>
                    <option>Passport</option>
                    <option>Other</option>
                </select>
            </div>

            <div class="field">
                <label>Document Number *</label>
                <input name="document_number" required maxlength="100">
            </div>

            <div class="field" style="grid-column:1/-1">
                <label>Full Address *</label>
                <input name="address" required>
            </div>

            <div class="section-label">Electoral Area</div>

            <div class="field">
                <label>State *</label>
                <input name="state" required maxlength="100">
            </div>

            <div class="field">
                <label>District *</label>
                <input name="district" required maxlength="100">
            </div>

            <div class="field">
                <label>City *</label>
                <input name="city" required maxlength="100">
            </div>

            <div class="field">
                <label>Ward *</label>
                <input name="ward" required maxlength="100">
            </div>

            <div class="section-label">Account Password</div>

            <div class="field">
                <label>Password *</label>
                <input type="password" name="password" required minlength="6">
            </div>

            <div class="field">
                <label>Confirm Password *</label>
                <input type="password" name="confirm_password" required minlength="6">
            </div>

            <div class="form-actions">
                <button class="btn" type="submit">Register Voter</button>
            </div>
        </form>
    </section>

    <section class="panel" id="voters">
        <h2>Registered Voters</h2>

        <form method="GET" class="filter-grid">
            <input name="search" placeholder="Name / Voter ID / Mobile" value="<?= h($search) ?>">
            <input name="state" placeholder="State" value="<?= h($stateFilter) ?>">
            <input name="district" placeholder="District" value="<?= h($districtFilter) ?>">
            <input name="city" placeholder="City" value="<?= h($cityFilter) ?>">
            <input name="ward" placeholder="Ward" value="<?= h($wardFilter) ?>">

            <button class="btn" type="submit">Search / Filter</button>

            <a class="btn"
               style="text-decoration:none;text-align:center;background:#66788d"
               href="admin_dashboard.php">
                Reset
            </a>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Voter ID</th>
                        <th>Mobile</th>
                        <th>State</th>
                        <th>District</th>
                        <th>City</th>
                        <th>Ward</th>
                        <th>Legacy Status</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($voters->num_rows > 0): ?>

                    <?php while ($v = $voters->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int)$v['id'] ?></td>
                        <td><?= h($v['full_name']) ?></td>
                        <td><?= h($v['voter_id']) ?></td>
                        <td><?= h($v['mobile']) ?></td>
                        <td><?= h($v['state'] ?: 'Not added') ?></td>
                        <td><?= h($v['district'] ?: 'Not added') ?></td>
                        <td><?= h($v['city'] ?: 'Not added') ?></td>
                        <td><?= h($v['ward'] ?: 'Not added') ?></td>
                        <td>
                            <span class="status <?= $v['status'] ? 'yes' : 'no' ?>">
                                <?= $v['status'] ? 'Old voted flag' : 'Not marked' ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="muted">No voters found.</td>
                    </tr>

                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <p class="muted" style="margin-top:12px;font-size:12px">
            Note: Legacy Status is an old system field. Position-wise voting status is handled separately.
        </p>
    </section>

    <section class="panel" id="positions">
        <h2>Election Positions</h2>

        <div class="position-grid">
            <?php foreach ($positions as $position): ?>
                <div class="position">
                    <strong><?= h($position['position_name']) ?></strong>
                    <small><?= h($position['description'] ?? '') ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="panel" id="settings">
        <h2>Election Details</h2>

        <?php if ($settings): ?>

            <div class="settings-grid">
                <div>
                    <small>Election Name</small>
                    <strong><?= h($settings['election_name']) ?></strong>
                </div>

                <div>
                    <small>State</small>
                    <strong><?= h($settings['state'] ?: 'Not configured') ?></strong>
                </div>

                <div>
                    <small>District</small>
                    <strong><?= h($settings['district'] ?: 'Not configured') ?></strong>
                </div>

                <div>
                    <small>City</small>
                    <strong><?= h($settings['city'] ?: 'Not configured') ?></strong>
                </div>

                <div>
                    <small>Ward</small>
                    <strong><?= h($settings['ward'] ?: 'All / Not configured') ?></strong>
                </div>

                <div>
                    <small>Voting Schedule</small>
                    <strong>
                        <?= h(($settings['start_date'] ?: 'Not set').' '.($settings['start_time'] ?: '')) ?>
                        –
                        <?= h(($settings['end_date'] ?: 'Not set').' '.($settings['end_time'] ?: '')) ?>
                    </strong>
                </div>

                <div>
                    <small>Result Declaration</small>
                    <strong>
                        <?= h(($settings['result_date'] ?: 'Not set').' '.($settings['result_time'] ?: '')) ?>
                    </strong>
                </div>
            </div>

            <p class="muted" style="margin-top:12px">
                Manage election schedules using the Manage Elections section.
            </p>

        <?php else: ?>

            <p class="muted">Election settings record is not available yet.</p>

        <?php endif; ?>
    </section>

</main>
</body>
</html>
