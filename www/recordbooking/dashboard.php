<?php
// Dashboard - Main landing page for Car Wash System
// Ensure session is started and user is authenticated
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

include 'db_connect.php';

// Get statistics
$stats = [];

// Total Services
$sql = "SELECT COUNT(*) as total FROM services";
$res = mysqli_query($conn, $sql);
$stats['services'] = mysqli_fetch_assoc($res)['total'] ?? 0;

// Total Clients
$sql = "SELECT COUNT(*) as total FROM client";
$res = mysqli_query($conn, $sql);
$stats['clients'] = mysqli_fetch_assoc($res)['total'] ?? 0;

// Total Staff
$sql = "SELECT COUNT(*) as total FROM staff";
$res = mysqli_query($conn, $sql);
$stats['staff'] = mysqli_fetch_assoc($res)['total'] ?? 0;

// Total Bookings (if booking table exists)
$sql = "SELECT COUNT(*) as total FROM bookings";
$res = mysqli_query($conn, $sql);
$stats['bookings'] = mysqli_fetch_assoc($res)['total'] ?? 0;

// Recent bookings for dashboard
$recent_bookings = [];
$sql = "SELECT b.booking_id, c.client_name, s.name as service_name, b.scheduled_at AS booking_date FROM bookings b 
        JOIN client c ON b.client_id = c.client_id 
        JOIN services s ON b.service_id = s.service_id 
        ORDER BY b.scheduled_at DESC LIMIT 5";
$res = mysqli_query($conn, $sql);
if ($res && mysqli_num_rows($res) > 0) {
    while ($row = mysqli_fetch_assoc($res)) {
        $recent_bookings[] = $row;
    }
}

// Sales data for chart (last 6 months)
$sales_data = [];
$sql = "SELECT DATE_FORMAT(p.paid_at, '%Y-%m') as month, SUM(p.amount) as total_sales 
        FROM payments p 
        WHERE p.paid_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) 
        GROUP BY DATE_FORMAT(p.paid_at, '%Y-%m') 
        ORDER BY month";
$res = mysqli_query($conn, $sql);
if ($res && mysqli_num_rows($res) > 0) {
    while ($row = mysqli_fetch_assoc($res)) {
        $sales_data[] = $row;
    }
}

// Total sales
$total_sales = 0;
foreach ($sales_data as $data) {
    $total_sales += $data['total_sales'];
}

// Calculate growth percentage (comparing last month to previous month)
$growth_percentage = 0;
if (count($sales_data) >= 2) {
    $last_month = end($sales_data)['total_sales'];
    $previous_month = $sales_data[count($sales_data) - 2]['total_sales'];
    if ($previous_month > 0) {
        $growth_percentage = (($last_month - $previous_month) / $previous_month) * 100;
    }
}

// Payment methods data with percentages
$payment_methods = [];
$sql = "SELECT method, COUNT(*) as count, SUM(amount) as total FROM payments WHERE paid_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY method";
$res = mysqli_query($conn, $sql);
if ($res && mysqli_num_rows($res) > 0) {
    while ($row = mysqli_fetch_assoc($res)) {
        $payment_methods[] = $row;
    }
}

// Calculate payment method percentages
foreach ($payment_methods as &$method) {
    $method['percentage'] = $total_sales > 0 ? ($method['total'] / $total_sales) * 100 : 0;
}

// Service popularity with percentages
$service_sales = [];
$sql = "SELECT s.name, SUM(p.amount) as total FROM payments p JOIN bookings b ON p.booking_id = b.booking_id JOIN services s ON b.service_id = s.service_id WHERE p.paid_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY s.service_id ORDER BY total DESC LIMIT 5";
$res = mysqli_query($conn, $sql);
if ($res && mysqli_num_rows($res) > 0) {
    while ($row = mysqli_fetch_assoc($res)) {
        $service_sales[] = $row;
    }
}

// Calculate service percentages
foreach ($service_sales as &$service) {
    $service['percentage'] = $total_sales > 0 ? ($service['total'] / $total_sales) * 100 : 0;
}

// Daily, weekly, and monthly summary sales report
$daily_sales = 0;
$weekly_sales = 0;
$monthly_sales = 0;

$day_sql = "SELECT COALESCE(SUM(amount), 0) AS total FROM payments WHERE DATE(paid_at) = CURDATE()";
$day_res = mysqli_query($conn, $day_sql);
if ($day_res) {
    $daily_sales = (float) (mysqli_fetch_assoc($day_res)['total'] ?? 0);
}

