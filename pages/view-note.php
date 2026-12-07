
<?php
require_once __DIR__ . "/../auth/auth.php";
require_once __DIR__ . "/../config/db.php";

// Get the note ID from the URL
$note_ID = (int)($_GET["id"] ?? 0);

// Retrieve the selected note
$sql = "SELECT note_ID, note_info, note_date
        FROM notes
        WHERE note_ID = ?
        AND user_ID = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$note_ID, $user_id]);

$note = $stmt->fetch();

// Return to notes page if the note does not exist
if (!$note) {
    header("Location: /pages/notes.php");
    exit;
}

// Separate the note name and content
$note_parts = explode("\n", $note["note_info"], 2);
$note_name = $note_parts[0];
$note_content = $note_parts[1] ?? "";

// Delete the note when the delete button is clicked
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete"])) {

    verify_csrf();

    $sql = "DELETE FROM notes
            WHERE note_ID = ?
            AND user_ID = ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$note_ID, $user_id]);

    // Return to the notes page
    header("Location: notes.php");
    exit;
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
        <h1><?= h($note_name) ?></h1>

        <div class="notes-scene">

            <div class="note-view">
                <p><?= h($note_content) ?></p>
            </div>

            <div class="notes-view-actions">
                <button type="button" onclick="window.location.href='/pages/edit-note.php'">
                  edit a note!
                </button>

                <form method="POST" action="view-note.php?id=<?= $note_ID ?>">
                  <input type="hidden" name="csrf_token"
                    value="<?= h($_SESSION['csrf_token']) ?>">

                  <button type="submit" name="delete" value="1">
                    delete!
                  </button>
                </form>
            </div>

        </div>
    </main>

</body>
</html>
