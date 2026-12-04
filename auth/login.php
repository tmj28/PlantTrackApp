<?php
session_start();
require_once __DIR__ . "/../config/db.php";

$error = "";

if (isset($_SESSION["user_id"])) {
    header("Location: /index.php");
    exit;
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION["csrf_token"],
        $_POST["csrf_token"] ?? ""
    )) {
        http_response_code(403);
        exit("Invalid request.");
    }

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare(
        "SELECT user_id, username, password
         FROM users
         WHERE username = ?"
    );

    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify(
        $password,
        $user["password"]
    )) {

        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["user_id"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

        header("Location: /index.php");
        exit;

    } else {
        $error = "Invalid username or password.";
    }
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>login! · FloraDB</title>

<link rel="stylesheet" href="/assets/css/style.css">
<link rel="stylesheet" href="/assets/css/login.css">
</head>

<body class="login-page">

    <main class="login-container">

        <h1>login? :D</h1>

        <?php if ($error): ?>
            <p class="login-error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST" class="login-form">

            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

            <label>
                username:
                <input type="text"
                       name="username"
                       autocomplete="username"
                       required>
            </label>

            <label>
                password:
                <input type="password"
                       name="password"
                       autocomplete="current-password"
                       required>
            </label>

            <div class="login-actions">
                <button type="submit">log in</button>
            </div>

        </form>

        <a class="register-link" href="/auth/register.php">
            create an account
        </a>

    </main>

</body>
</html>
