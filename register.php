
<?php
session_start();

require_once "database.php";

// Only allow POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: register.html");
    exit;
}

$fullName = trim($_POST["full_name"] ?? "");
$email = strtolower(trim($_POST["email"] ?? ""));
$password = $_POST["password"] ?? "";
$confirmPassword = $_POST["confirm_password"] ?? "";

// Validate required fields
if ($fullName === "" || $email === "" || $password === "" || $confirmPassword === "") {
    exit("Please complete all fields.");
}

// Validate name
if (strlen($fullName) > 100) {
    exit("Name must not exceed 100 characters.");
}

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Please enter a valid email address.");
}

if (strlen($email) > 150) {
    exit("Email must not exceed 150 characters.");
}

// Validate password
if (strlen($password) < 6) {
    exit("Password must contain at least 6 characters.");
}

// Confirm password
if ($password !== $confirmPassword) {
    exit("Passwords do not match.");
}

try {

    // Check whether email already exists
    $check = $pdo->prepare(
        "SELECT id FROM users WHERE email = ? LIMIT 1"
    );

    $check->execute([$email]);

    if ($check->fetch()) {
        exit("This email is already registered. Please login.");
    }

    // Securely hash password
    $hashedPassword = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // Insert new user
    $stmt = $pdo->prepare(
        "INSERT INTO users (full_name, email, password)
         VALUES (?, ?, ?)"
    );

    $stmt->execute([
        $fullName,
        $email,
        $hashedPassword
    ]);

    // Redirect after successful registration
    header("Location: login.html?registered=1");
    exit;

} catch (PDOException $e) {

    error_log("Registration error: " . $e->getMessage());

    http_response_code(500);

    exit("Something went wrong. Please try again.");

}
