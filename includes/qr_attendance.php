<?php

/**
 * BEMS QR Attendance Helper
 * Secure token generation and validation functions
 */

/**
 * Generate a secure QR attendance token.
 */
function generateQrAttendanceToken()
{
    return bin2hex(random_bytes(32));
}

/**
 * Hash the QR attendance token before storing it.
 */
function hashQrAttendanceToken($token)
{
    return hash('sha256', $token);
}

/**
 * Verify a QR token against a stored hash.
 */
function verifyQrAttendanceToken($token, $storedHash)
{
    if (empty($token) || empty($storedHash)) {
        return false;
    }

    $tokenHash = hash('sha256', $token);

    return hash_equals($storedHash, $tokenHash);
}