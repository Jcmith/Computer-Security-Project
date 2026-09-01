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

// Sanitize and validate user inputs
$errors = [];
$email = filter_var($_POST['txtEmail'] ?? '', FILTER_SANITIZE_EMAIL);

// Required field checks
if (empty($email)) $errors[] = "Email cannot be blank.";

// Email validation
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";


// Display errors or process registration
if (!empty($errors)) {
    foreach ($errors as $error) {
        echo "<p>$error</p>";
    }
    exit;
}

// Prepared statement to check for user existence
$stmt = $connection->prepare("SELECT * FROM SystemUser WHERE Email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

// Prepared statement to check for active token existence
$stmt = $connection->prepare("SELECT PasswordResetRequested FROM SystemUser WHERE Email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result1 = $stmt->get_result();

if ($result->num_rows === 0){
    echo "This email was not found in our database";
    exit;
}

if (!empty($result1)){
$user = $result1->fetch_assoc();
$passwordResetRequested = strtotime($user['PasswordResetRequested']);
$currentTime = time();

// Expiry period (1 hours)
$expiryPeriod = 60 * 60; // 1 hour in seconds

if (($currentTime - $passwordResetRequested) < $expiryPeriod) {
    echo "This account already has an active password reset request, please use the email sent to reset your password.";
    exit;    
}
}

echo "An Email has been sent to you, please open the link in the email to reset your password.";

$length = 16; // Amount of random bytes.
$token = bin2hex(random_bytes($length)); // Secure token
$time = date("Y-m-d H:i:s");

$stmt = $connection->prepare("UPDATE SystemUser SET PasswordResetToken = ?, PasswordResetRequested = ? WHERE Email =?");
$stmt->bind_param("sss", $token, $time, $email);

if ($stmt->execute()) {
    
$resetLink = "http://localhost/Compsec/Coursework/inc/PasswordReset/inc/FinalPasswordResetForm.php?token=" . urlencode($token);

$to_email = "$email";
$subject = "Lovejoy Password Reset Request";
$body = "We have recived an password reset request, please ignore this if this wasn't requested by you or contact our support if you have any concerns.

If you did request a password reset, please follow this link to reset your password:
$resetLink

This link will expire in 1 hour.";
$headers = "From: Lovejoy123@gmail.com";

if(mail($to_email, $subject, $body, $headers)){
    
}
else{
    echo "Email sending failed...";
}
 } else {
     echo "An error occurred: " . $stmt->error;
 }



// Close the statement and connection
$stmt->close();
$connection->close();
?>