<?php
/*
session_start();

// Verify that the logout request is valid
if (
    $_SERVER["REQUEST_METHOD"] !== "POST" ||
    empty($_SESSION["csrf_token"]) ||
    !hash_equals(
        $_SESSION["csrf_token"],
        $_POST["csrf_token"] ?? ""
    )
) {
    http_response_code(403);
    exit("Invalid request.");
}

// Clear session variables
$_SESSION = [];

// Remove the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Return to the login page
header("Location: /auth/login.php");
exit;
*/

session_start();

if ($_SERVER["REQUEST_METHOD"] === "POST"
    && hash_equals($_SESSION["csrf_token"] ?? "", $_POST["csrf_token"] ?? "")) {
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), "", time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
    session_destroy();
}

header("Location: /auth/login.php");
exit;