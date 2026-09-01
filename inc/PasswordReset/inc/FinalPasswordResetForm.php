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
$resetToken = $_GET['token'] ?? '';
if (empty($resetToken)) {
    die("Invalid token.");
}

// Prepared statement to check for active token existence
$stmt = $connection->prepare("SELECT Email, PasswordResetRequested FROM SystemUser WHERE PasswordResetToken = ?");
$stmt->bind_param("s", $resetToken);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0){
    die("Invalid or expired token.");
}
elseif ($result->num_rows > 1){
    die("Duplicate token.");
}
elseif ($result->num_rows === 1){
    
$user = $result->fetch_assoc();
$passwordResetRequested = strtotime($user['PasswordResetRequested']);
$currentTime = time();

// Expiry period (1 hours)
$expiryPeriod = 60 * 60; // 1 hour in seconds

if (($currentTime - $passwordResetRequested) > $expiryPeriod) {
    die("The password reset link has expired. Please request a new one.");
}

// Token is valid and within expiry period
else {
echo <<<HTML
<form action="FinalPasswordResetCheck.php" method="POST">
    New Password 
    <br />
    <input id="NewPassword" name="NewPassword" type="password" required  size="25"/>
    <br />
    Confirm New Password 
    <br />
    <input id="ConfirmNewPassword" name="ConfirmNewPassword" type="password" required  size="25"/>
    <br />

    <input type="hidden" name="token" value="$token">
    <input type="hidden" name="resetToken" value="$resetToken">

    <input type="submit" value="Reset Password">
   
HTML;
}
}
// Close the statement and connection
$stmt->close();
$connection->close();
?>

