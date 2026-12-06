<?php
require_once __DIR__ . "/../auth/auth.php";
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../includes/shelf.php";

$plants = fetch_shelf_plants($pdo, $user_id);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>my plants! · FloraDB</title>
  <link rel="stylesheet" href="/assets/css/style.css">
  <style>
    body{ background:#27392f url("/assets/background.png") center/cover fixed no-repeat; }
    .bar form{ margin:0; }
    @media(min-width:801px){ .scene{ grid-template-columns:320px minmax(0,1fr); } }
<?= shelf_css() ?>
  </style>
</head>
<body>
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
  <main>
    <h1>my plants!</h1>
    <div class="scene">
      <nav class="menu" aria-label="plant actions">
        <a href="/pages/add-plant.php"><span class="dot"></span>add a plant</a>
        <a href="/pages/edit-plant.php"><span class="dot"></span>edit a plant</a>
        <a href="/pages/delete-plant.php"><span class="dot"></span>delete a plant</a>
        <a href="/pages/search.php"><span class="dot"></span>search plants</a>
        <a href="/pages/add-note.php"><span class="dot"></span>add a note</a>
        <a href="/pages/edit-note.php"><span class="dot"></span>edit a note</a>
        <a href="/pages/view-note.php"><span class="dot"></span>view notes</a>
      </nav>
      <div><?php render_shelf($plants); ?></div>
    </div>
  </main>
</body>
</html>
