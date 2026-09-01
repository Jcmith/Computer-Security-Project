<?php
session_start(); // Ensure session management is active

// Generate a CSRF token for form submission
$_SESSION['token'] = bin2hex(random_bytes(32));
$token = $_SESSION['token'];

if(!isset($_SESSION['userKeyToken'])){
    header("location: https://localhost/Compsec/Coursework/");
}

// Database connection
$connection = new mysqli("localhost", "root", "", "SocNet");
if ($connection->connect_error) {
    die("Connection failed: " . $connection->connect_error);
}


echo <<<HTML
<style>
* {
  box-sizing: border-box;
}

input[type=text], select, textarea {
  width: 100%;
  padding: 12px;
  border: 1px solid #ccc;
  border-radius: 4px;
  resize: vertical;
}

label {
  padding: 12px 12px 12px 0;
  display: inline-block;
}

input[type=submit] {
  background-color: #04AA6D;
  color: white;
  padding: 12px 20px;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  float: right;
}

input[type=submit]:hover {
  background-color: #45a049;
}

.container {
  border-radius: 5px;
  background-color: #f2f2f2;
  padding: 20px;
}

.col-25 {
  float: left;
  width: 25%;
  margin-top: 6px;
}

.col-75 {
  float: left;
  width: 75%;
  margin-top: 6px;
}

/* Clear floats after the columns */
.row::after {
  content: "";
  display: table;
  clear: both;
}

/* Responsive layout - when the screen is less than 600px wide, make the two columns stack on top of each other instead of next to each other */
@media screen and (max-width: 600px) {
  .col-25, .col-75, input[type=submit] {
    width: 100%;
    margin-top: 0;
  }
}
</style>
</head>
<body>

<h2>Request Evaluation Form</h2>
<p></p>

<button type="button" onclick="window.location.href='inc/Logout.php'">Logout</button>

<div class="container">
<form action="inc/EvaluationCheck.php" method="post" enctype="multipart/form-data">
  <div class="row">
    <div class="col-25">
      <label for="ContactMethod">Contact Method</label>
    </div>
    <div class="col-75">
      <select id="contactMethod" name="contactMethod">
        <option value="Phone">Phone</option>
        <option value="Email">Email</option>
      </select>
    </div>
  </div>
  <div class="row">
    <div class="col-25">
      <label for="subject">Details of object</label>
    </div>
    <div class="col-75">
      <textarea id="Object" name="Object" placeholder="Please list the details about your object." style="height:200px" required></textarea>
    </div>
  </div>
  <br>
  <div class="row">
    
  </div>
  <br>
  <br>
  Select file to upload:
  <input type="file" name="fileToUpload" id="fileToUpload" required>
  (Only JPG, JPEG, PNG & GIF)
  <input type="hidden" name="token" value="$token">
  <input type="submit" value="submit" name="submit">
  </form>
</div>
HTML;

// Close the statement and connection
//$stmt->close();
$connection->close();
?>

