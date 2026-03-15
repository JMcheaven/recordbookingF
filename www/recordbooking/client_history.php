<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Unauthorized']);
    exit;
}

require 'db_connect.php';

$client_id = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;
if ($client_id <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid client ID']);
    exit;
}

$clientStmt = mysqli_prepare(
    $conn,
    "SELECT c.client_id, c.client_name, c.phone_number, c.created_at,
            GROUP_CONCAT(
                DISTINCT CONCAT(
                    CASE WHEN COALESCE(v.plate_number, '') = '' THEN 'No Plate' ELSE v.plate_number END,
                    CASE WHEN COALESCE(v.vehicle_type, '') = '' THEN '' ELSE CONCAT(' (', v.vehicle_type, ')') END
                )
                ORDER BY v.vehicle_id ASC
                SEPARATOR ' | '
            ) AS vehicles
     FROM client c
     LEFT JOIN vehicles v ON v.client_id = c.client_id
     WHERE c.client_id = ?
     GROUP BY c.client_id"
);
mysqli_stmt_bind_param($clientStmt, 'i', $client_id);
mysqli_stmt_execute($clientStmt);
$clientRes = mysqli_stmt_get_result($clientStmt);
$client = $clientRes ? mysqli_fetch_assoc($clientRes) : null;
mysqli_stmt_close($clientStmt);

if (!$client) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Client not found']);
    exit;
}

$bookingRows = [];
$bookingsStmt = mysqli_prepare(
    $conn,
    "SELECT b.booking_id,
            b.scheduled_at,
            b.status,
            s.name AS service_name,
            st.staff_name,
            COALESCE(v.plate_number, c.plate_number) AS plate_number,
            COALESCE(v.vehicle_type, c.vehicle_type) AS vehicle_type,
            COALESCE(sp.price, s.price) AS amount
     FROM bookings b
     JOIN client c ON c.client_id = b.client_id
     LEFT JOIN vehicles v ON v.vehicle_id = b.vehicle_id
     LEFT JOIN services s ON s.service_id = b.service_id
     LEFT JOIN staff st ON st.staff_id = b.staff_id
     LEFT JOIN service_packages sp
        ON sp.service_id = b.service_id
       AND sp.vehicle_type = COALESCE(v.vehicle_type, c.vehicle_type)
       AND sp.is_active = 1
     WHERE b.client_id = ?
     ORDER BY b.created_at DESC, b.booking_id DESC"
);
mysqli_stmt_bind_param($bookingsStmt, 'i', $client_id);
mysqli_stmt_execute($bookingsStmt);
$bookingsRes = mysqli_stmt_get_result($bookingsStmt);
if ($bookingsRes) {
    while ($row = mysqli_fetch_assoc($bookingsRes)) {
        $bookingRows[] = [
            'booking_id' => intval($row['booking_id']),
            'scheduled_at' => $row['scheduled_at'],
            'status' => $row['status'],
            'service_name' => $row['service_name'] ?? '-',
            'staff_name' => $row['staff_name'] ?? '-',
            'plate_number' => $row['plate_number'] ?? '',
            'vehicle_type' => $row['vehicle_type'] ?? '',
            'amount' => isset($row['amount']) ? (float)$row['amount'] : 0
        ];
    }
}
mysqli_stmt_close($bookingsStmt);

echo json_encode([
    'ok' => true,
    'client' => [
        'client_id' => intval($client['client_id']),
        'client_name' => $client['client_name'],
        'phone_number' => $client['phone_number'] ?? '-',
        'created_at' => $client['created_at'] ?? '',
        'vehicles' => $client['vehicles'] ?? 'No vehicle data'
    ],
    'bookings' => $bookingRows
]);
