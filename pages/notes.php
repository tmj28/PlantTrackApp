
<?php
require_once __DIR__ . "/../auth/auth.php";
require_once __DIR__ . "/../config/db.php";

$search = trim($_GET["search"] ?? "");

// Display all notes if the search bar is empty
if ($search === "") {
    $sql = "SELECT note_ID, note_info, note_date
            FROM notes
            WHERE user_ID = ?
            ORDER BY note_date DESC, note_ID DESC";

    $args = [$user_id];

} else {
    // Search notes by their text
    $sql = "SELECT note_ID, note_info, note_date
            FROM notes
            WHERE user_ID = ?
            AND note_info LIKE ?
            ORDER BY note_date DESC, note_ID DESC";

    $args = [$user_id, "%$search%"];
}

$stmt = $pdo->prepare($sql);
$stmt->execute($args);
$notes = $stmt->fetchAll();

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

        <h1>my notes!</h1>

        <!-- Search bar -->
        <div class="notes-search">

            <form method="GET" action="notes.php">

                <input
                    type="text"
                    name="search"
                    placeholder="search your notes..."
                    value="<?= h($search) ?>"
                >

                <button type="submit">search</button>

            </form>

        </div>


        <!-- Add and edit note buttons -->
        <div class="notes-actions">

            <button
                type="button"
                onclick="window.location.href='/pages/add-note.php'">
                add a note!
            </button>

            <button
                type="button"
                onclick="window.location.href='/pages/edit-note.php'">
                edit a note!
            </button>

        </div>


        <!-- Notes background and search results -->
        <div class="notes-search-results">

            <div class="notes-results-list">

                <?php if (count($notes) > 0): ?>

                    <?php foreach ($notes as $note): ?>

                        <?php
                        // Get the note name from the first line of note_info
                        $note_name = explode("\n", $note["note_info"], 2)[0];
                        ?>

                        <div class="note">

                            <!-- Note name on the left -->
                            <a class="note-name" href="view-note.php?id=<?= (int)$note["note_ID"] ?>">
                              <?= h($note_name) ?>
                            </a>

                            <!-- Note date on the right -->
                            <span class="note-date">
                                <?= h($note["note_date"]) ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p>No notes found.</p>

                <?php endif; ?>

            </div>

        </div>

    </main>

</body>
</html>
