
<?php
session_start();
require_once "../database/connection.php";
require_once "../includes/qr_attendance.php";

// ADMIN PROTECTION
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: attendance.php");
    exit();
}

$eventId = (int)($_POST["event_id"] ?? 0);
$startTime = $_POST["start_time"] ?? "";
$endTime = $_POST["end_time"] ?? "";
$adminId = (int)$_SESSION["user_id"];

$message = "";
$error = "";

// VALIDATE INPUT
if ($eventId <= 0 || empty($startTime) || empty($endTime)) {
    $error = "Please complete all required fields.";
} else {

    $start = strtotime($startTime);
    $end = strtotime($endTime);

    if (!$start || !$end || $end <= $start) {
        $error = "Invalid QR attendance schedule.";
    } else {

        // CHECK IF EVENT EXISTS
        $eventStmt = $conn->prepare(
            "SELECT event_id FROM events WHERE event_id = ?"
        );

        $eventStmt->bind_param("i", $eventId);
        $eventStmt->execute();

        $eventResult = $eventStmt->get_result();

        if ($eventResult->num_rows === 0) {
            $error = "Selected event does not exist.";
        } else {

            // GENERATE SECURE TOKEN
            $token = generateQrAttendanceToken();
            $tokenHash = hashQrAttendanceToken($token);

            // SAVE QR SESSION
            $stmt = $conn->prepare(
                "INSERT INTO event_qr_sessions
                (event_id, token_hash, start_time, end_time, is_active, created_by)
                VALUES (?, ?, ?, ?, 1, ?)"
            );

            $stmt->bind_param(
                "isssi",
                $eventId,
                $tokenHash,
                $startTime,
                $endTime,
                $adminId
            );

            if ($stmt->execute()) {

                // Store original token temporarily for next QR generation step
                $_SESSION["generated_qr_token"] = $token;
                $_SESSION["generated_qr_event_id"] = $eventId;
                $_SESSION["generated_qr_session_id"] = $stmt->insert_id;

                header("Location: attendance.php?event_id=" . $eventId . "&qr_created=1");
                exit();

            } else {
                $error = "Failed to create QR attendance session.";
            }

            $stmt->close();
        }

        $eventStmt->close();
    }
}

// If validation fails, return to attendance page
$_SESSION["qr_error"] = $error;

header("Location: attendance.php?event_id=" . $eventId);
exit();
?>
