<?php
session_start();
require_once "../database/connection.php";

// ADMIN PROTECTION
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit();
}

$message = "";
$error = "";

// QR SESSION FEEDBACK
if (!empty($_SESSION["qr_error"])) {
    $error = $_SESSION["qr_error"];
    unset($_SESSION["qr_error"]);
}
if (isset($_GET["qr_created"]) && $_GET["qr_created"] === "1") {
    $message = "QR attendance session created successfully.";
}
$generatedQrToken = $_SESSION["generated_qr_token"] ?? "";
$generatedQrEventId = (int)($_SESSION["generated_qr_event_id"] ?? 0);
$generatedQrSessionId = (int)($_SESSION["generated_qr_session_id"] ?? 0);

$selectedEventId = isset($_GET["event_id"])
    ? (int)$_GET["event_id"]
    : (int)($_POST["event_id"] ?? 0);

// GET ALL EVENTS
$events = $conn->query(
    "SELECT event_id, event_name, event_date
     FROM events
     ORDER BY event_date DESC"
);

// SAVE ATTENDANCE
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_attendance"])) {

    $selectedEventId = (int)($_POST["event_id"] ?? 0);
    $attendanceData = $_POST["attendance"] ?? [];

    if ($selectedEventId <= 0) {
        $error = "Please select an event.";
    } else {

        try {

            $conn->begin_transaction();

            // Get only approved registrants for this event
            $approvedStmt = $conn->prepare(
                "SELECT user_id
                 FROM event_registrations
                 WHERE event_id = ? AND status = 'approved'"
            );

            $approvedStmt->bind_param("i", $selectedEventId);
            $approvedStmt->execute();

            $approvedResult = $approvedStmt->get_result();

            // Prepare attendance checking
            $checkStmt = $conn->prepare(
                "SELECT attendance_id
                 FROM event_attendance
                 WHERE event_id = ? AND user_id = ?"
            );

            // Prepare insert
            $insertStmt = $conn->prepare(
                "INSERT INTO event_attendance
                 (event_id, user_id, attendance_status)
                 VALUES (?, ?, ?)"
            );

            // Prepare update
            $updateStmt = $conn->prepare(
                "UPDATE event_attendance
                 SET attendance_status = ?
                 WHERE event_id = ? AND user_id = ?"
            );

            $savedCount = 0;

            while ($registrant = $approvedResult->fetch_assoc()) {

                $userId = (int)$registrant["user_id"];

                // Default to absent if no status was submitted
                $status = $attendanceData[$userId] ?? "absent";

                if (!in_array($status, ["present", "absent"], true)) {
                    $status = "absent";
                }

                // Check if attendance already exists
                $checkStmt->bind_param(
                    "ii",
                    $selectedEventId,
                    $userId
                );

                $checkStmt->execute();

                $existing = $checkStmt->get_result();

                if ($existing->num_rows > 0) {

                    // UPDATE EXISTING ATTENDANCE
                    $updateStmt->bind_param(
                        "sii",
                        $status,
                        $selectedEventId,
                        $userId
                    );

                    $updateStmt->execute();

                } else {

                    // INSERT NEW ATTENDANCE
                    $insertStmt->bind_param(
                        "iis",
                        $selectedEventId,
                        $userId,
                        $status
                    );

                    $insertStmt->execute();
                }

                $savedCount++;
            }

            $approvedStmt->close();
            $checkStmt->close();
            $insertStmt->close();
            $updateStmt->close();

            $conn->commit();

            $message = "Attendance successfully saved for {$savedCount} approved registrants.";

        } catch (Exception $e) {

            $conn->rollback();

            $error = "Failed to save attendance. Please try again.";
        }
    }
}

// GET SELECTED EVENT
$selectedEvent = null;

if ($selectedEventId > 0) {

    $eventStmt = $conn->prepare(
        "SELECT event_id, event_name, event_date, location
         FROM events
         WHERE event_id = ?"
    );

    $eventStmt->bind_param("i", $selectedEventId);
    $eventStmt->execute();

    $selectedEvent = $eventStmt->get_result()->fetch_assoc();

    $eventStmt->close();
}

// GET APPROVED REGISTRANTS AND ATTENDANCE
$participants = null;

