<?php
require_once __DIR__ . "/auth/auth.php";
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/includes/shelf.php";

function days_text($d): string {
    if ($d === null) return "—";
    $d = (int)$d;
    if ($d < 0)   return abs($d) . " day" . (abs($d) === 1 ? "" : "s") . " overdue";
    if ($d === 0) return "due today";
    return "in $d day" . ($d === 1 ? "" : "s");
}

// Upcoming reminders, with the water / pruning amount from whichever subtype table applies
$stmt = $pdo->prepare(
    "SELECT r.reminder_info, r.due_date, r.plant_ID, DATEDIFF(r.due_date, CURDATE()) AS days_left,
            COALESCE(wr.water_amount_ml, br.water_amount_ml) AS water_ml,
            COALESCE(pr.pruning_amount,  br.pruning_amount)  AS cuts
     FROM reminder AS r
     JOIN plant AS p ON r.plant_ID = p.plant_ID
     LEFT JOIN watering_reminder AS wr ON wr.reminder_ID = r.reminder_ID
     LEFT JOIN pruning_reminder  AS pr ON pr.reminder_ID = r.reminder_ID
     LEFT JOIN both_reminder     AS br ON br.reminder_ID = r.reminder_ID
     WHERE p.user_ID = ?
     ORDER BY r.due_date ASC
     LIMIT 8"
);
$stmt->execute([$user_id]);
$reminders = $stmt->fetchAll();

// Five most recent notes (the first line of note_info is the note's name)
$stmt = $pdo->prepare(
    "SELECT note_ID, note_info, note_date FROM notes
     WHERE user_ID = ? ORDER BY note_date DESC, note_ID DESC LIMIT 5"
);
$stmt->execute([$user_id]);
$notes = $stmt->fetchAll();

$plants = fetch_shelf_plants($pdo, $user_id);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>dashboard · FloraDB</title>
  <link rel="stylesheet" href="/assets/css/style.css">
  <style>
    body{ background:#27392f url("/assets/background.png") center/cover fixed no-repeat; }
    /* One board image holds both the reminders and the notes. If your art is two separate boards,
       delete .boards' background line and give each .note its own image instead. */
    .boards{ background:url("/assets/dashboard%20reminders%20and%20notes.png") center/100% 100% no-repeat; padding:1.5rem 1.2rem; image-rendering:pixelated; }
    .boards .note{ background:none; border:0; padding:.6rem .4rem; margin-bottom:.6rem; }
    .boards .note::before, .boards .note::after{ display:none; }
    .note ul{ list-style:none; margin:0; padding:0; }
    .note li{ padding:.3rem 0; border-bottom:1px solid #0002; }
    .note li:last-child{ border:0; }
    .late{ color:#b3261e; font-weight:700; }
    .muted{ opacity:.7; }
    .bar form{ margin:0; }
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
    <h1>hi <?= h($username) ?> · <?= count($plants) ?> plant<?= count($plants) === 1 ? "" : "s" ?></h1>
    <div class="scene">
      <div class="boards">
        <section class="note">
          <h2>reminders!</h2>
          <?php if (!$reminders): ?><p class="muted">Nothing scheduled yet.</p><?php endif; ?>
          <ul>
            <?php foreach ($reminders as $r):
                $amounts = [];
                if ($r["water_ml"] !== null) $amounts[] = (int)$r["water_ml"] . " ml";
                if ($r["cuts"] !== null)     $amounts[] = (int)$r["cuts"] . " cut" . ((int)$r["cuts"] === 1 ? "" : "s"); ?>
              <li>
                <a href="/pages/plant-info.php?id=<?= (int)$r["plant_ID"] ?>"><?= h($r["reminder_info"]) ?></a>
                <span class="<?= (int)$r["days_left"] < 0 ? "late" : "muted" ?>"> — <?= h(days_text($r["days_left"])) ?></span>
                <?php if ($amounts): ?><span class="muted">· <?= h(implode(", ", $amounts)) ?></span><?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        </section>
        <section class="note">
          <h2>notes!</h2>
          <?php if (!$notes): ?><p class="muted">No notes yet. <a href="/pages/add-note.php">Write one!</a></p><?php endif; ?>
          <ul>
            <?php foreach ($notes as $n):
                $name = explode("\n", (string)$n["note_info"], 2)[0];
                $name = strlen($name) > 50 ? substr($name, 0, 47) . "…" : $name; ?>
              <li>
                <a href="/pages/view-note.php?id=<?= (int)$n["note_ID"] ?>"><?= h($name) ?></a>
                <span class="muted">(<?= h($n["note_date"]) ?>)</span>
              </li>
            <?php endforeach; ?>
          </ul>
        </section>
      </div>
      <div><?php render_shelf($plants); ?></div>
    </div>
  </main>
</body>
</html>
