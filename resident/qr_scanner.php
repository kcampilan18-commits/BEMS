<?php
session_start();
require_once "../database/connection.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "resident") {
    header("Location: ../auth/login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>QR Attendance Scanner - BEMS</title>
<style>
*{box-sizing:border-box;font-family:Arial,sans-serif}
body{margin:0;background:#f4f6f9;color:#333}
.container{max-width:850px;margin:30px auto;padding:20px}
.header,.panel{background:#fff;border-radius:10px;padding:24px;margin-bottom:20px;box-shadow:0 2px 8px rgba(0,0,0,.06)}
.header{background:#173b67;color:#fff}
.back{display:inline-block;margin-bottom:18px;color:#173b67;text-decoration:none}
#reader{width:100%;max-width:520px;margin:15px auto}
#scanResult{padding:14px;border-radius:6px;background:#f1f5f9;overflow-wrap:anywhere;display:none}
button{border:0;border-radius:6px;padding:11px 18px;background:#173b67;color:white;cursor:pointer}
button:hover{background:#28588f}
.note{color:#666;line-height:1.6}
@media(max-width:600px){.container{padding:12px;margin:12px auto}.header,.panel{padding:16px}}
</style>
</head>
<body>
<div class="container">
<a class="back" href="dashboard.php">&larr; Back to Resident Dashboard</a>
<div class="header">
<h2>QR Attendance Scanner</h2>
<p>Scan the QR code provided by the event administrator.</p>
</div>
<div class="panel">
<p class="note">Allow camera access when your browser asks. Point your camera at the event QR code. This step reads the QR token only; attendance will not yet be recorded.</p>
<div id="reader"></div>
<div id="scanResult"></div>
</div>
</div>
<script src="https://unpkg.com/html5-qrcode"></script>
<script>
const resultBox = document.getElementById('scanResult');
function onScanSuccess(decodedText) {
    resultBox.style.display = 'block';
    resultBox.textContent = 'QR code scanned successfully. Token read: ' + decodedText;
    if (window.qrScanner) {
        window.qrScanner.clear().catch(() => {});
    }
}
function onScanFailure(error) {
    // Ignore continuous scan errors while the camera is searching for a QR code.
}
if (typeof Html5QrcodeScanner !== 'undefined') {
    window.qrScanner = new Html5QrcodeScanner('reader', {fps: 10, qrbox: {width: 250, height: 250}}, false);
    window.qrScanner.render(onScanSuccess, onScanFailure);
} else {
    resultBox.style.display = 'block';
    resultBox.textContent = 'Scanner library could not load. Check your internet connection and reload the page.';
}
</script>
</body>
</html>
