<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: /auth/login.php");
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user_id = (int)$_SESSION["user_id"];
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