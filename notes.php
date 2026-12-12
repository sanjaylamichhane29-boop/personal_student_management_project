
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
$messageType = "";

// Create CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request. Please refresh the page and try again.");
    }

    // Add note
    if (isset($_POST["add_note"])) {

        $title = trim($_POST["title"] ?? "");
        $content = trim($_POST["content"] ?? "");

        if ($title === "") {
            $_SESSION["note_message"] = "Please enter a note title.";
            $_SESSION["note_message_type"] = "error";
        } elseif (mb_strlen($title) > 200) {
            $_SESSION["note_message"] = "The title cannot exceed 200 characters.";
            $_SESSION["note_message_type"] = "error";
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO notes (user_id, title, content)
                 VALUES (?, ?, ?)"
            );

            $stmt->execute([$userId, $title, $content]);

            $_SESSION["note_message"] = "Your note has been saved successfully!";
            $_SESSION["note_message_type"] = "success";
        }
    }

    // Update note
    if (isset($_POST["update_note"])) {

        $noteId = (int) ($_POST["note_id"] ?? 0);
        $title = trim($_POST["title"] ?? "");
        $content = trim($_POST["content"] ?? "");

        if ($noteId <= 0 || $title === "" || mb_strlen($title) > 200) {
            $_SESSION["note_message"] = "Please enter a valid note title.";
            $_SESSION["note_message_type"] = "error";
        } else {
            $stmt = $pdo->prepare(
                "UPDATE notes
                 SET title = ?, content = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND user_id = ?"
            );

            $stmt->execute([$title, $content, $noteId, $userId]);

            $_SESSION["note_message"] = "Your note has been updated!";
            $_SESSION["note_message_type"] = "success";
        }
    }

    // Delete note
    if (isset($_POST["delete_note"])) {

        $noteId = (int) ($_POST["note_id"] ?? 0);

        $stmt = $pdo->prepare(
            "DELETE FROM notes
             WHERE id = ? AND user_id = ?"
        );

        $stmt->execute([$noteId, $userId]);

        $_SESSION["note_message"] = "Note deleted successfully.";
        $_SESSION["note_message_type"] = "success";
    }

    header("Location: notes.php");
    exit;
}

// Display message after redirect
if (isset($_SESSION["note_message"])) {
    $message = $_SESSION["note_message"];
    $messageType = $_SESSION["note_message_type"] ?? "success";

    unset($_SESSION["note_message"], $_SESSION["note_message_type"]);
}

// Get user's notes
$stmt = $pdo->prepare(
    "SELECT id, title, content, updated_at
     FROM notes
     WHERE user_id = ?
     ORDER BY updated_at DESC"
);

