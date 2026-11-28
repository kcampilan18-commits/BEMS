
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'resident') {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../database/connection.php";

$user_id = $_SESSION['user_id'];

$sql = "SELECT
            r.registration_id,
            r.registration_date,
            r.status AS registration_status,
            e.event_name,
            e.description,
            e.event_date,
            e.start_time,
            e.end_time,
            e.location,
            e.status AS event_status,
            c.category_name
        FROM event_registrations r
        INNER JOIN events e ON r.event_id = e.event_id
        LEFT JOIN event_categories c ON e.category_id = c.category_id
        WHERE r.user_id = ?
        ORDER BY r.registration_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Registrations - BEMS</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        h2 {
            color: #333;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
            color: #2563eb;
            text-decoration: none;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #2563eb;
            color: white;
        }

        .status {
            font-weight: bold;
            text-transform: capitalize;
        }

        .pending {
            color: #d97706;
        }

        .approved {
            color: #16a34a;
        }

        .rejected {
            color: #dc2626;
        }

        .empty {
            padding: 20px;
            background: #f9fafb;
            text-align: center;
        }

        @media (max-width: 700px) {
            body {
                padding: 10px;
            }

            .container {
                overflow-x: auto;
            }

            table {
                min-width: 750px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <a class="back" href="dashboard.php">← Back to Dashboard</a>

    <h2>My Event Registrations</h2>
    <p>View your registered events and registration status.</p>

    <?php if ($result->num_rows > 0): ?>

        <table>
            <tr>
                <th>Event Name</th>
                <th>Category</th>
                <th>Event Date</th>
                <th>Time</th>
                <th>Location</th>
                <th>Registration Date</th>
                <th>Status</th>
            </tr>

            <?php while ($row = $result->fetch_assoc()): ?>

                <tr>
                    <td>
                        <?php echo htmlspecialchars($row['event_name']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['category_name'] ?? 'Uncategorized'); ?>
                    </td>

                    <td>
                        <?php echo date("F d, Y", strtotime($row['event_date'])); ?>
                    </td>

                    <td>
                        <?php
                        if ($row['start_time']) {
                            echo date("h:i A", strtotime($row['start_time']));
                        }

                        if ($row['end_time']) {
                            echo " - " . date("h:i A", strtotime($row['end_time']));
                        }
                        ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($row['location'] ?? 'Not specified'); ?>
                    </td>

                    <td>
                        <?php echo date("F d, Y", strtotime($row['registration_date'])); ?>
                    </td>

                    <td>
                        <span class="status <?php echo htmlspecialchars($row['registration_status']); ?>">
                            <?php echo htmlspecialchars($row['registration_status']); ?>
                        </span>
                    </td>
                </tr>

            <?php endwhile; ?>

        </table>

    <?php else: ?>

        <div class="empty">
            You have not registered for any events yet.
            <br><br>
            <a href="browse_events.php">Browse Available Events</a>
        </div>

    <?php endif; ?>

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
