<?php
// Test script to check coach API response
header("Content-Type: application/json");

// Simulate the request
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['action'] = 'coaches';

// Include the coach API
ob_start();
include 'c:\xampp\htdocs\cynergy\coach_api.php';
$output = ob_get_clean();

echo $output;
?>









