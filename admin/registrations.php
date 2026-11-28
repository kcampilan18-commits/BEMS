
<?php
session_start();

require_once "../database/connection.php";

// Admin access only
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit();
}

$message = "";
$error = "";

// Update registration status
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $registrationId = (int)($_POST["registration_id"] ?? 0);
    $newStatus = $_POST["status"] ?? "";

    if (
        $registrationId > 0 &&
        in_array($newStatus, ["approved", "rejected"], true)
    ) {

        $stmt = $conn->prepare(
            "UPDATE event_registrations
             SET status = ?
             WHERE registration_id = ?"
        );

        $stmt->bind_param("si", $newStatus, $registrationId);

        if ($stmt->execute()) {
            $message = "Registration status updated successfully!";
        } else {
            $error = "Unable to update registration.";
        }

        $stmt->close();

    } else {
        $error = "Invalid registration information.";
    }
}

// Get all registrations
$registrations = $conn->query(
    "SELECT
        r.registration_id,
        r.registration_date,
        r.status,
        u.full_name,
        u.email,
        e.event_name,
        e.event_date
     FROM event_registrations r
     INNER JOIN users u
        ON r.user_id = u.user_id
     INNER JOIN events e
        ON r.event_id = e.event_id
     ORDER BY r.registration_date DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Event Registrations - BEMS</title>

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

        .table-box {
            background: white;
            padding: 25px;
            border-radius: 8px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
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

        button {
            border: none;
            padding: 8px 12px;
            border-radius: 4px;
            color: white;
            cursor: pointer;
            margin: 2px;
        }

        .approve {
            background: #218838;
        }

        .reject {
            background: #c0392b;
        }

        .success {
            background: #e4f5e9;
            color: #176b35;
            padding: 12px;
            margin-bottom: 15px;
        }

        .error {
            background: #fbe6e6;
            color: #a32121;
            padding: 12px;
            margin-bottom: 15px;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
            color: #173b67;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="container">

    <a class="back" href="dashboard.php">
        &larr; Back to Dashboard
    </a>

    <div class="header">
        <h2>Event Registration Management</h2>
        <p>Review and manage resident event registrations.</p>
    </div>

    <div class="table-box">

        <h3>Registered Residents</h3>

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

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Resident Name</th>
                    <th>Email</th>
                    <th>Event</th>
                    <th>Event Date</th>
                    <th>Registration Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($registrations && $registrations->num_rows > 0): ?>

                <?php while ($registration = $registrations->fetch_assoc()): ?>

                    <tr>

                        <td>
                            <?php echo (int)$registration["registration_id"]; ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($registration["full_name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($registration["email"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($registration["event_name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($registration["event_date"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($registration["registration_date"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($registration["status"]); ?>
                        </td>

                        <td>

                            <?php if ($registration["status"] === "pending"): ?>

                                <form method="POST" style="display:inline;">

                                    <input type="hidden"
                                           name="registration_id"
                                           value="<?php echo (int)$registration["registration_id"]; ?>">

                                    <input type="hidden"
                                           name="status"
                                           value="approved">

                                    <button type="submit" class="approve">
                                        Approve
                                    </button>

                                </form>

                                <form method="POST" style="display:inline;">

                                    <input type="hidden"
                                           name="registration_id"
                                           value="<?php echo (int)$registration["registration_id"]; ?>">

                                    <input type="hidden"
                                           name="status"
                                           value="rejected">

                                    <button type="submit" class="reject">
                                        Reject
                                    </button>

                                </form>

                            <?php else: ?>

                                No action needed

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8">
                        No event registrations found.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>
