<?php
session_start();
if (!isset($_SESSION['username'])) {
  header('Location: login.php');
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Staff - The Crew Car Wash</title>
  <?php $css = (strpos($_SERVER['SCRIPT_NAME'], '/includes/') !== false) ? 'styles.css' : 'includes/styles.css'; ?>
  <link rel="stylesheet" href="<?php echo $css; ?>">
</head>
<body>
  <?php include 'navigation.php'; ?>

  <main class="main-content">
    <div class="dashboard-header">
      <div class="header-content">
        <h1>Attendee Management</h1>
        <p class="header-subtitle">Manage attendees and their schedules</p>
      </div>
      <div class="header-actions">
        <button class="btn primary" onclick="document.querySelector('.staff-form').scrollIntoView({ behavior: 'smooth' })">
          <span><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-plus" viewBox="0 0 16 16">
  <path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4"/>
</svg></span> Add Attendee
        </button>
      </div>
    </div>

    <div class="container">
      <section class="panel form-card">
        <h2>New Attendee</h2>
        <p class="muted">Add a new attendee to the system.</p>
        <form method="post" action="insert_staff.php" class="staff-form">
          <label>Attendee Name</label>
          <input type="text" name="staff_name" required>

          <label>Role</label>
          <input type="text" name="role" placeholder="e.g., washer, cashier">

          <div class="form-actions">
            <button class="btn primary" type="submit">Add</button>
            <button class="btn ghost" type="reset">Clear</button>
          </div>
        </form>
      </section>

      <section class="panel table-card">
        <div class="table-header">
          <h2>Attendee List</h2>
          <div class="table-actions">
            <input id="tableSearch" type="search" placeholder="Search attendees...">
          </div>
        </div>
        <div class="table-wrap">
          <?php
          include('db_connect.php');
          // Show staff with booking count and last handled booking time
          $sql = "SELECT st.staff_id, st.staff_name, st.role, st.phone,
                         COUNT(b.booking_id) AS bookings_handled,
                         MAX(b.scheduled_at) AS last_handled
                  FROM staff st
                  LEFT JOIN bookings b ON b.staff_id = st.staff_id
                  GROUP BY st.staff_id, st.staff_name, st.role, st.phone
                  ORDER BY st.staff_id DESC";
          $res = mysqli_query($conn, $sql);
          if ($res && mysqli_num_rows($res) > 0) {
            echo "<table id=\"staffTable\" class=\"styled-table\">";
            echo "<thead><tr><th>Name</th><th>Role</th><th>Phone</th><th>Bookings</th><th>Last Handled</th></tr></thead><tbody>";
            while ($r = mysqli_fetch_assoc($res)) {
              $name = htmlspecialchars($r['staff_name']);
              $role = !empty($r['role']) ? htmlspecialchars($r['role']) : '-';
              $phone = !empty($r['phone']) ? htmlspecialchars($r['phone']) : '-';
              $count = intval($r['bookings_handled']);
              $last = $r['last_handled'] ? htmlspecialchars($r['last_handled']) : '-';
              echo "<tr>";
              echo "<td data-label=\"Name\">$name</td>";
              echo "<td data-label=\"Role\">$role</td>";
              echo "<td data-label=\"Phone\">$phone</td>";
              echo "<td data-label=\"Bookings\">$count</td>";
              echo "<td data-label=\"Last Handled\">$last</td>";
              echo "</tr>";
            }
            echo "</tbody></table>";
          } else {
            echo "<p class=\"muted\">No staff records yet.</p>";
          }
          mysqli_close($conn);
          ?>
        </div>
      </section>
    </div>
  </main>

  <script src="carw.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const search = document.getElementById('tableSearch');
      const table = document.getElementById('staffTable');
      
      if (search && table) {
        search.addEventListener('input', function() {
          const query = this.value.toLowerCase();
          for (let row of table.tBodies[0].rows) {
            const text = (row.textContent || row.innerText).toLowerCase();
            row.style.display = text.includes(query) ? '' : 'none';
          }
        });
      }
    });
  </script>
</body>
</html>
