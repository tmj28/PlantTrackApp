<?php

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