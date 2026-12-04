<?php
require_once __DIR__ . "/auth/auth.php";
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>my plants! · FloraDB</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body>
    <header class="bar">

        <a class="pill" href="index.php">my plants!</a>

        <div style="display:flex; gap:10px; align-items:center;">

            <span class="pill">
                <span class="dot"></span>
                <?= htmlspecialchars($username) ?>
            </span>

            <form method="POST" action="/auth/logout.php">

                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

                <button type="submit" class="pill">
                    logout
                </button>

            </form>

        </div>

    </header>

    <main>
        <h1>my plants!</h1>

        <div class="scene">

            <nav class="menu" aria-label="plant actions">

                <a href="/pages/add-plant.php">
                    <span class="dot"></span>add a plant
                </a>

                <a href="/pages/edit-plant.php">
                    <span class="dot"></span>edit a plant
                </a>

                <a href="/pages/delete-plant.php">
                    <span class="dot"></span>delete a plant
                </a>

                <a href="/pages/search.php">
                    <span class="dot"></span>search plants
                </a>

            </nav>

            <div class="frame">
                <!-- <img src="images/pot-happy.png" alt="Plant pot"> -->
            </div>

        </div>
    </main>
</body>
</html>