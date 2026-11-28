
<?php
session_start();

require_once "../database/connection.php";

// Protect this page: admin only
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit();
}

$message = "";
$error = "";

// Delete an event
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["delete_event_id"])) {

    $deleteId = (int)$_POST["delete_event_id"];

    $stmt = $conn->prepare(
        "DELETE FROM events WHERE event_id = ?"
    );

    $stmt->bind_param("i", $deleteId);

    if ($stmt->execute()) {
        $message = "Event deleted successfully!";
    } else {
        $error = "Unable to delete this event. It may have existing registrations or attendance records.";
    }

    $stmt->close();
}

// Get event categories
$categories = $conn->query(
    "SELECT category_id, category_name
     FROM event_categories
     ORDER BY category_name ASC"
);

// Save new event
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $eventName = trim($_POST["event_name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $eventDate = $_POST["event_date"] ?? "";
    $startTime = $_POST["start_time"] ?? "";
    $endTime = $_POST["end_time"] ?? "";
    $location = trim($_POST["location"] ?? "");
    $categoryId = $_POST["category_id"] ?? "";

    if ($eventName === "" || $eventDate === "") {
        $error = "Event name and event date are required.";
    } else {

        $categoryValue = ($categoryId === "")
            ? null
            : (int)$categoryId;

        $startValue = ($startTime === "") ? null : $startTime;
        $endValue = ($endTime === "") ? null : $endTime;

        $organizerId = (int)$_SESSION["user_id"];

        $stmt = $conn->prepare(
            "INSERT INTO events
            (event_name, description, event_date, start_time,
             end_time, location, organizer_id, category_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "ssssssii",
            $eventName,
            $description,
            $eventDate,
            $startValue,
            $endValue,
            $location,
            $organizerId,
            $categoryValue
        );

        if ($stmt->execute()) {
            $message = "Event added successfully!";
        } else {
            $error = "Unable to save event. Please check your information.";
        }

        $stmt->close();
    }
}

// Get all events
$events = $conn->query(
    "SELECT
        e.event_id,
        e.event_name,
        e.description,
        e.event_date,
        e.start_time,
        e.end_time,
        e.location,
        e.status,
        c.category_name
     FROM events e
     LEFT JOIN event_categories c
        ON e.category_id = c.category_id
     ORDER BY e.event_date DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Events - BEMS</title>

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
            max-width: 1100px;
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

        .form-box, .table-box {
            background: white;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 7px;
        }

        input, textarea, select {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        textarea {
            resize: vertical;
        }

        button {
            background: #173b67;
            color: white;
            border: none;
            padding: 12px 22px;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background: #28588f;
        }

        .success {
            color: #176b35;
            background: #e4f5e9;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
        }

        .error {
            color: #a32121;
            background: #fbe6e6;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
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

        .back {
            display: inline-block;
            margin-bottom: 20px;
            color: #173b67;
            text-decoration: none;
        }

        @media (max-width: 650px) {
            .form-grid {
                grid-template-columns: 1fr;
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
        <h2>Manage Barangay Events</h2>
        <p>Create and view barangay events.</p>
    </div>

    <div class="form-box">

        <h3>Add New Event</h3>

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

        <form method="POST" action="events.php">

            <label>Event Name *</label>
            <input type="text" name="event_name"
                   placeholder="Enter event name" required>

            <label>Description</label>
            <textarea name="description" rows="4"
                      placeholder="Describe the event"></textarea>

            <div class="form-grid">

                <div>
                    <label>Event Category</label>
                    <select name="category_id">
                        <option value="">Select Category</option>

                        <?php while ($category = $categories->fetch_assoc()): ?>
                            <option value="<?php echo (int)$category["category_id"]; ?>">
                                <?php echo htmlspecialchars($category["category_name"]); ?>
                            </option>
                        <?php endwhile; ?>

                    </select>
                </div>

                <div>
                    <label>Event Date *</label>
                    <input type="date" name="event_date" required>
                </div>

                <div>
                    <label>Start Time</label>
                    <input type="time" name="start_time">
                </div>

                <div>
                    <label>End Time</label>
                    <input type="time" name="end_time">
                </div>

            </div>

            <label>Event Location</label>
            <input type="text" name="location"
                   placeholder="Enter event location">

            <button type="submit">Save Event</button>

        </form>

    </div>

    <div class="table-box">

        <h3>Existing Events</h3>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Event Name</th>
                        <th>Category</th>
                        <th>Date</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($events && $events->num_rows > 0): ?>

                    <?php while ($event = $events->fetch_assoc()): ?>

                        <tr>
                            <td><?php echo (int)$event["event_id"]; ?></td>

                            <td>
                                <?php echo htmlspecialchars($event["event_name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($event["category_name"] ?? "Uncategorized"); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($event["event_date"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($event["location"] ?? "Not specified"); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($event["status"]); ?>
                            </td>
                            <td>
    <form method="POST" action="events.php"
          onsubmit="return confirm('Are you sure you want to delete this event?');">

        <input type="hidden"
               name="delete_event_id"
               value="<?php echo (int)$event['event_id']; ?>">

        <button type="submit"
                style="background:#c0392b;">
            Delete
        </button>
        <a href="edit_event.php?id=<?php echo (int)$event['event_id']; ?>"
   style="display:inline-block; margin-bottom:8px; color:#173b67;">
    Edit
</a>

    </form>
</td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7">No events have been added yet.</td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

    </div>

</div>

</body>
</html>
