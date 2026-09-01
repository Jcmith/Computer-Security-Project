<?php

$to_email = "mojs1010@gmail.com";
$subject = "Lovejoy Password Reset Request";
$body = "We have recived an password reset request, please ignore this if this wasn't requested by you or contact our support if you have any concerns.
If it was, please follow this link to reset your password.";
$headers = "From: mojs1010@gmail.com";

if(mail($to_email, $subject, $body, $headers)){
    echo "Email successfully sent to " .$to_email."...";
}
else{
    echo "Email sending failed...";
}

?> 