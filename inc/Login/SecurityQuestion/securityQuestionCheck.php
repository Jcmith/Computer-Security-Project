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

// Sanitize and validate inputs
$errors = [];
$secAnswer = mysqli_real_escape_string($connection, htmlspecialchars($_POST['txtSecurityQuestionAnswer'] ?? ''));
$username = mysqli_real_escape_string($connection, htmlspecialchars($_POST['username'] ?? ''));

// Required field checks
if (empty($secAnswer)) $errors[] = "Answer cannot be blank.";

// Display errors or stop execution
if (!empty($errors)) {
    foreach ($errors as $error) {
        echo "<p>$error</p>";
    }
    exit;
}

// Prepared statement to check for user existence
$stmt = $connection->prepare("SELECT * FROM SystemUser WHERE Username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $userRow = $result->fetch_assoc();

    $role = $userRow ['Role'];
    
    // Verify the entered answer against the hashed answer in the database and if user, send to user site
    if (password_verify($secAnswer, $userRow['SecurityAnswer'])&& $role == "User") {
        $length = 16; // Amount of random bytes.
        $tokenKey = bin2hex(random_bytes($length)); // Secure token
       
        $_SESSION['userKeyToken'] = $tokenKey;
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $role;
        header("location: https://localhost/Compsec/Coursework/inc/RequestEvaluation");
    } 
    
    // Verify the entered answer against the hashed answer in the database and if admin sent to admin site
    if (password_verify($secAnswer, $userRow['SecurityAnswer'])&& $role == "Admin") {
        $length = 16; // Amount of random bytes.
        $tokenKey = bin2hex(random_bytes($length)); // Secure token
       
        $_SESSION['userKeyToken'] = $tokenKey;
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $role;
        header("location: https://localhost/Compsec/Coursework/inc/RequestEvaluation/inc/EvaluationListings.php");
    }
    
    
    else {
        echo "Wrong answer, please try again.";
    }
} else {
    echo "No such user found, please check the username.";
}

// Close connection
$stmt->close();
$connection->close();
?>
