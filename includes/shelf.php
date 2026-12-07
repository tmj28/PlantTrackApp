<?php
/* =====================================================================
   The plant shelf (used by my-plants.php and the dashboard).

   Rules: at most 3 plants per shelf. Extra plants go on page 2, 3, ... of the shelf (?shelf=2).

   CALIBRATING (one-time): open /pages/my-plants.php?shelfdebug=1
     - yellow lines = the shelf surfaces and green dots = where each pot's bottom-centre sits
     - click on the picture to read the x% / y% under your mouse
     - click the LEFT end and the RIGHT end of each shelf's top surface, then put the numbers below
   ===================================================================== */

/* One row per shelf: [y%  (height of the surface the pots stand on),  x-left%,  x-right%]
   These are starting guesses. */
const SHELF_ROWS = [
    [3, 14, 86],    // top shelf
    [45, 14, 86],    // middle shelf
    [86, 14, 86],    // bottom shelf
];
const SHELF_PER_ROW     = 3;      // plants per shelf
const SHELF_PLANT_WIDTH = 20;     // width of each plant, as a % of the shelf picture's width
const SHELF_MAX_WIDTH   = 400;    // px: the shelf picture's maximum width on screen (same on every page)

/* Days until the next care. Needs the plant table aliased as "p". */
const DAYS_LEFT_SQL = "COALESCE(
    DATEDIFF(DATE_ADD((SELECT MAX(m.maintenance_date) FROM maintenance m WHERE m.plant_ID = p.plant_ID),
                      INTERVAL p.frequency DAY), CURDATE()),
    DATEDIFF((SELECT MIN(r.due_date) FROM reminder r WHERE r.plant_ID = p.plant_ID), CURDATE())
)";

/* Water and Both plants use the water pictures, Prune plants use the prune pictures.
   days_left >= 0 -> 1 (good, including due today) | 1-2 days overdue -> 2 | 3+ days overdue -> 3 */
function plant_sprite(string $type, $days_left): string {
    $family = $type === "Prune" ? "prune" : "water";
    $d = $days_left === null ? 0 : (int)$days_left;
    $level = $d >= 0 ? 1 : ($d >= -2 ? 2 : 3);
    return "/assets/{$family}%20{$level}.png";
}

