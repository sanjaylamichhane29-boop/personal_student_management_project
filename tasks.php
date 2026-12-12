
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

// Escape output safely
function taskEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Validate date
function taskValidDate($date) {
    if ($date === "") {
        return true;
    }

    $dateObject = DateTime::createFromFormat("!Y-m-d", $date);

    return $dateObject && $dateObject->format("Y-m-d") === $date;
}

// Add a new task
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_task"])) {

    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $dueDate = trim($_POST["due_date"] ?? "");

    if ($title === "") {
        $message = "Please enter a task title.";
    } elseif (strlen($title) > 200) {
        $message = "Task title cannot exceed 200 characters.";
    } elseif (strlen($description) > 5000) {
        $message = "Task description is too long.";
    } elseif (!taskValidDate($dueDate)) {
        $message = "Please enter a valid due date.";
    } else {

        $stmt = $pdo->prepare(
            "INSERT INTO tasks (user_id, title, description, due_date)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->execute([
            $userId,
            $title,
            $description,
            $dueDate !== "" ? $dueDate : null
        ]);

        header("Location: tasks.php?added=1");
        exit;
    }
}

// Mark task as completed or pending
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["toggle_task"])) {

    $taskId = (int)($_POST["task_id"] ?? 0);

    if ($taskId > 0) {
        $stmt = $pdo->prepare(
            "UPDATE tasks
             SET status = CASE
                 WHEN status = 'completed' THEN 'pending'
                 ELSE 'completed'
             END
             WHERE id = ? AND user_id = ?"
        );

        $stmt->execute([$taskId, $userId]);
    }

    header("Location: tasks.php");
    exit;
}

// Delete task
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_task"])) {

    $taskId = (int)($_POST["task_id"] ?? 0);

    if ($taskId > 0) {
        $stmt = $pdo->prepare(
            "DELETE FROM tasks WHERE id = ? AND user_id = ?"
        );

        $stmt->execute([$taskId, $userId]);
    }

    header("Location: tasks.php?deleted=1");
    exit;
}

// Get user's tasks
$stmt = $pdo->prepare(
    "SELECT id, title, description, due_date, status, created_at
     FROM tasks
     WHERE user_id = ?
     ORDER BY created_at DESC"
);

$stmt->execute([$userId]);
$tasks = $stmt->fetchAll();

// Calculate task statistics
$totalTasks = count($tasks);
$completedTasks = 0;

foreach ($tasks as $task) {
    if ($task["status"] === "completed") {
        $completedTasks++;
    }
}

$pendingTasks = $totalTasks - $completedTasks;

$completionRate = $totalTasks > 0
    ? round(($completedTasks / $totalTasks) * 100)
    : 0;

// User information for sidebar
$userName = $_SESSION["user_name"] ?? "My Account";
$firstName = explode(" ", trim($userName))[0];

