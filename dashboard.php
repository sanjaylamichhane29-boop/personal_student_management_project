
<?php

// Start centralized session
require_once __DIR__ . "/session.php";

// Connect to database
require_once __DIR__ . "/database.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}

$userId = (int) $_SESSION["user_id"];

// Get user information
$stmt = $pdo->prepare(
    "SELECT full_name, email FROM users WHERE id = ?"
);

$stmt->execute([$userId]);
$user = $stmt->fetch();

// Check whether user exists
if (!$user) {
    $_SESSION = [];
    session_destroy();

    header("Location: login.html");
    exit;
}

// Count total tasks
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM tasks WHERE user_id = ?"
);
$stmt->execute([$userId]);
$totalTasks = (int) $stmt->fetchColumn();

// Count completed tasks
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM tasks
     WHERE user_id = ? AND status = 'completed'"
);
$stmt->execute([$userId]);
$completedTasks = (int) $stmt->fetchColumn();

// Count notes
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM notes WHERE user_id = ?"
);
$stmt->execute([$userId]);
$totalNotes = (int) $stmt->fetchColumn();

// Count upcoming events
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM events
     WHERE user_id = ? AND event_date >= CURDATE()"
);
$stmt->execute([$userId]);
$totalEvents = (int) $stmt->fetchColumn();

// Recent tasks
$stmt = $pdo->prepare(
    "SELECT title, status, due_date
     FROM tasks
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 4"
);
$stmt->execute([$userId]);
$recentTasks = $stmt->fetchAll();

// Upcoming events
$stmt = $pdo->prepare(
    "SELECT title, event_date, event_time
     FROM events
     WHERE user_id = ? AND event_date >= CURDATE()
     ORDER BY event_date ASC, event_time ASC
     LIMIT 4"
);
$stmt->execute([$userId]);
$upcomingEvents = $stmt->fetchAll();

// First name
$firstName = explode(" ", trim($user["full_name"]))[0];

// Task completion percentage
$completionRate = $totalTasks > 0
    ? round(($completedTasks / $totalTasks) * 100)
    : 0;

// Current date
$currentDate = date("l, F j, Y");

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | MyManager</title>

    <link rel="stylesheet" href="style.css">
</head>

<body class="pm-dashboard">

