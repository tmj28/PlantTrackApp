<?php
require_once __DIR__ . "/../auth/auth.php";
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../includes/reminders.php";
require_once __DIR__ . "/../includes/shelf.php";

$plant_id = filter_var($_GET["id"] ?? $_POST["plant_id"] ?? "", FILTER_VALIDATE_INT);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();

    // Only log care on a plant the logged-in user owns
    $own = $pdo->prepare("SELECT frequency FROM plant WHERE plant_ID = ? AND user_ID = ?");
    $own->execute([$plant_id, $user_id]);
    $row = $own->fetch();

    if ($row) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO maintenance (maintenance_date, plant_ID) VALUES (CURDATE(), ?)")
                ->execute([$plant_id]);
            $pdo->prepare(
                "UPDATE reminder SET due_date = DATE_ADD(CURDATE(), INTERVAL ? DAY)
                 WHERE plant_ID = ? AND reminder_info LIKE 'Upcoming %'"
            )->execute([(int)$row["frequency"], $plant_id]);
            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log($e->getMessage());
        }
    }
    header("Location: /pages/plant-info.php?id=" . (int)$plant_id);
    exit;
}

$days_expr = "COALESCE(
    DATEDIFF(DATE_ADD((SELECT MAX(m.maintenance_date) FROM maintenance m WHERE m.plant_ID = p.plant_ID),
                      INTERVAL p.frequency DAY), CURDATE()),
    DATEDIFF((SELECT MIN(r.due_date) FROM reminder r WHERE r.plant_ID = p.plant_ID), CURDATE())
)";

$stmt = $pdo->prepare(
    "SELECT p.plant_ID, p.plant_name, p.location_acquired, p.notes, p.frequency, p.type, p.care_difficulty,
            ps.scientific_name,
            ci.recommended_frequency, ci.care_difficulty AS suggested_difficulty, ci.light_amount,
            " . care_prune_expr($pdo) . ",
            (SELECT GROUP_CONCAT(cn.common_name ORDER BY cn.common_name SEPARATOR ', ')
             FROM plant_species_common_name cn WHERE cn.species_ID = p.species_ID) AS common_names,
            (SELECT MAX(m.maintenance_date) FROM maintenance m WHERE m.plant_ID = p.plant_ID) AS last_care,
            $days_expr AS days_left
     FROM plant AS p
     JOIN plant_species AS ps ON p.species_ID = ps.plant_species_id
     LEFT JOIN care_info AS ci ON ci.species_ID = ps.plant_species_id
     WHERE p.plant_ID = ? AND p.user_ID = ?"
);
$stmt->execute([$plant_id, $user_id]);
$plant = $stmt->fetch();

if (!$plant) {
    http_response_code(404);
    exit("Plant not found.");
}

// The plant's next reminder, with the amount from whichever subtype table applies
$nx = $pdo->prepare(
    "SELECT r.due_date,
            COALESCE(wr.water_amount_ml, br.water_amount_ml) AS water_ml,
            COALESCE(pr.pruning_amount,  br.pruning_amount)  AS cuts
     FROM reminder AS r
     LEFT JOIN watering_reminder AS wr ON wr.reminder_ID = r.reminder_ID
     LEFT JOIN pruning_reminder  AS pr ON pr.reminder_ID = r.reminder_ID
     LEFT JOIN both_reminder     AS br ON br.reminder_ID = r.reminder_ID
     WHERE r.plant_ID = ? ORDER BY r.due_date ASC LIMIT 1"
);
$nx->execute([$plant_id]);
$next = $nx->fetch();
$sprite = plant_status_sprite($pdo, (int)$plant["plant_ID"], $user_id);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($plant["plant_name"]) ?> info! · FloraDB</title>
  <link rel="stylesheet" href="/assets/css/style.css">
  <link rel="stylesheet" href="/assets/css/plants.css">
  <style>
    body{ background:#27392f url("/assets/background.png") center/cover fixed no-repeat; }
    .board{ background-image:url("/assets/plant%20info%20background.png"); }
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
    <h1><?= h($plant["plant_name"]) ?> info!</h1>
    <div class="scene">
      <div>
        <section class="board">
          <dl>
            <dt>name:</dt><dd><?= h($plant["plant_name"]) ?></dd>
            <dt>common name:</dt><dd><?= h($plant["common_names"] ?? "—") ?></dd>
            <dt>species:</dt><dd><?= h($plant["scientific_name"]) ?></dd>
            <dt>type:</dt><dd><?= h($plant["type"]) ?></dd>
            <dt>care difficulty:</dt><dd><?= h($plant["care_difficulty"] ?? "—") ?> / 5
                <?php if ($plant["suggested_difficulty"] !== null): ?><small>(species suggests <?= (int)$plant["suggested_difficulty"] ?>)</small><?php endif; ?></dd>
            <dt>light needed:</dt><dd><?= h($plant["light_amount"] ?? "—") ?> / 5</dd>
            <dt>location acquired:</dt><dd><?= h($plant["location_acquired"]) ?></dd>
            <dt>how often should it be cut/watered:</dt><dd>every <?= (int)$plant["frequency"] ?> days</dd>
            <dt>species recommends:</dt><dd><?= $plant["recommended_frequency"] === null ? "—" : "every " . (int)$plant["recommended_frequency"] . " days" ?></dd>
            <dt>pruning guidance:</dt><dd><?= $plant["pruning_guidance"] === null ? "—" : (int)$plant["pruning_guidance"] . " cut(s) per session" ?></dd>
            <dt>last cared for:</dt><dd><?= h($plant["last_care"] ?? "never") ?></dd>
            <dt>days left:</dt><dd class="<?= $plant["days_left"] !== null && (int)$plant["days_left"] < 0 ? "late" : "" ?>"><?= $plant["days_left"] === null ? "—" : (int)$plant["days_left"] ?></dd>
            <?php if ($next && $next["water_ml"] !== null): ?><dt>next watering:</dt><dd><?= (int)$next["water_ml"] ?> ml</dd><?php endif; ?>
            <?php if ($next && $next["cuts"] !== null): ?><dt>next pruning:</dt><dd><?= (int)$next["cuts"] ?> cut(s)</dd><?php endif; ?>
            <dt>plant notes:</dt><dd><?= nl2br(h($plant["notes"])) ?></dd>
          </dl>
        </section>
        <div class="actions">
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION["csrf_token"]) ?>">
            <input type="hidden" name="plant_id" value="<?= (int)$plant["plant_ID"] ?>">
            <button type="submit" class="primary">water/cut</button>
          </form>
          <a class="btn primary" href="/pages/edit-plant.php?id=<?= (int)$plant["plant_ID"] ?>">edit!</a>
          <form method="POST" action="/pages/delete-plant.php" onsubmit="return confirm('Delete this plant?')">
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION["csrf_token"]) ?>">
            <input type="hidden" name="plant_id" value="<?= (int)$plant["plant_ID"] ?>">
            <button type="submit" class="danger">delete</button>
          </form>
        </div>
      </div>
      <div class="frame"><img src="<?= h($sprite) ?>" alt="<?= h($plant["plant_name"]) ?>"></div>
    </div>
  </main>
</body>
</html>
