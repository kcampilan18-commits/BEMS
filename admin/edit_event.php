
<?php
session_start();

require_once "../database/connection.php";

// Admin access only
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit();
}

$error = "";

// Get event ID
$eventId = (int)($_GET["id"] ?? $_POST["event_id"] ?? 0);

if ($eventId <= 0) {
    die("Invalid event ID.");
}

// Update event
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $eventName = trim($_POST["event_name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $eventDate = $_POST["event_date"] ?? "";
    $startTime = $_POST["start_time"] ?? "";
    $endTime = $_POST["end_time"] ?? "";
    $location = trim($_POST["location"] ?? "");
    $categoryId = $_POST["category_id"] ?? "";

    if ($eventName === "" || $eventDate === "") {
        $error = "Event name and date are required.";
    } else {

        $categoryValue = ($categoryId === "")
            ? null
            : (int)$categoryId;

        $startValue = ($startTime === "") ? null : $startTime;
        $endValue = ($endTime === "") ? null : $endTime;

        $stmt = $conn->prepare(
            "UPDATE events
             SET event_name = ?,
                 description = ?,
                 event_date = ?,
                 start_time = ?,
                 end_time = ?,
                 location = ?,
                 category_id = ?
             WHERE event_id = ?"
        );

        $stmt->bind_param(
            "ssssssii",
            $eventName,
            $description,
            $eventDate,
            $startValue,
            $endValue,
            $location,
            $categoryValue,
            $eventId
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: events.php");
            exit();
        } else {
            $error = "Unable to update the event.";
        }

        $stmt->close();
    }
}

// Get current event details
$stmt = $conn->prepare(
    "SELECT * FROM events WHERE event_id = ?"
);

$stmt->bind_param("i", $eventId);
$stmt->execute();

$result = $stmt->get_result();
$event = $result->fetch_assoc();

$stmt->close();

if (!$event) {
    die("Event not found.");
}

// Get event categories
$categories = $conn->query(
    "SELECT category_id, category_name
     FROM event_categories
     ORDER BY category_name ASC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Event - BEMS</title>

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
            max-width: 750px;
            margin: 40px auto;
            padding: 25px;
            background: white;
            border-radius: 8px;
        }

        h2 {
            color: #173b67;
        }

        label {
            display: block;
            font-weight: bold;
            margin: 15px 0 7px;
        }

        input, textarea, select {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            margin-top: 20px;
            padding: 12px 20px;
            background: #173b67;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .back {
            color: #173b67;
            text-decoration: none;
        }

        .error {
            background: #fbe6e6;
            color: #a32121;
            padding: 12px;
            border-radius: 5px;
        }
    </style>
</head>

<body>

<div class="container">

    <a class="back" href="events.php">
        &larr; Back to Events
    </a>

    <h2>Edit Barangay Event</h2>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="edit_event.php">

        <input type="hidden" name="event_id"
               value="<?php echo (int)$event["event_id"]; ?>">

        <label>Event Name *</label>
        <input type="text" name="event_name" required
               value="<?php echo htmlspecialchars($event["event_name"]); ?>">

        <label>Description</label>
        <textarea name="description" rows="4"><?php
            echo htmlspecialchars($event["description"] ?? "");
        ?></textarea>

        <label>Event Category</label>
        <select name="category_id">
            <option value="">Select Category</option>

            <?php while ($category = $categories->fetch_assoc()): ?>
                <option
                    value="<?php echo (int)$category["category_id"]; ?>"
                    <?php
                    echo ((string)$event["category_id"] ===
                          (string)$category["category_id"])
                          ? "selected" : "";
                    ?>>
                    <?php echo htmlspecialchars($category["category_name"]); ?>
                </option>
            <?php endwhile; ?>

        </select>

        <label>Event Date *</label>
        <input type="date" name="event_date" required
               value="<?php echo htmlspecialchars($event["event_date"]); ?>">

        <label>Start Time</label>
        <input type="time" name="start_time"
               value="<?php echo htmlspecialchars($event["start_time"] ?? ""); ?>">

        <label>End Time</label>
        <input type="time" name="end_time"
               value="<?php echo htmlspecialchars($event["end_time"] ?? ""); ?>">

        <label>Location</label>
        <input type="text" name="location"
               value="<?php echo htmlspecialchars($event["location"] ?? ""); ?>">

        <button type="submit">Update Event</button>

    </form>

</div>

</body>
</html>
