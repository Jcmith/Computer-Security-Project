<?php
session_start(); // Start session management

require 'C:\xampp\htdocs\Compsec\Coursework\vendor\autoload.php'; // Include Composer autoloader for Google2FA

use PragmaRX\Google2FA\Google2FA;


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

// Sanitise and validate inputs
$errors = [];
$forename = trim($_POST['txtForename'] ?? '');
$surname = trim($_POST['txtSurname'] ?? '');
$username = trim($_POST['txtUsername'] ?? '');
$email1 = filter_var($_POST['txtEmail1'] ?? '', FILTER_SANITIZE_EMAIL);
$email2 = filter_var($_POST['txtEmail2'] ?? '', FILTER_SANITIZE_EMAIL);
$nationality = trim($_POST['txtNationality'] ?? '');
$phoneNum = preg_replace('/\D/', '', $_POST['txtPhone'] ?? '');
$password1 = $_POST['txtPassword1'] ?? '';
$password2 = $_POST['txtPassword2'] ?? '';
$secQuestion = trim($_POST['secQuestion'] ?? '');
$secAnswer = trim($_POST['secAnswer'] ?? '');

// Required field checks
if (empty($forename)) $errors[] = "Forename cannot be blank.";
if (empty($surname)) $errors[] = "Surname cannot be blank.";
if (empty($username)) $errors[] = "Username cannot be blank.";
if (empty($email1) || empty($email2)) $errors[] = "Email cannot be blank.";
if (empty($nationality)) $errors[] = "Nationality cannot be blank.";
if (empty($phoneNum)) $errors[] = "Phone number cannot be blank.";
if (empty($password1) || empty($password2)) $errors[] = "Password cannot be blank.";
if (empty($secAnswer)) $errors[] = "Security question answer cannot be blank.";

// Email validation
if (!filter_var($email1, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";
if ($email1 !== $email2) $errors[] = "Emails do not match.";

// Phone number validation
if (!preg_match('/^\d{10,14}$/', $phoneNum)) $errors[] = "Phone number must be between 10 and 14 digits.";

// Password validation
if ($password1 !== $password2) $errors[] = "Passwords do not match.";
if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{16,255}$/', $password1)) {
    $errors[] = "Password must be at least 16 characters long and include uppercase, lowercase, and a number.";
}
if ($password1 === $username) $errors[] = "Password must be different from the username.";

// Check for existing username, email, and phone number
$stmt = $connection->prepare("SELECT COUNT(*) FROM SystemUser WHERE Username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($count);
$stmt->fetch();
$stmt->close();

if ($count > 0) $errors[] = "The username is already taken.";

$stmt = $connection->prepare("SELECT COUNT(*) FROM SystemUser WHERE Email = ?");
$stmt->bind_param("s", $email1);
$stmt->execute();
$stmt->bind_result($count);
$stmt->fetch();
$stmt->close();

if ($count > 0) $errors[] = "This email is already in use.";

$stmt = $connection->prepare("SELECT COUNT(*) FROM SystemUser WHERE PhoneNumber = ?");
$stmt->bind_param("s", $phoneNum);
$stmt->execute();
$stmt->bind_result($count);
$stmt->fetch();
$stmt->close();

if ($count > 0) $errors[] = "This phone number is already in use.";

// Display errors or process registration
if (!empty($errors)) {
    foreach ($errors as $error) {
        echo "<p>$error</p>";
    }
    exit;
}

// Hash password and insert into the database
$passwordHash = password_hash($password1, PASSWORD_DEFAULT);
// Hash security question answer and insert into the database
$secAnswerHash = password_hash($secAnswer, PASSWORD_DEFAULT);
$google2fa = new Google2FA();
$secret = $google2fa->generateSecretKey();
// Storing the key in the database
$stmt = $connection->prepare("INSERT INTO SystemUser (Username, Password, Forename, Surname, Email, Nationality, PhoneNumber, SecurityQuestion, SecurityAnswer, TwoFAkey) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssssssssss", $username, $passwordHash, $forename, $surname, $email1, $nationality, $phoneNum, $secQuestion, $secAnswerHash, $secret);

if ($stmt->execute()){
    echo "Registration successful, please verify your email and then scan the Google Authenticator QR code to gain access to the website!
    (If the image doesn't show your key is .$secret. <br/>'";
    
    $app_name = 'Lovejoy';
    $username = 'Jcmit';
    
    $otpauthUrl = sprintf(
        'otpauth://totp/%s:%s?secret=%s&issuer=%s',
        urlencode($app_name),
        urlencode($username),
        $secret,
        urlencode($app_name)
    );
    
    $image_url = 'https://chart.googleapis.com/chart?cht=qr&chs=300x300&chl=' . urlencode($otpauthUrl);
    
    echo '<img src="' . $image_url . '" />';
}
    


    $length = 16; // Amount of random bytes.
    $token = bin2hex(random_bytes($length)); // Secure token
    $time = date("Y-m-d H:i:s");
    

    $stmt = $connection->prepare("UPDATE SystemUser SET EmailVerificationToken = ?, EmailVerificationRequested = ? WHERE Email =?");
    $stmt->bind_param("sss", $token, $time, $email1);

    if ($stmt->execute()){

    $verifyLink = "http://localhost/Compsec/Coursework/inc/SignUp/inc/emailVerification.php?token=" . urlencode($token);

    $to_email = "$email1";
    $subject = "Lovejoy Email Verification";
    $body = "Please verify your email by following this link:
    $verifyLink
    This link will expire in 24 hours.";
    $headers = "From: Lovejoy123@gmail.com";
    
    if(mail($to_email, $subject, $body, $headers)){
        
    }
    else{
        echo "Email sending failed...";
    }

} else {
    echo "An error occurred: " . $stmt->error;
 }

$stmt->close();
$connection->close();
?>
