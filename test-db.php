<?php

require_once "db.php";

echo "Successfully connected to GCP MySQL!<br>";

$stmt = $pdo->query("SELECT COUNT(*) FROM plant_species");

$count = $stmt->fetchColumn();

echo "Number of plant species: " . $count;