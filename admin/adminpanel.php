<?php
session_start();
include('../db.php'); // DB connection file
// Check if admin is logged in
// if (!isset($_SESSION['admin_id'])) {
//     header("Location: ../login.php");
//     exit();
// }
// Function to check if a column exists in a table
function columnExists($conn, $table, $column) {
    $result = $conn->query("DESCRIBE $table");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            if ($row['Field'] === $column) {
                return true;
            }
        }
    }
    return false;
}
// Function to get correct column name from possible options
function getColumnName($conn, $table, $possibleNames) {
    $result = $conn->query("DESCRIBE $table");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            if (in_array($row['Field'], $possibleNames)) {
                return $row['Field'];
            }
        }
    }
    return $possibleNames[0]; // Default to first option if none found
}
// Determine correct column names
$userNameCol = getColumnName($conn, 'users', ['name', 'username', 'full_name', 'user_name']);
$serviceNameCol = getColumnName($conn, 'services', ['name', 'service_name', 'title']);
// Check if staff table exists and get its structure
$staffTableExists = false;
$staffNameCol = 'name';
$checkStaffTable = $conn->query("SHOW TABLES LIKE 'staff'");
if ($checkStaffTable && $checkStaffTable->num_rows > 0) {
    $staffTableExists = true;
    $staffNameCol = getColumnName($conn, 'staff', ['name', 'staff_name', 'full_name', 'employee_name', 'person_name']);
    
    // If the column doesn't exist, we'll skip it in the query
    if (!columnExists($conn, 'staff', $staffNameCol)) {
        $staffTableExists = false;
    }
}
// Fetch data counts
$totalUsers = $conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc()['total'];
$totalAppointments = $conn->query("SELECT COUNT(*) AS total FROM appointments")->fetch_assoc()['total'];
$totalServices = $conn->query("SELECT COUNT(*) AS total FROM services")->fetch_assoc()['total'];
$totalStaff = $staffTableExists ? $conn->query("SELECT COUNT(*) AS total FROM staff")->fetch_assoc()['total'] : 0;
// Get payment statistics
$paymentStats = [
    'cashondelivery' => 0,
    'phonepay' => 0
];
$paymentQuery = "SELECT payment_method, COUNT(*) as count FROM appointments GROUP BY payment_method";
$paymentResult = $conn->query($paymentQuery);
if ($paymentResult) {
    while ($row = $paymentResult->fetch_assoc()) {
        if (isset($paymentStats[$row['payment_method']])) {
            $paymentStats[$row['payment_method']] = $row['count'];
        }
    }
}
// Get recent appointments - ordered by time with upcoming first
$recentAppointments = [];
// Build the query conditionally based on whether staff table exists
if ($staffTableExists) {
    $sql = "SELECT a.id, 
                   u.$userNameCol AS user, 
                   s.$serviceNameCol AS service, 
                   st.$staffNameCol AS staff, 
                   a.appointment_date, 
                   a.appointment_time,
                   a.status,
                   a.payment_method,
                   a.payment_status,
                   CONCAT(a.appointment_date, ' ', a.appointment_time) AS appointment_datetime,
                   IF(CONCAT(a.appointment_date, ' ', a.appointment_time) >= NOW(), 1, 0) AS is_upcoming
            FROM appointments a
            LEFT JOIN users u ON a.users_id = u.id
            LEFT JOIN services s ON a.service_id = s.id
            LEFT JOIN staff st ON a.staff_id = st.id
            ORDER BY is_upcoming DESC, 
                     IF(is_upcoming = 1, appointment_datetime, NULL) ASC,
                     IF(is_upcoming = 0, appointment_datetime, NULL) DESC
            LIMIT 10";
} else {
    $sql = "SELECT a.id, 
                   u.$userNameCol AS user, 
                   s.$serviceNameCol AS service, 
                   'Not assigned' AS staff, 
                   a.appointment_date, 
                   a.appointment_time,
                   a.status,
                   a.payment_method,
                   a.payment_status,
                   CONCAT(a.appointment_date, ' ', a.appointment_time) AS appointment_datetime,
                   IF(CONCAT(a.appointment_date, ' ', a.appointment_time) >= NOW(), 1, 0) AS is_upcoming
            FROM appointments a
            LEFT JOIN users u ON a.users_id = u.id
            LEFT JOIN services s ON a.service_id = s.id
            ORDER BY is_upcoming DESC, 
                     IF(is_upcoming = 1, appointment_datetime, NULL) ASC,
                     IF(is_upcoming = 0, appointment_datetime, NULL) DESC
            LIMIT 10";
}
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recentAppointments[] = $row;
    }
}
// Get appointment status counts
$statusCounts = [
    'confirmed' => 0,
    'pending' => 0,
    'cancelled' => 0,
    'completed' => 0
];
$statusQuery = "SELECT status, COUNT(*) as count FROM appointments GROUP BY status";
$statusResult = $conn->query($statusQuery);
if ($statusResult) {
    while ($row = $statusResult->fetch_assoc()) {
        $status = strtolower($row['status']);
        if (isset($statusCounts[$status])) {
            $statusCounts[$status] = $row['count'];
        }
    }
}
// Get monthly revenue
$monthlyRevenue = 0;
$revenueQuery = "SELECT SUM(payment_amount) as total FROM appointments WHERE payment_status = 'paid' AND MONTH(appointment_date) = MONTH(CURRENT_DATE()) AND YEAR(appointment_date) = YEAR(CURRENT_DATE())";
$revenueResult = $conn->query($revenueQuery);
if ($revenueResult) {
    $revenueData = $revenueResult->fetch_assoc();
    $monthlyRevenue = $revenueData['total'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Serenity Spa</title>
    <link rel="stylesheet" href="panel.css">
    <link rel="stylesheet" href="panel.css">
    
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>🌸 Serenity Spa</h2>
                <p>Admin Panel</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="adminpanel.php" class="active"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
                <li><a href="user.php"><i class="fas fa-users"></i> <span>Manage Users</span></a></li>
                <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> <span>Appointments</span></a></li>
                <li><a href="add.php"><i class="fas fa-concierge-bell"></i> <span>Services</span></a></li>
                
                <li><a href="staff.php"><i class="fas fa-user-tie"></i> <span>Staff</span></a></li>
             
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> <span>Reports</span></a></li>
               
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
            </ul>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1>Dashboard</h1>
                <div class="admin-info">
                   
                    <span>Administrator</span>
                    <div class="dropdown">
                        <i class="fas fa-chevron-down"></i>
                        <div class="dropdown-content">
                            <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
                            <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-icon users">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $totalUsers; ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon appointments">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $totalAppointments; ?></h3>
                        <p>Total Appointments</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon services">
                        <i class="fas fa-concierge-bell"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $totalServices; ?></h3>
                        <p>Total Services</p>
                    </div>
                </div>
                
                <?php if ($staffTableExists): ?>
                <div class="stat-card">
                    <div class="stat-icon staff">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $totalStaff; ?></h3>
                        <p>Total Staff</p>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="stat-card">
                    <div class="stat-icon revenue">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Rs. <?php echo number_format($monthlyRevenue, 2); ?></h3>
                        <p>Monthly Revenue</p>
                    </div>
                </div>
            </div>
            
            <!-- Status Overview -->
            <div class="content-section">
                <div class="section-header">
                    <h2>Appointment Status Overview</h2>
                    <a href="appointments.php">View All</a>
                </div>
                <div class="section-content">
                    <div class="status-overview">
                        <div class="status-item confirmed">
                            <h3><?php echo $statusCounts['confirmed']; ?></h3>
                            <p>Confirmed</p>
                        </div>
                        <div class="status-item pending">
                            <h3><?php echo $statusCounts['pending']; ?></h3>
                            <p>Pending</p>
                        </div>
                        <div class="status-item cancelled">
                            <h3><?php echo $statusCounts['cancelled']; ?></h3>
                            <p>Cancelled</p>
                        </div>
                        <div class="status-item completed">
                            <h3><?php echo $statusCounts['completed']; ?></h3>
                            <p>Completed</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Payment Overview -->
            <div class="content-section">
                <div class="section-header">
                    <h2>Payment Methods Overview</h2>
                    <a href="reports.php">View Reports</a>
                </div>
                <div class="section-content">
                    <div class="payment-overview">
                        <div class="payment-item cashondelivery">
                            <h3><?php echo $paymentStats['cashondelivery']; ?></h3>
                            <p>Cash on Delivery</p>
                        </div>
                        <div class="payment-item phonepay">
                            <h3><?php echo $paymentStats['phonepay']; ?></h3>
                            <p>PhonePay</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Appointments -->
            <div class="content-section">
                <div class="section-header">
                    <h2>Recent Appointments</h2>
                    <a href="appointments.php">View All</a>
                </div>
                <div class="section-content">
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>User</th>
                                    <th>Service</th>
                                    <?php if ($staffTableExists): ?>
                                    <th>Staff</th>
                                    <?php endif; ?>
                                    <th>Date & Time</th>
                                    <th>Payment</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentAppointments)): ?>
                                    <tr>
                                        <td colspan="<?php echo $staffTableExists ? '7' : '6'; ?>" style="text-align: center; padding: 30px;">No appointments found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recentAppointments as $appointment): 
                                        // Determine if appointment is upcoming or past
                                        $isUpcoming = $appointment['is_upcoming'] == 1;
                                        $timeClass = $isUpcoming ? 'upcoming' : 'past';
                                        $timeLabel = $isUpcoming ? 'Upcoming' : 'Past';
                                    ?>
                                        <tr>
                                            <td><?php echo $appointment['id']; ?></td>
                                            <td><?php echo htmlspecialchars($appointment['user']); ?></td>
                                            <td><?php echo htmlspecialchars($appointment['service']); ?></td>
                                            <?php if ($staffTableExists): ?>
                                            <td><?php echo htmlspecialchars($appointment['staff']); ?></td>
                                            <?php endif; ?>
                                            <td>
                                                <div class="appointment-time">
                                                    <span class="time-label <?php echo $timeClass; ?>"><?php echo $timeLabel; ?></span>
                                                    <span class="time-value">
                                                        <?php 
                                                        $date = new DateTime($appointment['appointment_date']);
                                                        $time = new DateTime($appointment['appointment_time']);
                                                        echo $date->format('M j, Y') . ' ' . $time->format('g:i A');
                                                        ?>
                                                    </span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="payment-badge <?php echo $appointment['payment_method']; ?>">
                                                    <?php 
                                                    if ($appointment['payment_method'] === 'phonepay') {
                                                        echo '📱 PhonePay';
                                                    } else {
                                                        echo '💵 Cash';
                                                    }
                                                    ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="status-badge <?php echo strtolower($appointment['status']); ?>">
                                                    <?php echo ucfirst($appointment['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>