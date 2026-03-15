<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: client.php');
    exit;
}

require 'db_connect.php';

$client_id = intval($_POST['client_id'] ?? 0);
$plate_number = trim((string)($_POST['plate_number'] ?? ''));
$vehicle_type = trim((string)($_POST['vehicle_type'] ?? ''));

if ($client_id <= 0 || $vehicle_type === '') {
    header('Location: client.php?error=vehicle_missing');
    exit;
}

$clientCheck = mysqli_prepare($conn, "SELECT client_id FROM client WHERE client_id = ? LIMIT 1");
mysqli_stmt_bind_param($clientCheck, 'i', $client_id);
mysqli_stmt_execute($clientCheck);
$clientRes = mysqli_stmt_get_result($clientCheck);
$clientExists = $clientRes && mysqli_num_rows($clientRes) > 0;
mysqli_stmt_close($clientCheck);

if (!$clientExists) {
    header('Location: client.php?error=vehicle_client');
    exit;
}

$insert = mysqli_prepare($conn, "INSERT INTO vehicles (client_id, plate_number, vehicle_type) VALUES (?, ?, ?)");
mysqli_stmt_bind_param($insert, 'iss', $client_id, $plate_number, $vehicle_type);
$ok = mysqli_stmt_execute($insert);
mysqli_stmt_close($insert);

if (!$ok) {
    header('Location: client.php?error=vehicle_sql');
    exit;
}

// Keep legacy columns populated for compatibility with old queries.
$legacy = mysqli_prepare($conn, "UPDATE client SET plate_number = ?, vehicle_type = ? WHERE client_id = ? AND (plate_number IS NULL OR plate_number = '' OR vehicle_type IS NULL OR vehicle_type = '')");
mysqli_stmt_bind_param($legacy, 'ssi', $plate_number, $vehicle_type, $client_id);
mysqli_stmt_execute($legacy);
mysqli_stmt_close($legacy);

header('Location: client.php?vehicle_added=1');
exit;
