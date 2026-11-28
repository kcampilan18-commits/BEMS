
<?php
require_once "database/connection.php";

$message = "";
$success = false;

// Check if an Admin account already exists
$check = $conn->query(
    "SELECT user_id FROM users WHERE role = 'admin' LIMIT 1"
);

$admin_exists = ($check && $check->num_rows > 0);

if ($_SERVER["REQUEST_METHOD"] === "POST" && !$admin_exists) {

    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    $contact_number = trim($_POST["contact_number"] ?? "");

    if ($full_name === "" || $email === "" || $password === "") {
        $message = "Please complete all required fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";

    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";

    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";

    } else {

        // Securely hash the password
        $hashed_password = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        // Insert the Admin account
        $stmt = $conn->prepare(
            "INSERT INTO users
            (full_name, email, password, role, contact_number)
            VALUES (?, ?, ?, 'admin', ?)"
        );

        $stmt->bind_param(
            "ssss",
            $full_name,
            $email,
            $hashed_password,
            $contact_number
        );

        try {
            $stmt->execute();
            $success = true;
            $message = "Admin account created successfully!";
            $admin_exists = true;

        } catch (mysqli_sql_exception $e) {
            $message = "Unable to create account. The email may already exist.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create BEMS Admin</title>
</head>
<body>

    <h1>BEMS - Create Admin Account</h1>

    <?php if ($success): ?>

        <h2><?php echo htmlspecialchars($message); ?></h2>
        <p>Your Admin account is ready.</p>
        <p><strong>Next:</strong> Delete create_admin.php after setup.</p>

    <?php elseif ($admin_exists): ?>

        <h2>An Admin account already exists.</h2>
        <p>For security, another account cannot be created using this setup page.</p>

    <?php else: ?>

        <p>Create your first Barangay Event Management System Admin account.</p>

        <?php if ($message !== ""): ?>
            <p style="color:red;">
                <?php echo htmlspecialchars($message); ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <label>Full Name:</label><br>
            <input type="text" name="full_name" required>
            <br><br>

            <label>Email Address:</label><br>
            <input type="email" name="email" required>
            <br><br>

            <label>Contact Number:</label><br>
            <input type="text" name="contact_number">
            <br><br>

            <label>Password:</label><br>
            <input type="password" name="password" minlength="8" required>
            <br><br>

            <label>Confirm Password:</label><br>
            <input type="password" name="confirm_password" minlength="8" required>
            <br><br>

            <button type="submit">Create Admin Account</button>

        </form>

    <?php endif; ?>

</body>
</html>
