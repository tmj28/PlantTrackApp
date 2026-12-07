<?php

$db_host = "127.0.0.1";
$db_port = 3307;
$db_name = "plant_management";

$db_user = getenv("DB_USER");
$db_pass = getenv("DB_PASSWORD");

$instance = getenv("INSTANCE_CONNECTION_NAME");

// Determine whether the app is running locally or on Cloud Run
if ($instance) {
    // Google Cloud Run connection
    $dsn = "mysql:unix_socket=/cloudsql/$instance;dbname=$db_name;charset=utf8mb4";
} else {
    // Local connection using Cloud SQL Auth Proxy
    $dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4";
}

try {
    $pdo = new PDO(
        $dsn,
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
unset($db_host, $db_port, $db_name, $db_user, $db_pass, $instance, $dsn);