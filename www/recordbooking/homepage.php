<?php
// Services records page
session_start();
if (!isset($_SESSION['username'])) {
  header('Location: login.php');
  exit;
}
include 'db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Services - The Crew Car Wash</title>
  <?php $css = (strpos($_SERVER['SCRIPT_NAME'], '/includes/') !== false) ? 'styles.css' : 'includes/styles.css'; ?>
  <link rel="stylesheet" href="<?php echo $css; ?>">
  <link rel="icon" href="/favicon.png">
</head>
<body>
  <?php include 'navigation.php'; ?>

  <main class="main-content">
    <div class="dashboard-header">
      <div class="header-content">
        <h1>Services</h1>
        <p class="header-subtitle">Manage car wash services and optional add-ons</p>
      </div>
      <div class="header-actions">
        <button class="btn primary" onclick="document.querySelector('.service-form').scrollIntoView({ behavior: 'smooth' })">
          <span><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-plus" viewBox="0 0 16 16">
  <path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4"/>
</svg></span> Add Service
        </button>
      </div>
    </div>

    <?php if (isset($_GET['addon_added'])): ?>
      <div class="notice" style="margin-bottom: 1rem;">Add-on saved successfully.</div>
    <?php elseif (isset($_GET['addon_error'])): ?>
      <div class="notice error" style="margin-bottom: 1rem;">Unable to save add-on. Please check the form and try again.</div>
    <?php endif; ?>

    <div class="container">
      <section class="panel form-card">
        <h2>New Service</h2>
        <p class="muted">Add a new car wash service to the system.</p>
        <form method="post" action="insert_service.php" class="service-form" novalidate>
          <label>Service Name:</label>
          <input type="text" name="name" required>

          <label>Vehicle Type:</label>
          <input type="text" name="vehicle_type" placeholder="e.g. Sedan, SUV, Truck" required>

          <label>Price:</label>
          <input type="number" name="price" step="0.01" min="0" required>

          <label>Duration (minutes):</label>
          <input type="number" name="duration_minutes" min="5" step="5" value="30" required>

          <label>Description:</label>
          <textarea name="description" placeholder="Enter service description"></textarea>

          <div class="form-actions">
            <button type="submit" name="submit" class="btn primary">Add Service</button>
            <button type="reset" class="btn ghost">Clear</button>
          </div>
        </form>

        <hr style="border-color: var(--border); margin: 1.5rem 0;">
        <h3 style="margin:0 0 0.4rem 0;">New Add-on</h3>
        <p class="muted" style="margin-top:0;">Create optional extras that can be selected during booking.</p>
        <form method="post" action="insert_addon.php" novalidate>
          <label>Add-on Name:</label>
          <input type="text" name="name" required>

          <label>Vehicle Type (optional):</label>
          <select name="vehicle_type">
            <option value="">All Vehicle Types</option>
            <option value="Sedan">Sedan</option>
            <option value="SUV">SUV</option>
            <option value="Hatchback">Hatchback</option>
            <option value="Crossover">Crossover</option>
            <option value="Coupe">Coupe</option>
            <option value="Motorcycle">Motorcycle</option>
          </select>

          <label>Price:</label>
          <input type="number" name="price" step="0.01" min="0.01" required>

          <label>Description:</label>
          <textarea name="description" placeholder="Optional add-on description"></textarea>

          <div class="form-actions">
            <button type="submit" class="btn primary">Add Add-on</button>
          </div>
        </form>
      </section>

      <section class="panel">
        <h2>Available Service Packages</h2>
        <div style="margin-bottom: 1.5rem;">
          <input id="tableSearch" type="search" placeholder="Search service or vehicle type..." style="width: 100%; padding: 0.6rem; background: rgba(255, 255, 255, 0.03); border: 1px solid var(--border); border-radius: 0.5rem; color: #eaf6f8;">
        </div>
        <div class="stats-grid" id="servicesGrid">
          <?php
          $sql = "SELECT sp.package_id, s.name, s.description, sp.vehicle_type, sp.price, sp.duration_minutes
                  FROM service_packages sp
                  JOIN services s ON s.service_id = sp.service_id
                  WHERE sp.is_active = 1
                  ORDER BY sp.package_id DESC";
          $res = mysqli_query($conn, $sql);
          if ($res && mysqli_num_rows($res) > 0) {
            while ($row = mysqli_fetch_assoc($res)) {
              $id = htmlspecialchars($row['package_id']);
              $name = htmlspecialchars($row['name']);
              $vehicleType = htmlspecialchars($row['vehicle_type']);
              $price = number_format((float)$row['price'], 2);
              $duration = intval($row['duration_minutes']);
              $desc = htmlspecialchars($row['description']);
              echo "<div class=\"stat-card service-card\" data-id=\"$id\" data-name=\"$name\" data-vehicle=\"$vehicleType\">";
              echo "<div class=\"stat-icon services\"><img src=\"droplet-half.png\" width=\"70\" height=\"70\"></div>";
              echo "<div class=\"stat-content\">";
              echo "<h3 style=\"margin-top:0\">$name</h3>";
              echo "<p class=\"muted\" style=\"margin:0.3rem 0;font-size:0.85rem\"><strong>Vehicle Type:</strong> $vehicleType</p>";
              echo "<p class=\"stat-value\" style=\"font-size:1.75rem;margin:0.5rem 0\">₱$price</p>";
              echo "<p class=\"muted\" style=\"margin:0.3rem 0;font-size:0.85rem\"><strong>Duration:</strong> $duration mins</p>";
              echo "<p class=\"muted\" style=\"font-size:0.85rem;margin:0.5rem 0;line-height:1.4\">$desc</p>";
              echo "</div>";
              echo "</div>";
            }
          } else {
            echo "<p class=\"muted\">No service packages found. <a href=\"#\">Create one</a></p>";
          }
          ?>
        </div>

        <h2 style="margin-top: 2rem;">Available Add-ons</h2>
        <div class="stats-grid" id="addonsGrid">
          <?php
          $addonSql = "SELECT addon_id, name, vehicle_type, price, description
                       FROM add_ons
                       WHERE is_active = 1
                       ORDER BY addon_id DESC";
          $addonRes = mysqli_query($conn, $addonSql);
          if ($addonRes && mysqli_num_rows($addonRes) > 0) {
            while ($addon = mysqli_fetch_assoc($addonRes)) {
              $name = htmlspecialchars($addon['name']);
              $vehicleType = trim((string)($addon['vehicle_type'] ?? ''));
              $vehicleLabel = $vehicleType !== '' ? htmlspecialchars($vehicleType) : 'All Vehicle Types';
              $price = number_format((float)$addon['price'], 2);
              $desc = htmlspecialchars($addon['description'] ?? '');
              echo '<div class="stat-card service-card">';
              echo '<div class="stat-content">';
              echo '<h3 style="margin-top:0">' . $name . '</h3>';
              echo '<p class="muted" style="margin:0.3rem 0;font-size:0.85rem"><strong>Vehicle Type:</strong> ' . $vehicleLabel . '</p>';
              echo '<p class="stat-value" style="font-size:1.5rem;margin:0.5rem 0">+ ₱' . $price . '</p>';
              echo '<p class="muted" style="font-size:0.85rem;margin:0.5rem 0;line-height:1.4">' . $desc . '</p>';
              echo '</div>';
              echo '</div>';
            }
          } else {
            echo '<p class="muted">No add-ons found yet.</p>';
          }
          ?>
        </div>
      </section>
    </div>
  </main>

  <script src="carw.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const search = document.getElementById('tableSearch');
      const grid = document.getElementById('servicesGrid');
      
      if (search && grid) {
        search.addEventListener('input', function() {
          const query = this.value.toLowerCase();
          const cards = grid.querySelectorAll('.service-card');
          cards.forEach(card => {
            const name = card.getAttribute('data-name').toLowerCase();
            const vehicle = (card.getAttribute('data-vehicle') || '').toLowerCase();
            card.style.display = (name.includes(query) || vehicle.includes(query)) ? '' : 'none';
          });
        });
      }
    });
  </script>
</body>
</html>
