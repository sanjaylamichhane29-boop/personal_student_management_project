
<?php

require_once "database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: forgot-password.html");
    exit;
}

$email = strtolower(trim($_POST["email"] ?? ""));
$newPassword = $_POST["new_password"] ?? "";
$confirmPassword = $_POST["confirm_password"] ?? "";

// Check required fields
if ($email === "" || $newPassword === "" || $confirmPassword === "") {
    exit("Please complete all fields.");
}

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Please enter a valid email address.");
}

// Validate password
if (strlen($newPassword) < 6) {
    exit("Password must contain at least 6 characters.");
}

// Confirm password
if ($newPassword !== $confirmPassword) {
    exit("Passwords do not match.");
}

try {

    // Find user
    $stmt = $pdo->prepare(
        "SELECT id FROM users WHERE email = ?"
    );

    $stmt->execute([$email]);

    $user = $stmt->fetch();

    if (!$user) {
        exit("No account found with this email.");
    }

    // Hash new password
    $hashedPassword = password_hash(
        $newPassword,
        PASSWORD_DEFAULT
    );

    // Update password
    $update = $pdo->prepare(
        "UPDATE users SET password = ? WHERE id = ?"
    );

    $update->execute([
        $hashedPassword,
        $user["id"]
    ]);

  header("Location: forgot-password.html?success=1");
exit;
} catch (PDOException $e) {

    error_log("Password reset error: " . $e->getMessage());

    http_response_code(500);

    exit("Something went wrong. Please try again.");

}
?>
