
<?php

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.html");
    exit;
}

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

// Check empty fields
if (empty($email) || empty($password)) {
    header("Location: login.html?error=empty");
    exit;
}

try {

    $stmt = $pdo->prepare(
        "SELECT id, full_name, email, password
         FROM users
         WHERE email = ?
         LIMIT 1"
    );

    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user["password"])) {

        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["id"];
        $_SESSION["user_name"] = $user["full_name"];
        $_SESSION["user_email"] = $user["email"];

        header("Location: dashboard.php");
        exit;

    } else {

        // Redirect with login error
        header("Location: login.html?error=invalid");
        exit;
    }

} catch (PDOException $e) {

    error_log("Login error: " . $e->getMessage());

    http_response_code(500);
    exit("Something went wrong. Please try again.");

}
