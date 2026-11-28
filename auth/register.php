
<?php
session_start();

require_once "../database/connection.php";

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fullName = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $contact = trim($_POST["contact_number"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if (
        $fullName === "" ||
        $email === "" ||
        $password === "" ||
        $confirmPassword === ""
    ) {
        $error = "Please complete all required fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";

    } elseif (strlen($password) < 8) {
        $error = "Password must contain at least 8 characters.";

    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match.";

    } else {

        // Check if email already exists
        $check = $conn->prepare(
            "SELECT user_id FROM users WHERE email = ?"
        );

        $check->bind_param("s", $email);
        $check->execute();
        $existingUser = $check->get_result();

        if ($existingUser->num_rows > 0) {
            $error = "This email address is already registered.";

        } else {

            // Securely hash the password
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Always register public users as residents
            $role = "resident";

            $stmt = $conn->prepare(
                "INSERT INTO users
                (full_name, email, password, role, contact_number)
                VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "sssss",
                $fullName,
                $email,
                $hashedPassword,
                $role,
                $contact
            );

            if ($stmt->execute()) {
                $message = "Registration successful! You can now log in.";
            } else {
                $error = "Unable to complete registration.";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Resident Registration - BEMS</title>

    <style>

        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            background: #f4f6f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            background: white;
            width: 100%;
            max-width: 450px;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }

        h2 {
            color: #173b67;
            text-align: center;
            margin-bottom: 10px;
        }

        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 25px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 7px;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            margin-bottom: 17px;
        }

        button {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 5px;
            background: #173b67;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background: #28588f;
        }

        .success {
            background: #e4f5e9;
            color: #176b35;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
        }

        .error {
            background: #fbe6e6;
            color: #a32121;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
        }

        a {
            color: #173b67;
        }

    </style>

</head>

<body>

<div class="container">

    <h2>BEMS Resident Registration</h2>

    <p class="subtitle">
        Create your resident account.
    </p>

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

    <form method="POST" action="register.php">

        <label>Full Name *</label>
        <input type="text"
               name="full_name"
               required>

        <label>Email Address *</label>
        <input type="email"
               name="email"
               required>

        <label>Contact Number</label>
        <input type="text"
               name="contact_number">

        <label>Password *</label>
        <input type="password"
               name="password"
               minlength="8"
               required>

        <label>Confirm Password *</label>
        <input type="password"
               name="confirm_password"
               minlength="8"
               required>

        <button type="submit">
            Register Account
        </button>

    </form>

    <div class="login-link">
        Already have an account?
        <a href="login.php">Login here</a>
    </div>

</div>

</body>
</html>