$stmt->execute([$userId]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get note being edited
$editNote = null;

if (isset($_GET["edit"])) {

    $noteId = (int) $_GET["edit"];

    $stmt = $pdo->prepare(
        "SELECT id, title, content
         FROM notes
         WHERE id = ? AND user_id = ?
         LIMIT 1"
    );

    $stmt->execute([$noteId, $userId]);
    $editNote = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get user name for greeting
$stmt = $pdo->prepare(
    "SELECT full_name FROM users WHERE id = ? LIMIT 1"
);
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$userName = $user["full_name"] ?? "User";
$firstName = explode(" ", trim($userName))[0];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Notes | Personal Management</title>

    <link rel="stylesheet" href="style.css">
</head>

<body class="pm-dashboard">

<div class="pm-layout">

    <!-- Mobile Overlay -->
    <div class="pm-overlay" id="pmOverlay"></div>

    <!-- Sidebar -->
    <aside class="pm-sidebar" id="pmSidebar">

        <div class="pm-brand">
            <div class="pm-brand-icon">M</div>
            <span>MyManager</span>
        </div>

        <p class="pm-sidebar-label">WORKSPACE</p>

        <nav class="pm-nav">

            <a href="dashboard.php" class="pm-nav-link">
                <span class="pm-nav-icon">⌂</span>
                <span>Dashboard</span>
            </a>

            <a href="tasks.php" class="pm-nav-link">
                <span class="pm-nav-icon">✓</span>
                <span>My Tasks</span>
            </a>

            <a href="notes.php" class="pm-nav-link active">
                <span class="pm-nav-icon">▤</span>
                <span>My Notes</span>
            </a>

            <a href="calendar.php" class="pm-nav-link">
                <span class="pm-nav-icon">▦</span>
                <span>Calendar</span>
            </a>

            <p class="pm-sidebar-label pm-sidebar-label-space">ACCOUNT</p>

            <a href="profile.php" class="pm-nav-link">
                <span class="pm-nav-icon">♙</span>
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
                    <?php echo htmlspecialchars(strtoupper(substr($firstName, 0, 1)), ENT_QUOTES, "UTF-8"); ?>
                </div>

                <div class="pm-user-details">
                    <strong><?php echo htmlspecialchars($userName, ENT_QUOTES, "UTF-8"); ?></strong>
                    <small>Personal Account</small>
                </div>
            </div>

            <a href="logout.php" class="pm-logout">
                <span>↪</span> Logout
            </a>
        </div>

    </aside>

    <!-- Main Content -->
    <main class="pm-main">

        <!-- Topbar -->
        <header class="pm-topbar">

            <button type="button" class="pm-menu-toggle" id="pmMenuToggle"
                    aria-label="Open navigation menu">
                ☰
            </button>

            <div class="pm-breadcrumb">
                Workspace <span>/</span> <strong>My Notes</strong>
            </div>

            <div class="pm-topbar-right">
                <span class="pm-date">
                    <?php echo date("l, d F Y"); ?>
                </span>
            </div>

        </header>

        <div class="pm-content">

            <!-- Page Heading -->
            <section class="pm-page-heading">

                <div>
                    <span class="pm-eyebrow">YOUR PERSONAL SPACE</span>
                    <h1>My Notes <span>✦</span></h1>
                    <p>Capture your ideas, organize your thoughts, and keep important information in one place.</p>
                </div>

                <a href="#noteEditor" class="pm-primary-button">
                    + Create New Note
                </a>

            </section>

            <!-- Welcome Banner -->
            <section class="pm-notes-banner">
                <div>
                    <span class="pm-banner-label">YOUR IDEAS MATTER</span>
                    <h2>A little space for your big ideas.</h2>
                    <p>Write down your thoughts before you forget them.</p>
                </div>

                <div class="pm-banner-decoration">✎</div>
            </section>

            <!-- Notification -->
            <?php if ($message !== ""): ?>
                <div class="pm-alert <?php echo $messageType === "error" ? "pm-alert-error" : "pm-alert-success"; ?>">
                    <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
                </div>
            <?php endif; ?>

            <!-- Notes Summary -->
            <section class="pm-notes-summary">

                <div class="pm-summary-card">
                    <div class="pm-summary-icon">▤</div>
                    <div>
                        <span>Total Notes</span>
                        <strong><?php echo count($notes); ?></strong>
                    </div>
                </div>

                <div class="pm-summary-card">
                    <div class="pm-summary-icon">✎</div>
                    <div>
                        <span>Recently Updated</span>
                        <strong>
                            <?php echo count($notes) > 0 ? "1" : "0"; ?>
                        </strong>
                    </div>
                </div>

                <div class="pm-summary-card">
                    <div class="pm-summary-icon">✦</div>
                    <div>
                        <span>Your Workspace</span>
                        <strong>Active</strong>
                    </div>
                </div>

            </section>

            <!-- Create / Edit Note -->
            <section class="pm-panel pm-note-editor" id="noteEditor">

                <div class="pm-panel-heading">
                    <div>
                        <span class="pm-section-label">
                            <?php echo $editNote ? "EDIT YOUR NOTE" : "GET YOUR IDEAS DOWN"; ?>
                        </span>

                        <h2>
                            <?php echo $editNote ? "Update Your Note" : "Create a New Note"; ?>
                        </h2>

                        <p>
                            <?php echo $editNote ? "Make changes to your saved note." : "Start writing something worth remembering."; ?>
                        </p>
                    </div>

                    <div class="pm-editor-icon">✎</div>
                </div>

                <form method="POST" class="pm-note-form">

                    <input type="hidden" name="csrf_token"
                           value="<?php echo htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8"); ?>">

                    <div class="pm-form-group">
                        <label for="noteTitle">Note Title</label>

                        <input
                            type="text"
                            id="noteTitle"
                            name="title"
                            placeholder="Give your note a title..."
                            maxlength="200"
                            value="<?php echo htmlspecialchars($editNote["title"] ?? "", ENT_QUOTES, "UTF-8"); ?>"
                            required
                        >
                    </div>

                    <div class="pm-form-group">
                        <label for="noteContent">Your Note</label>

                        <textarea
                            id="noteContent"
                            name="content"
                            rows="6"
                            placeholder="Start writing your thoughts here..."
                        ><?php echo htmlspecialchars($editNote["content"] ?? "", ENT_QUOTES, "UTF-8"); ?></textarea>
                    </div>

                    <div class="pm-editor-actions">

                        <?php if ($editNote): ?>

                            <input type="hidden" name="note_id"
                                   value="<?php echo (int) $editNote["id"]; ?>">

                            <button type="submit" name="update_note"
                                    class="pm-primary-button">
                                Save Changes
                            </button>

                            <a href="notes.php" class="pm-secondary-button">
                                Cancel
                            </a>

                        <?php else: ?>

                            <button type="submit" name="add_note"
                                    class="pm-primary-button">
                                Save Note
                            </button>

                            <button type="reset" class="pm-secondary-button">
                                Clear
                            </button>

                        <?php endif; ?>

                    </div>

                </form>

            </section>

            <!-- Saved Notes -->
            <section class="pm-notes-section">

                <div class="pm-notes-heading">
                    <div>
                        <span class="pm-section-label">YOUR COLLECTION</span>
                        <h2>Saved Notes</h2>
                        <p>All your saved thoughts, together in one place.</p>
                    </div>

                    <span class="pm-notes-count">
                        <?php echo count($notes); ?> Notes
                    </span>
                </div>

                <?php if (count($notes) > 0): ?>

                    <div class="pm-notes-grid">

                        <?php foreach ($notes as $index => $note): ?>

                            <article class="pm-note-card">

                                <div class="pm-note-card-top">
                                    <span class="pm-note-number">
                                        NOTE <?php echo str_pad((string) ($index + 1), 2, "0", STR_PAD_LEFT); ?>
                                    </span>

                                    <span class="pm-note-symbol">✎</span>
                                </div>

                                <h3>
                                    <?php echo htmlspecialchars($note["title"], ENT_QUOTES, "UTF-8"); ?>
                                </h3>

                                <div class="pm-note-content">
                                    <?php
                                    $noteContent = $note["content"] ?? "";
                                    echo nl2br(htmlspecialchars($noteContent, ENT_QUOTES, "UTF-8"));
                                    ?>
                                </div>

                                <div class="pm-note-date">
                                    Last updated:
                                    <?php echo htmlspecialchars($note["updated_at"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                </div>

                                <div class="pm-note-actions">

                                    <a href="notes.php?edit=<?php echo (int) $note["id"]; ?>#noteEditor"
                                       class="pm-note-edit">
                                        ✎ Edit
                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this note?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?php echo htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8"); ?>">

                                        <input type="hidden" name="note_id"
                                               value="<?php echo (int) $note["id"]; ?>">

                                        <button type="submit" name="delete_note"
                                                class="pm-note-delete">
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="pm-empty-notes">
                        <div class="pm-empty-icon">✎</div>
                        <h3>No notes yet</h3>
                        <p>Your ideas deserve a place. Create your first note above!</p>
                        <a href="#noteEditor" class="pm-primary-button">
                            Create Your First Note
                        </a>
                    </div>

                <?php endif; ?>

            </section>

            <footer class="pm-footer">
                <p>© <?php echo date("Y"); ?> MyManager. Made to keep your life organized.</p>
            </footer>

        </div>

    </main>

</div>

<script src="script.js"></script>

</body>
</html>
