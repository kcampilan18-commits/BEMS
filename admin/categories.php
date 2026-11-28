
<?php
session_start();

require_once "../database/connection.php";

// Admin access only
if (!isset($_SESSION["user_id"]) || !isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit();
}

// CSRF protection
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Flash message
$message = $_SESSION["category_message"] ?? "";
$messageType = $_SESSION["category_message_type"] ?? "success";

unset($_SESSION["category_message"], $_SESSION["category_message_type"]);

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request. Please refresh the page and try again.");
    }

    $action = $_POST["action"] ?? "";

    try {

        // ADD CATEGORY
        if ($action === "add") {

            $categoryName = trim($_POST["category_name"] ?? "");
            $description = trim($_POST["description"] ?? "");

            if ($categoryName === "" || strlen($categoryName) > 100) {
                throw new Exception("Category name is required and must not exceed 100 characters.");
            }

            // Check duplicate category
            $check = $conn->prepare(
                "SELECT category_id FROM event_categories WHERE category_name = ?"
            );
            $check->bind_param("s", $categoryName);
            $check->execute();

            if ($check->get_result()->num_rows > 0) {
                $check->close();
                throw new Exception("This category already exists.");
            }

            $check->close();

            $stmt = $conn->prepare(
                "INSERT INTO event_categories (category_name, description)
                 VALUES (?, ?)"
            );

            $stmt->bind_param("ss", $categoryName, $description);
            $stmt->execute();
            $stmt->close();

            $_SESSION["category_message"] = "Category added successfully!";
            $_SESSION["category_message_type"] = "success";
        }

        // EDIT CATEGORY
        elseif ($action === "edit") {

            $categoryId = (int)($_POST["category_id"] ?? 0);
            $categoryName = trim($_POST["category_name"] ?? "");
            $description = trim($_POST["description"] ?? "");

            if ($categoryId <= 0) {
                throw new Exception("Invalid category ID.");
            }

            if ($categoryName === "" || strlen($categoryName) > 100) {
                throw new Exception("Category name is required and must not exceed 100 characters.");
            }

            // Check duplicate category
            $check = $conn->prepare(
                "SELECT category_id
                 FROM event_categories
                 WHERE category_name = ? AND category_id != ?"
            );

            $check->bind_param("si", $categoryName, $categoryId);
            $check->execute();

            if ($check->get_result()->num_rows > 0) {
                $check->close();
                throw new Exception("Another category already uses this name.");
            }

            $check->close();

            $stmt = $conn->prepare(
                "UPDATE event_categories
                 SET category_name = ?, description = ?
                 WHERE category_id = ?"
            );

            $stmt->bind_param("ssi", $categoryName, $description, $categoryId);
            $stmt->execute();

            if ($stmt->affected_rows === 0) {
                // Check whether the category exists even if no values changed
                $stmt->close();

                $check = $conn->prepare(
                    "SELECT category_id FROM event_categories WHERE category_id = ?"
                );
                $check->bind_param("i", $categoryId);
                $check->execute();
                $exists = $check->get_result()->num_rows > 0;
                $check->close();

                if (!$exists) {
                    throw new Exception("Category not found.");
                }
            } else {
                $stmt->close();
            }

            $_SESSION["category_message"] = "Category updated successfully!";
            $_SESSION["category_message_type"] = "success";
        }

        // DELETE CATEGORY
        elseif ($action === "delete") {

            $categoryId = (int)($_POST["category_id"] ?? 0);

            if ($categoryId <= 0) {
                throw new Exception("Invalid category ID.");
            }

            // Check whether this category is being used by events
            $check = $conn->prepare(
                "SELECT COUNT(*) AS total
                 FROM events
                 WHERE category_id = ?"
            );

            $check->bind_param("i", $categoryId);
            $check->execute();

            $used = (int)$check->get_result()->fetch_assoc()["total"];
            $check->close();

            if ($used > 0) {
                throw new Exception(
                    "Cannot delete this category because it is assigned to "
                    . $used . " event(s)."
                );
            }

            $stmt = $conn->prepare(
                "DELETE FROM event_categories WHERE category_id = ?"
            );

            $stmt->bind_param("i", $categoryId);
            $stmt->execute();

            if ($stmt->affected_rows === 0) {
                $stmt->close();
                throw new Exception("Category not found.");
            }

            $stmt->close();

            $_SESSION["category_message"] = "Category deleted successfully!";
            $_SESSION["category_message_type"] = "success";
        }

        else {
            throw new Exception("Invalid action.");
        }

    } catch (mysqli_sql_exception $ex) {

        $_SESSION["category_message"] = "A database error occurred. Please try again.";
        $_SESSION["category_message_type"] = "error";

    } catch (Exception $ex) {

        $_SESSION["category_message"] = $ex->getMessage();
        $_SESSION["category_message_type"] = "error";
    }

    header("Location: categories.php");
    exit();
}

// Search categories
$search = trim($_GET["search"] ?? "");

$sql = "SELECT
            c.category_id,
            c.category_name,
            c.description,
            c.created_at,
            (
                SELECT COUNT(*)
                FROM events e
                WHERE e.category_id = c.category_id
            ) AS event_count
        FROM event_categories c";

