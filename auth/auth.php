<?php

session_start();

// Check whether the user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: /auth/login.php");
    exit;
}

// Retrieve the current user's information
$user_id = $_SESSION["user_id"];
$username = $_SESSION["username"];

// Generate a security token if one does not exist
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}