function fetch_shelf_plants(PDO $pdo, int $user_id): array {
    $stmt = $pdo->prepare(
        "SELECT p.plant_ID, p.plant_name, p.type, " . DAYS_LEFT_SQL . " AS days_left
         FROM plant AS p WHERE p.user_ID = ? ORDER BY p.plant_name"
    );
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

/* The picture for one plant (used on the edit and info pages). */
function plant_status_sprite(PDO $pdo, int $plant_id, int $user_id): string {
    $s = $pdo->prepare("SELECT p.type, " . DAYS_LEFT_SQL . " AS days_left FROM plant AS p WHERE p.plant_ID = ? AND p.user_ID = ?");
    $s->execute([$plant_id, $user_id]);
    $r = $s->fetch();
    return $r ? plant_sprite($r["type"], $r["days_left"]) : "/assets/pot.png";
}

/* [x%, y%] for every spot on the shelf, left to right, top shelf first. */
function shelf_slots(): array {
    $slots = [];
    foreach (SHELF_ROWS as [$y, $x0, $x1]) {
        for ($i = 0; $i < SHELF_PER_ROW; $i++) {
            $slots[] = [$x0 + ($i + 0.5) * ($x1 - $x0) / SHELF_PER_ROW, $y];
        }
    }
    return $slots;
}

function shelf_css(): string {
    $w = SHELF_PLANT_WIDTH; $max = SHELF_MAX_WIDTH;
    return <<<CSS
    .shelf{ position:relative; width:100%; max-width:{$max}px; margin:40px auto; left: 40px;}
    .shelf-bg{ display:block; width:100%; height:auto; image-rendering:pixelated; }
    .slot{ position:absolute; width:{$w}%; transform:translate(-50%,-100%); }
    .slot img{ display:block; width:100%; height:auto; image-rendering:pixelated; }
    .slot:hover::after, .slot:focus-visible::after{
      content:attr(data-name); position:absolute; left:50%; bottom:100%; transform:translateX(-50%);
      background:#000; color:#fff; padding:.15rem .6rem; border-radius:999px; font-size:.8rem; white-space:nowrap; z-index:3;
    }
    .shelf-note{ color:#fff; text-align:center; margin:.6rem 0 0; }
    .shelf-pager{ display:flex; justify-content:center; gap:1rem; margin-top:.6rem; color:#fff; }
    .shelf-pager a{ color:#fff; }
    .shelf-debug{ position:absolute; inset:0; z-index:2; pointer-events:none;
      background-image:linear-gradient(to right,rgba(255,0,0,.35) 1px,transparent 1px),linear-gradient(to bottom,rgba(255,0,0,.35) 1px,transparent 1px);
      background-size:10% 10%; }
    .shelf-debug .row{ position:absolute; border-top:3px solid #ffd54a; }
    .shelf-debug .dot{ position:absolute; width:10px; height:10px; margin:-5px 0 0 -5px; border-radius:50%; background:#2ecc71; }
    .shelf-readout{ position:fixed; right:12px; bottom:12px; background:#000; color:#fff; padding:.5rem .8rem; border-radius:8px; z-index:200; }
CSS;
}

function render_shelf(array $plants): void {
    $slots   = shelf_slots();
    $perPage = count($slots);
    $pages   = max(1, (int)ceil(count($plants) / $perPage));
    $page    = min(max(1, (int)($_GET["shelf"] ?? 1)), $pages);
    $shown   = array_slice($plants, ($page - 1) * $perPage, $perPage);
    $debug   = ($_GET["shelfdebug"] ?? "") === "1";

    echo '<div class="shelf" id="shelf"><img class="shelf-bg" src="/assets/plant%20shelf.png" alt="">';
    foreach ($shown as $i => $p) {
        [$x, $y] = $slots[$i];
        echo '<a class="slot" style="left:' . round($x, 2) . '%; top:' . (int)$y . '%;' . ($debug ? ' pointer-events:none;' : '') . '" href="/pages/plant-info.php?id=' . (int)$p["plant_ID"]
           . '" data-name="' . h($p["plant_name"]) . '"' . ($debug ? ' tabindex="-1"' : '') . '>'
           . '<img src="' . h(plant_sprite($p["type"], $p["days_left"])) . '" alt="' . h($p["plant_name"]) . '"></a>';
    }
    if ($debug) {
        echo '<div class="shelf-debug">';
        foreach (SHELF_ROWS as [$y, $x0, $x1]) echo '<div class="row" style="top:' . (int)$y . '%; left:' . (int)$x0 . '%; width:' . ((int)$x1 - (int)$x0) . '%"></div>';
        foreach ($slots as [$x, $y]) echo '<div class="dot" style="left:' . round($x, 2) . '%; top:' . (int)$y . '%"></div>';
        echo '</div></div><div class="shelf-readout" id="shelf-readout">click the picture to read x% / y%</div>'
           . '<script>document.getElementById("shelf").addEventListener("click",function(e){var r=this.getBoundingClientRect();'
           . 'document.getElementById("shelf-readout").textContent="x: "+((e.clientX-r.left)/r.width*100).toFixed(1)+"%   y: "+((e.clientY-r.top)/r.height*100).toFixed(1)+"%";});</script>';
    } else {
        echo '</div>';
    }

    if (!$plants) {
        echo '<p class="shelf-note">Your shelf is empty. <a href="/pages/add-plant.php" style="color:#fff">Add a plant!</a></p>';
    } elseif ($pages > 1) {
        $base = strtok($_SERVER["REQUEST_URI"], "?") . "?" . ($debug ? "shelfdebug=1&" : "") . "shelf=";
        echo '<div class="shelf-pager">'
           . ($page > 1 ? '<a href="' . h($base . ($page - 1)) . '">‹ previous shelf</a>' : '')
           . '<span>shelf ' . $page . ' of ' . $pages . '</span>'
           . ($page < $pages ? '<a href="' . h($base . ($page + 1)) . '">next shelf ›</a>' : '')
           . '</div>';
    }
}
