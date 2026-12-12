
<?php
session_start();
require_once "database.php";

// Protect page
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}

$userId = (int) $_SESSION["user_id"];

// Validate a date strictly
function validDate($date) {
    if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }

    $parts = explode("-", $date);

    return checkdate(
        (int) $parts[1],
        (int) $parts[2],
        (int) $parts[0]
    );
}

// CSRF protection
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Get selected month (AD)
$month = $_GET["month"] ?? date("Y-m");

if (
    !is_string($month) ||
    !preg_match('/^\d{4}-\d{2}$/', $month)
) {
    $month = date("Y-m");
}

[$year, $monthNumber] = array_map("intval", explode("-", $month));

if (
    $year < 1900 ||
    $year > 2100 ||
    !checkdate($monthNumber, 1, $year)
) {
    $month = date("Y-m");
    $year = (int) date("Y");
    $monthNumber = (int) date("m");
}

$firstDay = new DateTimeImmutable("$month-01");

$daysInMonth = (int) $firstDay->format("t");
$startDate = $firstDay->format("Y-m-01");
$endDate = $firstDay->format("Y-m-t");

$previousMonth = $firstDay->modify("-1 month")->format("Y-m");
$nextMonth = $firstDay->modify("+1 month")->format("Y-m");

$today = date("Y-m-d");

// Get selected date (AD)
$selectedDate = $_GET["day"] ?? (
    $month === date("Y-m") ? $today : $startDate
);

if (
    !validDate($selectedDate) ||
    substr($selectedDate, 0, 7) !== $month
) {
    $selectedDate = $startDate;
}

// Handle add and delete event requests
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request. Please refresh the page and try again.");
    }

    $redirectMonth = $month;
    $redirectDay = $selectedDate;

    // Add event
    if (isset($_POST["add_event"])) {

        $title = trim($_POST["title"] ?? "");
        $description = trim($_POST["description"] ?? "");

        // Hidden field contains converted AD date
        $eventDate = $_POST["event_date"] ?? "";

        $eventTime = $_POST["event_time"] ?? "";

        if (
            $title === "" ||
            mb_strlen($title) > 200 ||
            !validDate($eventDate) ||
            (
                $eventTime !== "" &&
                !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $eventTime)
            )
        ) {

            $_SESSION["calendar_message"] =
                "Please enter a valid event title, date, and time.";

            $_SESSION["calendar_message_type"] = "error";

        } else {

            $stmt = $pdo->prepare(
                "INSERT INTO events
                 (user_id, title, description, event_date, event_time)
                 VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $userId,
                $title,
                $description,
                $eventDate,
                $eventTime !== "" ? $eventTime : null
            ]);

            $_SESSION["calendar_message"] =
                "Your event has been added successfully!";

            $_SESSION["calendar_message_type"] = "success";

            $redirectMonth = substr($eventDate, 0, 7);
            $redirectDay = $eventDate;
        }
    }

    // Delete event
    if (isset($_POST["delete_event"])) {

        $eventId = (int) ($_POST["event_id"] ?? 0);

        if ($eventId > 0) {

            $stmt = $pdo->prepare(
                "DELETE FROM events
                 WHERE id = ? AND user_id = ?"
            );

            $stmt->execute([$eventId, $userId]);

            $_SESSION["calendar_message"] =
                "Event deleted successfully.";

            $_SESSION["calendar_message_type"] = "success";
        }

        $returnMonth = $_POST["return_month"] ?? $month;
        $returnDay = $_POST["return_day"] ?? $selectedDate;

        if (
            is_string($returnMonth) &&
            preg_match('/^\d{4}-\d{2}$/', $returnMonth)
        ) {
            $redirectMonth = $returnMonth;
        }

        if (
            validDate($returnDay) &&
            substr($returnDay, 0, 7) === $redirectMonth
        ) {
            $redirectDay = $returnDay;
        }
    }

    // Ensure redirect values are valid
    if (
        !preg_match('/^\d{4}-\d{2}$/', $redirectMonth) ||
        !validDate($redirectDay) ||
        substr($redirectDay, 0, 7) !== $redirectMonth
    ) {
        $redirectMonth = $month;
        $redirectDay = $selectedDate;
    }

    header(
        "Location: calendar.php?month=" .
        urlencode($redirectMonth) .
        "&day=" . urlencode($redirectDay) .
        "#calendarView"
    );

    exit;
}

// Read notification
$message = $_SESSION["calendar_message"] ?? "";
$messageType = $_SESSION["calendar_message_type"] ?? "success";

