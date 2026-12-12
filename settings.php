
<?php
session_start();
require_once "database.php";

// Protect page
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}

$userId = (int) $_SESSION["user_id"];

// Get user information
$stmt = $pdo->prepare(
    "SELECT full_name, email, created_at
     FROM users
     WHERE id = ?
     LIMIT 1"
);

$stmt->execute([$userId]);
$user = $stmt->fetch();

// Check user
if (!$user) {
    session_unset();
    session_destroy();
    header("Location: login.html");
    exit;
}

// Escape user information
$fullName = htmlspecialchars(
    $user["full_name"],
    ENT_QUOTES,
    "UTF-8"
);

$email = htmlspecialchars(
    $user["email"],
    ENT_QUOTES,
    "UTF-8"
);

// Format joining date
$joinedDate = "Not available";

if (!empty($user["created_at"])) {
    $timestamp = strtotime($user["created_at"]);

    if ($timestamp !== false) {
        $joinedDate = date("F d, Y", $timestamp);
    } else {
        $joinedDate = $user["created_at"];
    }
}

$joinedDate = htmlspecialchars(
    $joinedDate,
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

    <title>Settings | MyManager</title>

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

            <a href="profile.php" class="pm-nav-link">
                <span class="pm-nav-icon">◎</span>
                <span>My Profile</span>
            </a>

            <a href="settings.php" class="pm-nav-link active">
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
                    <strong><?php echo $fullName; ?></strong>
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
                <h2>Settings</h2>
                <p>Manage your account and preferences.</p>
            </div>

            <div class="pm-topbar-right">
                <div class="pm-topbar-avatar">
                    <?php echo htmlspecialchars($initial, ENT_QUOTES, "UTF-8"); ?>
                </div>
            </div>

        </header>

        <!-- Settings Content -->
        <div class="pm-content pm-settings-content">

            <div class="pm-settings-heading">
                <div>
                    <span class="pm-settings-eyebrow">PERSONAL MANAGEMENT</span>
                    <h1>Account Settings</h1>
                    <p>Manage your personal details, security and account.</p>
                </div>
            </div>

            <!-- Account Overview -->
            <section class="pm-settings-overview">

                <div class="pm-settings-user-avatar">
                    <?php echo htmlspecialchars($initial, ENT_QUOTES, "UTF-8"); ?>
                </div>

                <div class="pm-settings-user-details">

                    <span class="pm-settings-account-label">
                        <span></span> Personal Account
                    </span>

                    <h2><?php echo $fullName; ?></h2>

                    <p><?php echo $email; ?></p>

                </div>

                <a href="profile.php" class="pm-settings-edit-btn">
                    Edit Profile <span>→</span>
                </a>

            </section>

            <!-- Account Information -->
            <section class="pm-settings-section">

                <div class="pm-settings-section-heading">

                    <div class="pm-settings-icon">◎</div>

                    <div>
                        <h2>Account Information</h2>
                        <p>Your registered personal account details.</p>
                    </div>

                </div>

                <div class="pm-settings-info-grid">

                    <div class="pm-settings-info-item">
                        <span>Full Name</span>
                        <strong><?php echo $fullName; ?></strong>
                    </div>

                    <div class="pm-settings-info-item">
                        <span>Email Address</span>
                        <strong><?php echo $email; ?></strong>
                    </div>

                    <div class="pm-settings-info-item">
                        <span>Account Type</span>
                        <strong>Personal Account</strong>
                    </div>

                    <div class="pm-settings-info-item">
                        <span>Member Since</span>
                        <strong><?php echo $joinedDate; ?></strong>
                    </div>

                </div>

            </section>

            <!-- Security -->
            <section class="pm-settings-section">

                <div class="pm-settings-section-heading">

                    <div class="pm-settings-icon">♧</div>

                    <div>
                        <h2>Security & Privacy</h2>
                        <p>Keep your personal account information secure.</p>
                    </div>

                </div>

                <div class="pm-settings-action-row">

                    <div class="pm-settings-action-icon">🔒</div>

                    <div class="pm-settings-action-info">
                        <strong>Password & Account Security</strong>
                        <p>Update your password and personal information.</p>
                    </div>

                    <a href="profile.php" class="pm-settings-action-link">
                        Manage <span>→</span>
                    </a>

                </div>

            </section>

            <!-- Quick Links -->
            <section class="pm-settings-section">

                <div class="pm-settings-section-heading">

                    <div class="pm-settings-icon">⌘</div>

                    <div>
                        <h2>Quick Access</h2>
                        <p>Go directly to your frequently used pages.</p>
                    </div>

                </div>

                <div class="pm-settings-quick-grid">

                    <a href="profile.php" class="pm-settings-quick-card">
                        <div class="pm-settings-quick-icon">◎</div>
                        <strong>My Profile</strong>
                        <span>Manage personal details</span>
                        <span class="pm-settings-quick-arrow">→</span>
                    </a>

                    <a href="calendar.php" class="pm-settings-quick-card">
                        <div class="pm-settings-quick-icon">▦</div>
                        <strong>My Calendar</strong>
                        <span>View your events</span>
                        <span class="pm-settings-quick-arrow">→</span>
                    </a>

                    <a href="tasks.php" class="pm-settings-quick-card">
                        <div class="pm-settings-quick-icon">✓</div>
                        <strong>My Tasks</strong>
                        <span>Manage your activities</span>
                        <span class="pm-settings-quick-arrow">→</span>
                    </a>

                    <a href="notes.php" class="pm-settings-quick-card">
                        <div class="pm-settings-quick-icon">▤</div>
                        <strong>My Notes</strong>
                        <span>Access saved notes</span>
                        <span class="pm-settings-quick-arrow">→</span>
                    </a>

                </div>

            </section>

            <!-- Logout -->
            <section class="pm-settings-logout-section">

                <div class="pm-settings-logout-icon">↪</div>

                <div class="pm-settings-logout-info">
                    <h2>Sign Out</h2>
                    <p>Sign out of your MyManager account securely.</p>
                </div>

                <a href="logout.php" class="pm-settings-logout-btn">
                    Logout <span>→</span>
                </a>

            </section>

            <footer class="pm-settings-footer">
                MyManager Personal Management System
            </footer>

        </div>

    </main>

</div>

<script src="script.js"></script>

</body>
</html>