$week_sql = "SELECT COALESCE(SUM(amount), 0) AS total FROM payments
             WHERE paid_at >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
             AND paid_at < DATE_ADD(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 7 DAY)";
$week_res = mysqli_query($conn, $week_sql);
if ($week_res) {
    $weekly_sales = (float) (mysqli_fetch_assoc($week_res)['total'] ?? 0);
}

$month_sql = "SELECT COALESCE(SUM(amount), 0) AS total FROM payments
              WHERE paid_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
              AND paid_at < DATE_ADD(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 1 MONTH)";
$month_res = mysqli_query($conn, $month_sql);
if ($month_res) {
    $monthly_sales = (float) (mysqli_fetch_assoc($month_res)['total'] ?? 0);
}

$report_generated_at = date('F d, Y h:i A');
$daily_report_date = date('F d, Y');

$week_start = new DateTime();
$week_start->modify('monday this week');
$week_end = clone $week_start;
$week_end->modify('+6 days');
$weekly_report_range = $week_start->format('M d, Y') . ' - ' . $week_end->format('M d, Y');

$month_start = new DateTime('first day of this month');
$monthly_report_date = $month_start->format('F Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - The Crew Car Wash</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php include 'navigation.php'; ?>

    <main class="main-content">
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <div class="header-content">
                <h1>Welcome, <?php echo strtoupper($_SESSION['username']); ?>!</h1>
                <p class="header-subtitle">Welcome to The Crew Car Wash Management System</p>
            </div>
            <div class="header-actions">
                <button class="btn secondary" onclick="location.href='book_service.php'">
                    <span class="icon"><svg class="w-6 h-6 text-gray-800 dark:text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
  <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 10h16M8 14h8m-4-7V4M7 7V4m10 3V4M5 20h14a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1Z"/>
</svg>
</span> Book Service
                </button>
                <button class="btn secondary" onclick="location.href='monthly_history.php'">
                    <span class="icon"><svg class="w-6 h-6 text-gray-800 dark:text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
  <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5zM14 5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1V5zM4 15a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-2zM14 15a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1v-2z"/>
</svg>
</span> Monthly History
                </button>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon services"><svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" fill="currentColor" class="bi bi-droplet-half" viewBox="0 0 16 16">
  <path fill-rule="evenodd" d="M7.21.8C7.69.295 8 0 8 0q.164.544.371 1.038c.812 1.946 2.073 3.35 3.197 4.6C12.878 7.096 14 8.345 14 10a6 6 0 0 1-12 0C2 6.668 5.58 2.517 7.21.8m.413 1.021A31 31 0 0 0 5.794 3.99c-.726.95-1.436 2.008-1.96 3.07C3.304 8.133 3 9.138 3 10c0 0 2.5 1.5 5 .5s5-.5 5-.5c0-1.201-.796-2.157-2.181-3.7l-.03-.032C9.75 5.11 8.5 3.72 7.623 1.82z"/>
  <path fill-rule="evenodd" d="M4.553 7.776c.82-1.641 1.717-2.753 2.093-3.13l.708.708c-.29.29-1.128 1.311-1.907 2.87z"/>
</svg></div>
                <div class="stat-content">
                    <h3>Total Services</h3>
                    <p class="stat-value"><?php echo $stats['services']; ?></p>
                    <a href="homepage.php" class="stat-link">View all →</a>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon clients"><svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" fill="currentColor" class="bi bi-people-fill" viewBox="0 0 16 16">
  <path d="M7 14s-1 0-1-1 1-4 5-4 5 3 5 4-1 1-1 1zm4-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6m-5.784 6A2.24 2.24 0 0 1 5 13c0-1.355.68-2.75 1.936-3.72A6.3 6.3 0 0 0 5 9c-4 0-5 3-5 4s1 1 1 1zM4.5 8a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5"/>
</svg></div>
                <div class="stat-content">
                    <h3>Total Clients</h3>
                    <p class="stat-value"><?php echo $stats['clients']; ?></p>
                    <a href="client.php" class="stat-link">Manage clients →</a>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon staff"><svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" fill="currentColor" class="bi bi-person" viewBox="0 0 16 16">
  <path d="M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6m2-3a2 2 0 1 1-4 0 2 2 0 0 1 4 0m4 8c0 1-1 1-1 1H3s-1 0-1-1 1-4 6-4 6 3 6 4m-1-.004c-.001-.246-.154-.986-.832-1.664C11.516 10.68 10.289 10 8 10s-3.516.68-4.168 1.332c-.678.678-.83 1.418-.832 1.664z"/>
</svg></div>
                <div class="stat-content">
                    <h3>Staff Members</h3>
                    <p class="stat-value"><?php echo $stats['staff']; ?></p>
                    <a href="staff.php" class="stat-link">View staff →</a>
                </div>
            </div>

            <div class="stat-card" onclick="location.href='book_service.php'" style="cursor:pointer">
                <div class="stat-icon bookings"><svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" fill="currentColor" class="bi bi-clipboard-check-fill" viewBox="0 0 16 16">
  <path d="M6.5 0A1.5 1.5 0 0 0 5 1.5v1A1.5 1.5 0 0 0 6.5 4h3A1.5 1.5 0 0 0 11 2.5v-1A1.5 1.5 0 0 0 9.5 0zm3 1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-3a.5.5 0 0 1-.5-.5v-1a.5.5 0 0 1 .5-.5z"/>
  <path d="M4 1.5H3a2 2 0 0 0-2 2V14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V3.5a2 2 0 0 0-2-2h-1v1A2.5 2.5 0 0 1 9.5 5h-3A2.5 2.5 0 0 1 4 2.5zm6.854 7.354-3 3a.5.5 0 0 1-.708 0l-1.5-1.5a.5.5 0 0 1 .708-.708L7.5 10.793l2.646-2.647a.5.5 0 0 1 .708.708"/>
</svg></div>
                <div class="stat-content">
                    <h3>Total Bookings</h3>
                    <a href="book_service.php" class="stat-value" style="text-decoration:none;color:inherit"><?php echo $stats['bookings']; ?></a>
                    <div style="margin-top:6px"><a href="book_service.php" class="stat-link">View bookings →</a></div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions-section">
            <h2>Quick Actions</h2>
            <div class="quick-actions">
                <a href="client.php" class="quick-action-card">
                    <span class="action-icon"><svg xmlns="http://www.w3.org/2000/svg" width="50" height="50" fill="currentColor" class="bi bi-plus" viewBox="0 0 16 16">
  <path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4"/>
</svg></span>
                    <span class="action-title">Add Client</span>
                    <span class="action-desc">Register new client</span>
                </a>
                <a href="staff.php" class="quick-action-card">
                    <span class="action-icon"><svg xmlns="http://www.w3.org/2000/svg" width="50" height="50" fill="currentColor" class="bi bi-plus" viewBox="0 0 16 16">
  <path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4"/>
</svg></span>
                    <span class="action-title">Add Staff</span>
                    <span class="action-desc">Hire new staff member</span>
                </a>
                <a href="homepage.php" class="quick-action-card">
                    <span class="action-icon"><svg xmlns="http://www.w3.org/2000/svg" width="50" height="50" fill="currentColor" class="bi bi-plus" viewBox="0 0 16 16">
  <path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4"/>
</svg></span>
                    <span class="action-title">Add Service</span>
                    <span class="action-desc">Create new service</span>
                </a>
                <a href="book_service.php" class="quick-action-card">
                    <span class="action-icon"><svg class="w-6 h-6 text-gray-800 dark:text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="50" height="50" fill="none" viewBox="0 0 24 24"> <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 10h16M8 14h8m-4-7V4M7 7V4m10 3V4M5 20h14a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1Z"/> </svg></span>
                    <span class="action-title">Book Service</span>
                    <span class="action-desc">Schedule appointment</span>
                </a>
            </div>
        </div>

        <!-- Sales Report -->
        <div class="sales-report">
            <h2>Sales Analytics</h2>

            <!-- summary cards stacked vertically -->
            <div class="analytics-grid">
                <div class="metric-card">
                    <div class="metric-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="currentColor" class="bi bi-cash-stack" viewBox="0 0 16 16">
  <path d="M1 3a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1H1zm7 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/>
  <path d="M0 5a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H1a1 1 0 0 1-1-1V5zm3 0a2 2 0 0 1-2 2v4a2 2 0 0 1 2 2h10a2 2 0 0 1 2-2V7a2 2 0 0 1-2-2H3z"/>
</svg>
                    </div>
                    <h3>Total Sales</h3>
                    <p class="metric-value">₱<?php echo number_format($total_sales, 2); ?></p>
                    <?php if ($growth_percentage != 0): ?>
                        <div class="growth-indicator <?php echo $growth_percentage > 0 ? 'positive' : 'negative'; ?>">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                                <path d="<?php echo $growth_percentage > 0 ? 'M7 14l5-5 5 5z' : 'M7 10l5 5 5-5z'; ?>"/>
                            </svg>
                            <?php echo abs($growth_percentage) > 0 ? number_format(abs($growth_percentage), 1) . '%' : '0%'; ?>
                            <span class="growth-text"><?php echo $growth_percentage > 0 ? 'vs last month' : 'vs last month'; ?></span>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="metric-card">
                    <div class="metric-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="currentColor" class="bi bi-graph-up" viewBox="0 0 16 16">
  <path fill-rule="evenodd" d="M0 0h1v15h15v1H0V0Zm14.817 3.113a.5.5 0 0 1 .07.704l-4.5 5.5a.5.5 0 0 1-.74.037L7.06 6.767l-3.656 5.027a.5.5 0 0 1-.808-.588l4-5.5a.5.5 0 0 1 .758-.06l2.609 2.61 4.15-5.073a.5.5 0 0 1 .704-.07Z"/>
</svg>
                    </div>
                    <h3>Average Monthly</h3>
                    <p class="metric-value">₱<?php echo number_format($total_sales / max(1, count($sales_data)), 2); ?></p>
                    <p class="metric-label">Revenue</p>
                    <div class="metric-percentage">
                        <span class="percentage-text">100%</span>
                        <span class="percentage-label">of target</span>
                    </div>
                </div>
            </div>

            <div class="report-meta">
                <p class="report-generated">Generated on: <?php echo $report_generated_at; ?></p>
            </div>

            <div class="period-summary-grid">
                <div class="period-summary-card">
                    <h3>Daily Sales</h3>
                    <p class="period-amount">₱<?php echo number_format($daily_sales, 2); ?></p>
                    <p class="period-date">Report Date: <?php echo $daily_report_date; ?></p>
                </div>
                <div class="period-summary-card">
                    <h3>Weekly Sales</h3>
                    <p class="period-amount">₱<?php echo number_format($weekly_sales, 2); ?></p>
                    <p class="period-date">Report Period: <?php echo $weekly_report_range; ?></p>
                </div>
                <div class="period-summary-card">
                    <h3>Monthly Sales</h3>
                    <p class="period-amount">₱<?php echo number_format($monthly_sales, 2); ?></p>
                    <p class="period-date">Report Month: <?php echo $monthly_report_date; ?></p>
                </div>
            </div>
        </div>

        <!-- Monthly sales trend -->
        <div class="trend-chart">
            <h3>Monthly Sales Trend</h3>
            <div class="sales-list">
                <?php if (!empty($sales_data)): ?>
                    <?php foreach ($sales_data as $data): ?>
                        <div class="sales-item">
                            <span class="sales-date"><?php echo date('M Y', strtotime($data['month'] . '-01')); ?></span>
                            <span class="sales-amount">₱<?php echo number_format($data['total_sales'], 2); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No sales data available.</p>
                <?php endif; ?>
            </div>
            <div class="chart-insight">
                <?php
                $trend = 'stable';
                if (count($sales_data) >= 2) {
                    $last = end($sales_data)['total_sales'];
                    $second_last = $sales_data[count($sales_data) - 2]['total_sales'];
                    if ($last > $second_last * 1.1) $trend = 'up';
                    elseif ($last < $second_last * 0.9) $trend = 'down';
                }
                ?>
                <span class="trend-indicator trend-<?php echo $trend; ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                        <?php if ($trend === 'up'): ?>
                            <path d="M7 14l5-5 5 5z"/>
                        <?php elseif ($trend === 'down'): ?>
                            <path d="M7 10l5 5 5-5z"/>
                        <?php else: ?>
                            <path d="M5 12h14"/>
                        <?php endif; ?>
                    </svg>
                    <?php echo ucfirst($trend); ?> Trend
                </span>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="recent-activity">
            <h2>Recent Bookings</h2>
            <?php if (!empty($recent_bookings)): ?>
                <div class="activity-list">
                    <?php foreach ($recent_bookings as $booking): ?>
                        <div class="activity-item">
                            <div class="activity-avatar"><svg class="w-6 h-6 text-gray-800 dark:text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="50" height="50" fill="none" viewBox="0 0 24 24"> <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 10h16M8 14h8m-4-7V4M7 7V4m10 3V4M5 20h14a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1Z"/> </svg></div>
                            <div class="activity-details">
                                <h4><?php echo htmlspecialchars($booking['client_name']); ?></h4>
                                <p><?php echo htmlspecialchars($booking['service_name']); ?></p>
                                <span class="activity-time"><?php echo ($booking['booking_date']); ?></span>
                            </div>
                            <div class="activity-status">
                                <span class="badge badge-success">Scheduled</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="muted">No recent bookings. <a href="book_service.php">Create one now</a></p>
            <?php endif; ?>
        </div>
    </main>

    <script src="carw.js"></script>
</body>
</html>
