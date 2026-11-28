
<?php
session_start();

require_once "../database/connection.php";

// Allow residents only
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "resident") {
    header("Location: ../auth/login.php");
    exit();
}

$userId = (int)$_SESSION["user_id"];

$message = "";
$error = "";

// Register resident for an event
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $eventId = (int)($_POST["event_id"] ?? 0);

    if ($eventId <= 0) {
        $error = "Invalid event selected.";
    } else {

        // Check whether the event is available
        $check = $conn->prepare(
            "SELECT event_id
             FROM events
             WHERE event_id = ?
             AND status IN ('upcoming', 'ongoing')
             AND event_date >= CURDATE()"
        );

        $check->bind_param("i", $eventId);
        $check->execute();

        $availableEvent = $check->get_result();

        if ($availableEvent->num_rows === 0) {
            $error = "This event is no longer available for registration.";
        } else {

            // Register the resident
            $stmt = $conn->prepare(
                "INSERT INTO event_registrations
                 (event_id, user_id)
                 VALUES (?, ?)"
            );

            $stmt->bind_param("ii", $eventId, $userId);

            if ($stmt->execute()) {
                $message = "You have successfully registered for this event!";
            } else {
                if ($stmt->errno === 1062) {
                    $error = "You have already registered for this event.";
                } else {
                    $error = "Unable to complete registration. Please try again.";
                }
            }

            $stmt->close();
        }

        $check->close();
    }
}

// Get available events and this resident's registration status
$stmt = $conn->prepare(
    "SELECT
        e.event_id,
        e.event_name,
        e.description,
        e.event_date,
        e.start_time,
        e.end_time,
        e.location,
        e.status,
        c.category_name,
        r.registration_id,
        r.status AS registration_status
     FROM events e
     LEFT JOIN event_categories c
        ON e.category_id = c.category_id
     LEFT JOIN event_registrations r
        ON e.event_id = r.event_id
        AND r.user_id = ?
     WHERE e.status IN ('upcoming', 'ongoing')
        AND e.event_date >= CURDATE()
     ORDER BY e.event_date ASC"
);

$stmt->bind_param("i", $userId);
$stmt->execute();

$events = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Browse Events - BEMS</title>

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
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
            color: #173b67;
            text-decoration: none;
        }

        .event-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
        }

        .event-card {
            background: white;
            padding: 22px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .event-card h3 {
            color: #173b67;
            margin-top: 0;
        }

        .event-card p {
            line-height: 1.6;
        }

        .category {
            display: inline-block;
            background: #e5edf7;
            color: #173b67;
            padding: 6px 10px;
            border-radius: 15px;
            font-size: 12px;
        }

        button {
            width: 100%;
            padding: 12px;
            margin-top: 12px;
            background: #173b67;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background: #28588f;
        }

        .registered {
            display: block;
            text-align: center;
            padding: 11px;
            margin-top: 12px;
            background: #e4f5e9;
            color: #176b35;
            border-radius: 5px;
        }

        .success {
            background: #e4f5e9;
            color: #176b35;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .error {
            background: #fbe6e6;
            color: #a32121;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .empty {
            background: white;
            padding: 25px;
            border-radius: 8px;
        }

    </style>

</head>

<body>

<div class="container">

    <a class="back" href="dashboard.php">
        &larr; Back to Dashboard
    </a>

    <div class="header">

        <h2>Browse Barangay Events</h2>

        <p>
            Discover upcoming activities and register for events
            organized by your barangay.
        </p>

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

    <div class="event-grid">

        <?php if ($events && $events->num_rows > 0): ?>

            <?php while ($event = $events->fetch_assoc()): ?>

                <div class="event-card">

                    <span class="category">
                        <?php echo htmlspecialchars(
                            $event["category_name"] ?? "Uncategorized"
                        ); ?>
                    </span>

                    <h3>
                        <?php echo htmlspecialchars($event["event_name"]); ?>
                    </h3>

                    <p>
                        <?php echo nl2br(htmlspecialchars(
                            $event["description"] ?? "No description available."
                        )); ?>
                    </p>

                    <p>
                        <strong>Date:</strong>
                        <?php echo htmlspecialchars($event["event_date"]); ?>
                    </p>

                    <p>
                        <strong>Time:</strong>
                        <?php
                        echo htmlspecialchars(
                            $event["start_time"] ?? "Not specified"
                        );
                        ?>
                        -
                        <?php
                        echo htmlspecialchars(
                            $event["end_time"] ?? "Not specified"
                        );
                        ?>
                    </p>

                    <p>
                        <strong>Location:</strong>
                        <?php echo htmlspecialchars(
                            $event["location"] ?? "Not specified"
                        ); ?>
                    </p>

                    <p>
                        <strong>Status:</strong>
                        <?php echo htmlspecialchars($event["status"]); ?>
                    </p>

                    <?php if ($event["registration_id"] !== null): ?>

                        <div class="registered">
                            Registration:
                            <?php echo htmlspecialchars(
                                $event["registration_status"]
                            ); ?>
                        </div>

                    <?php else: ?>

                        <form method="POST" action="browse_events.php">

                            <input type="hidden"
                                   name="event_id"
                                   value="<?php echo (int)$event["event_id"]; ?>">

                            <button type="submit">
                                Register for Event
                            </button>

                        </form>

                    <?php endif; ?>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="empty">
                <h3>No Available Events</h3>
                <p>Please check again later for upcoming barangay activities.</p>
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>

<?php
$stmt->close();
?>
