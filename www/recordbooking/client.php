<?php
session_start();
if (!isset($_SESSION['username'])) {
  header('Location: login.php');
  exit;
}

include 'db_connect.php';

$noticeMsg = '';
if (isset($_GET['vehicle_added'])) {
  $noticeMsg = 'Vehicle added successfully.';
} elseif (isset($_GET['error'])) {
  if ($_GET['error'] === 'vehicle_missing') $noticeMsg = 'Please provide customer and vehicle type.';
  elseif ($_GET['error'] === 'vehicle_client') $noticeMsg = 'Selected customer was not found.';
  elseif ($_GET['error'] === 'vehicle_sql') $noticeMsg = 'Failed to add vehicle. Please try again.';
  elseif ($_GET['error'] === 'sql') $noticeMsg = 'Failed to create client. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Clients - The Crew Car Wash</title>
  <?php $css = (strpos($_SERVER['SCRIPT_NAME'], '/includes/') !== false) ? 'styles.css' : 'includes/styles.css'; ?>
  <link rel="stylesheet" href="<?php echo $css; ?>">
</head>
<body class="clients-page">
  <?php include 'navigation.php';?>

  <main class="main-content">
    <?php if ($noticeMsg !== ''): ?>
      <div class="notice" style="max-width: 1080px; margin: 0 auto 1rem auto;"><?php echo htmlspecialchars($noticeMsg); ?></div>
    <?php endif; ?>

    <div class="dashboard-header">
      <div class="header-content">
        <h1>Clients</h1>
        <p class="header-subtitle">Manage all customer information</p>
      </div>
      <div class="header-actions">
        <button class="btn primary" onclick="document.querySelector('.client-form').scrollIntoView({ behavior: 'smooth' })">
          <span><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-plus" viewBox="0 0 16 16">
  <path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4"/>
</svg></span> Add Client
        </button>
      </div>
    </div>

    <div class="container">
      <section class="panel form-card">
        <h2>New Client</h2>
        <p class="muted">Add client details for the car wash.</p>
        <form method="post" action="insert_datas.php" class="client-form" novalidate>
          <label>Client Name:</label>
          <input type="text" name="client_name" required>

          <label>Plate #:</label>
          <input type="text" name="plate_number" required>

          <label>Phone #:</label>
          <input type="number" name="phone_number" required>

          <label>Vehicle Type:</label>
          <!-- Large, mobile-first selector (moved from Bookings) -->
          <div class="bookings-vehicle-selector" aria-hidden="false" style="margin-top:0.6rem">
            <input type="hidden" name="vehicle_type" id="vehicle_type_input" value="">
            <div class="bvs-grid" role="list">
              <button type="button" role="listitem" class="bvs-btn" data-value="Sedan" aria-pressed="false">
                <div class="bvs-icon" aria-hidden="true">
                  <svg viewBox="0 0 64 40" fill="none" xmlns="http://www.w3.org/2000/svg" role="img">
                    <path d="M6 24 L10 16 H54 L58 24" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" fill="none" />
                    <rect x="12" y="18" width="8" height="6" rx="1" fill="currentColor" opacity="0.1" />
                    <circle cx="18" cy="30" r="3" stroke="currentColor" stroke-width="2" fill="none" />
                    <circle cx="46" cy="30" r="3" stroke="currentColor" stroke-width="2" fill="none" />
                  </svg>
                </div>
                <div class="bvs-label">Sedan</div>
              </button>
              <button type="button" role="listitem" class="bvs-btn" data-value="SUV" aria-pressed="false">
                <div class="bvs-icon" aria-hidden="true">
                  <svg viewBox="0 0 64 40" fill="none" xmlns="http://www.w3.org/2000/svg" role="img">
                    <path d="M6 22 L12 14 H52 L58 22" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" fill="none" />
                    <rect x="14" y="15" width="10" height="7" rx="1" fill="currentColor" opacity="0.08" />
                    <circle cx="20" cy="30" r="3" stroke="currentColor" stroke-width="2" fill="none" />
                    <circle cx="44" cy="30" r="3" stroke="currentColor" stroke-width="2" fill="none" />
                    <path d="M36 14 L40 10" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                  </svg>
                </div>
                <div class="bvs-label">SUV</div>
              </button>

              <button type="button" role="listitem" class="bvs-btn" data-value="Hatchback" aria-pressed="false">
                <div class="bvs-icon" aria-hidden="true">
                  <svg viewBox="0 0 64 40" fill="none" xmlns="http://www.w3.org/2000/svg" role="img">
                    <path d="M6 24 L12 17 H54 L58 24" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" fill="none" />
                    <rect x="14" y="18" width="9" height="6" rx="1" fill="currentColor" opacity="0.08" />
                    <circle cx="19" cy="30" r="3" stroke="currentColor" stroke-width="2" fill="none" />
                    <circle cx="47" cy="30" r="3" stroke="currentColor" stroke-width="2" fill="none" />
                  </svg>
                </div>
                <div class="bvs-label">Hatchback</div>
              </button>

              <button type="button" role="listitem" class="bvs-btn" data-value="Crossover" aria-pressed="false">
                <div class="bvs-icon" aria-hidden="true">
                  <svg viewBox="0 0 64 40" fill="none" xmlns="http://www.w3.org/2000/svg" role="img">
                    <path d="M6 23 L12 16 H53 L58 23" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" fill="none" />
                    <rect x="14" y="17" width="9" height="6" rx="1" fill="currentColor" opacity="0.08" />
                    <circle cx="20" cy="30" r="3" stroke="currentColor" stroke-width="2" fill="none" />
                    <circle cx="46" cy="30" r="3" stroke="currentColor" stroke-width="2" fill="none" />
                  </svg>
                </div>
                <div class="bvs-label">Crossover</div>
              </button>

              <button type="button" role="listitem" class="bvs-btn" data-value="Coupe" aria-pressed="false">
                <div class="bvs-icon" aria-hidden="true">
                  <svg viewBox="0 0 64 40" fill="none" xmlns="http://www.w3.org/2000/svg" role="img">
                    <path d="M8 24 L14 18 H52 L56 24" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" fill="none" />
                    <circle cx="20" cy="30" r="3" stroke="currentColor" stroke-width="2" fill="none" />
                    <circle cx="45" cy="30" r="3" stroke="currentColor" stroke-width="2" fill="none" />
                  </svg>
                </div>
                <div class="bvs-label">Coupe</div>
              </button>

              <button type="button" role="listitem" class="bvs-btn" data-value="Motorcycle" aria-pressed="false">
                <div class="bvs-icon" aria-hidden="true">
                  <svg viewBox="0 0 64 40" fill="none" xmlns="http://www.w3.org/2000/svg" role="img">
                    <circle cx="20" cy="29" r="4" stroke="currentColor" stroke-width="2" fill="none" />
                    <circle cx="44" cy="29" r="4" stroke="currentColor" stroke-width="2" fill="none" />
                    <path d="M24 29H34L40 20H46" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
                    <path d="M32 20H25L21 24" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                </div>
                <div class="bvs-label">Motorcycle</div>
              </button>
            </div>
            <div id="vehicle_preview" style="margin-top:8px;color:var(--muted);font-size:0.95rem;">No vehicle selected</div>
          </div>

          <div class="form-actions">
            <button type="submit" name="submit" class="btn primary">Save</button>
            <button type="reset" class="btn ghost">Clear</button>
          </div>
        </form>

        <hr style="border-color: var(--border); margin: 1.5rem 0;">
        <h3 style="margin:0 0 0.4rem 0;">Add Vehicle To Existing Customer</h3>
        <p class="muted" style="margin-top:0;">Use this when a customer has multiple vehicles.</p>
        <form method="post" action="insert_vehicle.php" novalidate>
          <label>Customer:</label>
          <select name="client_id" required>
            <option value="">Select existing customer</option>
            <?php
            $existingClients = mysqli_query($conn, "SELECT client_id, client_name FROM client ORDER BY client_name");
            if ($existingClients) {
              while ($ec = mysqli_fetch_assoc($existingClients)) {
                echo '<option value="' . intval($ec['client_id']) . '">' . htmlspecialchars($ec['client_name']) . '</option>';
              }
            }
            ?>
          </select>

          <label>Plate #:</label>
          <input type="text" name="plate_number" placeholder="Optional if not available">

          <label>Vehicle Type:</label>
          <select name="vehicle_type" required>
            <option value="">Select vehicle type</option>
            <option value="Sedan">Sedan</option>
            <option value="SUV">SUV</option>
            <option value="Hatchback">Hatchback</option>
            <option value="Crossover">Crossover</option>
            <option value="Coupe">Coupe</option>
            <option value="Motorcycle">Motorcycle</option>
          </select>

          <div class="form-actions">
            <button type="submit" class="btn primary">Add Vehicle</button>
          </div>
        </form>
      </section>

      <section class="panel">
        <div style="margin-bottom: 1.5rem;">
          <h2>Client Records</h2>
          <p class="muted" style="margin: 0.25rem 0 0.5rem 0;">Click a client name to view booking history.</p>
          <input id="tableSearch" type="search" placeholder="Search clients..." style="width: 100%; padding: 0.6rem; background: rgba(255, 255, 255, 0.03); border: 1px solid var(--border); border-radius: 0.5rem; color: #eaf6f8; margin-top: 0.5rem;">
        </div>

        <div class="stats-grid" id="clientsGrid">
          <?php
          // Show client cards as clickable names that open booking history.
          $sql = "SELECT c.client_id, c.client_name
                  FROM client c
                  ORDER BY c.client_id DESC";
          $query = mysqli_query($conn, $sql);

          mysqli_report(MYSQLI_REPORT_OFF);
          if ($query && mysqli_num_rows($query) > 0) {
              while ($row = mysqli_fetch_assoc($query)) {
                  $id = htmlspecialchars($row['client_id']);
                  $name = htmlspecialchars($row['client_name']);
                  echo "<button type=\"button\" class=\"stat-card client-card\" data-id=\"$id\" data-name=\"$name\" style=\"text-decoration:none;color:inherit;display:block;width:100%;text-align:left;cursor:pointer;\">";
                  echo "<div class=\"stat-content\">";
                  echo "<h3 style=\"margin-top:0\">$name</h3>";
                  echo "</div>";
                  echo "</button>";
              }
          } else {
              echo "<p class=\"muted\">No client records found.</p>";
          }
          ?>
        </div>
      </section>
    </div>

    <div id="historyBackdrop" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.65);z-index:1500;"></div>
    <section id="historyModal" class="panel" style="display:none;position:fixed;left:50%;top:50%;transform:translate(-50%,-50%);width:min(920px,92vw);max-height:85vh;overflow:auto;z-index:1600;">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;">
        <h2 style="margin:0;">Client History</h2>
        <button id="historyClose" type="button" class="btn ghost">Close</button>
      </div>

      <div id="historyClientInfo" style="margin-top:1rem;"></div>
      <div id="historyBookingList" style="margin-top:1rem;"></div>
    </section>
  </main>

  <script src="carw.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const search = document.getElementById('tableSearch');
      const grid = document.getElementById('clientsGrid');
      
      if (search && grid) {
        search.addEventListener('input', function() {
          const query = this.value.toLowerCase();
          const cards = grid.querySelectorAll('.client-card');
          cards.forEach(card => {
            const name = card.getAttribute('data-name').toLowerCase();
            card.style.display = name.includes(query) ? '' : 'none';
          });
        });
      }

      const historyModal = document.getElementById('historyModal');
      const historyBackdrop = document.getElementById('historyBackdrop');
      const historyClose = document.getElementById('historyClose');
      const historyClientInfo = document.getElementById('historyClientInfo');
      const historyBookingList = document.getElementById('historyBookingList');

      function escapeHtml(v) {
        return String(v || '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/\"/g, '&quot;')
          .replace(/'/g, '&#039;');
      }

      function openHistoryModal() {
        historyBackdrop.style.display = 'block';
        historyModal.style.display = 'block';
      }

      function closeHistoryModal() {
        historyBackdrop.style.display = 'none';
        historyModal.style.display = 'none';
      }

      async function loadClientHistory(clientId) {
        historyClientInfo.innerHTML = '<p class="muted">Loading client information...</p>';
        historyBookingList.innerHTML = '';
        openHistoryModal();

        try {
          const resp = await fetch('client_history.php?client_id=' + encodeURIComponent(clientId), {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
          });

          const data = await resp.json();
          if (!resp.ok || !data.ok) {
            throw new Error((data && data.message) ? data.message : 'Failed to load history.');
          }

          const c = data.client;
          historyClientInfo.innerHTML = [
            '<div style="background:rgba(122,208,230,0.06);border:1px solid var(--border);border-radius:10px;padding:1rem;">',
            '<p style="margin:0.25rem 0;"><strong>Name:</strong> ' + escapeHtml(c.client_name) + '</p>',
            '<p style="margin:0.25rem 0;"><strong>Phone:</strong> ' + escapeHtml(c.phone_number || '-') + '</p>',
            '<p style="margin:0.25rem 0;"><strong>Vehicles:</strong> ' + escapeHtml(c.vehicles || 'No vehicle data') + '</p>',
            '<p style="margin:0.25rem 0;"><strong>Client Since:</strong> ' + escapeHtml(c.created_at || '-') + '</p>',
            '</div>'
          ].join('');

          if (!data.bookings || data.bookings.length === 0) {
            historyBookingList.innerHTML = '<p class="muted" style="margin-top:1rem;">No booking history found for this client.</p>';
            return;
          }

          let rows = '';
          data.bookings.forEach(function (b) {
            const vehicle = ((b.plate_number || 'No Plate') + ((b.vehicle_type || '') ? (' (' + b.vehicle_type + ')') : ''));
            rows += '<tr>' +
              '<td style="padding:8px;border-bottom:1px solid var(--border);">' + escapeHtml(b.scheduled_at || '-') + '</td>' +
              '<td style="padding:8px;border-bottom:1px solid var(--border);">' + escapeHtml(vehicle) + '</td>' +
              '<td style="padding:8px;border-bottom:1px solid var(--border);">' + escapeHtml(b.service_name || '-') + '</td>' +
              '<td style="padding:8px;border-bottom:1px solid var(--border);">' + escapeHtml(b.staff_name || '-') + '</td>' +
              '<td style="padding:8px;border-bottom:1px solid var(--border);">' + escapeHtml(b.status || '-') + '</td>' +
              '<td style="padding:8px;border-bottom:1px solid var(--border);">₱' + escapeHtml((Number(b.amount || 0)).toFixed(2)) + '</td>' +
              '</tr>';
          });

          historyBookingList.innerHTML =
            '<h3 style="margin:1rem 0 0.5rem 0;">Booking History</h3>' +
            '<div style="overflow:auto;">' +
            '<table class="table" style="width:100%;border-collapse:collapse;">' +
            '<thead><tr>' +
            '<th style="text-align:left;padding:8px;border-bottom:1px solid var(--border);">Scheduled</th>' +
            '<th style="text-align:left;padding:8px;border-bottom:1px solid var(--border);">Vehicle</th>' +
            '<th style="text-align:left;padding:8px;border-bottom:1px solid var(--border);">Service</th>' +
            '<th style="text-align:left;padding:8px;border-bottom:1px solid var(--border);">Attendee</th>' +
            '<th style="text-align:left;padding:8px;border-bottom:1px solid var(--border);">Status</th>' +
            '<th style="text-align:left;padding:8px;border-bottom:1px solid var(--border);">Amount</th>' +
            '</tr></thead><tbody>' + rows + '</tbody></table></div>';
        } catch (err) {
          historyClientInfo.innerHTML = '<p class="muted">Unable to load client history.</p>';
          historyBookingList.innerHTML = '<p class="muted">' + escapeHtml(err.message || 'Unexpected error.') + '</p>';
        }
      }

      if (grid) {
        grid.addEventListener('click', function (e) {
          const card = e.target.closest('.client-card');
          if (!card) return;
          const clientId = card.getAttribute('data-id');
          if (!clientId) return;
          loadClientHistory(clientId);
        });
      }

      if (historyClose) historyClose.addEventListener('click', closeHistoryModal);
      if (historyBackdrop) historyBackdrop.addEventListener('click', closeHistoryModal);

      const clientForm = document.querySelector('.client-form');
      if (clientForm) {
        clientForm.addEventListener('submit', function(e){
          const hid = document.getElementById('vehicle_type_input');
          if (!hid || !hid.value) { e.preventDefault(); alert('Please select a vehicle type.'); return false; }
        });
      }
    });
  </script>
</body>
</html>
