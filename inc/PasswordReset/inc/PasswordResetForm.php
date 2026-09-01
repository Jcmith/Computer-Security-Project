<?php
session_start(); // Ensure session management is active

// Generate a CSRF token for form submission
$_SESSION['token'] = bin2hex(random_bytes(32));
$token = $_SESSION['token'];

echo <<<HTML
<form action="inc/PasswordResetCheck.php" method="POST">
     Forgot your password?
     <br />
    <input id="Email" name="txtEmail" type="email" required placeholder="Enter your Lovejoy email here." size="25" maxlength="25"/>
    <br />

    <input type="hidden" name="token" value="$token">

    <input type="submit" value="Send Password Reset Link To Email">
    <br />
     OR
    <p>Not Registered Yet? Click <a href="http://localhost/Compsec/Coursework/inc/SignUp">HERE</a> to register.</p>

</form>
HTML;
?>

