<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

include('db_connect.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: client.php'); exit; }
$booking_id = intval($_POST['booking_id'] ?? 0);
$amount = floatval($_POST['amount'] ?? 0);
$method = trim($_POST['method'] ?? 'cash');
if ($booking_id <= 0 || $amount <= 0) {
    header('Location: payment.php?booking_id=' . intval($booking_id) . '&error=invalid');
    exit;
}
// Use prepared statement for security
$stmt = mysqli_prepare($conn, "INSERT INTO payments (booking_id, amount, method) VALUES (?, ?, ?)");
mysqli_stmt_bind_param($stmt, 'ids', $booking_id, $amount, $method);
if (mysqli_stmt_execute($stmt)) {
    // mark booking as paid so it's not left stagnant
    mysqli_query($conn, "UPDATE bookings SET status='paid' WHERE booking_id = " . intval($booking_id));
    mysqli_stmt_close($stmt);
    header('Location: client.php?paid=1'); exit;
} else {
    mysqli_stmt_close($stmt);
    header('Location: payment.php?booking_id=' . intval($booking_id) . '&error=sql');
    exit;
}
