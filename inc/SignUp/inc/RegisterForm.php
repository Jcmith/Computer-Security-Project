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
   if($result->succes == true){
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
<form action="inc/registerFormCheck.php" method="POST">
    <h1>Please register your details below:</h1>
    <pre>
Type in your Forename:
<input name="txtForename" type="text" required />

Type in your Surname:
<input name="txtSurname" type="text" required />

Type in your Username:
<input name="txtUsername" type="text" required />

Type in your Email address:
<input name="txtEmail1" type="email" required />

Type in your Email address again:
<input name="txtEmail2" type="email" required />

Type in your Nationality:
<input name="txtNationality" type="text" required />

Type in your Mobile Number:
<input name="txtPhone" type="tel" required pattern="\d{10,14}" placeholder="10 to 14 digits" />

Type in your Password:
<input name="txtPassword1" type="password" required> 

At least 16 characters, including uppercase, lowercase, and numbers.<br/>   
(Recommended)
When creating a password for your account, choose a unique and strong password by including a mix of uppercase and lowercase letters, numbers, and special characters.<br/>Please avoid using easily guessable information like your name or birthdate.<br/>Consider using a password manager to store and generate complex passwords.

Type in your Password Again:
<input name="txtPassword2" type="password" required />
    </pre>
    <label for="cars">Choose a security question: <br/></label>

<select name="secQuestion" id="question" type ="text" required>
  <option value="a">What was the name of your first stuffed animal?</option>
  <option value="b">In what city or town did your mother and father meet?</option>
  <option value="c">What was the first exam you failed?</option>
  <option value="d">What is the middle name of your youngest child?</option>
</select>   
<br/><br/>
Security question answer: <br/>
<input name="secAnswer" type="text" required />
<br/><br/>
<input type="hidden" name="token" value="$token">
<input type="hidden" name="token_generate" id="token_generate">
<br/><input type="submit" value="Register">
    </pre>
</form>
HTML;
?>
