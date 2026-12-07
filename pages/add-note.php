
<?php
require_once __DIR__ . "/../auth/auth.php";
require_once __DIR__ . "/../config/db.php";

// Process the form when the user submits it
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf();

    $name = trim($_POST["name"] ?? "");
    $content = trim($_POST["content"] ?? "");

    if ($name !== "" && $content !== "") {

        // Combine the note name and content
        $note_info = $name . "\n" . $content;

        // Insert a new note associated with the logged-in user
        $sql = "INSERT INTO notes (
                    note_info,
                    note_date,
                    user_ID
                )
                VALUES (?, CURDATE(), ?)";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$note_info, $user_id]);

        // Redirect after successfully adding the note
        header("Location: /pages/notes.php");
        exit;
    }
}
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>notes · FloraDB</title>

    <link href="https://fonts.googleapis.com/css2?family=Courier+Prime:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/styles.css">
</head>

<body>

    <!-- Navigation bar -->
    <header class="bar">
    <div style="display:flex; gap:10px;">
      <a class="pill" href="/index.php">dashboard</a>
      <a class="pill" href="/pages/my-plants.php">my plants!</a>
      <a class="pill" href="/pages/notes.php">notes</a>
    </div>
    <div style="display:flex; gap:10px; align-items:center;">
      <span class="pill"><span class="dot"></span><?= h($username) ?></span>
      <form method="POST" action="/auth/logout.php">
        <input type="hidden" name="csrf_token" value="<?= h($_SESSION["csrf_token"]) ?>">
        <button type="submit" class="pill">logout</button>
      </form>
    </div>
  </header>

    <!-- Main content -->
    <main>

        <h1>add a note!</h1>

        <div class="add-note-scene">

            <form method="POST" class="add-note-form">

                <input type="hidden" name="csrf_token"
                    value="<?= h($_SESSION['csrf_token']) ?>">

                <label>
                    name:
                    <input type="text" name="name"
                        placeholder="give your note a name..."
                        required>
                </label>

                <label>
                    note:
                    <textarea name="content"
                        placeholder="write your note here..."
                        required></textarea>
                </label>

                <div class="add-note-actions">
                    <button type="submit">
                        add your note!
                    </button>
                </div>

            </form>

        </div>

    </main>

</body>
</html>
