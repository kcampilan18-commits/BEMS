
<?php
session_start();

require_once "../database/connection.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit();
}

// Count registered residents
$residentsQuery = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'resident'"
);
$totalResidents = (int)$residentsQuery->fetch_assoc()["total"];

// Count all events
$eventsQuery = $conn->query(
    "SELECT COUNT(*) AS total FROM events"
);
$totalEvents = (int)$eventsQuery->fetch_assoc()["total"];

// Count upcoming events
$upcomingQuery = $conn->query(
    "SELECT COUNT(*) AS total FROM events WHERE status = 'upcoming'"
);
$totalUpcoming = (int)$upcomingQuery->fetch_assoc()["total"];

// Count registrations by status
$registrationsQuery = $conn->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'pending') AS pending,
        SUM(status = 'approved') AS approved,
        SUM(status = 'rejected') AS rejected
     FROM event_registrations"
);

$registrationStats = $registrationsQuery->fetch_assoc();

$totalRegistrations = (int)$registrationStats["total"];
$totalPending = (int)$registrationStats["pending"];
$totalApproved = (int)$registrationStats["approved"];
$totalRejected = (int)$registrationStats["rejected"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BEMS Admin Dashboard</title>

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
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            border-left: 5px solid #173b67;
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

        .pending {
            border-left-color: #f59e0b;
        }

        .pending p {
            color: #d97706;
        }

        .approved {
            border-left-color: #16a34a;
        }

        .approved p {
            color: #16a34a;
        }

        .rejected {
            border-left-color: #dc2626;
        }

        .rejected p {
            color: #dc2626;
        }

        @media (max-width: 700px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main {
                margin-left: 0;
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="sidebar">
    <h2>BEMS Admin</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="events.php">Manage Events</a>
    <a href="categories.php">Event Categories</a>
    <a href="registrations.php">Registrations</a>
    <a href="residents.php">Residents</a>
    <a href="announcements.php">Announcements</a>
    <a href="attendance.php">Attendance</a>
    <a href="../auth/logout.php">Logout</a>
</div>

<div class="main">

    <div class="header">
        <h2>
            Welcome, <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!
        </h2>

        <p>Barangay Event Management System - Administrator Panel</p>
    </div>

    <div class="cards">

        <div class="card">
            <h3>Total Residents</h3>
            <p><?php echo $totalResidents; ?></p>
        </div>

        <div class="card">
            <h3>Total Events</h3>
            <p><?php echo $totalEvents; ?></p>
        </div>

        <div class="card">
            <h3>Upcoming Events</h3>
            <p><?php echo $totalUpcoming; ?></p>
        </div>

        <div class="card">
            <h3>Total Registrations</h3>
            <p><?php echo $totalRegistrations; ?></p>
        </div>

        <div class="card pending">
            <h3>Pending Registrations</h3>
            <p><?php echo $totalPending; ?></p>
        </div>

        <div class="card approved">
            <h3>Approved Registrations</h3>
            <p><?php echo $totalApproved; ?></p>
        </div>

        <div class="card rejected">
            <h3>Rejected Registrations</h3>
            <p><?php echo $totalRejected; ?></p>
        </div>

    </div>

</div>

</body>
</html>
