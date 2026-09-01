<?php
session_start(); // Ensure session management is active

// Generate a CSRF token for form submission
$_SESSION['token'] = bin2hex(random_bytes(32));
$token = $_SESSION['token'];

// Database connection
$connection = new mysqli("localhost", "root", "", "SocNet");
if ($connection->connect_error) {
    die("Connection failed: " . $connection->connect_error);
}

// Get the token from the query string
$verificationToken = $_GET['token'] ?? '';
if (empty($verificationToken)) {
    die("Invalid token.");
}

// Prepared statement to check for active token existence
$stmt = $connection->prepare("SELECT Email, EmailVerificationRequested FROM SystemUser WHERE EmailVerificationToken = ?");
$stmt->bind_param("s", $verificationToken);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Invalid or expired token.");
} elseif ($result->num_rows > 1) {
    die("Duplicate token.");
} elseif ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    $emailVerificationRequested = strtotime($user['EmailVerificationRequested']);
    $currentTime = time();

    // Expiry period (24 hours)
    $expiryPeriod = 24 * 60 * 60; // 24 hours in seconds

    if (($currentTime - $emailVerificationRequested) > $expiryPeriod) {
        die("The verification link has expired.");
    } else {
        // Token is valid and within expiry period
        $stmt = $connection->prepare("UPDATE SystemUser SET EmailVerification = TRUE, EmailVerificationToken = NULL WHERE EmailVerificationToken = ?");
        $stmt->bind_param("s", $verificationToken);

        if ($stmt->execute()) {
            echo "Email verified!";
        } else {
            echo "An error occurred: " . $stmt->error;
        }
    }
}

// Close the statement and connection
$stmt->close();
$connection->close();
?>
