
<?php
session_start();

require_once "../database/connection.php";

// Allow residents only
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "resident") {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = (int)$_SESSION["user_id"];

// Get this resident's attendance records
$sql = "SELECT
            a.attendance_id,
            a.attendance_status,
            a.attendance_date,
            e.event_name,
            e.event_date,
            e.location
        FROM event_attendance a
        INNER JOIN events e ON a.event_id = e.event_id
        WHERE a.user_id = ?
        ORDER BY e.event_date DESC";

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

    <title>My Attendance - BEMS</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f6f9;
            margin: 0;
            padding: 30px;
            color: #333;
        }

        .container {
            max-width: 1100px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        h2 {
            color: #173b67;
            margin-bottom: 10px;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
            color: #2563eb;
            text-decoration: none;
        }

        .description {
            color: #666;
            margin-bottom: 25px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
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

        .status {
            font-weight: bold;
            text-transform: capitalize;
        }

        .present {
            color: #16a34a;
        }

        .absent {
            color: #dc2626;
        }

        .empty {
            padding: 25px;
            background: #f9fafb;
            border-radius: 6px;
            text-align: center;
            color: #777;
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

    <h2>My Attendance History</h2>

    <p class="description">
        View your attendance records for barangay events.
    </p>

    <?php if ($result->num_rows > 0): ?>

        <table>

            <thead>
                <tr>
                    <th>Event Name</th>
                    <th>Event Date</th>
                    <th>Location</th>
                    <th>Attendance Status</th>
                    <th>Attendance Recorded</th>
                </tr>
            </thead>

            <tbody>

            <?php while ($row = $result->fetch_assoc()): ?>

                <tr>

                    <td>
                        <?php echo htmlspecialchars($row["event_name"]); ?>
                    </td>

                    <td>
                        <?php
                        echo date(
                            "F d, Y",
                            strtotime($row["event_date"])
                        );
                        ?>
                    </td>

                    <td>
                        <?php
                        echo htmlspecialchars(
                            $row["location"] ?? "Not specified"
                        );
                        ?>
                    </td>

                    <td>
                        <span class="status <?php echo htmlspecialchars($row["attendance_status"]); ?>">
                            <?php echo htmlspecialchars(ucfirst($row["attendance_status"])); ?>
                        </span>
                    </td>

                    <td>
                        <?php
                        echo date(
                            "F d, Y h:i A",
                            strtotime($row["attendance_date"])
                        );
                        ?>
                    </td>

                </tr>

            <?php endwhile; ?>

            </tbody>

        </table>

    <?php else: ?>

        <div class="empty">
            <h3>No Attendance Records Yet</h3>
            <p>Your attendance records will appear here once they are recorded by the barangay administrator.</p>
        </div>

    <?php endif; ?>

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
