<?php
session_start(); // Start session management

require 'C:\xampp\htdocs\Compsec\Coursework\vendor\autoload.php'; // Include Composer autoloader for Google2FA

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
$username = mysqli_real_escape_string($connection, htmlspecialchars($_POST['txtUsername'] ?? ''));
$password = mysqli_real_escape_string($connection, htmlspecialchars($_POST['txtPassword'] ?? ''));
$user_provided_code = mysqli_real_escape_string($connection, htmlspecialchars($_POST['txt2fa'] ?? ''));

// Required field checks
if (empty($username)) $errors[] = "Username cannot be blank.";
if (empty($password)) $errors[] = "Password cannot be blank.";
if (empty($user_provided_code)) $errors[] = "Code cannot be blank.";

$maxAttempts = 5;
$lockoutTime = 900; // 15 minutes in seconds

// Check if user is locked out
$query = "SELECT FailedAttempts, LastAttempt FROM SystemUser WHERE Username = ?";
$stmt = $connection->prepare($query);
if (!$stmt) {
    die("Prepare failed: " . $connection->error);
}
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($failedAttempts, $lastAttempt);
$stmt->fetch();
$stmt->close(); // Close this statement

// Handle NULL or empty LastAttempt
$lastAttemptTime = !empty($lastAttempt) ? strtotime($lastAttempt) : 0;

// Reset FailedAttempts if lockout period has passed
if ($failedAttempts >= $maxAttempts && (time() - $lastAttemptTime + 3600) >= $lockoutTime) {
    $stmt = $connection->prepare("UPDATE SystemUser SET FailedAttempts = 0 WHERE Username = ?");
    if (!$stmt) {
        die("Prepare failed: " . $connection->error);
    }
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->close();
}

// Check lockout conditions
if ($failedAttempts >= $maxAttempts && (time() - $lastAttemptTime + 3600) < $lockoutTime) {
    $remainingLockout = $lockoutTime - (time() - $lastAttemptTime + 3600);
    die("Your account is temporarily locked due to multiple failed login attempts. Please try again in $remainingLockout seconds.");
}



// Display errors or exit
if (!empty($errors)) {
    foreach ($errors as $error) {
        echo "<p>$error</p>";
    }
    exit;
}

// Prepared statement to check for user existence
$stmt = $connection->prepare("SELECT * FROM SystemUser WHERE Username = ?");
if (!$stmt) {
    die("Prepare failed: " . $connection->error);
}
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result(); // Use get_result() to fetch results

if ($result->num_rows > 0) {
    $userRow = $result->fetch_assoc();
    $stmt->close(); // Close this statement

    // Check if email is verified
    if ($userRow['EmailVerification'] !== 1) {
        echo "<br />Please verify your email first and then login.<br />";
        exit;
    }

    // Check if TwoFAkey exists
    $secret_key = $userRow['TwoFAkey'] ?? null;
    if (empty($secret_key)) {
        echo "Two-factor authentication is not set up for this account.";
        exit;
    }

    // Check 2FA code
    $google2fa = new \PragmaRX\Google2FA\Google2FA();
    if ($google2fa->verifyKey($secret_key, $user_provided_code)) {
        // Verify the entered password
        if (password_verify($password, $userRow['Password'])) {
            echo "<br />Please answer your security question below:<br />";
            switch ($userRow['SecurityQuestion']) {
                case "a":
                    echo "<br />What was the name of your first stuffed animal?";
                    break;
                case "b":
                    echo "<br />In what city or town did your mother and father meet?";
                    break;
                case "c":
                    echo "<br />What was the first exam you failed?";
                    break;
                case "d":
                    echo "<br />What is the middle name of your youngest child?";
                    break;
                default:
                    echo "<br />No security question found.<br />";
                    exit;
            }

            // Generate a CSRF token for the security question form
            $_SESSION['token'] = bin2hex(random_bytes(32));
            $token = $_SESSION['token'];

            // Security question form
            echo <<<HTML
<form action="SecurityQuestion/securityQuestionCheck.php" method="POST">
    <input id="Security Question Answer" name="txtSecurityQuestionAnswer" type="text" required />
    <br />
    <input type="hidden" name="username" value="$username">
    <input type="hidden" name="token" value="$token">
    <input type="submit" value="Continue">
</form>
HTML;

        } else {
            echo "Wrong Password.";
            $stmt = $connection->prepare("UPDATE SystemUser SET FailedAttempts = FailedAttempts + 1, LastAttempt = NOW() WHERE Username = ?");
            if (!$stmt) {
                die("Prepare failed: " . $connection->error);
            }
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->close();
        }
    } else {
        echo "Invalid 2FA code.";
        $stmt = $connection->prepare("UPDATE SystemUser SET FailedAttempts = FailedAttempts + 1, LastAttempt = NOW() WHERE Username = ?");
        if (!$stmt) {
            die("Prepare failed: " . $connection->error);
        }
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->close();
    }
} else {
    echo "This user was not found in our database.";
    echo "<br /><br />Not Registered Yet? Click <a href='RegisterForm.php'>HERE</a>";
}

// Close the connection
$connection->close();
?>
