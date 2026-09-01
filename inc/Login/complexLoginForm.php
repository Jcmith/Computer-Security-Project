<?php
session_start(); // Ensure session management is active

// Generate a CSRF token for form submission
$_SESSION['token'] = bin2hex(random_bytes(32));
$token = $_SESSION['token'];

if(isset($_POST['submit'])){
    $url = 'https://www.google.com/recaptcha/api/siteverify';
    $secret = '6LdQeZgqAAAAAJGv0JHufhYDB2edNsCFTMGGHLXb';
    $response = $_POST['token_generate'];
    $remoteip = $_SERVER['REMOTE_ADDR'];

    $request = file_get_contents($url. '?secret=' .$secret. '&response=' .$response);

    $result = json_decode($request);
   // print_r($result);
   if($result->success == true){
     ?>
     <script>
        alert("Data save successfully");
        </script>
        <?php }
        else{
            ?>
            <script>
                alert("Data not saved");
                </script>
                <?php
        }
}


echo <<<HTML
<form action="inc/Login/complexLoginCheck.php" method="POST">
    <h1>Login</h1>
    <label for="username">Username</label>
    <input id="username" name="txtUsername" type="text" required />
    <br />

    <label for="password">Password</label>
    <input id="password" name="txtPassword" type="password" required />
    <br />

    <label for="Google Authenticator Code">Google Authenticator Code</label>
    <input id="Google Authenticator Code" name="txt2fa" type="text" required />
    <br />

    <input type="hidden" name="token_generate" id="token_generate">

    <input type="hidden" name="token" value="$token">

    <input type="submit" value="Login">
    <p>Not Registered Yet? Click <a href="inc/SignUp">HERE</a> to register.</p>
    <p><a href="inc/PasswordReset">Forgot your password?</a></p>
</form>
HTML;
?>
