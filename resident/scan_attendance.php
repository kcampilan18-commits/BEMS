<?php
session_start();
require_once "../database/connection.php";
header("Content-Type: application/json; charset=utf-8");

function respond($success, $message, $code = 200) {
    http_response_code($code);
    echo json_encode(["success" => $success, "message" => $message]);
    exit;
}

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "resident") {
    respond(false, "Please log in as a resident to check in.", 401);
}
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(false, "Invalid request method.", 405);
}
$payload = json_decode(file_get_contents("php://input"), true);
$token = trim((string)($payload["token"] ?? ""));
if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
    respond(false, "Invalid QR code.", 400);
}
$tokenHash = hash("sha256", $token);
try {
    $conn->begin_transaction();
    $qrStmt = $conn->prepare(
        "SELECT qr_session_id, event_id, start_time, end_time, is_active
         FROM event_qr_sessions
         WHERE token_hash = ? LIMIT 1 FOR UPDATE"
    );
    $qrStmt->bind_param("s", $tokenHash);
    $qrStmt->execute();
    $qrSession = $qrStmt->get_result()->fetch_assoc();
    $qrStmt->close();
    if (!$qrSession) {
        $conn->rollback();
        respond(false, "This QR code is invalid or no longer exists.", 404);
    }
    if ((int)$qrSession["is_active"] !== 1) {
        $conn->rollback();
        respond(false, "This QR attendance session has been deactivated.", 403);
    }
    $now = new DateTime("now");
    $start = new DateTime($qrSession["start_time"]);
    $end = new DateTime($qrSession["end_time"]);
    if ($now < $start || $now > $end) {
        $conn->rollback();
        respond(false, "QR check-in is not available at this time.", 403);
    }
    $eventId = (int)$qrSession["event_id"];
    $userId = (int)$_SESSION["user_id"];
    $regStmt = $conn->prepare(
        "SELECT user_id FROM event_registrations
         WHERE event_id = ? AND user_id = ? AND status = 'approved' LIMIT 1"
    );
    $regStmt->bind_param("ii", $eventId, $userId);
    $regStmt->execute();
    $approved = $regStmt->get_result()->fetch_assoc();
    $regStmt->close();
    if (!$approved) {
        $conn->rollback();
        respond(false, "You must have an approved registration for this event to check in.", 403);
    }
    $checkStmt = $conn->prepare(
        "SELECT attendance_id FROM event_attendance
         WHERE event_id = ? AND user_id = ? LIMIT 1"
    );
    $checkStmt->bind_param("ii", $eventId, $userId);
    $checkStmt->execute();
    $existing = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();
    if ($existing) {
        $conn->rollback();
        respond(false, "Your attendance for this event has already been recorded.", 409);
    }
    $insertStmt = $conn->prepare(
        "INSERT INTO event_attendance (event_id, user_id, attendance_status)
         VALUES (?, ?, 'present')"
    );
    $insertStmt->bind_param("ii", $eventId, $userId);
    $insertStmt->execute();
    $insertStmt->close();
    $conn->commit();
    respond(true, "Attendance recorded successfully. You are marked PRESENT.");
} catch (Throwable $e) {
    if ($conn->errno) { /* transaction rollback handled below */ }
    try { $conn->rollback(); } catch (Throwable $ignored) {}
    respond(false, "Attendance could not be recorded. Please try again or contact the administrator.", 500);
}
?>
