<?php
session_start(); // Start session management

// CSRF token validation
if (!isset($_POST['token']) || $_POST['token'] !== $_SESSION['token']) {
    http_response_code(405);
    die('Invalid form submission.');
}

if(!isset($_SESSION['userKeyToken'])){
    header("location: https://localhost/Compsec/Coursework/");
}

// Database connection
$connection = new mysqli("localhost", "root", "", "SocNet");
if ($connection->connect_error) {
    die("Connection failed: " . $connection->connect_error);
}

// Sanitize and validate user inputs
$errors = [];
$username = $_SESSION['username'];
$contact = trim($_POST['contactMethod'] ?? '');
$object = trim($_POST['Object'] ?? '');
$fileName = basename($_FILES['fileToUpload']['name']);
$sanitizedFileName = preg_replace("/[^a-zA-Z0-9\._-]/", "_", $fileName); // Replace invalid characters with an underscore
$dirName = "uploadedfile";
$file = $dirName . $sanitizedFileName;

// Required field checks
if (empty($object)) $errors[] = "Description cannot be blank.";
if (isset($_FILES['fileToUpload']) && $_FILES['fileToUpload']['error'] === UPLOAD_ERR_NO_FILE) {
    $errors[] = "No file was uploaded. Please select a file to upload.";
}

// Email validation
if (!in_array($contact, ["Phone", "Email"])) {
    $errors[] = "Invalid contact format";
}

// Display errors or process registration
if (!empty($errors)) {
    foreach ($errors as $error) {
        echo "<p>$error</p>";
    }
    exit;
}

$target_dir = 'C:\xampp\htdocs\Compsec\Coursework\inc\RequestEvaluation\inc\FileUpload\uploadedfile';
$target_file = $target_dir . basename($_FILES["fileToUpload"]["name"]);
$uploadOk = 1;
$imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
// Check if image file is a actual image or fake imaqge
if(isset($_POST["submit"])) {
  $check = getimagesize($_FILES["fileToUpload"]["tmp_name"]);
  if($check !== false) {
    echo " File is an image - " . $check["mime"] . ".";
    $uploadOk = 1;
  } else {
    echo "File is not an image. ";
    $uploadOk = 0;
  }

  // Check if file already exists
if (file_exists($target_file)) {
    echo " Sorry, file already exists.";
    $uploadOk = 0;
  }

  // Check file size
if ($_FILES["fileToUpload"]["size"] > 500000) {
    echo " Sorry, your file is too large.";
    $uploadOk = 0;
  }

  // Allow certain file formats
if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg"
&& $imageFileType != "gif" ) {
  echo "Sorry, only JPG, JPEG, PNG & GIF files are allowed.";
  $uploadOk = 0;
}

// Check if $uploadOk is set to 0 by an error
if ($uploadOk == 0) {
    echo " Sorry, your file was not uploaded.";
    exit;
  // if everything is ok, try to upload file
  } else {
    if (move_uploaded_file($_FILES["fileToUpload"]["tmp_name"], $target_file)) {
      echo " The file ". htmlspecialchars( basename( $_FILES["fileToUpload"]["name"])). " has been uploaded.";
    } else {
      echo " Sorry, there was an error uploading your file.";
      exit;
    }
  }
}

$stmt = $connection->prepare("INSERT INTO objectevaluation (Username, ContactMethod, ObjectDescription, FileName) 
    VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $username, $contact, $object, $file);

if ($stmt->execute()){
   echo "<br/> Evaluation Submitted";
}
else{
    echo "An error occurred: " . $stmt->error;
}



// Close the statement and connection
$stmt->close();
$connection->close();
?>