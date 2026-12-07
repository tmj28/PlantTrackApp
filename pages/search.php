<?php
require_once __DIR__ . "/../auth/auth.php";
require_once __DIR__ . "/../config/db.php";

// Days until next care: based on the last water/cut if there is one, otherwise the next reminder date
$days_expr = "COALESCE(
    DATEDIFF(DATE_ADD((SELECT MAX(m.maintenance_date) FROM maintenance m WHERE m.plant_ID = p.plant_ID),
                      INTERVAL p.frequency DAY), CURDATE()),
    DATEDIFF((SELECT MIN(r.due_date) FROM reminder r WHERE r.plant_ID = p.plant_ID), CURDATE())
)";

$q         = trim($_GET["q"] ?? "");
$species   = filter_var($_GET["species"] ?? "", FILTER_VALIDATE_INT);
$type      = $_GET["type"] ?? "";
$diff      = filter_var($_GET["difficulty"] ?? "", FILTER_VALIDATE_INT);
$location  = trim($_GET["location"] ?? "");
$days_raw  = trim($_GET["days"] ?? "");
$days      = $days_raw === "" ? null : filter_var($days_raw, FILTER_VALIDATE_INT);

$sql = "SELECT p.plant_ID, p.plant_name, p.type, p.location_acquired, p.care_difficulty,
               ps.scientific_name, $days_expr AS days_left
        FROM plant AS p
        JOIN plant_species AS ps ON p.species_ID = ps.plant_species_id
        WHERE p.user_ID = ?";
$args = [$user_id];

if ($q !== "")                                         { $sql .= " AND p.plant_name LIKE ?";        $args[] = "%$q%"; }
if ($species)                                          { $sql .= " AND p.species_ID = ?";           $args[] = $species; }
if (in_array($type, ["Water", "Prune", "Both"], true)) { $sql .= " AND p.type = ?";                 $args[] = $type; }
if ($diff)                                             { $sql .= " AND p.care_difficulty = ?";      $args[] = $diff; }
if ($location !== "")                                  { $sql .= " AND p.location_acquired LIKE ?"; $args[] = "%$location%"; }
if ($days !== null && $days !== false)                 { $sql .= " AND ($days_expr) <= ?";          $args[] = $days; }

$stmt = $pdo->prepare($sql . " ORDER BY p.plant_name");
$stmt->execute($args);
$plants = $stmt->fetchAll();

$species_list = $pdo->query("SELECT plant_species_id, scientific_name FROM plant_species ORDER BY scientific_name")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>search! · FloraDB</title>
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
    <h1>search!</h1>
    <form method="GET">
      <div class="toolbar">
        <input type="search" name="q" placeholder="search" aria-label="search plants" value="<?= h($q) ?>">
        <button type="submit" class="primary">search</button>
      </div>
      <details class="filters" <?= ($species || $type || $diff || $location !== "" || $days_raw !== "") ? "open" : "" ?>>
        <summary>filter by</summary>
        <div class="filter-grid">
          <label>species
            <select name="species"><option value="">any</option>
              <?php foreach ($species_list as $s): ?>
                <option value="<?= (int)$s["plant_species_id"] ?>" <?= $species == $s["plant_species_id"] ? "selected" : "" ?>><?= h($s["scientific_name"]) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>type
            <select name="type"><option value="">any</option>
              <?php foreach (["Water", "Prune", "Both"] as $t): ?><option <?= $type === $t ? "selected" : "" ?>><?= $t ?></option><?php endforeach; ?>
            </select>
          </label>
          <label>difficulty
            <select name="difficulty"><option value="">any</option>
              <?php for ($i = 1; $i <= 5; $i++): ?><option <?= $diff === $i ? "selected" : "" ?>><?= $i ?></option><?php endfor; ?>
            </select>
          </label>
          <label>location<input type="text" name="location" value="<?= h($location) ?>"></label>
          <label>days left (up to)<input type="number" name="days" value="<?= h($days_raw) ?>"></label>
        </div>
      </details>
    </form>
    <section class="board">
      <div class="tablewrap">
        <table>
          <thead><tr><th>name</th><th>species</th><th>type</th><th>difficulty</th><th>location</th><th>days</th></tr></thead>
          <tbody>
            <?php if (!$plants): ?><tr><td colspan="6">No plants match.</td></tr><?php endif; ?>
            <?php foreach ($plants as $p): ?>
            <tr>
              <td><a href="/pages/plant-info.php?id=<?= (int)$p["plant_ID"] ?>"><?= h($p["plant_name"]) ?></a></td>
              <td><?= h($p["scientific_name"]) ?></td>
              <td><?= h($p["type"]) ?></td>
              <td><?= h($p["care_difficulty"] ?? "—") ?></td>
              <td><?= h($p["location_acquired"]) ?></td>
              <td><?= $p["days_left"] === null ? "—" : (int)$p["days_left"] ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</body>
</html>