if ($search !== "") {
    $sql .= " WHERE c.category_name LIKE ? OR c.description LIKE ?";
}

$sql .= " ORDER BY c.category_name ASC";

$stmt = $conn->prepare($sql);

if ($search !== "") {
    $searchTerm = "%" . $search . "%";
    $stmt->bind_param("ss", $searchTerm, $searchTerm);
}

$stmt->execute();
$categories = $stmt->get_result();

// Load category for editing
$editCategory = null;
$editId = (int)($_GET["edit"] ?? 0);

if ($editId > 0) {

    $editStmt = $conn->prepare(
        "SELECT category_id, category_name, description
         FROM event_categories
         WHERE category_id = ?"
    );

    $editStmt->bind_param("i", $editId);
    $editStmt->execute();

    $editCategory = $editStmt->get_result()->fetch_assoc();

    $editStmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Event Categories Management - BEMS</title>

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

        .box {
            background: white;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            margin: 8px 0 15px;
        }

        textarea {
            min-height: 90px;
            resize: vertical;
        }

        button {
            padding: 11px 18px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .primary {
            background: #173b67;
            color: white;
        }

        .edit {
            background: #e6a23c;
            color: white;
            text-decoration: none;
            padding: 8px 12px;
            border-radius: 4px;
        }

        .delete {
            background: #dc3545;
            color: white;
        }

        .cancel {
            color: #555;
            text-decoration: none;
            margin-left: 10px;
        }

        .search-form {
            display: flex;
            gap: 10px;
            margin: 20px 0;
        }

        .search-form input {
            flex: 1;
            margin: 0;
        }

        .search-form a {
            padding: 12px;
            color: #173b67;
            text-decoration: none;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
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

        .table-box {
            overflow-x: auto;
        }

        .message {
            padding: 14px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .success {
            background: #d4edda;
            color: #155724;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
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

        .actions {
            display: flex;
            align-items: center;
            gap: 8px;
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
        <h2>Event Categories Management</h2>
        <p>Organize and manage barangay event categories.</p>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo e($messageType); ?>">
            <?php echo e($message); ?>
        </div>
    <?php endif; ?>

    <!-- ADD / EDIT CATEGORY -->
    <div class="box">

        <h3>
            <?php echo $editCategory ? "Edit Category" : "Add New Category"; ?>
        </h3>

        <form method="POST" action="categories.php">

            <input type="hidden" name="csrf_token"
                   value="<?php echo e($_SESSION["csrf_token"]); ?>">

            <input type="hidden" name="action"
                   value="<?php echo $editCategory ? "edit" : "add"; ?>">

            <?php if ($editCategory): ?>
                <input type="hidden" name="category_id"
                       value="<?php echo (int)$editCategory["category_id"]; ?>">
            <?php endif; ?>

            <label>Category Name</label>

            <input
                type="text"
                name="category_name"
                maxlength="100"
                placeholder="Enter category name"
                value="<?php echo e($editCategory["category_name"] ?? ""); ?>"
                required
            >

            <label>Description</label>

            <textarea
                name="description"
                placeholder="Enter category description"
            ><?php echo e($editCategory["description"] ?? ""); ?></textarea>

            <button type="submit" class="primary">
                <?php echo $editCategory ? "Update Category" : "Add Category"; ?>
            </button>

            <?php if ($editCategory): ?>
                <a href="categories.php" class="cancel">Cancel</a>
            <?php endif; ?>

        </form>

    </div>

    <!-- CATEGORY LIST -->
    <div class="box">

        <h3>Manage Categories</h3>

        <form method="GET" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Search category name or description..."
                value="<?php echo e($search); ?>"
            >

            <button type="submit" class="primary">Search</button>

            <a href="categories.php">Clear</a>

        </form>

        <p class="total">
            Total categories found:
            <strong><?php echo $categories->num_rows; ?></strong>
        </p>

        <div class="table-box">

            <table>

                <thead>
                    <tr>
                        <th>Category ID</th>
                        <th>Category Name</th>
                        <th>Description</th>
                        <th>Events</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($categories->num_rows > 0): ?>

                    <?php while ($category = $categories->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?php echo (int)$category["category_id"]; ?>
                            </td>

                            <td>
                                <?php echo e($category["category_name"]); ?>
                            </td>

                            <td>
                                <?php echo e($category["description"] ?? ""); ?>
                            </td>

                            <td>
                                <?php echo (int)$category["event_count"]; ?>
                            </td>

                            <td>
                                <?php echo e($category["created_at"]); ?>
                            </td>

                            <td>

                                <div class="actions">

                                    <a
                                        href="categories.php?edit=<?php echo (int)$category["category_id"]; ?>"
                                        class="edit"
                                    >
                                        Edit
                                    </a>

                                    <form method="POST" action="categories.php"
                                          onsubmit="return confirm('Are you sure you want to delete this category?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?php echo e($_SESSION["csrf_token"]); ?>">

                                        <input type="hidden" name="action"
                                               value="delete">

                                        <input type="hidden" name="category_id"
                                               value="<?php echo (int)$category["category_id"]; ?>">

                                        <button type="submit" class="delete">
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty">
                            No event categories found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
