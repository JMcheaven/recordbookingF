<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

include('db_connect.php');
// only accept POST for booking creation — otherwise return to the booking screen
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: book_service.php'); exit; }

$client_id = intval($_POST['client_id'] ?? 0);
$vehicle_id = intval($_POST['vehicle_id'] ?? 0);
$service_id = intval($_POST['service_id'] ?? 0);
$addon_ids = isset($_POST['addon_ids']) && is_array($_POST['addon_ids']) ? $_POST['addon_ids'] : [];
$staff_id = isset($_POST['staff_id']) && $_POST['staff_id'] !== '' ? intval($_POST['staff_id']) : null;
$scheduled_raw = trim((string)($_POST['scheduled_at'] ?? ''));

if ($client_id <= 0 || $service_id <= 0 || $vehicle_id <= 0 || $staff_id === null || $staff_id <= 0) {
    header('Location: book_service.php?client_id=' . intval($client_id) . '&error=missing');
    exit;
}

// Ensure selected vehicle belongs to the selected client.
$vehicleStmt = mysqli_prepare($conn, "SELECT vehicle_id, vehicle_type FROM vehicles WHERE vehicle_id = ? AND client_id = ? LIMIT 1");
mysqli_stmt_bind_param($vehicleStmt, 'ii', $vehicle_id, $client_id);
mysqli_stmt_execute($vehicleStmt);
$vehicleRes = mysqli_stmt_get_result($vehicleStmt);
$vehicle = $vehicleRes ? mysqli_fetch_assoc($vehicleRes) : null;
mysqli_stmt_close($vehicleStmt);
if (!$vehicle) {
    header('Location: book_service.php?client_id=' . intval($client_id) . '&error=missing_vehicle');
    exit;
}

$vehicle_type = trim((string)($vehicle['vehicle_type'] ?? ''));
if ($vehicle_type === '') {
    header('Location: book_service.php?client_id=' . intval($client_id) . '&vehicle_id=' . intval($vehicle_id) . '&error=missing_vehicle');
    exit;
}

// normalize and validate scheduled_at (HTML datetime-local -> MySQL DATETIME)
$scheduled_at = null;
if ($scheduled_raw !== '') {
    $normalized = str_replace('T', ' ', $scheduled_raw);
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $normalized)) {
        $normalized .= ':00';
    }
    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $normalized);
    if ($dt === false) {
        header('Location: book_service.php?client_id=' . intval($client_id) . '&error=missing');
        exit;
    }
    $scheduled_at = $dt->format('Y-m-d H:i:s');
}

if ($scheduled_at === null) {
    header('Location: book_service.php?client_id=' . intval($client_id) . '&vehicle_id=' . intval($vehicle_id) . '&error=missing');
    exit;
}

// Load service/package duration and verify this service is available for the selected vehicle type.
$serviceInfoStmt = mysqli_prepare(
    $conn,
    "SELECT s.service_id,
            COALESCE(sp.price, s.price) AS resolved_price,
            COALESCE(sp.duration_minutes, s.duration_minutes, 30) AS resolved_duration,
            sp.package_id,
            pc.pkg_count
     FROM services s
     LEFT JOIN service_packages sp
       ON sp.service_id = s.service_id
      AND sp.vehicle_type = ?
      AND sp.is_active = 1
     LEFT JOIN (
        SELECT service_id, COUNT(*) AS pkg_count
        FROM service_packages
        WHERE is_active = 1
        GROUP BY service_id
     ) pc ON pc.service_id = s.service_id
     WHERE s.service_id = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($serviceInfoStmt, 'si', $vehicle_type, $service_id);
mysqli_stmt_execute($serviceInfoStmt);
$serviceInfoRes = mysqli_stmt_get_result($serviceInfoStmt);
$serviceInfo = $serviceInfoRes ? mysqli_fetch_assoc($serviceInfoRes) : null;
mysqli_stmt_close($serviceInfoStmt);

if (!$serviceInfo) {
    header('Location: book_service.php?client_id=' . intval($client_id) . '&vehicle_id=' . intval($vehicle_id) . '&error=sql');
    exit;
}

$hasPackages = isset($serviceInfo['pkg_count']) && $serviceInfo['pkg_count'] !== null ? intval($serviceInfo['pkg_count']) > 0 : false;
$hasMatchingPackage = !empty($serviceInfo['package_id']);
if ($hasPackages && !$hasMatchingPackage) {
    header('Location: book_service.php?client_id=' . intval($client_id) . '&vehicle_id=' . intval($vehicle_id) . '&error=no_package');
    exit;
}

$newDurationMinutes = max(1, intval($serviceInfo['resolved_duration'] ?? 30));

// Enforce 5-minute waiting buffer for the same staff only.
$existingStmt = mysqli_prepare(
    $conn,
    "SELECT b.booking_id, b.scheduled_at,
            COALESCE(sp.duration_minutes, s.duration_minutes, 30) AS duration_minutes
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

$newStart = new DateTime($scheduled_at);
$newEnd = clone $newStart;
$newEnd->modify('+' . $newDurationMinutes . ' minutes');

$conflictFound = false;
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
        break;
    }
}
mysqli_stmt_close($existingStmt);