unset(
    $_SESSION["calendar_message"],
    $_SESSION["calendar_message_type"]
);

// Get events for selected month (AD)
$stmt = $pdo->prepare(
    "SELECT id, title, description, event_date, event_time
     FROM events
     WHERE user_id = ?
     AND event_date BETWEEN ? AND ?
     ORDER BY event_date ASC, event_time ASC"
);

$stmt->execute([$userId, $startDate, $endDate]);

$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group events by date
$eventsByDate = [];

foreach ($events as $event) {
    $eventsByDate[$event["event_date"]][] = $event;
}

// Selected date events
$selectedEvents = $eventsByDate[$selectedDate] ?? [];

// Summary
$totalEvents = count($events);
$todayEvents = count($eventsByDate[$today] ?? []);
$selectedCount = count($selectedEvents);

$monthName = $firstDay->format("F Y");
$startingDay = (int) $firstDay->format("N");

$remainingCells = (
    7 - (($startingDay - 1 + $daysInMonth) % 7)
) % 7;

// User information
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

    <title>My Calendar | Personal Management</title>

    <link rel="stylesheet" href="style.css">

    <!-- Bikram Sambat Datepicker CSS -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/@meoptimus/nepali-bs-datepicker@2.0.2/dist/css/bootstrap-datepicker3.standalone.min.css"
    >

    <style>
        #eventDateBS {
            width: 100%;
            box-sizing: border-box;
            cursor: pointer;
            background-color: #fff;
        }

        #eventDateBS::placeholder {
            color: #999;
        }

        .datepicker {
            z-index: 99999 !important;
        }

        .pm-event-date-bs {
            color: #7654c8;
            font-size: 13px;
            font-weight: 600;
            margin: 5px 0 8px;
        }
    </style>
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

            <a href="notes.php" class="pm-nav-link">
                <span class="pm-nav-icon">▤</span>
                <span>My Notes</span>
            </a>

            <a href="calendar.php" class="pm-nav-link active">
                <span class="pm-nav-icon">▦</span>
                <span>Calendar</span>
            </a>

            <p class="pm-sidebar-label pm-sidebar-label-space">
                ACCOUNT
            </p>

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
                    <?php
                    echo htmlspecialchars(
                        strtoupper(substr($firstName, 0, 1)),
                        ENT_QUOTES,
                        "UTF-8"
                    );
                    ?>
                </div>

                <div class="pm-user-details">
                    <strong>
                        <?php echo htmlspecialchars($userName, ENT_QUOTES, "UTF-8"); ?>
                    </strong>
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

            <button
                type="button"
                class="pm-menu-toggle"
                id="pmMenuToggle"
                aria-label="Open navigation menu"
            >
                ☰
            </button>

            <div class="pm-breadcrumb">
                Workspace <span>/</span>
                <strong>Calendar</strong>
            </div>

            <div class="pm-topbar-right">
                <span class="pm-date">
                    <?php echo date("l, d F Y"); ?>
                </span>
            </div>

        </header>

        <div class="pm-content">

            <!-- Heading -->
            <section class="pm-page-heading">

                <div>
                    <span class="pm-eyebrow">PLAN YOUR DAYS</span>

                    <h1>My Calendar <span>✦</span></h1>

                    <p>
                        Keep track of important dates, events, and your daily plans.
                    </p>
                </div>

                <a href="#addEvent" class="pm-primary-button">
                    + Add New Event
                </a>

            </section>

            <!-- Banner -->
            <section class="pm-calendar-banner">

                <div>
                    <span>MAKE EVERY DAY COUNT</span>

                    <h2>Stay organized. Stay on track.</h2>

                    <p>
                        Your plans, important dates, and special moments
                        all in one place.
                    </p>
                </div>

                <div class="pm-calendar-banner-icon">▦</div>

            </section>

            <!-- Notification -->
            <?php if ($message !== ""): ?>

                <div class="pm-alert <?php echo $messageType === "error" ? "pm-alert-error" : "pm-alert-success"; ?>">
                    <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
                </div>

            <?php endif; ?>

            <!-- Summary Cards -->
            <section class="pm-calendar-summary">

                <div class="pm-summary-card">
                    <div class="pm-summary-icon">▦</div>
                    <div>
                        <span>Events This Month</span>
                        <strong><?php echo $totalEvents; ?></strong>
                    </div>
                </div>

                <div class="pm-summary-card">
                    <div class="pm-summary-icon">◷</div>
                    <div>
                        <span>Today's Events</span>
                        <strong><?php echo $todayEvents; ?></strong>
                    </div>
                </div>

                <div class="pm-summary-card">
                    <div class="pm-summary-icon">✦</div>
                    <div>
                        <span>Selected Day</span>
                        <strong><?php echo $selectedCount; ?></strong>
                    </div>
                </div>

            </section>

            <!-- Calendar -->
            <section class="pm-calendar-panel" id="calendarView">

                <div class="pm-calendar-heading">

                    <div>
                        <span class="pm-section-label">YOUR SCHEDULE</span>

                        <h2>
                            <?php echo htmlspecialchars($monthName, ENT_QUOTES, "UTF-8"); ?>
                        </h2>

                        <p>Select a date to view its events.</p>
                    </div>

                    <div class="pm-calendar-navigation">

                        <a
                            href="calendar.php?month=<?php echo $previousMonth; ?>#calendarView"
                            class="pm-calendar-nav-btn"
                            aria-label="Previous month"
                        >
                            &#10094;
                        </a>

                        <a
                            href="calendar.php?month=<?php echo date("Y-m"); ?>&day=<?php echo date("Y-m-d"); ?>#calendarView"
                            class="pm-calendar-today-btn"
                        >
                            Today
                        </a>

                        <a
                            href="calendar.php?month=<?php echo $nextMonth; ?>#calendarView"
                            class="pm-calendar-nav-btn"
                            aria-label="Next month"
                        >
                            &#10095;
                        </a>

                    </div>

                </div>

                <!-- Jump to Month and Year -->
                <form
                    method="GET"
                    action="calendar.php#calendarView"
                    class="pm-calendar-jump"
                >

                    <label for="calendarMonth">Jump to month:</label>

                    <input
                        type="month"
                        id="calendarMonth"
                        name="month"
                        value="<?php echo htmlspecialchars($month, ENT_QUOTES, "UTF-8"); ?>"
                        min="1900-01"
                        max="2100-12"
                        required
                    >

                    <button type="submit">Go</button>

                </form>

                <!-- Calendar Legend -->
                <div class="pm-calendar-legend">

                    <span>
                        <i class="pm-legend-today"></i>
                        Today
                    </span>

                    <span>
                        <i class="pm-legend-selected"></i>
                        Selected date
                    </span>

                    <span>
                        <i class="pm-legend-event"></i>
                        Has events
                    </span>

                </div>

                <!-- Calendar Grid -->
                <div class="pm-calendar-grid">

                    <?php
                    $weekdays = [
                        "Mon", "Tue", "Wed",
                        "Thu", "Fri", "Sat", "Sun"
                    ];

                    foreach ($weekdays as $weekday):
                    ?>

                        <div class="pm-calendar-weekday">
                            <?php echo $weekday; ?>
                        </div>

                    <?php endforeach; ?>

                    <!-- Empty days before month -->
                    <?php for ($i = 1; $i < $startingDay; $i++): ?>

                        <div class="pm-calendar-day pm-empty-day"></div>

                    <?php endfor; ?>

                    <!-- Month dates -->
                    <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>

                        <?php

                        $date = sprintf(
                            "%04d-%02d-%02d",
                            $year,
                            $monthNumber,
                            $day
                        );

                        $hasEvents = !empty($eventsByDate[$date]);

                        $classes = "pm-calendar-day";

                        if ($date === $today) {
                            $classes .= " pm-current-day";
                        }

                        if ($date === $selectedDate) {
                            $classes .= " pm-selected-day";
                        }

                        ?>

                        <a
                            href="calendar.php?month=<?php echo $month; ?>&day=<?php echo $date; ?>#calendarView"
                            class="<?php echo $classes; ?>"
                        >

                            <span class="pm-calendar-date">
                                <?php echo $day; ?>
                            </span>

                            <?php if ($hasEvents): ?>

                                <div class="pm-calendar-event-preview">

                                    <?php

                                    $dayEvents = $eventsByDate[$date];

                                    $visibleEvents = array_slice(
                                        $dayEvents,
                                        0,
                                        2
                                    );

                                    ?>

                                    <?php foreach ($visibleEvents as $dayEvent): ?>

                                        <span class="pm-calendar-event-dot">
                                            <?php
                                            echo htmlspecialchars(
                                                $dayEvent["title"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            );
                                            ?>
                                        </span>

                                    <?php endforeach; ?>

                                    <?php if (count($dayEvents) > 2): ?>

                                        <small>
                                            +<?php echo count($dayEvents) - 2; ?> more
                                        </small>

                                    <?php endif; ?>

                                </div>

                            <?php endif; ?>

                        </a>

                    <?php endfor; ?>

                    <!-- Empty days after month -->
                    <?php for ($i = 0; $i < $remainingCells; $i++): ?>

                        <div class="pm-calendar-day pm-empty-day"></div>

                    <?php endfor; ?>

                </div>

            </section>

            <!-- Selected Date Events -->
            <section class="pm-calendar-events-section">

                <div class="pm-notes-heading">

                    <div>
                        <span class="pm-section-label">YOUR DAILY PLAN</span>

                        <h2
                            id="selectedDateBS"
                            data-ad-date="<?php echo htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8'); ?>"
                        >
                            <?php echo htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8'); ?>
                        </h2>

                        <p>Events scheduled for this date.</p>
                    </div>

                    <span class="pm-notes-count">
                        <?php echo $selectedCount; ?> Events
                    </span>

                </div>

                <?php if (count($selectedEvents) > 0): ?>

                    <div class="pm-event-list">

                        <?php foreach ($selectedEvents as $event): ?>

                            <article
                                class="pm-event-card"
                                data-event-date="<?php echo htmlspecialchars($event["event_date"], ENT_QUOTES, "UTF-8"); ?>"
                            >

                                <div class="pm-event-time">

                                    <div class="pm-event-icon">◷</div>

                                    <span>
                                        <?php
                                        echo !empty($event["event_time"])
                                            ? date("h:i A", strtotime($event["event_time"]))
                                            : "All day";
                                        ?>
                                    </span>

                                </div>

                                <div class="pm-event-details">

                                    <h3>
                                        <?php
                                        echo htmlspecialchars(
                                            $event["title"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        );
                                        ?>
                                    </h3>

                                    <div class="pm-event-date-bs">
                                        <?php echo htmlspecialchars($event["event_date"], ENT_QUOTES, "UTF-8"); ?>
                                    </div>

                                    <p>
                                        <?php
                                        echo nl2br(
                                            htmlspecialchars(
                                                $event["description"] ?? "",
                                                ENT_QUOTES,
                                                "UTF-8"
                                            )
                                        );
                                        ?>
                                    </p>

                                </div>

                                <form
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this event?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8"); ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="event_id"
                                        value="<?php echo (int) $event["id"]; ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="return_month"
                                        value="<?php echo htmlspecialchars($month, ENT_QUOTES, "UTF-8"); ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="return_day"
                                        value="<?php echo htmlspecialchars($selectedDate, ENT_QUOTES, "UTF-8"); ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="delete_event"
                                        class="pm-event-delete"
                                    >
                                        Delete
                                    </button>

                                </form>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="pm-empty-notes">

                        <div class="pm-empty-icon">▦</div>

                        <h3>No events scheduled</h3>

                        <p>
                            You don't have any events on this date.
                            Add something important to your calendar!
                        </p>

                        <a href="#addEvent" class="pm-primary-button">
                            Add an Event
                        </a>

                    </div>

                <?php endif; ?>

            </section>

            <!-- Add Event Form -->
            <section class="pm-panel pm-add-event-panel" id="addEvent">

                <div class="pm-panel-heading">

                    <div>
                        <span class="pm-section-label">PLAN SOMETHING</span>

                        <h2>Add a New Event</h2>

                        <p>Save an important date or upcoming activity.</p>
                    </div>

                    <div class="pm-editor-icon">✎</div>

                </div>

                <form method="POST" class="pm-event-form" id="addEventForm">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8"); ?>"
                    >

                    <div class="pm-form-group">
                        <label for="eventTitle">Event Title</label>

                        <input
                            type="text"
                            id="eventTitle"
                            name="title"
                            placeholder="e.g. Meeting, Birthday, Appointment"
                            maxlength="200"
                            required
                        >
                    </div>

                    <div class="pm-form-group">
                        <label for="eventDescription">
                            Description
                        </label>

                        <textarea
                            id="eventDescription"
                            name="description"
                            rows="4"
                            placeholder="Add some details about this event..."
                        ></textarea>
                    </div>

                    <div class="pm-event-form-row">

                        <div class="pm-form-group">
                            <label for="eventDateBS">
                                Event Date (नेपाली मिति)
                            </label>

                            <input
                                type="text"
                                id="eventDateBS"
                                placeholder="नेपाली मिति छान्नुहोस्"
                                autocomplete="off"
                                readonly
                                required
                            >

                            <input
                                type="hidden"
                                id="eventDate"
                                name="event_date"
                                value=""
                            >
                        </div>

                        <div class="pm-form-group">
                            <label for="eventTime">Event Time</label>

                            <input
                                type="time"
                                id="eventTime"
                                name="event_time"
                            >
                        </div>

                    </div>

                    <div class="pm-editor-actions">

                        <button
                            type="submit"
                            name="add_event"
                            class="pm-primary-button"
                        >
                            Save Event
                        </button>

                        <button
                            type="reset"
                            class="pm-secondary-button"
                        >
                            Clear Form
                        </button>

                    </div>

                </form>

            </section>

            <footer class="pm-footer">
                <p>
                    © <?php echo date("Y"); ?>
                    MyManager. Made to keep your life organized.
                </p>
            </footer>

        </div>

    </main>

</div>

<!-- jQuery -->
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>

<!-- Bikram Sambat Datepicker -->
<script src="https://cdn.jsdelivr.net/npm/@meoptimus/nepali-bs-datepicker@2.0.2/dist/js/nepali-datepicker.min.js"></script>

<script>
$(document).ready(function () {

    const bsInput = $("#eventDateBS");
    const adInput = $("#eventDate");

    const selectedAD = <?php echo json_encode($selectedDate); ?>;

    function pad(number) {
        return String(number).padStart(2, "0");
    }

    function formatAD(date) {
        return date.getFullYear() + "-" +
            pad(date.getMonth() + 1) + "-" +
            pad(date.getDate());
    }

    // Initialize Nepali datepicker
    bsInput.npdatepicker({
        language: "np",
        format: "yyyy-mm-dd",
        autoclose: true,
        todayHighlight: true,
        clearBtn: true,
        orientation: "bottom",
        container: "body",
        unicodeDigits: true
    });

    // Set initial selected date using AD equivalent
    const parts = selectedAD.split("-").map(Number);

    const initialAD = new Date(
        parts[0],
        parts[1] - 1,
        parts[2],
        12
    );

    bsInput.npdatepicker("setDate", initialAD);

    // Update hidden AD date when BS date is selected
    bsInput.on("changeDate", function (event) {

        if (!event.date) {
            adInput.val("");
            return;
        }

        adInput.val(formatAD(event.date));
    });

    // Populate hidden field on initial load
    const initialPickerDate = bsInput.npdatepicker("getDate");

    if (initialPickerDate) {
        adInput.val(formatAD(initialPickerDate));
    }

    // Validate event date
    $("#addEventForm").on("submit", function (event) {

        if (!adInput.val()) {
            event.preventDefault();

            alert("Please select an event date using the Nepali calendar.");

            bsInput.trigger("focus");
        }
    });

    // Clear both date fields on form reset
    $("#addEventForm").on("reset", function () {

        setTimeout(function () {
            bsInput.npdatepicker("clearDates");
            adInput.val("");
        }, 0);

    });

    // Nepali month names
    const nepaliMonths = [
        "बैशाख",
        "जेठ",
        "असार",
        "साउन",
        "भदौ",
        "असोज",
        "कार्तिक",
        "मंसिर",
        "पुष",
        "माघ",
        "फागुन",
        "चैत"
    ];

    // Convert English numbers to Nepali numbers
    function nepaliDigits(value) {

        const digits = "०१२३४५६७८९";

        return String(value).replace(/[0-9]/g, function (digit) {
            return digits[Number(digit)];
        });
    }

    // Convert an AD date into a Nepali BS display date
    function convertADtoBS(adDate) {

        if (!adDate || !/^\d{4}-\d{2}-\d{2}$/.test(adDate)) {
            return adDate;
        }

        const dateParts = adDate.split("-").map(Number);

        const date = new Date(
            dateParts[0],
            dateParts[1] - 1,
            dateParts[2],
            12
        );

        const bs = $.fn.npdatepicker.calendar.toBS(date);

        if (!bs || !bs.year || !bs.month || !bs.day) {
            return adDate;
        }

        const monthName = nepaliMonths[bs.month - 1];

        if (!monthName) {
            return adDate;
        }

        return nepaliDigits(bs.year) + " " +
            monthName + " " +
            nepaliDigits(bs.day);
    }

    // Convert selected date heading
    const selectedHeading = document.getElementById("selectedDateBS");

    if (selectedHeading) {
        selectedHeading.textContent =
            convertADtoBS(selectedHeading.dataset.adDate);
    }

    // Convert all saved event dates
    document.querySelectorAll(".pm-event-card").forEach(function (card) {

        const dateElement = card.querySelector(".pm-event-date-bs");

        if (dateElement) {
            dateElement.textContent =
                convertADtoBS(card.dataset.eventDate);
        }

    });

});
</script>

<script src="script.js"></script>

</body>
</html>
