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

$name = trim((string)($_POST['name'] ?? ''));
$vehicle_type = trim((string)($_POST['vehicle_type'] ?? ''));
$price = floatval($_POST['price'] ?? 0);
$description = trim((string)($_POST['description'] ?? ''));

if ($name === '' || $price <= 0) {
    header('Location: homepage.php?addon_error=invalid');
    exit;
}

if ($vehicle_type === '' || strtolower($vehicle_type) === 'all') {
    $vehicle_type = null;
}

$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO add_ons (name, vehicle_type, price, description, is_active) VALUES (?, ?, ?, ?, 1)"
);
if (!$stmt) {
    header('Location: homepage.php?addon_error=sql');
    exit;
}

mysqli_stmt_bind_param($stmt, 'ssds', $name, $vehicle_type, $price, $description);
$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if ($ok) {
    header('Location: homepage.php?addon_added=1');
    exit;
}

header('Location: homepage.php?addon_error=sql');
exit;
