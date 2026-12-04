<?php
session_start();
require_once __DIR__ . "/../config/db.php";

$error = "";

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

    if ($username === "" || strlen($username) > 100) {
        $error = "Please enter a valid username.";

    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";

    } else {

        $stmt = $pdo->prepare(
            "SELECT user_id FROM users WHERE username = ?"
        );

        $stmt->execute([$username]);

        if ($stmt->fetch()) {
            $error = "Username already exists.";

        } else {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO users (username, password)
                     VALUES (?, ?)"
                );

                $stmt->execute([
                    $username,
                    $hashedPassword
                ]);

                header("Location: /auth/login.php");
                exit;

            } catch (PDOException $e) {
                if ($e->getCode() === "23000") {
                    $error = "Username already exists.";
                } else {
                    error_log($e->getMessage());
                    $error = "Registration failed. Please try again.";
                }
            }
        }
    }
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>register! · FloraDB</title>

    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/login.css">
</head>

<body class="login-page">

    <main class="login-container">

        <h1>register! :D</h1>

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
                       maxlength="100"
                       autocomplete="username"
                       required>
            </label>

            <label>
                password:
                <input type="password"
                       name="password"
                       minlength="8"
                       autocomplete="new-password"
                       required>
            </label>

            <div class="login-actions">
                <button type="submit">register</button>
            </div>

        </form>

        <a class="register-link" href="/auth/login.php">
            already have an account? log in
        </a>

    </main>

</body>
</html>