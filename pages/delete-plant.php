<?php
require_once __DIR__ . "/../auth/auth.php";
require_once __DIR__ . "/../config/db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();
    $plant_id = filter_var($_POST["plant_id"] ?? "", FILTER_VALIDATE_INT);

    if ($plant_id) {
        // Only proceed if the plant belongs to the logged-in user
        $own = $pdo->prepare("SELECT 1 FROM plant WHERE plant_ID = ? AND user_ID = ?");
        $own->execute([$plant_id, $user_id]);

        if ($own->fetch()) {
            $pdo->beginTransaction();
            try {
                foreach (["watering_reminder", "pruning_reminder", "both_reminder"] as $table) {
                    $pdo->prepare(
                        "DELETE FROM $table
                         WHERE reminder_ID IN (SELECT reminder_ID FROM reminder WHERE plant_ID = ?)"
                    )->execute([$plant_id]);
                }
                $pdo->prepare("DELETE FROM reminder WHERE plant_ID = ?")->execute([$plant_id]);
                $pdo->prepare("DELETE FROM maintenance WHERE plant_ID = ?")->execute([$plant_id]);
                $pdo->prepare("DELETE FROM plant WHERE plant_ID = ? AND user_ID = ?")->execute([$plant_id, $user_id]);
                $pdo->commit();
            } catch (PDOException $e) {
                $pdo->rollBack();
                error_log($e->getMessage());
            }
        }
    }
    header("Location: /pages/delete-plant.php");
    exit;
}

$q = trim($_GET["q"] ?? "");
$sql = "SELECT p.plant_ID, p.plant_name, p.type, p.location_acquired, ps.scientific_name
        FROM plant AS p JOIN plant_species AS ps ON p.species_ID = ps.plant_species_id
        WHERE p.user_ID = ?";
$args = [$user_id];
if ($q !== "") { $sql .= " AND p.plant_name LIKE ?"; $args[] = "%$q%"; }
$stmt = $pdo->prepare($sql . " ORDER BY p.plant_name");
$stmt->execute($args);
$plants = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>delete a plant! · FloraDB</title>
  <link rel="stylesheet" href="/assets/css/style.css">
  <link rel="stylesheet" href="/assets/css/plants.css">
  <style>
    body{ background:#27392f url("/assets/background.png") center/cover fixed no-repeat; }
    /* Table board. Your notes CSS uses /assets/search-background.png; the original name was "search and notes.png".
       Both are listed, so whichever file exists shows up. */
    .board{ background-image:url("/assets/search-background.png"), url("/assets/search%20and%20notes.png"); }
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
    <h1>delete a plant!</h1>
    <form method="GET" class="toolbar">
      <input type="search" name="q" placeholder="search" aria-label="search plants" value="<?= h($q) ?>">
    </form>
    <section class="board">
      <div class="tablewrap">
        <table>
          <thead><tr><th>name</th><th>species</th><th>type</th><th>location</th><th></th></tr></thead>
          <tbody>
            <?php if (!$plants): ?><tr><td colspan="5">No plants found.</td></tr><?php endif; ?>
            <?php foreach ($plants as $p): ?>
            <tr>
              <td><?= h($p["plant_name"]) ?></td>
              <td><?= h($p["scientific_name"]) ?></td>
              <td><?= h($p["type"]) ?></td>
              <td><?= h($p["location_acquired"]) ?></td>
              <td>
                <form method="POST" onsubmit="return confirm('Delete <?= h(addslashes($p["plant_name"])) ?>? This can’t be undone.')">
                  <input type="hidden" name="csrf_token" value="<?= h($_SESSION["csrf_token"]) ?>">
                  <input type="hidden" name="plant_id" value="<?= (int)$p["plant_ID"] ?>">
                  <button type="submit" class="danger">delete</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</body>
</html>
