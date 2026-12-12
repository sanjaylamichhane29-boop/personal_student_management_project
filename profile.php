
<?php
session_start();
require_once "database.php";

// Protect page
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}

$userId = (int) $_SESSION["user_id"];

$message = "";
$error = "";

// Create CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Get current user
$stmt = $pdo->prepare(
    "SELECT id, full_name, email, password
     FROM users
     WHERE id = ?
     LIMIT 1"
);

$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    session_unset();
    session_destroy();
    header("Location: login.html");
    exit;
}

// Update profile
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {

        $error = "Invalid request. Please refresh the page and try again.";

    } else {

        $fullName = trim($_POST["full_name"] ?? "");
        $email = strtolower(trim($_POST["email"] ?? ""));

        $currentPassword = $_POST["current_password"] ?? "";
        $newPassword = $_POST["new_password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";

        if ($fullName === "" || $email === "") {

            $error = "Name and email are required.";

        } elseif (strlen($fullName) > 100) {

            $error = "Name must not exceed 100 characters.";

        } elseif (strlen($email) > 150) {

            $error = "Email must not exceed 150 characters.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $error = "Please enter a valid email address.";

        } elseif ($newPassword !== "" && $currentPassword === "") {

            $error = "Enter your current password to change it.";

        } elseif (
            $newPassword !== "" &&
            !password_verify($currentPassword, $user["password"])
        ) {

            $error = "Your current password is incorrect.";

        } elseif ($newPassword !== "" && strlen($newPassword) < 6) {

            $error = "New password must contain at least 6 characters.";

        } elseif ($newPassword !== "" && $newPassword !== $confirmPassword) {

            $error = "New passwords do not match.";

        } else {

            // Check duplicate email
            $check = $pdo->prepare(
                "SELECT id FROM users
                 WHERE email = ? AND id != ?
                 LIMIT 1"
            );

            $check->execute([$email, $userId]);

            if ($check->fetch()) {

                $error = "This email is already used by another account.";

            } else {

                if ($newPassword !== "") {

                    $hashedPassword = password_hash(
                        $newPassword,
                        PASSWORD_DEFAULT
                    );

                    $update = $pdo->prepare(
                        "UPDATE users
                         SET full_name = ?, email = ?, password = ?
                         WHERE id = ?"
                    );

                    $update->execute([
                        $fullName,
                        $email,
                        $hashedPassword,
                        $userId
                    ]);

                } else {

                    $update = $pdo->prepare(
                        "UPDATE users
                         SET full_name = ?, email = ?
                         WHERE id = ?"
                    );

                    $update->execute([
                        $fullName,
                        $email,
                        $userId
                    ]);
                }

                // Update session
                $_SESSION["user_name"] = $fullName;
                $_SESSION["user_email"] = $email;

                // Regenerate CSRF token
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                header("Location: profile.php?updated=1");
                exit;
            }
        }

        // Keep submitted information if validation fails
        $user["full_name"] = $fullName;
        $user["email"] = $email;
    }
}

// Success message
if (isset($_GET["updated"])) {
    $message = "Your profile has been updated successfully!";
}

// Prepare display information
$displayName = htmlspecialchars(
    $user["full_name"],
    ENT_QUOTES,
    "UTF-8"
);

$displayEmail = htmlspecialchars(
    $user["email"],
    ENT_QUOTES,
    "UTF-8"
);

$initial = strtoupper(substr(trim($user["full_name"]), 0, 1));

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | MyManager</title>

    <link rel="stylesheet" href="style.css">
</head>

<body class="dashboard-body">

