<?php

require 'C:\xampp\htdocs\Compsec\Coursework\inc\SignUp\inc\header.php';

$request_method = strtoupper($_SERVER['REQUEST_METHOD']);

if ($request_method === 'GET') {
	// generate a token
	$_SESSION['token'] = bin2hex(random_bytes(35));
	// show the form
	require 'C:\xampp\htdocs\Compsec\Coursework\inc\SignUp\inc\RegisterForm.php';
} elseif ($request_method === 'POST') {
	// handle the form submission
	require 'C:\xampp\htdocs\Compsec\Coursework\inc\SignUp\inc\registerFormCheck.php';
	// re-display the form if the form contains errors
	if ($errors) {
		require	'C:\xampp\htdocs\Compsec\Coursework\inc\SignUp\inc\RegisterForm.php';
	}
}

require 'C:\xampp\htdocs\Compsec\Coursework\inc\SignUp\inc\footer.php';
