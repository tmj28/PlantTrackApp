<?php
require_once __DIR__ . "/../auth/auth.php";
require_once __DIR__ . "/../config/db.php";

$error = "";
$species = $pdo->query(
    "SELECT plant_species_id, scientific_name FROM plant_species ORDER BY scientific_name"
)->fetchAll();
$valid_species = array_column($species, "plant_species_id");
$levels = [1 => "1 – very easy", 2 => "2 – easy", 3 => "3 – moderate", 4 => "4 – hard", 5 => "5 – very hard"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();

    $name       = trim($_POST["name"] ?? "");
    $species_id = filter_var($_POST["species"] ?? "", FILTER_VALIDATE_INT);
    $type       = $_POST["type"] ?? "";
    $difficulty = filter_var($_POST["difficulty"] ?? "", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 5]]);
    $location   = trim($_POST["location"] ?? "");
    $frequency  = filter_var($_POST["frequency"] ?? "", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
    $notes      = trim($_POST["notes"] ?? "");

    if ($name === "" || strlen($name) > 100)                    $error = "Please enter a name.";
    elseif (!in_array($species_id, $valid_species))             $error = "Please choose a species.";
    elseif (!in_array($type, ["Water", "Prune", "Both"], true)) $error = "Please choose a type.";
    elseif ($difficulty === false)                              $error = "Please choose a care difficulty from 1 to 5.";
    elseif ($frequency === false)                               $error = "Frequency must be a whole number of days (1 or more).";
    else {
        $stmt = $pdo->prepare(
            "INSERT INTO plant (plant_name, location_acquired, notes, frequency, care_difficulty, type, user_ID, species_ID)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$name, $location, $notes, $frequency, $difficulty, $type, $user_id, $species_id]);
        header("Location: /pages/search.php");
        exit;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>add a plant! · FloraDB</title>
  <link rel="stylesheet" href="/assets/css/style.css">
  <style>
    body{ background:#27392f url("/assets/background.png") center/cover fixed no-repeat; }
    .frame{ background:url("/assets/add%20a%20plant%20display%20background.png") center/100% 100% no-repeat; border:0; image-rendering:pixelated; }
    .error{ color:#ffb4ab; font-weight:700; text-align:center; }
  </style>
</head>
<body>
  <header class="bar">
    <div style="display:flex; gap:10px;">
      <a class="pill" href="/index.php">dashboard</a>
      <a class="pill" href="/pages/my-plants.php">my plants!</a>
    </div>
    <span class="pill"><span class="dot"></span><?= h($username) ?></span>
  </header>
  <main>
    <h1>add a plant!</h1>
    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
    <div class="scene">
      <form class="stack" method="POST">
        <input type="hidden" name="csrf_token" value="<?= h($_SESSION["csrf_token"]) ?>">
        <label>name:<input type="text" name="name" maxlength="100" required value="<?= h($_POST["name"] ?? "") ?>"></label>
        <label>species:
          <select name="species" required>
            <option value="">choose a species…</option>
            <?php foreach ($species as $s): ?>
              <option value="<?= (int)$s["plant_species_id"] ?>" <?= ($_POST["species"] ?? "") == $s["plant_species_id"] ? "selected" : "" ?>><?= h($s["scientific_name"]) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>type:
          <select name="type">
            <?php foreach (["Water", "Prune", "Both"] as $t): ?>
              <option <?= ($_POST["type"] ?? "") === $t ? "selected" : "" ?>><?= $t ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>care difficulty:
          <select name="difficulty" required>
            <option value="">choose 1–5…</option>
            <?php foreach ($levels as $n => $label): ?>
              <option value="<?= $n ?>" <?= ($_POST["difficulty"] ?? "") == $n ? "selected" : "" ?>><?= h($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>location acquired:<input type="text" name="location" maxlength="255" value="<?= h($_POST["location"] ?? "") ?>"></label>
        <label>how often should it be cut/watered (days):<input type="number" min="1" name="frequency" required value="<?= h($_POST["frequency"] ?? "") ?>"></label>
        <label>notes:<textarea name="notes"><?= h($_POST["notes"] ?? "") ?></textarea></label>
        <div class="actions"><button type="submit" class="primary">add your plant!</button></div>
      </form>
      <div class="frame"></div>
    </div>
  </main>
</body>
</html>