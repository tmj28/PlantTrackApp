<?php
/* Care helpers shared by the plant pages.
   - detects whether care_info's pruning column is named "pruning" or "pruning_amount"
   - keeps a plant's "Upcoming ..." reminder + its watering/pruning/both subtype row correct */

/** Name of the care_info pruning column in YOUR database (null if neither exists). */
function care_prune_col(PDO $pdo): ?string {
    static $col = false;
    if ($col === false) {
        $col = null;
        foreach ($pdo->query("SHOW COLUMNS FROM care_info")->fetchAll() as $c) {
            if ($c["Field"] === "pruning_amount") { $col = "pruning_amount"; break; }
            if ($c["Field"] === "pruning")        { $col = "pruning"; }
        }
    }
    return $col;
}
/** SQL fragment for "the species' pruning guidance", aliased as pruning_guidance. */
function care_prune_expr(PDO $pdo, string $alias = "ci"): string {
    $c = care_prune_col($pdo);
    return $c ? "$alias.$c AS pruning_guidance" : "NULL AS pruning_guidance";
}

function water_ml_for(?int $species_freq): int {          // same rule as setup_and_fill.sql
    $f = $species_freq ?? 7;
    return $f >= 21 ? 100 : ($f >= 14 ? 150 : ($f >= 7 ? 250 : 200));
}
function prune_cuts_for(?int $guidance): int {            // at least 1 cut
    return max(1, $guidance ?? 1);
}

/** Make sure the plant has an "Upcoming" reminder with exactly one correct subtype row. */
function sync_plant_reminders(PDO $pdo, int $plant_id, int $user_id): void {
    $s = $pdo->prepare(
        "SELECT p.plant_name, p.type, p.frequency, ci.recommended_frequency, " . care_prune_expr($pdo) . "
         FROM plant AS p LEFT JOIN care_info AS ci ON ci.species_ID = p.species_ID
         WHERE p.plant_ID = ? AND p.user_ID = ?"
    );
    $s->execute([$plant_id, $user_id]);
    $p = $s->fetch();
    if (!$p) return;                                      // not this user's plant

    $water = water_ml_for($p["recommended_frequency"] === null ? null : (int)$p["recommended_frequency"]);
    $cuts  = prune_cuts_for($p["pruning_guidance"] === null ? null : (int)$p["pruning_guidance"]);
    $info  = "Upcoming " . strtolower($p["type"]) . " for " . $p["plant_name"];

    $own = !$pdo->inTransaction();
    if ($own) $pdo->beginTransaction();
    try {
        $r = $pdo->prepare("SELECT reminder_ID FROM reminder WHERE plant_ID = ? AND reminder_info LIKE 'Upcoming %'");
        $r->execute([$plant_id]);
        $ids = $r->fetchAll(PDO::FETCH_COLUMN);

        if (!$ids) {                                      // no trigger / no reminder yet: create one
            $pdo->prepare("INSERT INTO reminder (due_date, reminder_info, plant_ID) VALUES (DATE_ADD(CURDATE(), INTERVAL ? DAY), ?, ?)")
                ->execute([(int)$p["frequency"], $info, $plant_id]);
            $ids = [(int)$pdo->lastInsertId()];
        } else {
            $pdo->prepare("UPDATE reminder SET reminder_info = ? WHERE plant_ID = ? AND reminder_info LIKE 'Upcoming %'")
                ->execute([$info, $plant_id]);
        }

        foreach ($ids as $rid) {                          // exactly one subtype row, matching the plant's type
            foreach (["watering_reminder", "pruning_reminder", "both_reminder"] as $t) {
                $pdo->prepare("DELETE FROM $t WHERE reminder_ID = ?")->execute([$rid]);
            }
            if ($p["type"] === "Water")     $pdo->prepare("INSERT INTO watering_reminder (reminder_ID, water_amount_ml) VALUES (?, ?)")->execute([$rid, $water]);
            elseif ($p["type"] === "Prune") $pdo->prepare("INSERT INTO pruning_reminder (reminder_ID, pruning_amount) VALUES (?, ?)")->execute([$rid, $cuts]);
            else                            $pdo->prepare("INSERT INTO both_reminder (reminder_ID, water_amount_ml, pruning_amount) VALUES (?, ?, ?)")->execute([$rid, $water, $cuts]);
        }
        if ($own) $pdo->commit();
    } catch (PDOException $e) {
        if ($own && $pdo->inTransaction()) $pdo->rollBack();
        error_log($e->getMessage());
    }
}
