
<?php
/*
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

*/
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: /auth/login.php");
    exit;
}

$user_id  = (int)$_SESSION["user_id"];
$username = $_SESSION["username"];

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function verify_csrf(): void {
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        http_response_code(403);
        exit("Invalid request.");
    }
}

function h($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
}