if ($selectedEvent) {

    $participantStmt = $conn->prepare(
        "SELECT
    u.user_id,
    u.full_name,
    ea.attendance_status,
    ea.attendance_date
         FROM event_registrations er
         INNER JOIN users u
            ON er.user_id = u.user_id
         LEFT JOIN event_attendance ea
            ON ea.user_id = er.user_id
            AND ea.event_id = er.event_id
         WHERE er.event_id = ?
            AND er.status = 'approved'
         ORDER BY u.full_name ASC"
    );

    $participantStmt->bind_param("i", $selectedEventId);
    $participantStmt->execute();

    $participants = $participantStmt->get_result();
}

// ATTENDANCE SUMMARY
$totalParticipants = 0;
$totalPresent = 0;
$totalAbsent = 0;

if ($participants) {

    $totalParticipants = $participants->num_rows;

    while ($row = $participants->fetch_assoc()) {

        if ($row["attendance_status"] === "present") {
            $totalPresent++;
        } elseif ($row["attendance_status"] === "absent") {
            $totalAbsent++;
        }
    }

    // Reset result pointer so it can be displayed in the table
    $participants->data_seek(0);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Attendance Management - BEMS</title>

<style>

* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    margin: 0;
    background: #f4f6f9;
    color: #333;
}

.container {
    max-width: 1200px;
    margin: 30px auto;
    padding: 20px;
}

.header {
    background: #173b67;
    color: white;
    padding: 22px;
    border-radius: 8px;
    margin-bottom: 25px;
}