<div class="pm-layout">

    <!-- Sidebar -->
    <aside class="pm-sidebar" id="pmSidebar">

        <div class="pm-brand">
            <div class="pm-brand-icon">M</div>
            <span>MyManager</span>
        </div>

        <p class="pm-sidebar-label">MAIN MENU</p>

        <nav class="pm-nav">

            <a href="dashboard.php" class="pm-nav-link">
                <span class="pm-nav-icon">⌂</span>
                <span>Dashboard</span>
            </a>

            <a href="tasks.php" class="pm-nav-link">
                <span class="pm-nav-icon">✓</span>
                <span>My Tasks</span>
            </a>

            <a href="notes.php" class="pm-nav-link">
                <span class="pm-nav-icon">▤</span>
                <span>My Notes</span>
            </a>

            <a href="calendar.php" class="pm-nav-link">
                <span class="pm-nav-icon">▦</span>
                <span>Calendar</span>
            </a>

            <a href="profile.php" class="pm-nav-link active">
                <span class="pm-nav-icon">◎</span>
                <span>My Profile</span>
            </a>

            <a href="settings.php" class="pm-nav-link">
                <span class="pm-nav-icon">⚙</span>
                <span>Settings</span>
            </a>

        </nav>

        <div class="pm-sidebar-bottom">

            <div class="pm-sidebar-user">
                <div class="pm-avatar">
                    <?php echo htmlspecialchars($initial, ENT_QUOTES, "UTF-8"); ?>
                </div>

                <div class="pm-user-info">
                    <strong><?php echo $displayName; ?></strong>
                    <span>Personal Account</span>
                </div>
            </div>

            <a href="logout.php" class="pm-logout">
                <span>↪</span>
                Logout
            </a>

        </div>

    </aside>

    <div class="pm-overlay" id="pmOverlay"></div>

    <!-- Main Content -->
    <main class="pm-main">

        <!-- Topbar -->
          <header class="pm-topbar pm-spaced-topbar">
            <button
                type="button"
                class="pm-menu-toggle"
                id="pmMenuToggle"
                aria-label="Open navigation menu"
            >
                ☰
            </button>

            <div>
                <h2>My Profile</h2>
                <p>Manage your personal account information.</p>
            </div>

            <div class="pm-topbar-right">
                <div class="pm-topbar-avatar">
                    <?php echo htmlspecialchars($initial, ENT_QUOTES, "UTF-8"); ?>
                </div>
            </div>

        </header>

        <!-- Content -->
        <div class="pm-content pm-profile-content">

            <div class="pm-profile-heading">
                <div>
                    <span class="pm-profile-eyebrow">ACCOUNT MANAGEMENT</span>
                    <h1>Profile Overview</h1>
                    <p>Keep your personal information up to date.</p>
                </div>
            </div>

            <!-- Messages -->
            <?php if ($message !== ""): ?>
                <div class="pm-profile-alert success">
                    <span>✓</span>
                    <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== ""): ?>
                <div class="pm-profile-alert error">
                    <span>!</span>
                    <?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?>
                </div>
            <?php endif; ?>

            <!-- Profile Overview Card -->
            <section class="pm-profile-card">

                <div class="pm-profile-avatar">
                    <?php echo htmlspecialchars($initial, ENT_QUOTES, "UTF-8"); ?>
                </div>

                <div class="pm-profile-details">
                    <span class="pm-profile-status">
                        <span></span> Account
                    </span>

                    <h2><?php echo $displayName; ?></h2>

                    <p><?php echo $displayEmail; ?></p>
                </div>

                <div class="pm-profile-card-tag">
                    Personal Account
                </div>

            </section>

            <!-- Profile Form -->
            <form method="POST" action="profile.php" class="pm-profile-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8"); ?>"
                >

                <!-- Personal Information -->
                <section class="pm-profile-section">

                    <div class="pm-profile-section-heading">
                        <div class="pm-profile-section-icon">◎</div>

                        <div>
                            <h2>Personal Information</h2>
                            <p>Update your name and email address.</p>
                        </div>
                    </div>

                    <div class="pm-profile-fields">

                        <div class="pm-profile-field">
                            <label for="full_name">Full Name</label>

                            <input
                                type="text"
                                id="full_name"
                                name="full_name"
                                value="<?php echo htmlspecialchars($user["full_name"], ENT_QUOTES, "UTF-8"); ?>"
                                placeholder="Enter your full name"
                                maxlength="100"
                                autocomplete="name"
                                required
                            >
                        </div>

                        <div class="pm-profile-field">
                            <label for="email">Email Address</label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="<?php echo htmlspecialchars($user["email"], ENT_QUOTES, "UTF-8"); ?>"
                                placeholder="Enter your email address"
                                maxlength="150"
                                autocomplete="email"
                                required
                            >
                        </div>

                    </div>

                </section>

                <!-- Password Section -->
                <section class="pm-profile-section">

                    <div class="pm-profile-section-heading">
                        <div class="pm-profile-section-icon">♧</div>

                        <div>
                            <h2>Change Password</h2>
                            <p>Update your password to keep your account secure.</p>
                        </div>
                    </div>

                    <div class="pm-password-notice">
                        Leave the password fields empty if you do not want to change your password.
                    </div>

                    <div class="pm-profile-fields">

                        <div class="pm-profile-field pm-profile-field-full">
                            <label for="current_password">Current Password</label>

                            <input
                                type="password"
                                id="current_password"
                                name="current_password"
                                placeholder="Enter your current password"
                                autocomplete="current-password"
                            >
                        </div>

                        <div class="pm-profile-field">
                            <label for="new_password">New Password</label>

                            <input
                                type="password"
                                id="new_password"
                                name="new_password"
                                placeholder="Enter new password"
                                minlength="6"
                                autocomplete="new-password"
                            >
                        </div>

                        <div class="pm-profile-field">
                            <label for="confirm_password">Confirm New Password</label>

                            <input
                                type="password"
                                id="confirm_password"
                                name="confirm_password"
                                placeholder="Confirm new password"
                                minlength="6"
                                autocomplete="new-password"
                            >
                        </div>

                    </div>

                </section>

                <!-- Save Button -->
                <div class="pm-profile-actions">

                    <button type="reset" class="pm-profile-reset">
                        Reset Changes
                    </button>

                    <button type="submit" class="pm-profile-save">
                        Save Changes <span>→</span>
                    </button>

                </div>

            </form>

        </div>

    </main>

</div>

<script src="script.js"></script>

</body>
</html>
