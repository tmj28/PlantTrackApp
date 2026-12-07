<?php
require_once __DIR__ . "/../auth/auth.php";
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../includes/reminders.php";
require_once __DIR__ . "/../includes/shelf.php";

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

$list = $pdo->prepare("SELECT plant_ID, plant_name FROM plant WHERE user_ID = ? ORDER BY plant_name");
$list->execute([$user_id]);
$all = $list->fetchAll();

$plant_id = filter_var($_POST["plant_id"] ?? $_GET["id"] ?? "", FILTER_VALIDATE_INT);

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
        // The plant must belong to the logged-in user
        $old = $pdo->prepare("SELECT frequency FROM plant WHERE plant_ID = ? AND user_ID = ?");
        $old->execute([$plant_id, $user_id]);
        $oldRow = $old->fetch();
        if (!$oldRow) { http_response_code(404); exit("Plant not found."); }

        $pdo->prepare(
            "UPDATE plant SET plant_name=?, location_acquired=?, notes=?, frequency=?, care_difficulty=?, type=?, species_ID=?
             WHERE plant_ID=? AND user_ID=?"
        )->execute([$name, $location, $notes, $frequency, $difficulty, $type, $species_id, $plant_id, $user_id]);

        if ((int)$oldRow["frequency"] !== $frequency) {
            // keep the "Upcoming" reminder in line with the new schedule
            $pdo->prepare(
                "UPDATE reminder
                 SET due_date = DATE_ADD(
                       COALESCE((SELECT MAX(m.maintenance_date) FROM maintenance m WHERE m.plant_ID = ?), CURDATE()),
                       INTERVAL ? DAY)
                 WHERE plant_ID = ? AND reminder_info LIKE 'Upcoming %'"
            )->execute([$plant_id, $frequency, $plant_id]);
        }
        sync_plant_reminders($pdo, (int)$plant_id, $user_id);   // refresh reminder text + water/prune amounts
        header("Location: /pages/plant-info.php?id=" . (int)$plant_id);
        exit;
    }
}

$plant = null;
if ($plant_id) {
    $stmt = $pdo->prepare(
        "SELECT plant_ID, plant_name, location_acquired, notes, frequency, care_difficulty, type, species_ID
         FROM plant WHERE plant_ID = ? AND user_ID = ?"
    );
    $stmt->execute([$plant_id, $user_id]);
    $plant = $stmt->fetch();
    if (!$plant) { http_response_code(404); exit("Plant not found."); }
}
$current = $plant ? (int)$plant["species_ID"] : 0;
// The picture follows the selected plant (its water/prune status picture); the blank pot until one is chosen
$sprite = $plant ? plant_status_sprite($pdo, (int)$plant["plant_ID"], $user_id) : "/assets/pot.png";
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>edit a plant! · FloraDB</title>
  <link rel="stylesheet" href="/assets/css/style.css">
  <link rel="stylesheet" href="/assets/css/plants.css">
  <style>
    body{ background:#27392f url("/assets/background.png") center/cover fixed no-repeat; }
    /* picture frame art (the plant / pot picture sits inside it) */
    .frame{ background:url("/assets/add%20a%20plant%20display%20background.png") center/100% 100% no-repeat; }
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
    <h1>edit a plant!</h1>
    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
    <div class="scene">
      <div>
        <label style="margin-bottom:.7rem">name:
          <select onchange="if(this.value) location.href='/pages/edit-plant.php?id='+this.value">
            <option value="">select a plant…</option>
            <?php foreach ($all as $a): ?>
              <option value="<?= (int)$a["plant_ID"] ?>" <?= $plant_id == $a["plant_ID"] ? "selected" : "" ?>><?= h($a["plant_name"]) ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <?php if ($plant): ?>
        <form class="stack" method="POST">
          <input type="hidden" name="csrf_token" value="<?= h($_SESSION["csrf_token"]) ?>">
          <input type="hidden" name="plant_id" value="<?= (int)$plant["plant_ID"] ?>">
          <label>new name:<input type="text" name="name" maxlength="100" required value="<?= h($plant["plant_name"]) ?>"></label>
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
                <option <?= $plant["type"] === $t ? "selected" : "" ?>><?= $t ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>care difficulty:
            <div>
              <select name="difficulty" id="difficulty" required>
                <option value="">choose 1–5…</option>
                <?php foreach ($levels as $n => $label): ?>
                  <option value="<?= $n ?>" <?= (int)$plant["care_difficulty"] === $n ? "selected" : "" ?>><?= h($label) ?></option>
                <?php endforeach; ?>
              </select>
              <small class="hint" id="diff-hint"></small>
            </div>
          </label>
          <label>how often should it be cut/watered (days):
            <div>
              <input type="number" min="1" max="365" name="frequency" id="frequency" required value="<?= (int)$plant["frequency"] ?>">
              <small class="hint" id="freq-hint"></small>
            </div>
          </label>
          <label>location acquired:<input type="text" name="location" maxlength="255" value="<?= h($plant["location_acquired"]) ?>"></label>
          <label>plant notes:<textarea name="notes"><?= h($plant["notes"]) ?></textarea></label>
          <div class="actions"><button type="submit" class="primary">edit your plant!</button></div>
        </form>
        <?php endif; ?>
      </div>
      <div class="frame"><img src="<?= h($sprite) ?>" alt="<?= $plant ? h($plant["plant_name"]) : "Empty plant pot" ?>"></div>
    </div>
  </main>
  <script>
    const common = document.getElementById("common"),
          species = document.getElementById("species"),
          diffHint = document.getElementById("diff-hint"),
          freqHint = document.getElementById("freq-hint");
    if (common && species) {
      // Saved values are never overwritten here; the species' suggestions are only shown as hints.
      function showSuggestions() {
        const o = species.selectedOptions[0];
        diffHint.textContent = freqHint.textContent = "";
        if (!o || !o.value) return;
        if (o.dataset.difficulty && o.dataset.difficulty !== "0") diffHint.textContent = "species suggests " + o.dataset.difficulty + " / 5";
        if (o.dataset.freq && o.dataset.freq !== "0")             freqHint.textContent = "species recommends every " + o.dataset.freq + " days";
      }
      common.addEventListener("change", () => { species.value = common.value; showSuggestions(); });
      species.addEventListener("change", () => {
        common.value = species.value;
        if (common.selectedIndex === -1) common.selectedIndex = 0;
        showSuggestions();
      });
      showSuggestions();
    }
  </script>
</body>
</html>
