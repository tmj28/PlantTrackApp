<?php
require_once __DIR__ . "/auth/auth.php";
require_once __DIR__ . "/config/db.php";

function days_text($d): string {
    if ($d === null) return "—";
    $d = (int)$d;
    if ($d < 0)  return abs($d) . " day" . (abs($d) === 1 ? "" : "s") . " overdue";
    if ($d === 0) return "due today";
    return "in $d day" . ($d === 1 ? "" : "s");
}

$stmt = $pdo->prepare(
    "SELECT r.reminder_info, r.due_date, r.plant_ID, DATEDIFF(r.due_date, CURDATE()) AS days_left
     FROM reminder AS r JOIN plant AS p ON r.plant_ID = p.plant_ID
     WHERE p.user_ID = ?
     ORDER BY r.due_date ASC
     LIMIT 8"
);
$stmt->execute([$user_id]);
$reminders = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT note_ID, note_info, note_date FROM notes
     WHERE user_ID = ? ORDER BY note_date DESC, note_ID DESC LIMIT 5"
);
$stmt->execute([$user_id]);
$notes = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT plant_ID, plant_name FROM plant WHERE user_ID = ? ORDER BY plant_name");
$stmt->execute([$user_id]);
$plants = $stmt->fetchAll();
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
    .frame{ background:url("/assets/plant%20shelf.png") center/contain no-repeat; border:0; image-rendering:pixelated; }
    /* reminders / notes boards. Swap in your art here when it's ready:
    .note{ background:url("/assets/dashboard%20reminders%20and%20notes.png") center/100% 100% no-repeat; border:0; } */
    .note{ margin-bottom:1.2rem; }
    .note ul{ list-style:none; margin:0; padding:0; }
    .note li{ padding:.3rem 0; border-bottom:1px solid #0002; }
    .note li:last-child{ border:0; }
    .late{ color:#b3261e; font-weight:700; }
    .muted{ opacity:.7; }
    .plantlist{ color:#fff; margin-top:.8rem; padding-left:1.2rem; }
    .bar form{ margin:0; }
  </style>
</head>
<body>
  <header class="bar">
    <a class="pill" href="/pages/my-plants.php">my plants!</a>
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
      <div>
        <section class="note">
          <h2>reminders!</h2>
          <?php if (!$reminders): ?><p class="muted">Nothing scheduled yet.</p><?php endif; ?>
          <ul>
            <?php foreach ($reminders as $r): ?>
              <li>
                <a href="/pages/plant-info.php?id=<?= (int)$r["plant_ID"] ?>"><?= h($r["reminder_info"]) ?></a>
                <span class="<?= (int)$r["days_left"] < 0 ? "late" : "muted" ?>"> — <?= h(days_text($r["days_left"])) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </section>
        <section class="note">
          <h2>notes!</h2>
          <?php if (!$notes): ?><p class="muted">No notes yet.</p><?php endif; ?>
          <ul>
            <?php foreach ($notes as $n):
                $t = (string)$n["note_info"];
                $t = strlen($t) > 60 ? substr($t, 0, 57) . "…" : $t; ?>
              <li><?= h($t) ?> <span class="muted">(<?= h($n["note_date"]) ?>)</span></li>
            <?php endforeach; ?>
          </ul>
        </section>
      </div>
      <div>
        <div class="frame"></div>
        <ul class="plantlist">
          <?php foreach ($plants as $p): ?>
            <li><a href="/pages/plant-info.php?id=<?= (int)$p["plant_ID"] ?>"><?= h($p["plant_name"]) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </main>
</body>
</html>