.box {
    background: white;
    padding: 25px;
    border-radius: 8px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.back {
    display: inline-block;
    margin-bottom: 20px;
    color: #173b67;
    text-decoration: none;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
}

select, input {
    padding: 11px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

.event-select {
    width: 100%;
    margin-bottom: 15px;
}

button {
    background: #173b67;
    color: white;
    border: none;
    padding: 11px 20px;
    border-radius: 5px;
    cursor: pointer;
}

button:hover {
    background: #28588f;
}

.success {
    background: #e4f5e9;
    color: #176b35;
    padding: 12px;
    margin-bottom: 15px;
    border-radius: 5px;
}

.error {
    background: #fbe6e6;
    color: #a32121;
    padding: 12px;
    margin-bottom: 15px;
    border-radius: 5px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.stat {
    background: white;
    padding: 22px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    border-left: 5px solid #173b67;
}

.stat h3 {
    font-size: 14px;
    color: #666;
    margin-bottom: 10px;
}

.stat p {
    font-size: 28px;
    font-weight: bold;
    color: #173b67;
}

.stat.present {
    border-left-color: #16a34a;
}

.stat.present p {
    color: #16a34a;
}

.stat.absent {
    border-left-color: #dc2626;
}

.stat.absent p {
    color: #dc2626;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

th {
    background: #173b67;
    color: white;
}

.status-select {
    min-width: 120px;
}

.search-box {
    width: 100%;
    margin-bottom: 18px;
}

.empty {
    padding: 20px;
    text-align: center;
    color: #777;
}

.event-info {
    margin-top: 10px;
    line-height: 1.7;
}

@media (max-width: 650px) {

    .container {
        padding: 12px;
    }

    .box {
        padding: 15px;
    }

    th, td {
        padding: 9px;
    }
}

</style>

</head>

<body>

<div class="container">

<a class="back" href="dashboard.php">
    &larr; Back to Dashboard
</a>

<div class="header">
    <h2>Event Attendance Management</h2>
    <p>Record and monitor attendance of approved event participants.</p>
</div>

<?php if ($message !== ""): ?>
    <div class="success">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<?php if ($error !== ""): ?>
    <div class="error">
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<div class="box">

    <h3>Select Event</h3>

    <form method="GET" action="attendance.php">

        <label>Choose an Event</label>

        <select name="event_id" class="event-select" required>

            <option value="">-- Select Event --</option>

            <?php if ($events): ?>
                <?php while ($event = $events->fetch_assoc()): ?>

                    <option value="<?php echo (int)$event["event_id"]; ?>"
                        <?php echo ($selectedEventId === (int)$event["event_id"]) ? "selected" : ""; ?>>

                        <?php
                        echo htmlspecialchars($event["event_name"])
                            . " - "
                            . htmlspecialchars($event["event_date"]);
                        ?>

                    </option>

                <?php endwhile; ?>
            <?php endif; ?>

        </select>

        <button type="submit">Load Participants</button>

    </form>

</div>

<?php if ($selectedEvent): ?>

<div class="box">

    <h3><?php echo htmlspecialchars($selectedEvent["event_name"]); ?></h3>

    <div class="event-info">

        <strong>Event Date:</strong>
        <?php echo htmlspecialchars($selectedEvent["event_date"]); ?>
        <br>

        <strong>Location:</strong>
        <?php echo htmlspecialchars($selectedEvent["location"] ?? "Not specified"); ?>

    </div>

</div>

<div class="box qr-panel">
    <h3>QR Attendance Check-in</h3>
    <p>Generate a time-limited QR code for residents to scan and record their attendance. Manual attendance below remains available.</p>
    <form method="POST" action="create_qr_session.php">
        <input type="hidden" name="event_id" value="<?php echo (int)$selectedEventId; ?>">
        <div class="qr-form-grid">
            <div>
                <label for="qr_start_time">QR Start Time</label>
                <input type="datetime-local" id="qr_start_time" name="start_time" required>
            </div>
            <div>
                <label for="qr_end_time">QR End Time</label>
                <input type="datetime-local" id="qr_end_time" name="end_time" required>
            </div>
        </div>
        <button type="submit">Generate QR Session</button>
    </form>
    <?php if ($generatedQrToken !== "" && $generatedQrEventId === $selectedEventId): ?>
        <div class="qr-display">
            <h4>Generated QR Code</h4>
            <p>Session ID: <?php echo $generatedQrSessionId; ?></p>
            <div id="attendanceQrCode"></div>
            <p class="qr-token-note">Keep this QR code for the selected event. Do not share it outside the attendance check-in period.</p>
        </div>
    <?php endif; ?>
</div>


<div class="stats">

    <div class="stat">
        <h3>Approved Participants</h3>
        <p><?php echo $totalParticipants; ?></p>
    </div>

    <div class="stat present">
        <h3>Present</h3>
        <p><?php echo $totalPresent; ?></p>
    </div>

    <div class="stat absent">
        <h3>Absent</h3>
        <p><?php echo $totalAbsent; ?></p>
    </div>

</div>

<div class="box">

    <h3>Participant Attendance</h3>

    <?php if ($totalParticipants > 0): ?>

        <input type="text"
               id="searchParticipant"
               class="search-box"
               placeholder="Search participant name...">

        <form method="POST">

            <input type="hidden"
                   name="event_id"
                   value="<?php echo $selectedEventId; ?>">

            <div class="table-wrapper">

                <table id="attendanceTable">

                    <thead>

                        <tr>
                            <th>#</th>
                            <th>Resident Name</th>
                            <th>Attendance Status</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php
                    $number = 1;

                    while ($participant = $participants->fetch_assoc()):
                    ?>

                        <tr>

                            <td><?php echo $number++; ?></td>

                            <td class="participant-name">
                                <?php echo htmlspecialchars($participant["full_name"]); ?>
                            </td>

                            <td>

                                <select class="status-select"
                                        name="attendance[<?php echo (int)$participant["user_id"]; ?>]">

                                    <option value="present"
                                        <?php echo ($participant["attendance_status"] === "present") ? "selected" : ""; ?>>
                                        Present
                                    </option>

                                    <option value="absent"
                                        <?php echo ($participant["attendance_status"] === "absent") ? "selected" : ""; ?>>
                                        Absent
                                    </option>

                                    </select>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                    </tbody>

                </table>

            </div>

            <br>

            <button type="submit" name="save_attendance">
                Save Attendance
            </button>

        </form>

    <?php else: ?>

        <div class="empty">
            No approved registrants found for this event.
        </div>

    <?php endif; ?>

</div>

<?php endif; ?>

</div>

<script>

// PARTICIPANT SEARCH
document.getElementById("searchParticipant")?.addEventListener("input", function () {

    const searchValue = this.value.toLowerCase();

    document.querySelectorAll("#attendanceTable tbody tr").forEach(function (row) {

        const name = row.querySelector(".participant-name")
            .textContent.toLowerCase();

        row.style.display = name.includes(searchValue) ? "" : "none";

    });

});

</script>

<?php if ($generatedQrToken !== "" && $generatedQrEventId === $selectedEventId): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    const qrTokenValue = <?php echo json_encode($generatedQrToken); ?>;
    const qrTarget = document.getElementById("attendanceQrCode");
    if (qrTarget && typeof QRCode !== "undefined") {
        new QRCode(qrTarget, {
            text: qrTokenValue,
            width: 220,
            height: 220,
            colorDark: "#173b67",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.H
        });
    }
</script>
<?php endif; ?>

</body>
</html>