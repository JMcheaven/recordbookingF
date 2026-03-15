<?php
session_start();
if (!isset($_SESSION['username'])) {
  header('Location: login.php');
  exit;
}

include('db_connect.php');

$client_id = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;
$selected_vehicle_id = isset($_GET['vehicle_id']) ? intval($_GET['vehicle_id']) : 0;
if ($client_id <= 0) {
    // Show client selection
  $clients = mysqli_query($conn, "SELECT c.client_id, c.client_name, COALESCE(v.vehicle_count, 0) AS vehicle_count
                  FROM client c
                  LEFT JOIN (
                    SELECT client_id, COUNT(*) AS vehicle_count
                    FROM vehicles
                    GROUP BY client_id
                  ) v ON v.client_id = c.client_id
                  ORDER BY c.client_name");
    $client = null;
  $vehicles = [];
  $selected_vehicle = null;
  $selected_vehicle_type = '';
  $addons = [];
  $services = mysqli_query($conn, "SELECT service_id, name, description, price, duration_minutes FROM services ORDER BY name");
} else {
    $client = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM client WHERE client_id = " . $client_id));
    if (!$client) { echo "Client not found."; exit; }

  $vehicles = [];
  $vehiclesRes = mysqli_query($conn, "SELECT vehicle_id, plate_number, vehicle_type FROM vehicles WHERE client_id = " . intval($client_id) . " ORDER BY vehicle_id ASC");
  if ($vehiclesRes && mysqli_num_rows($vehiclesRes) > 0) {
    while ($vr = mysqli_fetch_assoc($vehiclesRes)) {
      $vehicles[] = $vr;
    }
  }

  // Backward compatibility for legacy rows that still only have vehicle details in client table.
  if (count($vehicles) === 0 && (!empty($client['plate_number']) || !empty($client['vehicle_type']))) {
    $vehicles[] = [
      'vehicle_id' => 0,
      'plate_number' => $client['plate_number'] ?? '',
      'vehicle_type' => $client['vehicle_type'] ?? ''
    ];
  }

  if ($selected_vehicle_id <= 0 && count($vehicles) > 0) {
    $selected_vehicle_id = intval($vehicles[0]['vehicle_id']);
  }

  $selected_vehicle = null;
  foreach ($vehicles as $v) {
    if (intval($v['vehicle_id']) === $selected_vehicle_id) {
      $selected_vehicle = $v;
      break;
    }
  }
  if (!$selected_vehicle && count($vehicles) > 0) {
    $selected_vehicle = $vehicles[0];
    $selected_vehicle_id = intval($selected_vehicle['vehicle_id']);
  }

  $selected_vehicle_type = trim((string)($selected_vehicle['vehicle_type'] ?? ($client['vehicle_type'] ?? '')));

  if ($selected_vehicle_type !== '') {
    $svcStmt = mysqli_prepare(
      $conn,
      "SELECT s.service_id, s.name, s.description,
          COALESCE(sp.price, s.price) AS price,
          COALESCE(sp.duration_minutes, s.duration_minutes, 30) AS duration_minutes
       FROM services s
       LEFT JOIN (
        SELECT service_id, COUNT(*) AS pkg_count
        FROM service_packages
        WHERE is_active = 1
        GROUP BY service_id
       ) pc ON pc.service_id = s.service_id
       LEFT JOIN service_packages sp
        ON sp.service_id = s.service_id
         AND sp.vehicle_type = ?
         AND sp.is_active = 1
       WHERE (pc.pkg_count IS NULL OR sp.package_id IS NOT NULL)
       ORDER BY s.name"
    );
    mysqli_stmt_bind_param($svcStmt, 's', $selected_vehicle_type);
    mysqli_stmt_execute($svcStmt);
    $services = mysqli_stmt_get_result($svcStmt);
    mysqli_stmt_close($svcStmt);

    $addonStmt = mysqli_prepare(
      $conn,
      "SELECT addon_id, name, price, description, vehicle_type
       FROM add_ons
       WHERE is_active = 1
         AND (
           vehicle_type IS NULL
           OR vehicle_type = ''
           OR vehicle_type = ?
         )
       ORDER BY name"
    );
    mysqli_stmt_bind_param($addonStmt, 's', $selected_vehicle_type);
    mysqli_stmt_execute($addonStmt);
    $addonRes = mysqli_stmt_get_result($addonStmt);
    $addons = [];
    if ($addonRes) {
      while ($ar = mysqli_fetch_assoc($addonRes)) {
        $addons[] = $ar;
      }
    }
    mysqli_stmt_close($addonStmt);
  } else {
    $addons = [];
    $services = mysqli_query($conn, "SELECT service_id, name, description, price, duration_minutes FROM services ORDER BY name");
  }
}

$staff = mysqli_query($conn, "SELECT * FROM staff ORDER BY staff_name");

// user-facing error messages (from redirects)
$errorMsg = '';
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'missing') $errorMsg = 'Please select a service and schedule date/time.';
  elseif ($_GET['error'] === 'missing_vehicle') $errorMsg = 'Please select a vehicle before booking.';
  elseif ($_GET['error'] === 'no_package') $errorMsg = 'Selected service is not available for this vehicle type.';
  elseif ($_GET['error'] === 'conflict') $errorMsg = 'Schedule conflict detected: this staff has another appointment within the 5-minute buffer.';
    elseif ($_GET['error'] === 'sql') $errorMsg = 'Failed to create booking. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Book Service - The Crew Car Wash</title>
  <?php $css = (strpos($_SERVER['SCRIPT_NAME'], '/includes/') !== false) ? 'styles.css' : 'includes/styles.css'; ?>
  <link rel="stylesheet" href="<?php echo $css; ?>">
