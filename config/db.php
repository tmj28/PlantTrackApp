<?php
/*
$host = "127.0.0.1";
$port = 3307;
$dbname = "plant_management";

$username = getenv("DB_USER");
$password = getenv("DB_PASSWORD");

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Database connection failed.");
}
    */

$db_host = "127.0.0.1";
$db_port = 3307;
$db_name = "plant_management";

$db_user = getenv("DB_USER");
$db_pass = getenv("DB_PASSWORD");

try {
    $pdo = new PDO(
        "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Database connection failed.");
}

// Don't leave database credentials sitting in global variables
unset($db_host, $db_port, $db_name, $db_user, $db_pass);