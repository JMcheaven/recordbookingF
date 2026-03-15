<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

require 'db_connect.php';

// Get current month/year or from request
$currentMonth = date('m');
$currentYear = date('Y');

// Get available months from database
$available_months = [];
$monthsStmt = mysqli_prepare(
    $conn,
    "SELECT DISTINCT YEAR(scheduled_at) as year, MONTH(scheduled_at) as month
     FROM bookings
     ORDER BY year DESC, month DESC"
);
mysqli_stmt_execute($monthsStmt);
$monthsRes = mysqli_stmt_get_result($monthsStmt);

if ($monthsRes) {
    while ($row = mysqli_fetch_assoc($monthsRes)) {
        $available_months[] = [
            'year' => intval($row['year']),
            'month' => intval($row['month'])
        ];
    }
}
mysqli_stmt_close($monthsStmt);

// Set initial month/year
$selected_month = $currentMonth;
$selected_year = $currentYear;

// If specific month requested
if (!empty($available_months)) {
    $selected_month = $available_months[0]['month'];
    $selected_year = $available_months[0]['year'];
}

$month_names = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monthly History - The Crew Car Wash</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .monthly-controls {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 2rem;
            align-items: center;
        }

        .month-selector, .year-selector {
            padding: 0.5rem 1rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background-color: rgba(255, 255, 255, 0.05);
            color: var(--accent-2);
            border-radius: 0.375rem;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .month-selector:hover, .year-selector:hover {
            border-color: var(--accent);
            background-color: rgba(255, 255, 255, 0.08);
        }

        .monthly-clients-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .client-row {
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 0.375rem;
            padding: 1.25rem;
            background-color: rgba(255, 255, 255, 0.03);
            transition: all 0.2s ease;
        }

        .client-row:hover {
            background-color: rgba(255, 255, 255, 0.08);
            border-color: var(--accent);
        }

        .client-row-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 0.75rem;
        }

        .client-info h3 {
            margin: 0 0 0.25rem 0;
            color: var(--accent-2);
            font-size: 1.125rem;
        }

        .client-info p {
            margin: 0.25rem 0;
            color: var(--muted);
            font-size: 0.875rem;
        }

        .client-stats {
            display: flex;
            gap: 1.5rem;
            flex-wrap: wrap;
        }

        .stat-item {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
        }

        .stat-label {
            font-size: 0.75rem;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .stat-value {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--accent-2);
            margin-top: 0.25rem;
        }

        .vehicles-list {
            margin-top: 0.75rem;
            padding-top: 0.75rem;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 0.875rem;
            color: var(--muted);
        }

        .vehicles-label {
            font-weight: 500;
            color: var(--accent-2);
            display: block;
            margin-bottom: 0.25rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--muted);
        }

        .empty-state p {
            margin: 0.5rem 0;
        }

        .loading {
            text-align: center;
            padding: 2rem;
            color: var(--muted);
        }

        @media (max-width: 768px) {
            .monthly-controls {
                flex-direction: column;
                gap: 0.75rem;
            }

            .month-selector, .year-selector {
                width: 100%;
            }

            .client-row {
                padding: 1rem;
            }

            .client-row-header {
                flex-direction: column;
                gap: 0.75rem;
            }

            .client-stats {
                justify-content: flex-start;
            }

            .stat-item {
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <?php include 'navigation.php'; ?>

    <main class="main-content">
        <div class="dashboard-header">
            <div class="header-content">
                <h1>Monthly Client History</h1>
                <p class="header-subtitle">View all clients with bookings for a specific month</p>
            </div>
            <div class="header-actions">
                <button class="btn secondary" onclick="location.href='dashboard.php'">
                    <span class="icon">←</span> Back to Dashboard
                </button>
            </div>
        </div>

        <!-- Month/Year Selectors -->
        <div class="monthly-controls">
            <select id="monthSelect" class="month-selector" onchange="loadMonthlyData()">
                <?php foreach ($month_names as $num => $name): ?>
                    <option value="<?php echo $num; ?>" <?php echo ($num == $selected_month) ? 'selected' : ''; ?>>
                        <?php echo $name; ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select id="yearSelect" class="year-selector" onchange="loadMonthlyData()">
                <?php
                $years_array = [];
                foreach ($available_months as $m) {
                    $years_array[$m['year']] = true;
                }
                $years = array_keys($years_array);
                rsort($years);
                foreach ($years as $y):
                ?>
                    <option value="<?php echo $y; ?>" <?php echo ($y == $selected_year) ? 'selected' : ''; ?>>
                        <?php echo $y; ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button class="btn accent" onclick="loadMonthlyData()">Load</button>
        </div>

        <!-- Results Container -->
        <div id="resultsContainer">
            <div class="loading">Loading data...</div>
        </div>
    </main>

    <script>
        function loadMonthlyData() {
            const month = document.getElementById('monthSelect').value;
            const year = document.getElementById('yearSelect').value;
            const container = document.getElementById('resultsContainer');

            container.innerHTML = '<div class="loading">Loading data...</div>';

            fetch(`monthly_clients.php?month=${month}&year=${year}`)
                .then(response => response.json())
                .then(data => {
                    if (!data.ok) {
                        container.innerHTML = `<div class="empty-state"><p>Error loading data: ${data.message}</p></div>`;
                        return;
                    }

                    const monthName = new Date(year, month - 1).toLocaleString('default', { month: 'long', year: 'numeric' });

                    let html = `<h2 style="color: var(--accent-2); margin-bottom: 1.5rem;">Clients in ${monthName} (${data.total_clients} client${data.total_clients !== 1 ? 's' : ''})</h2>`;

                    if (data.clients.length === 0) {
                        html += '<div class="empty-state"><p>No clients with bookings in this month.</p></div>';
                    } else {
                        html += '<div class="monthly-clients-grid">';
                        data.clients.forEach(client => {
                            html += `
                                <div class="client-row">
                                    <div class="client-row-header">
                                        <div class="client-info">
                                            <h3>${escapeHtml(client.client_name)}</h3>
                                            <p>📱 ${escapeHtml(client.phone_number)}</p>
                                        </div>
                                        <div class="client-stats">
                                            <div class="stat-item">
                                                <span class="stat-label">Bookings</span>
                                                <span class="stat-value">${client.booking_count}</span>
                                            </div>
                                            <div class="stat-item">
                                                <span class="stat-label">Total Amount</span>
                                                <span class="stat-value">₱${parseFloat(client.total_amount).toFixed(2)}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="vehicles-list">
                                        <span class="vehicles-label">Vehicles:</span>
                                        ${escapeHtml(client.vehicles)}
                                    </div>
                                </div>
                            `;
                        });
                        html += '</div>';
                    }

                    container.innerHTML = html;
                })
                .catch(error => {
                    container.innerHTML = `<div class="empty-state"><p>Error: ${error.message}</p></div>`;
                    console.error('Error:', error);
                });
        }

        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, m => map[m]);
        }

        // Load initial data on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadMonthlyData();
        });
    </script>
</body>
</html>
