<?php
$servername = "mysql"; //localhost
$username = "root";
$password = "root"; //noroot
$database = "carwashservice_db";

// Connect to MySQL server (no default database) so we can create the DB if needed
$conn = mysqli_connect($servername, $username, $password);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Create database if it doesn't exist
$createDbSql = "CREATE DATABASE IF NOT EXISTS `" . mysqli_real_escape_string($conn, $database) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if (!mysqli_query($conn, $createDbSql)) {
    die("Failed to create database: " . mysqli_error($conn));
}

// Select the database
mysqli_select_db($conn, $database);

// Schema helpers to keep migrations compatible across MySQL/MariaDB versions.
if (!function_exists('runSchemaQuery')) {
    function runSchemaQuery($conn, $sql) {
        try {
            return mysqli_query($conn, $sql);
        } catch (Throwable $e) {
            return false;
        }
        }
}

if (!function_exists('schemaColumnExists')) {
    function schemaColumnExists($conn, $database, $table, $column) {
        $dbEsc = mysqli_real_escape_string($conn, $database);
        $tableEsc = mysqli_real_escape_string($conn, $table);
        $colEsc = mysqli_real_escape_string($conn, $column);
        $sql = "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA='" . $dbEsc . "'
                  AND TABLE_NAME='" . $tableEsc . "'
                  AND COLUMN_NAME='" . $colEsc . "'
                LIMIT 1";
        $res = runSchemaQuery($conn, $sql);
        return $res && mysqli_num_rows($res) > 0;
    }
}

if (!function_exists('schemaIndexExists')) {
    function schemaIndexExists($conn, $database, $table, $indexName) {
        $dbEsc = mysqli_real_escape_string($conn, $database);
        $tableEsc = mysqli_real_escape_string($conn, $table);
        $indexEsc = mysqli_real_escape_string($conn, $indexName);
        $sql = "SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
                WHERE TABLE_SCHEMA='" . $dbEsc . "'
                  AND TABLE_NAME='" . $tableEsc . "'
                  AND INDEX_NAME='" . $indexEsc . "'
                LIMIT 1";
        $res = runSchemaQuery($conn, $sql);
        return $res && mysqli_num_rows($res) > 0;
    }
}

if (!function_exists('schemaForeignKeyExists')) {
    function schemaForeignKeyExists($conn, $database, $table, $constraintName) {
        $dbEsc = mysqli_real_escape_string($conn, $database);
        $tableEsc = mysqli_real_escape_string($conn, $table);
        $fkEsc = mysqli_real_escape_string($conn, $constraintName);
        $sql = "SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
                WHERE TABLE_SCHEMA='" . $dbEsc . "'
                  AND TABLE_NAME='" . $tableEsc . "'
                  AND CONSTRAINT_NAME='" . $fkEsc . "'
                  AND CONSTRAINT_TYPE='FOREIGN KEY'
                LIMIT 1";
        $res = runSchemaQuery($conn, $sql);
        return $res && mysqli_num_rows($res) > 0;
    }
}

// Create client table if it doesn't exist
$createTable = "CREATE TABLE IF NOT EXISTS `client` (
  `client_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `client_name` VARCHAR(255) NOT NULL,
  `phone_number` VARCHAR(32) DEFAULT NULL,
  `plate_number` VARCHAR(64) DEFAULT NULL,
  `vehicle_type` VARCHAR(64) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if (!mysqli_query($conn, $createTable)) {
    die("Failed to create client table: " . mysqli_error($conn));
}

// Create staff table if it doesn't exist
$createStaff = "CREATE TABLE IF NOT EXISTS `staff` (
    `staff_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `staff_name` VARCHAR(255) NOT NULL,
    `role` VARCHAR(128) DEFAULT 'staff',
    `phone` VARCHAR(32) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if (!mysqli_query($conn, $createStaff)) {
        die("Failed to create staff table: " . mysqli_error($conn));
}

// Create admin table for application users
$createAdmin = "CREATE TABLE IF NOT EXISTS `admin` (
    `admin_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(128) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` VARCHAR(64) DEFAULT 'admin',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!mysqli_query($conn, $createAdmin)) {
    die("Failed to create admin table: " . mysqli_error($conn));
}