</head>
<body class="bookings-page">
  <?php include 'navigation.php';?>

  <main class="main-content">
    <div class="dashboard-header">
      <div class="header-content">
        <h1>Book Service</h1>
        <p class="header-subtitle">Schedule a car wash service for your clients</p>
      </div>
    </div>

    <div class="container bookings-layout">
      <section class="panel form-card">
        <?php if (!empty($errorMsg)): ?>
          <div class="notice error" style="margin-bottom:1rem; padding:0.8rem; border-left:4px solid #d9534f; background: rgba(169,46,46,0.04);">
            <?php echo htmlspecialchars($errorMsg); ?>
          </div>
        <?php endif; ?>

        <?php if ($client): ?>
          <h2>New Booking</h2>
          <div style="background: rgba(122, 208, 230, 0.06); padding: 1rem; border-radius: 0.5rem; margin-bottom: 1.5rem; border-left: 4px solid var(--accent-2);">
            <p style="margin: 0;"><strong>Client:</strong> <?php echo htmlspecialchars($client['client_name']); ?></p>
            <?php if ($selected_vehicle && (!empty($selected_vehicle['plate_number']) || !empty($selected_vehicle['vehicle_type']))): ?>
              <p style="margin: 0.5rem 0 0 0;"><strong>Vehicle:</strong>
                <?php if (!empty($selected_vehicle['plate_number'])) echo htmlspecialchars($selected_vehicle['plate_number']); ?>
                <?php if (!empty($selected_vehicle['vehicle_type'])) echo ' (' . htmlspecialchars($selected_vehicle['vehicle_type']) . ')'; ?>
              </p>
            <?php endif; ?>
          </div>

          <form method="post" action="insert_booking.php">
            <input type="hidden" name="client_id" value="<?php echo $client_id;?>">

            <label>Vehicle</label>
            <select name="vehicle_id" id="vehicleSelect" required>
              <option value="">Select Vehicle</option>
              <?php foreach ($vehicles as $v): ?>
                <?php $vid = intval($v['vehicle_id']); ?>
                <option value="<?php echo $vid; ?>" <?php echo $vid === intval($selected_vehicle_id) ? 'selected' : ''; ?>>
                  <?php
                    $plate = trim((string)($v['plate_number'] ?? ''));
                    $vtype = trim((string)($v['vehicle_type'] ?? ''));
                    $label = $plate !== '' ? $plate : 'No Plate';
                    if ($vtype !== '') $label .= ' (' . $vtype . ')';
                    echo htmlspecialchars($label);
                  ?>
                </option>
              <?php endforeach; ?>
            </select>
            <small class="muted">Services are filtered by the selected vehicle type.</small>
            
            <label>Service</label>
            <select name="service_id" required>
              <option value="">Select Service</option>
              <?php 
              if ($services && mysqli_num_rows($services) > 0) {
                mysqli_data_seek($services, 0);
                while ($s = mysqli_fetch_assoc($services)) {
                  $dur = intval($s['duration_minutes'] ?? 30);
                  echo '<option value="'. $s['service_id'] .'">'.htmlspecialchars($s['name']).' — ₱'.number_format((float)$s['price'],2).' ('. $dur .' mins)</option>';
                }
              }
              ?>
            </select>
            <?php if (!$services || mysqli_num_rows($services) === 0): ?>
              <p class="muted" style="margin-top:0.4rem;">No service package available for this vehicle type yet.</p>
            <?php endif; ?>

            <label>Add-ons (optional)</label>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:0.6rem; margin-top:0.4rem;">
              <?php if (!empty($addons)): ?>
                <?php foreach ($addons as $addon): ?>
                  <label style="display:flex;align-items:flex-start;gap:0.5rem;margin-top:0;background:rgba(255,255,255,0.02);border:1px solid var(--border);padding:0.65rem;border-radius:0.5rem;cursor:pointer;">
                    <input type="checkbox" name="addon_ids[]" value="<?php echo intval($addon['addon_id']); ?>" data-addon-name="<?php echo htmlspecialchars($addon['name']); ?>" data-addon-price="<?php echo number_format((float)$addon['price'], 2, '.', ''); ?>" style="margin-top:0.2rem;">
                    <span>
                      <strong style="display:block;color:#eaf6f8"><?php echo htmlspecialchars($addon['name']); ?></strong>
                      <small class="muted"><?php echo htmlspecialchars($addon['description'] ?? ''); ?></small><br>
                      <small style="color:var(--accent-2);">+ ₱<?php echo number_format((float)$addon['price'], 2); ?></small>
                    </span>
                  </label>
                <?php endforeach; ?>
              <?php else: ?>
                <p class="muted" style="margin:0;">No add-ons available for this vehicle type.</p>
              <?php endif; ?>
            </div>

            <label>Assign Attendee</label>
            <select id="attendeeSelect" name="staff_id" required>
              <option value="">Select Attendee</option>
              <?php 
              mysqli_data_seek($staff, 0);
              while ($st = mysqli_fetch_assoc($staff)) { 
                $roleSafe = htmlspecialchars($st['role']);
                echo '<option value="'.$st['staff_id'].'" data-role="'. $roleSafe .'">'.htmlspecialchars($st['staff_name']).' ('. $roleSafe .')</option>'; 
              } 
              ?>
            </select>

            <div id="attendeeRoleInfo" style="margin-top:0.6rem;color:var(--muted);display:none">Role: <span id="attRole" style="font-weight:700;color:var(--accent-2)"></span></div>

            <label>Schedule Date & Time</label>
            <input type="datetime-local" name="scheduled_at" required>

            <!-- Conflict Alert -->
             <br>
            <div id="conflictAlert">
              <strong>⚠️ Scheduling Conflict</strong>
              <div class="conflict-details" id="conflictDetails"></div>
            </div>

            <div class="form-actions">
              <button id="bookBtn" class="btn primary" type="button">Book Service</button>
              <a href="client.php" class="btn ghost">Cancel</a>
            </div>
          
          <!-- Confirmation modal -->
          <div id="confirmModal" class="panel" style="position:fixed;left:50%;top:50%;transform:translate(-50%,-50%);max-width:480px;display:none;z-index:2000;">
            <h3>Confirm Booking</h3>
            <div id="confirmBody" style="color:var(--muted);margin-bottom:12px"></div>
            <div style="display:flex;gap:10px;justify-content:flex-end">
              <button id="confirmYes" class="btn primary">Confirm</button>
              <button id="confirmNo" class="btn ghost">Cancel</button>
            </div>
          </div>
          <div id="modalBackdrop" style="position:fixed;inset:0;background:rgba(0,0,0,0.6);display:none;z-index:1999"></div>
          </form>
        <?php else: ?>
          <h2>Select Client</h2>
          <p class="muted">Choose a client to book a service</p>



          <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 1rem;">
            <?php 
            if ($clients && mysqli_num_rows($clients) > 0) {
                while ($c = mysqli_fetch_assoc($clients)) { 
                echo '<a href="book_service.php?client_id=' . intval($c['client_id']) . '" class="quick-action-card" style="text-decoration: none; display:block;">';
                echo '<div style="text-align: left;">';
                echo '<strong>' . htmlspecialchars($c['client_name']) . '</strong><br>';
                echo '<small style="color: var(--muted);">Vehicles: ' . intval($c['vehicle_count']) . '</small><br>';
                echo '</div>';
                echo '</a>';
              }
            } else {
              echo '<p class="muted">No clients found. <a href="client.php">Create one first</a></p>';
            }
            ?>
          </div>
        <?php endif; ?>
      </section>

      <?php
      // Show bookings table (for selected client, or recent bookings if no client selected)
      if ($client) {
        $bookingsQ = "SELECT b.*, c.client_name, s.name AS service_name, st.staff_name,
                             COALESCE(v.plate_number, c.plate_number) AS vehicle_plate,
                             COALESCE(v.vehicle_type, c.vehicle_type) AS vehicle_type
                      FROM bookings b
                      LEFT JOIN client c ON b.client_id=c.client_id
                      LEFT JOIN vehicles v ON b.vehicle_id=v.vehicle_id
                      LEFT JOIN services s ON b.service_id=s.service_id
                      LEFT JOIN staff st ON b.staff_id=st.staff_id
                      WHERE b.client_id = " . intval($client_id) . " ORDER BY b.created_at DESC";
      } else {
        $bookingsQ = "SELECT b.*, c.client_name, s.name AS service_name, st.staff_name,
                             COALESCE(v.plate_number, c.plate_number) AS vehicle_plate,
                             COALESCE(v.vehicle_type, c.vehicle_type) AS vehicle_type
                      FROM bookings b
                      LEFT JOIN client c ON b.client_id=c.client_id
                      LEFT JOIN vehicles v ON b.vehicle_id=v.vehicle_id
                      LEFT JOIN services s ON b.service_id=s.service_id
                      LEFT JOIN staff st ON b.staff_id=st.staff_id
                      ORDER BY b.created_at DESC LIMIT 100";
      }
      $bookings = mysqli_query($conn, $bookingsQ);
      ?>

      <section class="panel recent-bookings-panel">
        <h2><?php echo $client ? 'Bookings for ' . htmlspecialchars($client['client_name']) : 'Recent Bookings'; ?></h2>
        <?php if ($bookings && mysqli_num_rows($bookings) > 0): ?>
          <div class="recent-bookings-table-wrap">
          <table class="table recent-bookings-table" style="width:100%;border-collapse:collapse">
            <thead>
              <tr>
                <th style="text-align:left;padding:8px;border-bottom:1px solid var(--border)">Client</th>
                <th style="text-align:left;padding:8px;border-bottom:1px solid var(--border)">Service</th>
                <th style="text-align:left;padding:8px;border-bottom:1px solid var(--border)">Vehicle</th>
                <th style="text-align:left;padding:8px;border-bottom:1px solid var(--border)">Staff</th>
                <th style="text-align:left;padding:8px;border-bottom:1px solid var(--border)">Scheduled</th>
                <th style="text-align:left;padding:8px;border-bottom:1px solid var(--border)">Status</th>
                <th style="text-align:left;padding:8px;border-bottom:1px solid var(--border)">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($b = mysqli_fetch_assoc($bookings)): ?>
                <?php $status = isset($b['status']) ? $b['status'] : 'booked'; ?>
                <tr>
                  <td style="padding:8px;border-bottom:1px solid var(--border)"><?php echo htmlspecialchars($b['client_name'] ?? ''); ?></td>
                  <td style="padding:8px;border-bottom:1px solid var(--border)"><?php echo htmlspecialchars($b['service_name'] ?? ''); ?></td>
                  <td style="padding:8px;border-bottom:1px solid var(--border)">
                    <?php
                      $vplate = trim((string)($b['vehicle_plate'] ?? ''));
                      $vtype = trim((string)($b['vehicle_type'] ?? ''));
                      $vlabel = $vplate !== '' ? $vplate : 'No Plate';
                      if ($vtype !== '') $vlabel .= ' (' . $vtype . ')';
                      echo htmlspecialchars($vlabel);
                    ?>
                  </td>
                  <td style="padding:8px;border-bottom:1px solid var(--border)"><?php echo htmlspecialchars($b['staff_name'] ?? '—'); ?></td>
                  <td style="padding:8px;border-bottom:1px solid var(--border)"><?php echo !empty($b['scheduled_at']) ? htmlspecialchars($b['scheduled_at']) : '—'; ?></td>
                  <td style="padding:8px;border-bottom:1px solid var(--border)">
                    <span class="status-badge" data-status="<?php echo htmlspecialchars($status); ?>" style="padding:4px 8px;border-radius:6px;font-weight:700;display:inline-block;">
                      <?php echo htmlspecialchars(ucfirst($status)); ?>
                    </span>
                  </td>
                  <td class="booking-action-cell" style="padding:8px;border-bottom:1px solid var(--border)">
                    <form action="payment.php" method="get" style="display:inline;margin:0">
                      <input type="hidden" name="booking_id" value="<?php echo intval($b['booking_id']); ?>">
                      <?php
                      // Only show "Proceed to Payment" if booking is not already paid or cancelled
                      if ($status === 'paid') {
                        echo '<button class="btn primary booking-action-btn" type="submit">View Receipt</button>';
                      }
                         else {
                        echo '<button class="btn primary booking-action-btn" type="submit">Proceed to Payment</button>';
                      }
                      ?>
                      
                    </form>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          </div>
        <?php else: ?>
          <p class="muted">No bookings found.</p>
        <?php endif; ?>
      </section>
    </div>
  </main>

  <script src="carw.js"></script>
  <script>
    (function(){
      const attendeeSelect = document.getElementById('attendeeSelect');
      const roleInfo = document.getElementById('attendeeRoleInfo');
      const roleSpan = document.getElementById('attRole');
      const bookBtn = document.getElementById('bookBtn');
      const vehicleSelect = document.getElementById('vehicleSelect');
      const modal = document.getElementById('confirmModal');
      const backdrop = document.getElementById('modalBackdrop');
      const confirmYes = document.getElementById('confirmYes');
      const confirmNo = document.getElementById('confirmNo');
      const confirmBody = document.getElementById('confirmBody');
      const form = document.querySelector('form');
      const conflictAlert = document.getElementById('conflictAlert');
      const conflictDetails = document.getElementById('conflictDetails');
      const serviceSelect = document.querySelector('select[name="service_id"]');
      const scheduledAtInput = document.querySelector('input[name="scheduled_at"]');
      let checkConflictTimeout;

      function updateRole(){
        const opt = attendeeSelect.options[attendeeSelect.selectedIndex];
        const role = opt ? opt.getAttribute('data-role') : '';
        if (role) {
          roleSpan.textContent = role;
          roleInfo.style.display = '';
        } else {
          roleSpan.textContent = '';
          roleInfo.style.display = 'none';
        }
      }

      // Function to get the duration of the selected service
      function getServiceDuration(){
        const serviceOpt = document.querySelector('select[name="service_id"]');
        if (!serviceOpt || !serviceOpt.options[serviceOpt.selectedIndex]) return 30;
        const text = serviceOpt.options[serviceOpt.selectedIndex].text;
        // Extract duration from text like "Service Name — ₱150.00 (30 mins)"
        const match = text.match(/\((\d+)\s+mins\)/);
        return match ? parseInt(match[1]) : 30;
      }

      // Function to check for scheduling conflicts
      async function checkForConflicts(){
        const staffId = attendeeSelect.value;
        const scheduledAt = scheduledAtInput.value;
        
        if (!staffId || !scheduledAt) {
          hideConflictAlert();
          return;
        }

        const duration = getServiceDuration();

        try {
          const response = await fetch('check_conflicts.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json'
            },
            body: JSON.stringify({
              staff_id: parseInt(staffId),
              scheduled_at: scheduledAt,
              duration_minutes: duration
            })
          });

          if (!response.ok) {
            console.error('Conflict check failed:', response.status);
            hideConflictAlert();
            return;
          }

          const data = await response.json();

          if (data.has_conflict && data.conflict_details) {
            showConflictAlert(data.conflict_details);
            bookBtn.disabled = true;
            bookBtn.style.opacity = '0.5';
            bookBtn.style.cursor = 'not-allowed';
          } else {
            hideConflictAlert();
            bookBtn.disabled = false;
            bookBtn.style.opacity = '1';
            bookBtn.style.cursor = 'pointer';
          }
        } catch (error) {
          console.error('Error checking conflicts:', error);
          hideConflictAlert();
        }
      }

      function showConflictAlert(details){
        let detailsText = `<strong style="color:#ff6f00;">Attendee is booked:</strong><br>`;
        detailsText += `<strong>${details.existing_start} - ${details.existing_end}</strong> on ${details.existing_date}<br>`;
        detailsText += `Client: ${details.client_name} | Vehicle: ${details.vehicle_plate}<br>`;
        detailsText += `Service: ${details.service_name}`;
        
        conflictDetails.innerHTML = detailsText;
        conflictAlert.classList.add('show');
      }

      function hideConflictAlert(){
        conflictAlert.classList.remove('show');
        conflictDetails.innerHTML = '';
      }

      if (attendeeSelect) attendeeSelect.addEventListener('change', updateRole);
      updateRole();

      // Add conflict checking on form field changes
      if (attendeeSelect) {
        attendeeSelect.addEventListener('change', function(){
          clearTimeout(checkConflictTimeout);
          checkConflictTimeout = setTimeout(checkForConflicts, 300);
        });
      }

      if (serviceSelect) {
        serviceSelect.addEventListener('change', function(){
          clearTimeout(checkConflictTimeout);
          checkConflictTimeout = setTimeout(checkForConflicts, 300);
        });
      }

      if (scheduledAtInput) {
        scheduledAtInput.addEventListener('change', function(){
          clearTimeout(checkConflictTimeout);
          checkConflictTimeout = setTimeout(checkForConflicts, 300);
        });
      }

      function showModal(){
        const client = document.querySelector('input[name="client_id"]').value || '';
        const vehicleOpt = document.querySelector('select[name="vehicle_id"]');
        const vehicleText = vehicleOpt && vehicleOpt.options[vehicleOpt.selectedIndex] ? vehicleOpt.options[vehicleOpt.selectedIndex].text : '';
        const serviceOpt = document.querySelector('select[name="service_id"]');
        const serviceText = serviceOpt.options[serviceOpt.selectedIndex] ? serviceOpt.options[serviceOpt.selectedIndex].text : '';
        const scheduled = document.querySelector('input[name="scheduled_at"]').value || '';
        const selectedAddons = Array.from(document.querySelectorAll('input[name="addon_ids[]"]:checked'));
        const addonSummary = selectedAddons.length
          ? selectedAddons.map(a => `${a.dataset.addonName} (+₱${Number(a.dataset.addonPrice || 0).toFixed(2)})`).join(', ')
          : 'None';
        confirmBody.textContent = `Client ID: ${client} - Vehicle: ${vehicleText} - Service: ${serviceText} - Add-ons: ${addonSummary} - When: ${scheduled}`;
        modal.style.display = 'block';
        backdrop.style.display = 'block';
      }

      if (vehicleSelect) {
        vehicleSelect.addEventListener('change', function () {
          const params = new URLSearchParams(window.location.search);
          params.set('client_id', String(<?php echo intval($client_id); ?>));
          if (this.value) params.set('vehicle_id', this.value);
          else params.delete('vehicle_id');
          window.location.href = 'book_service.php?' + params.toString();
        });
      }

      function hideModal(){
        modal.style.display = 'none';
        backdrop.style.display = 'none';
      }

      bookBtn && bookBtn.addEventListener('click', function(){
        // basic validation
        const vehicle = document.querySelector('select[name="vehicle_id"]') ? document.querySelector('select[name="vehicle_id"]').value : '';
        const service = document.querySelector('select[name="service_id"]').value;
        const scheduled = document.querySelector('input[name="scheduled_at"]').value;
        const staff = document.querySelector('select[name="staff_id"]') ? document.querySelector('select[name="staff_id"]').value : '';
        if (!vehicle || !service || !staff || !scheduled) {
          alert('Please select vehicle, service, attendee, and schedule date/time.');
          return;
        }
        // Don't show modal if there's a conflict
        if (bookBtn.disabled) {
          alert('Please resolve the scheduling conflict before booking.');
          return;
        }
        showModal();
      });

      confirmNo && confirmNo.addEventListener('click', hideModal);
      backdrop && backdrop.addEventListener('click', hideModal);
      confirmYes && confirmYes.addEventListener('click', function(){
        // submit the form normally
        hideModal();
        form.submit();
      });
    })();
  </script>

</body>
</html>
