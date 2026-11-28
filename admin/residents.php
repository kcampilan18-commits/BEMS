
<?php
session_start();

require_once "../database/connection.php";

// Admin access only
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit();
}

// Search residents
$search = trim($_GET["search"] ?? "");

$sql = "SELECT user_id, full_name, email
        FROM users
        WHERE role = 'resident'";

if ($search !== "") {
    $sql .= " AND (full_name LIKE ? OR email LIKE ?)";
}

$sql .= " ORDER BY full_name ASC";

$stmt = $conn->prepare($sql);

if ($search !== "") {
    $searchTerm = "%" . $search . "%";
    $stmt->bind_param("ss", $searchTerm, $searchTerm);
}

$stmt->execute();
$residents = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Resident Management - BEMS</title>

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

        .back {
            display: inline-block;
            margin-bottom: 20px;
            color: #173b67;
            text-decoration: none;
        }

        .table-box {
            background: white;
            padding: 25px;
            border-radius: 8px;
            overflow-x: auto;
        }

        .search-form {
            display: flex;
            gap: 10px;
            margin: 20px 0;
        }

        .search-form input {
            flex: 1;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .search-form button {
            padding: 12px 20px;
            background: #173b67;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .clear {
            padding: 12px;
            color: #173b67;
            text-decoration: none;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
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

        tr:hover {
            background: #f8fafc;
        }

        .empty {
            text-align: center;
            padding: 25px;
            color: #777;
        }

        .total {
            margin-bottom: 15px;
            color: #555;
        }

        @media (max-width: 700px) {
            .container {
                padding: 10px;
            }

            .search-form {
                flex-wrap: wrap;
            }

            .search-form input {
                min-width: 100%;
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
        <h2>Resident Management</h2>
        <p>View and search registered residents.</p>
    </div>

    <div class="table-box">

        <h3>Registered Residents</h3>

        <form method="GET" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Search resident name or email..."
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <button type="submit">Search</button>

            <a href="residents.php" class="clear">Clear</a>

        </form>

        <p class="total">
            Total residents found:
            <strong><?php echo $residents->num_rows; ?></strong>
        </p>

        <table>

            <thead>
                <tr>
                    <th>Resident ID</th>
                    <th>Full Name</th>
                    <th>Email Address</th>
                    <th>Account Type</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($residents->num_rows > 0): ?>

                <?php while ($resident = $residents->fetch_assoc()): ?>

                    <tr>

                        <td>
                            <?php echo (int)$resident["user_id"]; ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($resident["full_name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($resident["email"]); ?>
                        </td>

                        <td>Resident</td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="4" class="empty">
                        No residents found.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
