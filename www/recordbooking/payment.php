<?php
session_start();
if (!isset($_SESSION['username'])) {
  header('Location: login.php');
  exit;
}

include('db_connect.php');
$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;
$payment_error = isset($_GET['error']) ? trim((string)$_GET['error']) : '';
$booking = null;
if ($booking_id) {
  $booking = mysqli_fetch_assoc(mysqli_query($conn, "SELECT b.*, c.client_name, s.name AS service_name,
                                                     COALESCE(sp.price, s.price) AS service_price,
                                                     COALESCE(v.plate_number, c.plate_number) AS plate_number,
                                                     COALESCE(v.vehicle_type, c.vehicle_type) AS vehicle_type
                                              FROM bookings b
                                              JOIN client c ON b.client_id=c.client_id
                                              JOIN services s ON b.service_id=s.service_id
                                              LEFT JOIN vehicles v ON b.vehicle_id=v.vehicle_id
                                              LEFT JOIN service_packages sp ON sp.service_id=s.service_id AND sp.vehicle_type=COALESCE(v.vehicle_type, c.vehicle_type) AND sp.is_active=1
                                              WHERE b.booking_id=". $booking_id));
}

$addon_items = [];
$addon_total = 0.00;
if ($booking) {
  $addonRes = mysqli_query($conn, "SELECT addon_name, addon_price FROM booking_add_ons WHERE booking_id=" . intval($booking_id) . " ORDER BY booking_addon_id ASC");
  if ($addonRes) {
    while ($ar = mysqli_fetch_assoc($addonRes)) {
      $addon_items[] = $ar;
      $addon_total += floatval($ar['addon_price']);
    }
  }
}

$service_price = $booking ? floatval($booking['service_price'] ?? 0) : 0;
$grand_total = $service_price + $addon_total;

// If booking id is missing or booking not found, show user-friendly message (don't die with raw text)
if (!$booking) {
  http_response_code(400);
  ?>
  <!DOCTYPE html>
  <html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment — Invalid booking</title>
    <?php $css = (strpos($_SERVER['SCRIPT_NAME'], '/includes/') !== false) ? 'styles.css' : 'includes/styles.css'; ?>
    <link rel="stylesheet" href="<?php echo $css; ?>">
  </head>
  <body>
    <?php include 'navigation.php'; ?>
    <main class="main-content">
      <div class="container" style="justify-content:center; max-width:760px;">
        <section class="panel">
          <h2>Invalid booking</h2>
          <p class="muted">We couldn't find the booking you requested.</p>
          <div style="margin-top:12px;display:flex;gap:10px;">
            <a class="btn primary" href="book_service.php">Create / View Bookings</a>
            <a class="btn ghost" href="dashboard.php">Return to dashboard</a>
          </div>
        </section>
      </div>
    </main>
  </body>
  </html>
  <?php
  exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment - The Crew Car Wash</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <?php include 'navigation.php'; ?>

  <main class="main-content">
    <div class="dashboard-header">
      <div class="header-content">
        <h1>Payment</h1>
        <p class="header-subtitle">Complete payment for booking #<?php echo $booking_id; ?></p>
      </div>
    </div>

    <div class="container" style="justify-content: center;">
      <section class="panel form-card" style="max-width: 500px;">
            <h2>Payment Details</h2>
        <?php if ($payment_error === 'invalid'): ?>
          <div class="notice error" style="margin-bottom:1rem; padding:0.8rem; border-left:4px solid #d9534f; background: rgba(169,46,46,0.04);">
            Amount paid must be at least the full amount due.
          </div>
        <?php endif; ?>
        
            <div id="paymentSummary" style="background: rgba(51, 153, 204, 0.06); padding: 1rem; border-radius: 0.5rem; margin-bottom: 1.5rem; border-left: 4px solid var(--accent);">
          <p style="margin: 0.5rem 0;"><strong>Client:</strong> <?php echo htmlspecialchars($booking['client_name']); ?></p>
          <?php if (!empty($booking['plate_number']) || !empty($booking['vehicle_type'])): ?>
            <p style="margin: 0.5rem 0;"><strong>Vehicle:</strong>
              <?php if (!empty($booking['plate_number'])) echo htmlspecialchars($booking['plate_number']); ?>
              <?php if (!empty($booking['vehicle_type'])) echo ' (' . htmlspecialchars($booking['vehicle_type']) . ')'; ?>
            </p>
          <?php endif; ?>
          <?php if (!empty($booking['service_name'])): ?><p style="margin: 0.5rem 0;"><strong>Service:</strong> <?php echo htmlspecialchars($booking['service_name']); ?></p><?php endif; ?>
          <p style="margin: 0.5rem 0;"><strong>Service Amount:</strong> ₱<?php echo number_format($service_price, 2); ?></p>
          <?php if (!empty($addon_items)): ?>
            <p style="margin: 0.5rem 0 0.25rem 0;"><strong>Add-ons:</strong></p>
            <ul style="margin:0.25rem 0 0.5rem 1.25rem; padding:0; color:var(--muted);">
              <?php foreach ($addon_items as $item): ?>
                <li><?php echo htmlspecialchars($item['addon_name']); ?> (+₱<?php echo number_format((float)$item['addon_price'], 2); ?>)</li>
              <?php endforeach; ?>
            </ul>
            <p style="margin: 0.5rem 0;"><strong>Add-on Total:</strong> ₱<?php echo number_format($addon_total, 2); ?></p>
          <?php endif; ?>
          <p style="margin: 0.5rem 0; font-size: 1.25rem; color: var(--accent-2);"><strong>Amount Due: ₱<?php echo number_format($grand_total, 2); ?></strong></p>
          <div id="paymentMethodInfo" style="margin-top:6px;color:var(--muted);display:none">Payment Method: <span id="payMethod" style="font-weight:700;color:var(--accent-2)"></span></div>
        </div>
            <?php $booking_status = isset($booking['status']) ? strtolower($booking['status']) : 'booked'; ?>

            <?php if ($booking_status === 'paid'): ?>
              <div class="notice" style="margin-top:8px;padding:0.8rem;border-left:4px solid var(--success);background:rgba(34,197,94,0.04);">
                <strong>Status:</strong> <span style="font-weight:800;color:var(--success);">Paid</span>
                
              <!-- Show the tender amount and change -->
              <?php
              $payment = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM payments WHERE booking_id=". intval($booking_id) ." ORDER BY payment_id DESC LIMIT 1"));
              if ($payment) {
                echo '<p style="margin-top:12px;"><strong>Amount Paid:</strong> ₱'. number_format($payment['amount'], 2) .'</p>';
                if ($payment['method'] === 'cash') {
                  // additionally show change given for cash payments
                  // there is no $payment['change'] column in the payments table, but we can calculate it from the amount and booking price

                  $change = $payment['amount'] - $grand_total;
                  if ($change > 0) {
                    echo '<p><strong>Change Given:</strong> ₱'. number_format($change, 2) .'</p>';
                  }
                }
              }
                ?>
              </div>
              <p class="muted" style="margin-top:12px">This booking has already been paid. No further payment actions are available.</p>
            <?php else: ?>
              <form method="post" action="insert_payment.php">
                <input type="hidden" name="booking_id" value="<?php echo intval($booking_id); ?>">
                <input type="hidden" name="expected_total" value="<?php echo number_format($grand_total, 2, '.', ''); ?>">

                <label>Amount to Pay</label>
                <input type="number" name="amount" step="0.01" placeholder="Enter amount" value="<?php echo number_format($grand_total, 2); ?>" required style="width:100%;">

                <label>Payment Method</label>
                <select id="paymentMethod" name="method" required style="width:100%;">
                  <option value="cash">Cash</option>
                  <option value="card">Card</option>
                  <option value="check">Check</option>
                </select>

                <label>Change</label>
                <input type="number" name="change" step="0.01" placeholder="Enter change amount" readonly style="width:100%;">

                <div class="form-actions">
                  <button class="btn primary" type="submit">Complete Payment</button>
                  <a href="book_service.php" class="btn ghost">Cancel</a>
                </div>
              </form>
            <?php endif; ?>
      </section>
    </div>
  </main>

  <script src="carw.js"></script>
  <script>
    (function(){
      const pm = document.getElementById('paymentMethod');
      const info = document.getElementById('paymentMethodInfo');
      const span = document.getElementById('payMethod');
      function update(){
        if (!pm) return;
        const txt = pm.options[pm.selectedIndex].text;
        if (txt) { span.textContent = txt.replace(/^[^\s]+\s*/, ''); info.style.display = ''; }
        else { span.textContent = ''; info.style.display = 'none'; }
      }
      if (pm) { pm.addEventListener('change', update); update(); }

      //create the logic for calculating change if payment method is cash
      const amountInput = document.querySelector('input[name="amount"]');
      const changeInput = document.querySelector('input[name="change"]');
      function calculateChange(){
        const amount = parseFloat(amountInput.value) || 0;
        const price = <?php echo json_encode($grand_total); ?>;
        if (amount >= price) {
          changeInput.value = (amount - price).toFixed(2);
        } else {
          changeInput.value = '';
        }
      }
      if (amountInput) {
        amountInput.addEventListener('input', calculateChange);
        calculateChange();
      }

    })();
  </script>
</body>
</html>
