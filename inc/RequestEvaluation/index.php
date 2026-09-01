<?php

require 'C:\xampp\htdocs\Compsec\Coursework\inc\RequestEvaluation\inc\header.php';

$request_method = strtoupper($_SERVER['REQUEST_METHOD']);

if ($request_method === 'GET') {
	// generate a token
	$_SESSION['token'] = bin2hex(random_bytes(35));
	// show the form
	require 'C:\xampp\htdocs\Compsec\Coursework\inc\RequestEvaluation\inc\EvaluationForm.php';
} elseif ($request_method === 'POST') {
	// handle the form submission
	require 'C:\xampp\htdocs\Compsec\Coursework\inc\RequestEvaluation\inc\EvaluationCheck.php';
	// send user to login if there are errors
	if ($errors) {
		require	'C:\xampp\htdocs\Compsec\Coursework\inc\Login\complexLoginForm.php';
	}
}

require 'C:\xampp\htdocs\Compsec\Coursework\inc\RequestEvaluation\inc\footer.php';
