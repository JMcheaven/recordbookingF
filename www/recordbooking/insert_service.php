<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: homepage.php');
  exit;
}
require 'db_connect.php';
$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$vehicle_type = isset($_POST['vehicle_type']) ? trim($_POST['vehicle_type']) : '';
$price = isset($_POST['price']) ? trim($_POST['price']) : '';
$duration_minutes = isset($_POST['duration_minutes']) ? intval($_POST['duration_minutes']) : 30;
$description = isset($_POST['description']) ? trim($_POST['description']) : '';
if ($name === '' || $price === '' || $vehicle_type === '' || $duration_minutes <= 0) {
  header('Location: homepage.php');
  exit;
}

// Reuse existing service name when possible, then upsert per vehicle type package.
$service_id = 0;
$findStmt = mysqli_prepare($conn, "SELECT service_id FROM services WHERE name = ? LIMIT 1");
mysqli_stmt_bind_param($findStmt, 's', $name);
mysqli_stmt_execute($findStmt);
$findRes = mysqli_stmt_get_result($findStmt);
if ($findRes && ($found = mysqli_fetch_assoc($findRes))) {
  $service_id = intval($found['service_id']);
}
mysqli_stmt_close($findStmt);

if ($service_id <= 0) {
  $stmt = mysqli_prepare($conn, "INSERT INTO services (name, price, description, duration_minutes) VALUES (?, ?, ?, ?)");
  mysqli_stmt_bind_param($stmt, 'sdsi', $name, $price, $description, $duration_minutes);
  mysqli_stmt_execute($stmt);
  $service_id = mysqli_insert_id($conn);
  mysqli_stmt_close($stmt);
} else {
  $updateService = mysqli_prepare($conn, "UPDATE services SET description = CASE WHEN ? = '' THEN description ELSE ? END WHERE service_id = ?");
  mysqli_stmt_bind_param($updateService, 'ssi', $description, $description, $service_id);
  mysqli_stmt_execute($updateService);
  mysqli_stmt_close($updateService);
}

$pkgStmt = mysqli_prepare(
  $conn,
  "INSERT INTO service_packages (service_id, vehicle_type, price, duration_minutes, is_active)
   VALUES (?, ?, ?, ?, 1)
   ON DUPLICATE KEY UPDATE price = VALUES(price), duration_minutes = VALUES(duration_minutes), is_active = 1"
);
mysqli_stmt_bind_param($pkgStmt, 'isdi', $service_id, $vehicle_type, $price, $duration_minutes);
mysqli_stmt_execute($pkgStmt);
mysqli_stmt_close($pkgStmt);

mysqli_close($conn);
header('Location: homepage.php');
exit;
