<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Unauthorized']);
    exit;
}

require 'db_connect.php';

$month = isset($_GET['month']) ? intval($_GET['month']) : 0;
$year = isset($_GET['year']) ? intval($_GET['year']) : 0;

if ($month < 1 || $month > 12 || $year < 2000) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid month or year']);
    exit;
}

// Get all clients with bookings in the specified month/year
$clientsStmt = mysqli_prepare(
    $conn,
    "SELECT DISTINCT 
            c.client_id, 
            c.client_name, 
            c.phone_number,
            GROUP_CONCAT(
                DISTINCT CONCAT(
                    CASE WHEN COALESCE(v.plate_number, '') = '' THEN c.plate_number ELSE v.plate_number END,
                    CASE WHEN COALESCE(v.vehicle_type, '') = '' THEN '' ELSE CONCAT(' (', v.vehicle_type, ')') END
                ) SEPARATOR ', '
            ) AS vehicles,
            COUNT(DISTINCT b.booking_id) as booking_count,
            SUM(COALESCE(sp.price, s.price, 0)) as total_amount
     FROM client c
     LEFT JOIN vehicles v ON v.client_id = c.client_id
     LEFT JOIN bookings b ON b.client_id = c.client_id
     LEFT JOIN services s ON s.service_id = b.service_id
     LEFT JOIN service_packages sp 
        ON sp.service_id = b.service_id 
        AND sp.vehicle_type = COALESCE(v.vehicle_type, c.vehicle_type)
        AND sp.is_active = 1
     WHERE MONTH(b.scheduled_at) = ? AND YEAR(b.scheduled_at) = ?
     GROUP BY c.client_id
     ORDER BY c.client_name ASC"
);

mysqli_stmt_bind_param($clientsStmt, 'ii', $month, $year);
mysqli_stmt_execute($clientsStmt);
$clientsRes = mysqli_stmt_get_result($clientsStmt);

$clients = [];
if ($clientsRes) {
    while ($row = mysqli_fetch_assoc($clientsRes)) {
        $clients[] = [
            'client_id' => intval($row['client_id']),
            'client_name' => $row['client_name'],
            'phone_number' => $row['phone_number'] ?? '-',
            'vehicles' => $row['vehicles'] ?? 'No vehicle data',
            'booking_count' => intval($row['booking_count']),
            'total_amount' => isset($row['total_amount']) ? (float)$row['total_amount'] : 0.0
        ];
    }
}
mysqli_stmt_close($clientsStmt);

// Get available months from bookings table
$monthsStmt = mysqli_prepare(
    $conn,
    "SELECT DISTINCT YEAR(scheduled_at) as year, MONTH(scheduled_at) as month
     FROM bookings
     ORDER BY year DESC, month DESC"
);
mysqli_stmt_execute($monthsStmt);
$monthsRes = mysqli_stmt_get_result($monthsStmt);

$available_months = [];
if ($monthsRes) {
    while ($row = mysqli_fetch_assoc($monthsRes)) {
        $available_months[] = [
            'year' => intval($row['year']),
            'month' => intval($row['month'])
        ];
    }
}
mysqli_stmt_close($monthsStmt);

echo json_encode([
    'ok' => true,
    'month' => $month,
    'year' => $year,
    'clients' => $clients,
    'available_months' => $available_months,
    'total_clients' => count($clients),
    'generated_at' => date('Y-m-d H:i:s')
]);
?>
