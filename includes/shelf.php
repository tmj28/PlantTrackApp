<?php
/* Plants on the shelf (used by my-plants.php and the dashboard). */

/* [left %, top %] of the shelf image where each pot's bottom-centre sits.
   These are starting guesses: adjust until the pots line up with the shelves in "plant shelf.png". */
const SHELF_SLOTS = [
    [22, 30], [50, 30], [78, 30],   // top shelf
    [22, 58], [50, 58], [78, 58],   // middle shelf
    [22, 86], [50, 86], [78, 86],   // bottom shelf
];

/* Water and Both plants use the water set, Prune plants use the prune set.
   days_left >= 0 -> 1 (good, including due today) | 1-2 days overdue -> 2 | 3+ days overdue -> 3 */
function plant_sprite(string $type, $days_left): string {
    $family = $type === "Prune" ? "prune" : "water";
    $d = $days_left === null ? 0 : (int)$days_left;
    $level = $d >= 0 ? 1 : ($d >= -2 ? 2 : 3);
    return "/assets/{$family}%20{$level}.png";
}

function fetch_shelf_plants(PDO $pdo, int $user_id): array {
    $stmt = $pdo->prepare(
        "SELECT p.plant_ID, p.plant_name, p.type,
                COALESCE(
                  DATEDIFF(DATE_ADD((SELECT MAX(m.maintenance_date) FROM maintenance m WHERE m.plant_ID = p.plant_ID),
                                    INTERVAL p.frequency DAY), CURDATE()),
                  DATEDIFF((SELECT MIN(r.due_date) FROM reminder r WHERE r.plant_ID = p.plant_ID), CURDATE())
                ) AS days_left
         FROM plant AS p WHERE p.user_ID = ? ORDER BY p.plant_name"
    );
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function shelf_css(): string {
    return <<<CSS
    .shelf{ position:relative; }
    .shelf-bg{ display:block; width:100%; height:auto; image-rendering:pixelated; }
    .slot{ position:absolute; width:22%; transform:translate(-50%,-100%); }
    .slot img{ display:block; width:100%; height:auto; image-rendering:pixelated; }
    .slot:hover::after, .slot:focus-visible::after{
      content:attr(data-name); position:absolute; left:50%; bottom:100%; transform:translateX(-50%);
      background:#000; color:#fff; padding:.15rem .6rem; border-radius:999px;
      font-size:.8rem; white-space:nowrap; z-index:2;
    }
    .shelf-more{ color:#fff; text-align:center; margin:.6rem 0 0; }
CSS;
}

function render_shelf(array $plants): void {
    $shown = array_slice($plants, 0, count(SHELF_SLOTS));
    $extra = count($plants) - count($shown);
    echo '<div class="shelf"><img class="shelf-bg" src="/assets/plant%20shelf.png" alt="">';
    foreach ($shown as $i => $p) {
        [$x, $y] = SHELF_SLOTS[$i];
        echo '<a class="slot" style="left:' . (int)$x . '%; top:' . (int)$y . '%;" href="/pages/plant-info.php?id=' . (int)$p["plant_ID"]
           . '" data-name="' . h($p["plant_name"]) . '"><img src="' . h(plant_sprite($p["type"], $p["days_left"]))
           . '" alt="' . h($p["plant_name"]) . '"></a>';
    }
    echo '</div>';
    if (!$plants)       echo '<p class="shelf-more">Your shelf is empty. <a href="/pages/add-plant.php">Add a plant!</a></p>';
    elseif ($extra > 0) echo '<p class="shelf-more">+' . (int)$extra . ' more in <a href="/pages/search.php">search</a></p>';
}
