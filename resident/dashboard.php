
<?php
session_start();

require_once "../database/connection.php";

// Allow residents only
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "resident") {
    header("Location: ../auth/login.php");
    exit();
}

$userId = (int)$_SESSION["user_id"];

// Count upcoming events
$upcomingQuery = $conn->query(
    "SELECT COUNT(*) AS total
     FROM events
     WHERE status = 'upcoming'
     AND event_date >= CURDATE()"
);

$totalUpcoming = $upcomingQuery->fetch_assoc()["total"];

// Count all available events
$eventsQuery = $conn->query(
    "SELECT COUNT(*) AS total
     FROM events
     WHERE status IN ('upcoming', 'ongoing')
     AND event_date >= CURDATE()"
);

$totalEvents = $eventsQuery->fetch_assoc()["total"];

// Count this resident's registrations
$registrationsQuery = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM event_registrations
     WHERE user_id = ?"
);

$registrationsQuery->bind_param("i", $userId);
$registrationsQuery->execute();

$totalRegistrations = $registrationsQuery
    ->get_result()
    ->fetch_assoc()["total"];

$registrationsQuery->close();

// Get upcoming events
$events = $conn->query(
    "SELECT event_id, event_name, event_date,
            start_time, location
     FROM events
     WHERE status = 'upcoming'
     AND event_date >= CURDATE()
     ORDER BY event_date ASC
     LIMIT 5"
);

// Get latest published announcements
$announcements = $conn->query(
    "SELECT announcement_id, title, content, date_posted
     FROM announcements
     WHERE status = 'published'
     ORDER BY date_posted DESC
     LIMIT 3"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Resident Dashboard - BEMS</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f6f9;
            color: #333;
        }

        .sidebar {
            width: 240px;
            height: 100vh;
            background: #173b67;
            color: white;
            position: fixed;
            padding: 25px 20px;
        }

        .sidebar h2 {
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 13px;
            margin-bottom: 8px;
            border-radius: 6px;
        }

        .sidebar a:hover {
            background: #28588f;
        }

        .main {
            margin-left: 240px;
            padding: 30px;
        }

        .header {
            background: white;
            padding: 22px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .cards {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(190px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .card h3 {
            color: #666;
            font-size: 15px;
            margin-bottom: 12px;
        }

        .card p {
            font-size: 30px;
            font-weight: bold;
            color: #173b67;
        }

        .table-box {
            background: white;
            padding: 25px;
            border-radius: 8px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: #173b67;
            color: white;
        }

        .browse-link {
            display: inline-block;
            margin-top: 15px;
            background: #173b67;
            color: white;
            padding: 11px 18px;
            border-radius: 5px;
            text-decoration: none;
        }

        @media (max-width: 700px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main {
                margin-left: 0;
            }
        }

        /* ANNOUNCEMENTS */
.announcement-section {
    background: white;
    padding: 25px;
    border-radius: 8px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.announcement-section h3 {
    color: #173b67;
    margin-bottom: 20px;
}

.announcement-card {
    border-left: 5px solid #173b67;
    background: #f8fafc;
    padding: 18px;
    border-radius: 6px;
    margin-bottom: 15px;
}

.announcement-card:last-child {
    margin-bottom: 0;
}

.announcement-card h4 {
    color: #173b67;
    margin-bottom: 10px;
    font-size: 18px;
}

.announcement-content {
    color: #444;
    line-height: 1.7;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.announcement-date {
    color: #777;
    font-size: 13px;
    margin-top: 12px;
}

.no-announcements {
    background: #f8fafc;
    padding: 20px;
    border-radius: 6px;
    color: #777;
    text-align: center;
}
    </style>
</head>

<body>

<div class="sidebar">

    <h2>BEMS Resident</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="browse_events.php">Browse Events</a>
    <a href="my_registrations.php">My Registrations</a>
    <a href="my_attendance.php">My Attendance</a>
    <a href="qr_scanner.php">QR Attendance</a>
    <a href="../auth/logout.php">Logout</a>
</div>

<div class="main">

    <div class="header">

        <h2>
            Welcome,
            <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
        </h2>

        <p>
            Welcome to the Barangay Event Management System.
        </p>

    </div>

    <!-- ANNOUNCEMENTS SECTION -->
<div class="announcement-section">

    <h3>📢 Latest Barangay Announcements</h3>

    <?php if ($announcements && $announcements->num_rows > 0): ?>

        <?php while ($announcement = $announcements->fetch_assoc()): ?>

            <div class="announcement-card">

                <h4>
                    <?php echo htmlspecialchars($announcement["title"]); ?>
                </h4>

                <div class="announcement-content">
                    <?php echo htmlspecialchars($announcement["content"]); ?>
                </div>

                <div class="announcement-date">
                    Posted:
                    <?php
                    echo date(
                        "F d, Y h:i A",
                        strtotime($announcement["date_posted"])
                    );
                    ?>
                </div>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="no-announcements">
            No announcements available at the moment.
        </div>

    <?php endif; ?>

</div>
<!-- END ANNOUNCEMENTS SECTION -->

    <div class="cards">

        <div class="card">
            <h3>Available Events</h3>
            <p><?php echo (int)$totalEvents; ?></p>
        </div>

        <div class="card">
            <h3>Upcoming Events</h3>
            <p><?php echo (int)$totalUpcoming; ?></p>
        </div>

        <div class="card">
            <h3>My Registrations</h3>
            <p><?php echo (int)$totalRegistrations; ?></p>
        </div>

    </div>

    <div class="table-box">

        <h3>Upcoming Barangay Events</h3>

        <table>

            <thead>
                <tr>
                    <th>Event Name</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Location</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($events && $events->num_rows > 0): ?>

                <?php while ($event = $events->fetch_assoc()): ?>

                    <tr>

                        <td>
                            <?php echo htmlspecialchars($event["event_name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($event["event_date"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($event["start_time"] ?? "Not specified"); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($event["location"] ?? "Not specified"); ?>
                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="4">
                        No upcoming events available.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

        <a href="browse_events.php" class="browse-link">
            Browse All Events
        </a>

    </div>

</div>

</body>
</html>
