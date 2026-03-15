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
$expected_total = floatval($_POST['expected_total'] ?? 0);
$method = trim($_POST['method'] ?? 'cash');
if ($booking_id <= 0 || $amount <= 0) {
    header('Location: payment.php?booking_id=' . intval($booking_id) . '&error=invalid');
    exit;
}

// Recompute total on server to prevent tampering.
$totalRes = mysqli_query($conn, "SELECT COALESCE(sp.price, s.price) AS service_price
                                 FROM bookings b
                                 JOIN services s ON s.service_id = b.service_id
                                 LEFT JOIN client c ON c.client_id = b.client_id
                                 LEFT JOIN vehicles v ON v.vehicle_id = b.vehicle_id
                                 LEFT JOIN service_packages sp ON sp.service_id = b.service_id
                                      AND sp.vehicle_type = COALESCE(v.vehicle_type, c.vehicle_type)
                                      AND sp.is_active = 1
                                 WHERE b.booking_id = " . intval($booking_id) . " LIMIT 1");
$service_price = 0.00;
if ($totalRes && ($tr = mysqli_fetch_assoc($totalRes))) {
    $service_price = floatval($tr['service_price']);
}

$addonRes = mysqli_query($conn, "SELECT COALESCE(SUM(addon_price), 0) AS addon_total FROM booking_add_ons WHERE booking_id = " . intval($booking_id));
$addon_total = 0.00;
if ($addonRes && ($ar = mysqli_fetch_assoc($addonRes))) {
    $addon_total = floatval($ar['addon_total']);
}

$computed_total = $service_price + $addon_total;
if ($computed_total <= 0 || $amount + 0.0001 < $computed_total) {
    header('Location: payment.php?booking_id=' . intval($booking_id) . '&error=invalid');
    exit;
}

if ($expected_total > 0 && abs($expected_total - $computed_total) > 0.01) {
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
