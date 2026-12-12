
<?php

ini_set("default_charset", "UTF-8");
header("Content-Type: text/html; charset=UTF-8");

// Start the session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// AwardSpace database details
$host = "fdb1028.awardspace.net";
$dbname = "4807721_personalmanagement33";
$username = "4807721_personalmanagement33";
$password = "";

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {

    error_log("Database connection error: " . $e->getMessage());

    exit("Database connection failed. Please check your database settings.");

}
