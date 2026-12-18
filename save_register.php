
<?php
session_start();
require_once "db.php";

if (empty($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit;
}

function backWithError($message) {
    $_SESSION['error'] = $message;
    header("Location: admin_dashboard.php#register");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: admin_dashboard.php");
    exit;
}

if (
    empty($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])
) {
    backWithError("Invalid request. Please try again.");
}

$fields = [
    'full_name', 'father_name', 'mother_name', 'voter_id',
    'gender', 'dob', 'mobile', 'document_type', 'document_number',
    'address', 'state', 'district', 'city', 'ward'
];

$data = [];

foreach ($fields as $field) {
    $data[$field] = trim($_POST[$field] ?? '');

    if ($data[$field] === '') {
        backWithError("Please fill all required fields.");
    }
}

$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if (strlen($password) < 6) {
    backWithError("Password must contain at least 6 characters.");
}

if ($password !== $confirmPassword) {
    backWithError("Password and confirm password do not match.");
}

// Validate date of birth
$date = DateTime::createFromFormat('Y-m-d', $data['dob']);

if (!$date || $date->format('Y-m-d') !== $data['dob']) {
    backWithError("Please enter a valid date of birth.");
}

if ($data['dob'] > date('Y-m-d')) {
    backWithError("Date of birth cannot be in the future.");
}

// Check duplicate Voter ID
$check = $conn->prepare(
    "SELECT id FROM users WHERE voter_id = ? LIMIT 1"
);

if (!$check) {
    backWithError("Database error while checking Voter ID.");
}

$check->bind_param("s", $data['voter_id']);
$check->execute();

if ($check->get_result()->num_rows > 0) {
    backWithError("This Voter ID is already registered.");
}

// Hash password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Save voter with complete electoral location
$sql = "INSERT INTO users
(
    full_name, father_name, mother_name, voter_id, password,
    gender, dob, mobile, address, document_type, document_number,
    state, district, city, ward, status
)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    backWithError("Database error while registering voter.");
}

$stmt->bind_param(
    "sssssssssssssss",
    $data['full_name'],
    $data['father_name'],
    $data['mother_name'],
    $data['voter_id'],
    $hashedPassword,
    $data['gender'],
    $data['dob'],
    $data['mobile'],
    $data['address'],
    $data['document_type'],
    $data['document_number'],
    $data['state'],
    $data['district'],
    $data['city'],
    $data['ward']
);

if ($stmt->execute()) {
    $_SESSION['success'] = "Voter registered successfully!";
} else {
    $_SESSION['error'] = "Registration failed. Please try again.";
}

header("Location: admin_dashboard.php#register");
exit;
?>