<div class="pm-layout">

    <!-- Mobile Overlay -->
    <div class="pm-overlay" id="pmOverlay"></div>

    <!-- Sidebar -->
    <aside class="pm-sidebar" id="pmSidebar">

        <a href="dashboard.php" class="pm-brand">
            <span class="pm-brand-icon">M</span>
            <span>MyManager</span>
        </a>

        <p class="pm-menu-label">WORKSPACE</p>

        <nav class="pm-nav">

            <a href="dashboard.php" class="pm-nav-link active">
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

            <p class="pm-menu-label pm-account-label">ACCOUNT</p>

            <a href="profile.php" class="pm-nav-link">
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
                    <?php echo strtoupper(substr($firstName, 0, 1)); ?>
                </div>

                <div class="pm-user-details">
                    <strong>
                        <?php echo htmlspecialchars($firstName, ENT_QUOTES, "UTF-8"); ?>
                    </strong>
                    <span>Personal Account</span>
                </div>
            </div>

            <a href="logout.php" class="pm-logout">
                <span>↪</span> Logout
            </a>

        </div>

    </aside>

    <!-- Main Content -->
    <main class="pm-main">

        <!-- Top Header -->
        <header class="pm-topbar">

            <div class="pm-topbar-left">

                <button
                    type="button"
                    class="pm-menu-toggle"
                    id="pmMenuToggle"
                    aria-label="Open navigation"
                    aria-expanded="false"
                >
                    ☰
                </button>

                <div>
                    <h1>Dashboard</h1>
                    <p><?php echo $currentDate; ?></p>
                </div>

            </div>

            <div class="pm-topbar-right">

                <div class="pm-top-user">
                    <div class="pm-avatar">
                        <?php echo strtoupper(substr($firstName, 0, 1)); ?>
                    </div>

                    <span>
                        <?php echo htmlspecialchars($user["full_name"], ENT_QUOTES, "UTF-8"); ?>
                    </span>
                </div>

            </div>

        </header>

        <div class="pm-content">

            <!-- Welcome Banner -->
            <section class="pm-welcome">

                <div class="pm-welcome-content">

                    <span class="pm-welcome-tag">YOUR PERSONAL SPACE</span>

                    <h2>
                        Welcome back,
                        <?php echo htmlspecialchars($firstName, ENT_QUOTES, "UTF-8"); ?>!
                    </h2>

                    <p>
                        Stay organized, focus on your goals, and make
                        every day productive.
                    </p>

                    <div class="pm-welcome-buttons">

                        <a href="tasks.php" class="pm-primary-button">
                            Manage Tasks <span>→</span>
                        </a>

                        <a href="calendar.php" class="pm-secondary-button">
                            View Calendar
                        </a>

                    </div>

                </div>

                <div class="pm-welcome-decoration">
                    <div class="pm-decoration-circle"></div>
                    <div class="pm-decoration-card">
                        <span>YOUR PROGRESS</span>
                        <strong><?php echo $completionRate; ?>%</strong>
                        <small>Tasks completed</small>
                    </div>
                </div>

            </section>

            <!-- Statistics -->
            <section class="pm-stats-grid">

                <div class="pm-stat-card">
                    <div class="pm-stat-top">
                        <span class="pm-stat-icon purple">T</span>
                        <span class="pm-stat-label">ALL TASKS</span>
                    </div>

                    <h3 class="pm-counter" data-count="<?php echo $totalTasks; ?>">
                        0
                    </h3>

                    <p>Total tasks created</p>
                </div>

                <div class="pm-stat-card">
                    <div class="pm-stat-top">
                        <span class="pm-stat-icon green">✓</span>
                        <span class="pm-stat-label">COMPLETED</span>
                    </div>

                    <h3 class="pm-counter" data-count="<?php echo $completedTasks; ?>">
                        0
                    </h3>

                    <p>Tasks completed</p>
                </div>

                <div class="pm-stat-card">
                    <div class="pm-stat-top">
                        <span class="pm-stat-icon orange">N</span>
                        <span class="pm-stat-label">MY NOTES</span>
                    </div>

                    <h3 class="pm-counter" data-count="<?php echo $totalNotes; ?>">
                        0
                    </h3>

                    <p>Personal notes saved</p>
                </div>

                <div class="pm-stat-card">
                    <div class="pm-stat-top">
                        <span class="pm-stat-icon blue">E</span>
                        <span class="pm-stat-label">UPCOMING</span>
                    </div>

                    <h3 class="pm-counter" data-count="<?php echo $totalEvents; ?>">
                        0
                    </h3>

                    <p>Upcoming events</p>
                </div>

            </section>

            <!-- Progress and Quick Actions -->
            <section class="pm-middle-grid">

                <div class="pm-panel pm-progress-panel">

                    <div class="pm-panel-heading">
                        <div>
                            <h3>Task Progress</h3>
                            <p>Keep moving towards your goals.</p>
                        </div>

                        <span class="pm-progress-percent">
                            <?php echo $completionRate; ?>%
                        </span>
                    </div>

                    <div class="pm-progress-track">
                        <div
                            class="pm-progress-fill"
                            data-progress="<?php echo $completionRate; ?>"
                        ></div>
                    </div>

                    <div class="pm-progress-footer">
                        <span>
                            <?php echo $completedTasks; ?> completed
                        </span>

                        <span>
                            <?php echo max(0, $totalTasks - $completedTasks); ?> remaining
                        </span>
                    </div>

                </div>

                <div class="pm-panel pm-quick-panel">

                    <div class="pm-panel-heading">
                        <div>
                            <h3>Quick Actions</h3>
                            <p>Get things done faster.</p>
                        </div>
                    </div>

                    <div class="pm-quick-actions">

                        <a href="tasks.php" class="pm-quick-action">
                            <span class="pm-quick-icon purple">+</span>
                            <span>Add Task</span>
                        </a>

                        <a href="notes.php" class="pm-quick-action">
                            <span class="pm-quick-icon orange">+</span>
                            <span>Write Note</span>
                        </a>

                        <a href="calendar.php" class="pm-quick-action">
                            <span class="pm-quick-icon blue">+</span>
                            <span>Add Event</span>
                        </a>

                    </div>

                </div>

            </section>

            <!-- Recent Tasks and Upcoming Events -->
            <section class="pm-bottom-grid">

                <!-- Recent Tasks -->
                <div class="pm-panel">

                    <div class="pm-panel-heading">

                        <div>
                            <h3>Recent Tasks</h3>
                            <p>Your latest activities.</p>
                        </div>

                        <a href="tasks.php" class="pm-view-all">
                            View all →
                        </a>

                    </div>

                    <div class="pm-list">

                        <?php if (count($recentTasks) > 0): ?>

                            <?php foreach ($recentTasks as $task): ?>

                                <div class="pm-list-item">

                                    <span class="pm-task-indicator <?php echo $task["status"] === "completed" ? "done" : ""; ?>">
                                        <?php echo $task["status"] === "completed" ? "✓" : ""; ?>
                                    </span>

                                    <div class="pm-list-info">
                                        <strong>
                                            <?php echo htmlspecialchars($task["title"], ENT_QUOTES, "UTF-8"); ?>
                                        </strong>

                                        <small>
                                            <?php
                                            echo $task["due_date"]
                                                ? "Due: " . htmlspecialchars($task["due_date"], ENT_QUOTES, "UTF-8")
                                                : "No due date";
                                            ?>
                                        </small>
                                    </div>

                                    <span class="pm-status <?php echo $task["status"] === "completed" ? "status-done" : "status-pending"; ?>">
                                        <?php echo htmlspecialchars(ucfirst($task["status"]), ENT_QUOTES, "UTF-8"); ?>
                                    </span>

                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <div class="pm-empty-state">
                                <span>✓</span>
                                <p>No tasks yet. Start by adding your first task.</p>
                                <a href="tasks.php">Create a task →</a>
                            </div>

                        <?php endif; ?>

                    </div>

                </div>

                <!-- Upcoming Events -->
                <div class="pm-panel">

                    <div class="pm-panel-heading">

                        <div>
                            <h3>Upcoming Events</h3>
                            <p>What's coming up next.</p>
                        </div>

                        <a href="calendar.php" class="pm-view-all">
                            View all →
                        </a>

                    </div>

                    <div class="pm-list">

                        <?php if (count($upcomingEvents) > 0): ?>

                            <?php foreach ($upcomingEvents as $event): ?>

                                <div class="pm-list-item">

                                    <div class="pm-event-date">
                                        <strong>
                                            <?php echo date("d", strtotime($event["event_date"])); ?>
                                        </strong>

                                        <small>
                                            <?php echo date("M", strtotime($event["event_date"])); ?>
                                        </small>
                                    </div>

                                    <div class="pm-list-info">
                                        <strong>
                                            <?php echo htmlspecialchars($event["title"], ENT_QUOTES, "UTF-8"); ?>
                                        </strong>

                                        <small>
                                            <?php
                                            echo $event["event_time"]
                                                ? date("h:i A", strtotime($event["event_time"]))
                                                : "Time not specified";
                                            ?>
                                        </small>
                                    </div>

                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <div class="pm-empty-state">
                                <span>▦</span>
                                <p>No upcoming events scheduled.</p>
                                <a href="calendar.php">Add an event →</a>
                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            </section>

            <!-- Footer -->
            <footer class="pm-footer">
                <p>© <?php echo date("Y"); ?> MyManager. Your personal space, organized.</p>
            </footer>

        </div>

    </main>

</div>

<script src="script.js"></script>

</body>
</html>