// Create services table
$createServices = "CREATE TABLE IF NOT EXISTS `services` (
    `service_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(128) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `duration_minutes` INT DEFAULT 30,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!mysqli_query($conn, $createServices)) {
        die("Failed to create services table: " . mysqli_error($conn));
}

// Create vehicles table (one client can own multiple vehicles)
$createVehicles = "CREATE TABLE IF NOT EXISTS `vehicles` (
    `vehicle_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `client_id` INT NOT NULL,
    `plate_number` VARCHAR(64) DEFAULT NULL,
    `vehicle_type` VARCHAR(64) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_vehicles_client` (`client_id`),
    CONSTRAINT `fk_vehicles_client` FOREIGN KEY (`client_id`) REFERENCES `client`(`client_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!mysqli_query($conn, $createVehicles)) {
    // Some existing databases may already have a differently named FK. Keep app running.
}

// Create service_packages table to support vehicle-type-specific pricing/duration
$createServicePackages = "CREATE TABLE IF NOT EXISTS `service_packages` (
    `package_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `service_id` INT NOT NULL,
    `vehicle_type` VARCHAR(64) NOT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `duration_minutes` INT NOT NULL DEFAULT 30,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uniq_service_vehicle` (`service_id`, `vehicle_type`),
    INDEX `idx_packages_service` (`service_id`),
    CONSTRAINT `fk_service_packages_service` FOREIGN KEY (`service_id`) REFERENCES `services`(`service_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!mysqli_query($conn, $createServicePackages)) {
    // Keep running if table exists with slight differences.
}

// Create add_ons table for optional extras that can increase booking totals.
$createAddOns = "CREATE TABLE IF NOT EXISTS `add_ons` (
    `addon_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(128) NOT NULL,
    `vehicle_type` VARCHAR(64) DEFAULT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `description` TEXT DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_addons_vehicle_active` (`vehicle_type`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!mysqli_query($conn, $createAddOns)) {
    // Keep running if table exists with slight differences.
}

// Seed some default services if table empty
$res = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM services");
$row = mysqli_fetch_assoc($res);
if (intval($row['cnt']) === 0) {
        $seed = [
                ["Basic Wash", "Exterior wash and dry", "50.00", 20],
                ["Premium Wash", "Exterior + interior vacuum and polish", "120.00", 40],
                ["Deluxe Package", "Full service + waxing", "200.00", 60]
        ];
        $stmt = mysqli_prepare($conn, "INSERT INTO services (name, description, price, duration_minutes) VALUES (?, ?, ?, ?)");
        foreach ($seed as $s) {
                mysqli_stmt_bind_param($stmt, 'ssdi', $s[0], $s[1], $s[2], $s[3]);
                mysqli_stmt_execute($stmt);
        }
        mysqli_stmt_close($stmt);
}

// Create bookings table
$createBookings = "CREATE TABLE IF NOT EXISTS `bookings` (
    `booking_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `client_id` INT NOT NULL,
    `service_id` INT NOT NULL,
    `staff_id` INT DEFAULT NULL,
    `scheduled_at` DATETIME DEFAULT NULL,
    `status` VARCHAR(32) DEFAULT 'booked',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES client(client_id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(service_id) ON DELETE CASCADE,
    FOREIGN KEY (staff_id) REFERENCES staff(staff_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!mysqli_query($conn, $createBookings)) {
        die("Failed to create bookings table: " . mysqli_error($conn));
}

// Booking add-ons bridge table (snapshot price preserves historical totals).
$createBookingAddOns = "CREATE TABLE IF NOT EXISTS `booking_add_ons` (
    `booking_addon_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `booking_id` INT NOT NULL,
    `addon_id` INT NOT NULL,
    `addon_name` VARCHAR(128) NOT NULL,
    `addon_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_booking_addons_booking` (`booking_id`),
    INDEX `idx_booking_addons_addon` (`addon_id`),
    UNIQUE KEY `uniq_booking_addon` (`booking_id`, `addon_id`),
    CONSTRAINT `fk_booking_addons_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`booking_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_booking_addons_addon` FOREIGN KEY (`addon_id`) REFERENCES `add_ons`(`addon_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!mysqli_query($conn, $createBookingAddOns)) {
    // Keep running if table exists with slight differences.
}

// Add vehicle_id to bookings for multi-vehicle support (safe on repeated calls)
if (!schemaColumnExists($conn, $database, 'bookings', 'vehicle_id')) {
    runSchemaQuery($conn, "ALTER TABLE `bookings` ADD COLUMN `vehicle_id` INT DEFAULT NULL AFTER `client_id`");
}
if (!schemaIndexExists($conn, $database, 'bookings', 'idx_bookings_vehicle')) {
    runSchemaQuery($conn, "ALTER TABLE `bookings` ADD INDEX `idx_bookings_vehicle` (`vehicle_id`)");
}
if (!schemaIndexExists($conn, $database, 'bookings', 'idx_bookings_staff_schedule_status')) {
    runSchemaQuery($conn, "ALTER TABLE `bookings` ADD INDEX `idx_bookings_staff_schedule_status` (`staff_id`, `scheduled_at`, `status`)");
}
if (
    schemaColumnExists($conn, $database, 'bookings', 'vehicle_id') &&
    schemaColumnExists($conn, $database, 'vehicles', 'vehicle_id') &&
    !schemaForeignKeyExists($conn, $database, 'bookings', 'fk_bookings_vehicle')
) {
    runSchemaQuery($conn, "ALTER TABLE `bookings` ADD CONSTRAINT `fk_bookings_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles`(`vehicle_id`) ON DELETE SET NULL");
}

// Create payments table
$createPayments = "CREATE TABLE IF NOT EXISTS `payments` (
    `payment_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `booking_id` INT NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `method` VARCHAR(64) DEFAULT 'cash',
    `paid_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!mysqli_query($conn, $createPayments)) {
        die("Failed to create payments table: " . mysqli_error($conn));
}

// Backfill vehicles from legacy client columns where missing
$backfillVehicles = "INSERT INTO vehicles (client_id, plate_number, vehicle_type)
                    SELECT c.client_id, c.plate_number, c.vehicle_type
                    FROM client c
                    WHERE (c.plate_number IS NOT NULL OR c.vehicle_type IS NOT NULL)
                      AND NOT EXISTS (
                        SELECT 1 FROM vehicles v
                        WHERE v.client_id = c.client_id
                          AND COALESCE(v.plate_number, '') = COALESCE(c.plate_number, '')
                          AND COALESCE(v.vehicle_type, '') = COALESCE(c.vehicle_type, '')
                      )";
mysqli_query($conn, $backfillVehicles);

// Backfill booking.vehicle_id using the earliest vehicle of each client
$backfillBookingVehicles = "UPDATE bookings b
                           JOIN (
                             SELECT v.client_id, MIN(v.vehicle_id) AS vehicle_id
                             FROM vehicles v
                             GROUP BY v.client_id
                           ) vm ON vm.client_id = b.client_id
                           SET b.vehicle_id = vm.vehicle_id
                           WHERE b.vehicle_id IS NULL";
mysqli_query($conn, $backfillBookingVehicles);

// Seed vehicle-type packages from existing services when package table is empty
$pkgCountRes = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM service_packages");
$pkgCount = 0;
if ($pkgCountRes && ($pkgRow = mysqli_fetch_assoc($pkgCountRes))) {
    $pkgCount = intval($pkgRow['cnt']);
}
if ($pkgCount === 0) {
    $types = ['Sedan', 'SUV', 'Truck'];
    $pkgStmt = mysqli_prepare($conn, "INSERT INTO service_packages (service_id, vehicle_type, price, duration_minutes) VALUES (?, ?, ?, ?)");
    $svcRes = mysqli_query($conn, "SELECT service_id, price, duration_minutes FROM services");
    if ($pkgStmt && $svcRes) {
        while ($svc = mysqli_fetch_assoc($svcRes)) {
            $sid = intval($svc['service_id']);
            $basePrice = floatval($svc['price']);
            $baseDuration = intval($svc['duration_minutes'] ?? 30);
            foreach ($types as $vt) {
                mysqli_stmt_bind_param($pkgStmt, 'isdi', $sid, $vt, $basePrice, $baseDuration);
                mysqli_stmt_execute($pkgStmt);
            }
        }
        mysqli_stmt_close($pkgStmt);
    }
}

// Seed add-ons once so booking flow has defaults out of the box.
$addonCountRes = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM add_ons");
$addonCount = 0;
if ($addonCountRes && ($addonCountRow = mysqli_fetch_assoc($addonCountRes))) {
    $addonCount = intval($addonCountRow['cnt']);
}
if ($addonCount === 0) {
    $addonSeed = [
        ['Tire Black', null, 80.00, 'Restore tire shine for a cleaner finish'],
        ['Engine Wash', null, 150.00, 'Light engine bay cleaning and rinse'],
        ['Rain Repellent', null, 120.00, 'Water beading treatment for glass'],
        ['Helmet Cleaning', 'Motorcycle', 60.00, 'Quick helmet surface cleaning'],
    ];
    $addonStmt = mysqli_prepare($conn, "INSERT INTO add_ons (name, vehicle_type, price, description, is_active) VALUES (?, ?, ?, ?, 1)");
    if ($addonStmt) {
        foreach ($addonSeed as $addon) {
            mysqli_stmt_bind_param($addonStmt, 'ssds', $addon[0], $addon[1], $addon[2], $addon[3]);
            mysqli_stmt_execute($addonStmt);
        }
        mysqli_stmt_close($addonStmt);
    }
}

// db_connect.php intentionally sends no output to allow including files to
// perform redirects (header()) without "headers already sent" warnings.
// If you need a debug message, enable it conditionally or log to a file.

// Ensure primary id columns have AUTO_INCREMENT set. This fixes cases where
// an imported SQL dump created integer PKs but the AUTO_INCREMENT attribute
// wasn't applied. We attempt to set AUTO_INCREMENT to max(id)+1 when needed.
$fixTables = [
    'bookings' => 'booking_id',
    'booking_add_ons' => 'booking_addon_id',
    'payments' => 'payment_id',
    'services' => 'service_id',
    'service_packages' => 'package_id',
    'add_ons' => 'addon_id',
    'staff' => 'staff_id',
    'client' => 'client_id',
    'vehicles' => 'vehicle_id'
];
$dbEsc = mysqli_real_escape_string($conn, $database);
foreach ($fixTables as $tbl => $col) {
    $tblEsc = mysqli_real_escape_string($conn, $tbl);
    $colEsc = mysqli_real_escape_string($conn, $col);
    $checkSql = "SELECT EXTRA FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='" . $dbEsc . "' AND TABLE_NAME='" . $tblEsc . "' AND COLUMN_NAME='" . $colEsc . "'";
    $res = mysqli_query($conn, $checkSql);
    if ($res && mysqli_num_rows($res) > 0) {
        $row = mysqli_fetch_assoc($res);
        if (strpos($row['EXTRA'], 'auto_increment') === false) {
            $maxRes = mysqli_query($conn, "SELECT MAX(`" . $colEsc . "`) AS m FROM `" . $tblEsc . "`");
            $maxRow = $maxRes ? mysqli_fetch_assoc($maxRes) : null;
            $next = 1;
            if ($maxRow && $maxRow['m'] !== null) {
                $next = intval($maxRow['m']) + 1;
            }
            // Ensure this column is part of the primary key; if not, attempt to add it.
            $pkCheck = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA='" . $dbEsc . "' AND TABLE_NAME='" . $tblEsc . "' AND CONSTRAINT_NAME='PRIMARY' AND COLUMN_NAME='" . $colEsc . "'");
            $pkCnt = 0;
            if ($pkCheck && ($pkRow = mysqli_fetch_assoc($pkCheck))) {
                $pkCnt = intval($pkRow['cnt']);
            }
            if ($pkCnt === 0) {
                // attempt to add primary key (ignore failure)
                try { mysqli_query($conn, "ALTER TABLE `" . $tblEsc . "` ADD PRIMARY KEY(`" . $colEsc . "`)"); } catch (Exception $e) { }
            }
            $alter = "ALTER TABLE `" . $tblEsc . "` MODIFY `" . $colEsc . "` INT NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=" . intval($next);
            try {
                mysqli_query($conn, $alter);
            } catch (Exception $e) {
                // If ALTER fails (permission or incompatible schema), ignore —
                // application will surface insert errors with a clear message.
            }
        }
    }
}