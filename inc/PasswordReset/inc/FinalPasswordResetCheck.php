<?php
session_start(); // Start session management

// CSRF token validation
if (!isset($_POST['token']) || $_POST['token'] !== $_SESSION['token']) {
    http_response_code(405);
    die('Invalid form submission.');
}

// Database connection
$connection = new mysqli("localhost", "root", "", "SocNet");
if ($connection->connect_error) {
    die("Connection failed: " . $connection->connect_error);
}

// Get reset token from the request
$resetToken = $_POST['resetToken'] ?? '';

if (empty($resetToken)) {
    die("Invalid or missing reset token.");
}

// Prepared statement to get username and password hash
$stmt = $connection->prepare("SELECT Username, Password FROM SystemUser WHERE PasswordResetToken = ?");
$stmt->bind_param("s", $resetToken);
$stmt->execute();
$result = $stmt->get_result();
$userRow = $result->fetch_assoc();

if (!$userRow) {
    die("Invalid or expired reset token.");
}

$username = $userRow['Username'];
$currentPasswordHash = $userRow['Password'];

// Sanitize and validate inputs
$errors = [];
$password1 = $_POST['NewPassword'] ?? '';
$password2 = $_POST['ConfirmNewPassword'] ?? '';

// Required field checks
if (empty($password1) || empty($password2)) $errors[] = "Password cannot be blank.";

// Password validation
if ($password1 !== $password2) $errors[] = "Passwords do not match.";
if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{16,255}$/', $password1)) {
    $errors[] = "Password must be at least 16 characters long and include uppercase, lowercase, and a number.";
}
if ($password1 === $username) $errors[] = "Password must be different from the username.";

// Check if new password matches the current password
if (password_verify($password1, $currentPasswordHash)) {
    $errors[] = "Must choose a different password to your current password.";
}

// Display errors or process registration
if (!empty($errors)) {
    foreach ($errors as $error) {
        echo "<p>$error</p>";
    }
    exit;
}

// Hash the new password
$passwordHash = password_hash($password1, PASSWORD_DEFAULT);

// Update the password and clear the reset token
$stmt = $connection->prepare("UPDATE SystemUser SET Password = ?, PasswordResetToken = NULL, PasswordResetRequested = NULL WHERE Username = ?");
$stmt->bind_param("ss", $passwordHash, $username);

if ($stmt->execute()) {
    echo "Password Updated!";
} else {
    echo "An error occurred: " . $stmt->error;
}

// Close the statement and connection
$stmt->close();
$connection->close();
?>
