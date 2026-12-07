<?php
require_once __DIR__ . "/../auth/auth.php";
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../includes/reminders.php";

$error = "";
$species = $pdo->query(
    "SELECT ps.plant_species_id, ps.scientific_name,
            ci.care_difficulty AS suggested_difficulty, ci.recommended_frequency AS suggested_freq
     FROM plant_species AS ps
     LEFT JOIN care_info AS ci ON ci.species_ID = ps.plant_species_id
     ORDER BY ps.scientific_name"
)->fetchAll();
$commons = $pdo->query(
    "SELECT common_name, species_ID FROM plant_species_common_name ORDER BY common_name"
)->fetchAll();
$valid_species = array_column($species, "plant_species_id");
$levels = [1 => "1 – very easy", 2 => "2 – easy", 3 => "3 – moderate", 4 => "4 – hard", 5 => "5 – very hard"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();

    $name       = trim($_POST["name"] ?? "");
    $species_id = filter_var($_POST["species"] ?? "", FILTER_VALIDATE_INT);
    $type       = $_POST["type"] ?? "";
    $difficulty = filter_var($_POST["difficulty"] ?? "", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 5]]);
    $frequency  = filter_var($_POST["frequency"] ?? "", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 365]]);
    $location   = trim($_POST["location"] ?? "");
    $notes      = trim($_POST["notes"] ?? "");

    if ($name === "" || strlen($name) > 100)                    $error = "Please enter a name.";
    elseif (!in_array($species_id, $valid_species))             $error = "Please choose a species.";
    elseif (!in_array($type, ["Water", "Prune", "Both"], true)) $error = "Please choose a type.";
    elseif ($difficulty === false)                              $error = "Please choose a care difficulty from 1 to 5.";
    elseif ($frequency === false)                               $error = "How often must be a whole number of days from 1 to 365.";
    else {
        $stmt = $pdo->prepare(
            "INSERT INTO plant (plant_name, location_acquired, notes, frequency, care_difficulty, type, user_ID, species_ID)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$name, $location, $notes, $frequency, $difficulty, $type, $user_id, $species_id]);
        sync_plant_reminders($pdo, (int)$pdo->lastInsertId(), $user_id);   // reminder + water/prune amounts
        header("Location: /pages/search.php");
        exit;
    }
}
$current = (int)($_POST["species"] ?? 0);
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
    .hint{ display:block; color:#fff; opacity:.8; font-weight:400; margin-top:.2rem; }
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
    <h1>add a plant!</h1>
    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
    <div class="scene">
      <form class="stack" method="POST">
        <input type="hidden" name="csrf_token" value="<?= h($_SESSION["csrf_token"]) ?>">
        <label>name:<input type="text" name="name" maxlength="100" required value="<?= h($_POST["name"] ?? "") ?>"></label>
        <label>common name:
          <select id="common">
            <option value="">choose a common name…</option>
            <?php $seen = []; foreach ($commons as $c):
                $sid = (int)$c["species_ID"];
                $sel = $sid === $current && !isset($seen[$sid]);
                if ($sel) $seen[$sid] = true; ?>
              <option value="<?= $sid ?>" <?= $sel ? "selected" : "" ?>><?= h($c["common_name"]) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>species:
          <select name="species" id="species" required>
            <option value="">choose a species…</option>
            <?php foreach ($species as $s): ?>
              <option value="<?= (int)$s["plant_species_id"] ?>"
                      data-difficulty="<?= (int)$s["suggested_difficulty"] ?>"
                      data-freq="<?= (int)$s["suggested_freq"] ?>"
                      <?= $current === (int)$s["plant_species_id"] ? "selected" : "" ?>><?= h($s["scientific_name"]) ?></option>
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
          <div>
            <select name="difficulty" id="difficulty" required>
              <option value="">choose 1–5…</option>
              <?php foreach ($levels as $n => $label): ?>
                <option value="<?= $n ?>" <?= ($_POST["difficulty"] ?? "") == $n ? "selected" : "" ?>><?= h($label) ?></option>
              <?php endforeach; ?>
            </select>
            <small class="hint" id="diff-hint"></small>
          </div>
        </label>
        <label>how often should it be cut/watered (days):
          <div>
            <input type="number" min="1" max="365" name="frequency" id="frequency" required value="<?= h($_POST["frequency"] ?? "") ?>">
            <small class="hint" id="freq-hint"></small>
          </div>
        </label>
        <label>location acquired:<input type="text" name="location" maxlength="255" value="<?= h($_POST["location"] ?? "") ?>"></label>
        <label>notes:<textarea name="notes"><?= h($_POST["notes"] ?? "") ?></textarea></label>
        <div class="actions"><button type="submit" class="primary">add your plant!</button></div>
      </form>
      <div class="frame"></div>
    </div>
  </main>
  <script>
    const common = document.getElementById("common"),
          species = document.getElementById("species"),
          diff = document.getElementById("difficulty"),
          freq = document.getElementById("frequency"),
          diffHint = document.getElementById("diff-hint"),
          freqHint = document.getElementById("freq-hint");
    // Suggestions only: anything the user picked or typed is never overwritten.
    let diffTouched = diff.value !== "", freqTouched = freq.value !== "";
    diff.addEventListener("change", () => { diffTouched = true; });
    freq.addEventListener("input",  () => { freqTouched = true; });

    function applySpecies() {
      const o = species.selectedOptions[0];
      diffHint.textContent = freqHint.textContent = "";
      if (!o || !o.value) return;
      const d = o.dataset.difficulty, f = o.dataset.freq;
      if (d && d !== "0") { diffHint.textContent = "species suggests " + d + " / 5"; if (!diffTouched) diff.value = d; }
      if (f && f !== "0") { freqHint.textContent = "species recommends every " + f + " days"; if (!freqTouched) freq.value = f; }
    }
    common.addEventListener("change", () => { species.value = common.value; applySpecies(); });
    species.addEventListener("change", () => {
      common.value = species.value;
      if (common.selectedIndex === -1) common.selectedIndex = 0;
      applySpecies();
    });
    applySpecies();
  </script>
</body>
</html>
