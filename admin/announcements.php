<?php
session_start();
require_once "../database/connection.php";

// Admin protection
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit();
}

$message = "";
$error = "";

// CREATE ANNOUNCEMENT
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["create_announcement"])) {

    $title = trim($_POST["title"] ?? "");
    $content = trim($_POST["content"] ?? "");
    $status = $_POST["status"] ?? "published";
    $postedBy = (int)$_SESSION["user_id"];

    if ($title === "" || $content === "") {
        $error = "Title and content are required.";
    } elseif (!in_array($status, ["published", "draft"], true)) {
        $error = "Invalid announcement status.";
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO announcements (title, content, posted_by, status)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->bind_param("ssis", $title, $content, $postedBy, $status);

        if ($stmt->execute()) {
            $message = "Announcement created successfully!";
        } else {
            $error = "Failed to create announcement.";
        }

        $stmt->close();
    }
}

// UPDATE ANNOUNCEMENT
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_announcement"])) {

    $announcementId = (int)($_POST["announcement_id"] ?? 0);
    $title = trim($_POST["title"] ?? "");
    $content = trim($_POST["content"] ?? "");
    $status = $_POST["status"] ?? "published";

    if ($title === "" || $content === "") {
        $error = "Title and content are required.";
    } elseif (!in_array($status, ["published", "draft"], true)) {
        $error = "Invalid announcement status.";
    } else {

        $stmt = $conn->prepare(
            "UPDATE announcements
             SET title = ?, content = ?, status = ?
             WHERE announcement_id = ?"
        );

        $stmt->bind_param("sssi", $title, $content, $status, $announcementId);

        if ($stmt->execute()) {
            $message = "Announcement updated successfully!";
        } else {
            $error = "Failed to update announcement.";
        }

        $stmt->close();
    }
}

// DELETE ANNOUNCEMENT
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_announcement"])) {

    $announcementId = (int)$_POST["announcement_id"];

    $stmt = $conn->prepare(
        "DELETE FROM announcements WHERE announcement_id = ?"
    );

    $stmt->bind_param("i", $announcementId);

    if ($stmt->execute()) {
        $message = "Announcement deleted successfully!";
    } else {
        $error = "Failed to delete announcement.";
    }

    $stmt->close();
}

// GET ANNOUNCEMENT FOR EDITING
$editAnnouncement = null;

if (isset($_GET["edit"])) {

    $editId = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM announcements WHERE announcement_id = ?"
    );

    $stmt->bind_param("i", $editId);
    $stmt->execute();

    $result = $stmt->get_result();
    $editAnnouncement = $result->fetch_assoc();

    $stmt->close();
}

// GET ALL ANNOUNCEMENTS
$announcements = $conn->query(
    "SELECT a.*, u.full_name
     FROM announcements a
     LEFT JOIN users u ON a.posted_by = u.user_id
     ORDER BY a.date_posted DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Announcements - BEMS</title>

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

.form-box, .table-box {
    background: white;
    padding: 25px;
    border-radius: 8px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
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
    padding: 11px 18px;
    border-radius: 5px;
    cursor: pointer;
}

button:hover {
    background: #28588f;
}

.delete-btn {
    background: #c0392b;
}

.delete-btn:hover {
    background: #a93226;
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
    vertical-align: top;
}

th {
    background: #173b67;
    color: white;
}

.badge {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.published {
    background: #d4edda;
    color: #155724;
}

.draft {
    background: #fff3cd;
    color: #856404;
}

.actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.actions a {
    color: #173b67;
    text-decoration: none;
}

.back {
    display: inline-block;
    margin-bottom: 20px;
    color: #173b67;
    text-decoration: none;
}

.content-preview {
    max-width: 350px;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

@media (max-width: 700px) {
    .container {
        padding: 12px;
    }

    th, td {
        padding: 9px;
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
    <h2>Announcement Management</h2>
    <p>Create and manage barangay announcements.</p>
</div>

<div class="form-box">

<h3>
    <?php echo $editAnnouncement ? "Edit Announcement" : "Create Announcement"; ?>
</h3>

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

<form method="POST">

    <?php if ($editAnnouncement): ?>
        <input type="hidden"
               name="announcement_id"
               value="<?php echo (int)$editAnnouncement["announcement_id"]; ?>">
    <?php endif; ?>

    <label>Announcement Title *</label>

    <input type="text"
           name="title"
           maxlength="150"
           placeholder="Enter announcement title"
           value="<?php echo htmlspecialchars($editAnnouncement["title"] ?? ""); ?>"
           required>

    <label>Announcement Content *</label>

    <textarea name="content"
              rows="6"
              placeholder="Write your announcement here..."
              required><?php echo htmlspecialchars($editAnnouncement["content"] ?? ""); ?></textarea>

    <label>Status</label>

    <select name="status">
        <option value="published"
            <?php if (($editAnnouncement["status"] ?? "published") === "published") echo "selected"; ?>>
            Published
        </option>

        <option value="draft"
            <?php if (($editAnnouncement["status"] ?? "") === "draft") echo "selected"; ?>>
            Draft
        </option>
    </select>

    <?php if ($editAnnouncement): ?>

        <button type="submit" name="update_announcement">
            Update Announcement
        </button>

        <a href="announcements.php"
           style="margin-left:10px; text-decoration:none;">
            Cancel
        </a>

    <?php else: ?>

        <button type="submit" name="create_announcement">
            Create Announcement
        </button>

    <?php endif; ?>

</form>

</div>

<div class="table-box">

<h3>All Announcements</h3>

<div class="table-wrapper">

<table>

<thead>
<tr>
    <th>ID</th>
    <th>Title</th>
    <th>Content</th>
    <th>Status</th>
    <th>Posted By</th>
    <th>Date Posted</th>
    <th>Actions</th>
</tr>
</thead>

<tbody>

<?php if ($announcements && $announcements->num_rows > 0): ?>

    <?php while ($announcement = $announcements->fetch_assoc()): ?>

        <tr>

            <td>
                <?php echo (int)$announcement["announcement_id"]; ?>
            </td>

            <td>
                <?php echo htmlspecialchars($announcement["title"]); ?>
            </td>

            <td class="content-preview">
                <?php echo htmlspecialchars($announcement["content"]); ?>
            </td>

            <td>
                <span class="badge <?php echo htmlspecialchars($announcement["status"]); ?>">
                    <?php echo ucfirst(htmlspecialchars($announcement["status"])); ?>
                </span>
            </td>

            <td>
                <?php echo htmlspecialchars($announcement["full_name"] ?? "Unknown Admin"); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($announcement["date_posted"]); ?>
            </td>

            <td>

                <div class="actions">

                    <a href="announcements.php?edit=<?php echo (int)$announcement["announcement_id"]; ?>">
                        Edit
                    </a>

                    <form method="POST"
                          onsubmit="return confirm('Are you sure you want to delete this announcement?');">

                        <input type="hidden"
                               name="announcement_id"
                               value="<?php echo (int)$announcement["announcement_id"]; ?>">

                        <button type="submit"
                                name="delete_announcement"
                                class="delete-btn">
                            Delete
                        </button>

                    </form>

                </div>

            </td>

        </tr>

    <?php endwhile; ?>

<?php else: ?>

    <tr>
        <td colspan="7">No announcements found.</td>
    </tr>

<?php endif; ?>

</tbody>
</table>

</div>
</div>

</div>

</body>
</html>