<?php
session_start();
if (!isset($_SESSION['username'])) {
  header('HTTP/1.1 401 Unauthorized');
  exit;
}

include('db_connect.php');

// Expect JSON POST data: { staff_id: int, scheduled_at: string (YYYY-MM-DDTHH:MM), duration_minutes: int }
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['staff_id']) || !isset($input['scheduled_at']) || !isset($input['duration_minutes'])) {
  header('Content-Type: application/json');
  http_response_code(400);
  echo json_encode(['error' => 'Missing required fields']);
  exit;
}

$staff_id = intval($input['staff_id']);
$scheduled_at = $input['scheduled_at'];
$duration_minutes = intval($input['duration_minutes']);

// Parse the datetime from the input format (YYYY-MM-DDTHH:MM)
try {
  $newStart = new DateTime($scheduled_at);
  $newEnd = clone $newStart;
  $newEnd->modify('+' . max(1, $duration_minutes) . ' minutes');
} catch (Exception $e) {
  header('Content-Type: application/json');
  http_response_code(400);
  echo json_encode(['error' => 'Invalid datetime format']);
  exit;
}

// Check for conflicts with the same staff member
$existingStmt = mysqli_prepare(
  $conn,
  "SELECT b.booking_id, b.scheduled_at, b.staff_id,
          COALESCE(sp.duration_minutes, s.duration_minutes, 30) AS duration_minutes,
          c.client_name, COALESCE(v.plate_number, c.plate_number) AS vehicle_plate, s.name AS service_name
   FROM bookings b
   JOIN services s ON s.service_id = b.service_id
   LEFT JOIN client c ON c.client_id = b.client_id
   LEFT JOIN vehicles v ON v.vehicle_id = b.vehicle_id
   LEFT JOIN service_packages sp
      ON sp.service_id = b.service_id
     AND sp.vehicle_type = COALESCE(v.vehicle_type, c.vehicle_type)
     AND sp.is_active = 1
   WHERE b.staff_id = ?
     AND b.scheduled_at IS NOT NULL
     AND b.status IN ('booked', 'paid')"
);

mysqli_stmt_bind_param($existingStmt, 'i', $staff_id);
mysqli_stmt_execute($existingStmt);
$existingRes = mysqli_stmt_get_result($existingStmt);

$conflictFound = false;
$conflictDetails = null;

while ($existingRes && ($existing = mysqli_fetch_assoc($existingRes))) {
  $existingStart = new DateTime($existing['scheduled_at']);
  $existingEnd = clone $existingStart;
  $existingEnd->modify('+' . max(1, intval($existing['duration_minutes'])) . ' minutes');

  $existingEndWithBuffer = clone $existingEnd;
  $existingEndWithBuffer->modify('+5 minutes');
  $newEndWithBuffer = clone $newEnd;
  $newEndWithBuffer->modify('+5 minutes');

  if ($newStart < $existingEndWithBuffer && $newEndWithBuffer > $existingStart) {
    $conflictFound = true;
    // Format the existing booking details for display
    $conflictDetails = [
      'existing_start' => $existingStart->format('h:i A'),
      'existing_end' => $existingEnd->format('h:i A'),
      'existing_date' => $existingStart->format('M d, Y'),
      'client_name' => $existing['client_name'] ?? 'N/A',
      'vehicle_plate' => $existing['vehicle_plate'] ?? 'N/A',
      'service_name' => $existing['service_name'] ?? 'N/A'
    ];
    break;
  }
}

mysqli_stmt_close($existingStmt);

header('Content-Type: application/json');
echo json_encode([
  'has_conflict' => $conflictFound,
  'conflict_details' => $conflictDetails
]);
?>