// Notification
if (isset($_GET["added"])) {
    $message = "Your task has been added successfully.";
    $messageType = "success";
} elseif (isset($_GET["deleted"])) {
    $message = "Task deleted successfully.";
    $messageType = "success";
} else {
    $messageType = "error";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Tasks | MyManager</title>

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

            <a href="dashboard.php" class="pm-nav-link">
                <span class="pm-nav-icon">⌂</span>
                <span>Dashboard</span>
            </a>

            <a href="tasks.php" class="pm-nav-link active">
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
                    <strong><?php echo taskEscape($firstName); ?></strong>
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

        <!-- Header -->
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
                    <h1>My Tasks</h1>
                    <p>Organize your work and stay productive.</p>
                </div>

            </div>

            <div class="pm-topbar-right">

                <div class="pm-top-user">
                    <div class="pm-avatar">
                        <?php echo strtoupper(substr($firstName, 0, 1)); ?>
                    </div>

                    <span><?php echo taskEscape($userName); ?></span>
                </div>

            </div>

        </header>

        <div class="pm-content">

            <!-- Page Introduction -->
            <section class="pm-task-intro">

                <div>
                    <span class="pm-task-eyebrow">YOUR WORKSPACE</span>
                    <h2>Stay on top of your tasks.</h2>
                    <p>
                        Plan your day, track your progress, and complete
                        your goals one task at a time.
                    </p>
                </div>

                <a href="#addTaskForm" class="pm-task-add-link">
                    <span>+</span> Create New Task
                </a>

            </section>

            <!-- Notifications -->
            <?php if ($message !== ""): ?>

                <div class="pm-task-message <?php echo $messageType === "success" ? "success" : "error"; ?>">
                    <?php echo taskEscape($message); ?>
                </div>

            <?php endif; ?>

            <!-- Task Statistics -->
            <section class="pm-task-stats">

                <div class="pm-task-stat-card">
                    <div class="pm-task-stat-icon purple">▤</div>
                    <div>
                        <span>Total Tasks</span>
                        <strong><?php echo $totalTasks; ?></strong>
                    </div>
                </div>

                <div class="pm-task-stat-card">
                    <div class="pm-task-stat-icon green">✓</div>
                    <div>
                        <span>Completed</span>
                        <strong><?php echo $completedTasks; ?></strong>
                    </div>
                </div>

                <div class="pm-task-stat-card">
                    <div class="pm-task-stat-icon orange">◷</div>
                    <div>
                        <span>Pending</span>
                        <strong><?php echo $pendingTasks; ?></strong>
                    </div>
                </div>

                <div class="pm-task-stat-card">
                    <div class="pm-task-stat-icon blue">%</div>
                    <div>
                        <span>Completion</span>
                        <strong><?php echo $completionRate; ?>%</strong>
                    </div>
                </div>

            </section>

            <!-- Add New Task -->
            <section class="pm-panel pm-add-task-panel" id="addTaskForm">

                <div class="pm-panel-heading">
                    <div>
                        <h3>Create a New Task</h3>
                        <p>Add something you want to accomplish.</p>
                    </div>
                </div>

                <form method="POST" class="pm-task-form">

                    <div class="pm-task-form-field">
                        <label for="taskTitle">Task Title</label>

                        <input
                            type="text"
                            id="taskTitle"
                            name="title"
                            placeholder="What do you need to do?"
                            maxlength="200"
                            required
                        >
                    </div>

                    <div class="pm-task-form-field">
                        <label for="taskDescription">Description</label>

                        <textarea
                            id="taskDescription"
                            name="description"
                            placeholder="Add some details about your task (optional)"
                            maxlength="5000"
                            rows="3"
                        ></textarea>
                    </div>

                    <div class="pm-task-form-bottom">

                        <div class="pm-task-form-field pm-date-field">
                            <label for="taskDueDate">Due Date</label>

                            <input
                                type="date"
                                id="taskDueDate"
                                name="due_date"
                            >
                        </div>

                        <button
                            type="submit"
                            name="add_task"
                            class="pm-task-submit"
                        >
                            <span>+</span> Add Task
                        </button>

                    </div>

                </form>

            </section>

            <!-- Task List -->
            <section class="pm-panel pm-task-list-panel">

                <div class="pm-panel-heading pm-task-list-heading">

                    <div>
                        <h3>Your Task List</h3>
                        <p>View and manage all your activities.</p>
                    </div>

                    <span class="pm-task-count">
                        <?php echo $totalTasks; ?> Tasks
                    </span>

                </div>

                <!-- Search and Filter -->
                <div class="pm-task-toolbar">

                    <div class="pm-task-search">
                        <span>⌕</span>

                        <input
                            type="search"
                            id="taskSearch"
                            placeholder="Search your tasks..."
                            aria-label="Search tasks"
                        >
                    </div>

                    <select id="taskFilter" aria-label="Filter tasks">
                        <option value="all">All Tasks</option>
                        <option value="pending">Pending</option>
                        <option value="completed">Completed</option>
                    </select>

                </div>

                <!-- Task Cards -->
                <div class="pm-task-list" id="pmTaskList">

                    <?php if ($totalTasks > 0): ?>

                        <?php foreach ($tasks as $task): ?>

                            <article
                                class="pm-task-item"
                                data-status="<?php echo taskEscape($task["status"]); ?>"
                                data-title="<?php echo taskEscape(strtolower($task["title"])); ?>"
                            >

                                <div class="pm-task-item-main">

                                    <div class="pm-task-item-icon <?php echo $task["status"] === "completed" ? "completed" : "pending"; ?>">
                                        <?php echo $task["status"] === "completed" ? "✓" : "○"; ?>
                                    </div>

                                    <div class="pm-task-item-details">

                                        <h4>
                                            <?php echo taskEscape($task["title"]); ?>
                                        </h4>

                                        <?php if (!empty($task["description"])): ?>
                                            <p>
                                                <?php echo taskEscape($task["description"]); ?>
                                            </p>
                                        <?php endif; ?>

                                        <div class="pm-task-meta">

                                            <span>
                                                <span>▦</span>
                                                <?php
                                                echo !empty($task["due_date"])
                                                    ? "Due " . taskEscape(date("M j, Y", strtotime($task["due_date"])))
                                                    : "No due date";
                                                ?>
                                            </span>

                                        </div>

                                    </div>

                                </div>

                                <div class="pm-task-item-actions">

                                    <span class="pm-task-status <?php echo $task["status"] === "completed" ? "completed" : "pending"; ?>">
                                        <?php echo taskEscape(ucfirst($task["status"])); ?>
                                    </span>

                                    <div class="pm-task-buttons">

                                        <form method="POST">

                                            <input
                                                type="hidden"
                                                name="task_id"
                                                value="<?php echo (int)$task["id"]; ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="toggle_task"
                                                class="pm-task-action complete-action"
                                            >
                                                <?php echo $task["status"] === "completed" ? "Undo" : "Complete"; ?>
                                            </button>

                                        </form>

                                        <form
                                            method="POST"
                                            class="pm-delete-form"
                                        >

                                            <input
                                                type="hidden"
                                                name="task_id"
                                                value="<?php echo (int)$task["id"]; ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="delete_task"
                                                class="pm-task-action delete-action"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </div>

                            </article>

                        <?php endforeach; ?>

                        <p class="pm-no-search-results" id="noTaskResults" hidden>
                            No tasks match your search.
                        </p>

                    <?php else: ?>

                        <div class="pm-task-empty">

                            <div class="pm-task-empty-icon">✓</div>

                            <h3>No tasks yet</h3>

                            <p>
                                Your task list is waiting. Add your first task
                                using the form above.
                            </p>

                            <a href="#addTaskForm">
                                Create your first task →
                            </a>

                        </div>

                    <?php endif; ?>

                </div>

            </section>

            <!-- Footer -->
            <footer class="pm-footer">
                <p>© <?php echo date("Y"); ?> MyManager. Stay organized, stay productive.</p>
            </footer>

        </div>

    </main>

</div>

<script src="script.js"></script>

</body>
</html>