if ($conflictFound) {
    header('Location: book_service.php?client_id=' . intval($client_id) . '&vehicle_id=' . intval($vehicle_id) . '&error=conflict');
    exit;
}

// Normalize selected add-ons.
$clean_addon_ids = [];
foreach ($addon_ids as $aid) {
    $id = intval($aid);
    if ($id > 0) {
        $clean_addon_ids[$id] = true;
    }
}
$clean_addon_ids = array_keys($clean_addon_ids);

if (count($clean_addon_ids) > 0) {
    $in = implode(',', array_map('intval', $clean_addon_ids));
    $addonSql = "SELECT addon_id, name, price, vehicle_type
                 FROM add_ons
                 WHERE is_active = 1
                   AND addon_id IN ($in)
                   AND (vehicle_type IS NULL OR vehicle_type = '' OR vehicle_type = ?)
                 ORDER BY addon_id";
    $addonStmt = mysqli_prepare($conn, $addonSql);
    if (!$addonStmt) {
        header('Location: book_service.php?client_id=' . intval($client_id) . '&vehicle_id=' . intval($vehicle_id) . '&error=sql');
        exit;
    }
    mysqli_stmt_bind_param($addonStmt, 's', $vehicle_type);
    mysqli_stmt_execute($addonStmt);
    $addonRes = mysqli_stmt_get_result($addonStmt);
    $selectedAddons = [];
    if ($addonRes) {
        while ($ar = mysqli_fetch_assoc($addonRes)) {
            $selectedAddons[] = $ar;
        }
    }
    mysqli_stmt_close($addonStmt);
} else {
    $selectedAddons = [];
}

if (count($clean_addon_ids) !== count($selectedAddons)) {
    header('Location: book_service.php?client_id=' . intval($client_id) . '&vehicle_id=' . intval($vehicle_id) . '&error=sql');
    exit;
}

mysqli_begin_transaction($conn);

$stmt = mysqli_prepare($conn, "INSERT INTO bookings (client_id, vehicle_id, service_id, staff_id, scheduled_at) VALUES (?, ?, ?, ?, ?)");
if (!$stmt) {
    mysqli_rollback($conn);
    header('Location: book_service.php?client_id=' . intval($client_id) . '&error=sql');
    exit;
}

mysqli_stmt_bind_param($stmt, 'iiiis', $client_id, $vehicle_id, $service_id, $staff_id, $scheduled_at);

$ok = mysqli_stmt_execute($stmt);
if ($ok) {
    $booking_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    if (!empty($selectedAddons)) {
        $insAddonStmt = mysqli_prepare(
            $conn,
            "INSERT INTO booking_add_ons (booking_id, addon_id, addon_name, addon_price) VALUES (?, ?, ?, ?)"
        );
        if (!$insAddonStmt) {
            mysqli_rollback($conn);
            header('Location: book_service.php?client_id=' . intval($client_id) . '&vehicle_id=' . intval($vehicle_id) . '&error=sql');
            exit;
        }
        foreach ($selectedAddons as $addon) {
            $addon_id = intval($addon['addon_id']);
            $addon_name = (string)$addon['name'];
            $addon_price = floatval($addon['price']);
            mysqli_stmt_bind_param($insAddonStmt, 'iisd', $booking_id, $addon_id, $addon_name, $addon_price);
            if (!mysqli_stmt_execute($insAddonStmt)) {
                mysqli_stmt_close($insAddonStmt);
                mysqli_rollback($conn);
                header('Location: book_service.php?client_id=' . intval($client_id) . '&vehicle_id=' . intval($vehicle_id) . '&error=sql');
                exit;
            }
        }
        mysqli_stmt_close($insAddonStmt);
    }

    mysqli_commit($conn);
    header('Location: payment.php?booking_id=' . intval($booking_id));
    exit;
} else {
    mysqli_stmt_close($stmt);
    mysqli_rollback($conn);
    header('Location: book_service.php?client_id=' . intval($client_id) . '&vehicle_id=' . intval($vehicle_id) . '&error=sql');
    exit;
}
