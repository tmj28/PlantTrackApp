
<?php
require_once __DIR__ . "/../auth/auth.php";
require_once __DIR__ . "/../config/db.php";

// 1. Populate the note dropdown
$sql = "SELECT note_ID, note_info, note_date
        FROM notes
        WHERE user_ID = ?
        ORDER BY note_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$notes = $stmt->fetchAll();

// Get the selected note ID
$note_ID = (int)($_GET["id"] ?? 0);

// Initialize note information
$selected_note = null;
$note_name = "";
$note_content = "";

// Process the form when the user submits it
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf();

    $note_ID = (int)($_POST["note_ID"] ?? 0);
    $content = trim($_POST["content"] ?? "");

    // 2. Retrieve the existing note
    $sql = "SELECT note_ID, note_info, note_date
            FROM notes
            WHERE note_ID = ?
                AND user_ID = ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$note_ID, $user_id]);
    $selected_note = $stmt->fetch();

    if ($selected_note && $content !== "") {

        // Separate the note name and existing content
        $note_parts = explode("\n", $selected_note["note_info"], 2);
        $note_name = $note_parts[0];

        // Combine the note name and updated content
        $note_info = $note_name . "\n" . $content;

        // Get the current date
        $note_date = date("Y-m-d");

        // 3. Save edits to the note
        $sql = "UPDATE notes
                SET note_info = ?,
                    note_date = ?
                WHERE note_ID = ?
                    AND user_ID = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $note_info,
            $note_date,
            $note_ID,
            $user_id
        ]);

        // Redirect after successfully editing the note
        header("Location: /pages/view-note.php?id=" . $note_ID);
        exit;
    }

} else if ($note_ID > 0) {

    // 2. Retrieve the existing note
    $sql = "SELECT note_ID, note_info, note_date
            FROM notes
            WHERE note_ID = ?
                AND user_ID = ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$note_ID, $user_id]);
    $selected_note = $stmt->fetch();
}

// Separate the selected note's name and content
if ($selected_note) {

    $note_parts = explode("\n", $selected_note["note_info"], 2);

    $note_name = $note_parts[0];
    $note_content = $note_parts[1] ?? "";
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

        <h1>edit a note!</h1>

        <div class="add-note-scene">

            <form method="POST" class="edit-note-form">

                <input type="hidden" name="csrf_token"
                    value="<?= h($_SESSION['csrf_token']) ?>">

                <!-- Select an existing note -->
                <label>
                    name:

                    <select
                        name="note_ID"
                        onchange="window.location.href='edit-note.php?id=' + this.value"
                        required>

                        <option value="">select a note...</option>

                        <?php foreach ($notes as $note): ?>

                            <?php
                            $parts = explode("\n", $note["note_info"], 2);
                            $existing_name = $parts[0];
                            ?>

                            <option
                                value="<?= (int)$note["note_ID"] ?>"
                                <?= $note_ID === (int)$note["note_ID"] ? "selected" : "" ?>>

                                <?= h($existing_name) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>
                </label>

                <!-- Edit the selected note -->
                <label>
                    note:

                    <textarea
                        name="content"
                        placeholder="select a note to edit..."
                        required><?= h($note_content) ?></textarea>
                </label>

                <div class="edit-note-actions">
                    <button type="submit"
                        <?= !$selected_note ? "disabled" : "" ?>>
                        save changes!
                    </button>
                </div>

            </form>

        </div>

    </main>

</body>
</html>
