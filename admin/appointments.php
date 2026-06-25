<?php
session_start();
include('db.php');

// Simplified function to get name column
function getNameColumn($conn, $tableName) {
    $result = $conn->query("DESCRIBE $tableName");
    $columns = [];
    while ($row = $result->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
    
    // Common name columns to check
    $nameColumns = ['name', 'full_name', 'username', 'customer_name', 'first_name', 'last_name', 'email'];
    
    foreach ($nameColumns as $col) {
        if (in_array($col, $columns)) {
            return $col;
        }
    }
    
    // Fallback to first text column
    foreach ($columns as $col) {
        $type = $conn->query("SHOW COLUMNS FROM $tableName LIKE '$col'")->fetch_assoc()['Type'];
        if (strpos($type, 'varchar') !== false || strpos($type, 'text') !== false) {
            return $col;
        }
    }
    
    return 'id'; // Final fallback
}

// Get the actual column names
$userNameColumn = getNameColumn($conn, 'users');
$serviceNameColumn = getNameColumn($conn, 'services');

// Build the query with the correct column names
$sql = "SELECT 
            a.id,
            a.appointment_date,
            a.appointment_time,
            a.status,
            a.special_requests,
            u.$userNameColumn AS customer_name,
            s.$serviceNameColumn AS service_name
        FROM appointments a
        LEFT JOIN users u ON a.users_id = u.id
        LEFT JOIN services s ON a.service_id = s.id
        ORDER BY a.appointment_date DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Appointments</title>
  <!-- <link rel="stylesheet" href="appointment.css"> -->
   
</head>
<style>
    /* appointment.css */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Georgia', serif;
}

body {
    background-color: #fff;
    color: #333;
}

/* Navigation */
nav {
    background: linear-gradient(135deg, #8b4b6b 0%, #b8677a 100%);
    color: white;
    padding: 15px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 5px 15px rgba(139, 75, 107, 0.2);
    position: sticky;
    top: 0;
    z-index: 100;
}

.brand {
    font-size: 1.5rem;
    font-weight: bold;
    color: white;
    text-decoration: none;
}

.nav-menu {
    display: flex;
    list-style: none;
    gap: 15px;
}

.nav-menu a {
    color: white;
    text-decoration: none;
    padding: 8px 15px;
    border-radius: 20px;
    transition: all 0.3s ease;
    font-weight: 500;
}

.nav-menu a:hover, .nav-menu a.active {
    background: rgba(255, 255, 255, 0.2);
    transform: translateY(-2px);
}

.logout {
    background: rgba(231, 76, 60, 0.8) !important;
}

.logout:hover {
    background: rgba(231, 76, 60, 1) !important;
}

/* Main Content */
#content {
    padding: 20px;
    max-width: 1200px;
    margin: 0 auto;
}

.head-title {
    margin-bottom: 30px;
    padding-bottom: 15px;
    border-bottom: 1px solid #e8d5d5;
}

.head-title h1 {
    font-size: 2rem;
    color: #8b4b6b;
    font-weight: bold;
}

/* Table Styles */
.wrapper {
    background: white;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(139, 75, 107, 0.1);
    overflow: hidden;
    border: 2px solid #f8e8e8;
    margin-bottom: 30px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

thead {
    background: linear-gradient(135deg, #8b4b6b 0%, #b8677a 100%);
    color: white;
}

th, td {
    padding: 15px;
    text-align: left;
}

th {
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-size: 14px;
}

tbody tr {
    border-bottom: 1px solid #e8d5d5;
}

tbody tr:nth-child(even) {
    background: linear-gradient(135deg, #f8e8e8 0%, #fff 100%);
}

tbody tr:hover {
    background: linear-gradient(135deg, #f8e8e8 0%, #e8d5d5 100%);
    transform: translateY(-2px);
    transition: all 0.3s ease;
}

/* Status Badges */
.status {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-block;
}

.status.confirmed {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
    border: 1px solid #c3e6cb;
}

.status.pending {
    background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
    color: #856404;
    border: 1px solid #ffeaa7;
}

.status.cancelled {
    background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.time-badge {
    background: linear-gradient(135deg, #8b4b6b 0%, #b8677a 100%);
    color: white;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 500;
}

/* Action Buttons */
.actions {
    display: flex;
    gap: 10px;
}

.btn {
    padding: 8px 15px;
    border-radius: 20px;
    text-decoration: none;
    color: white;
    font-size: 0.85rem;
    display: inline-block;
    transition: all 0.3s ease;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.btn-edit {
    background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
}

.btn-edit:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
}

.btn-delete {
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
}

.btn-delete:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(231, 76, 60, 0.3);
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 40px;
    color: #8b4b6b;
    font-style: italic;
    font-size: 1.1rem;
}

/* Mobile Menu */
.menu-toggle {
    display: none;
    background: none;
    border: none;
    color: white;
    font-size: 1.5rem;
    cursor: pointer;
}

/* Responsive Design */
@media (max-width: 768px) {
    .menu-toggle {
        display: block;
    }
    
    .nav-menu {
        display: none;
        position: absolute;
        top: 60px;
        left: 0;
        width: 100%;
        background: linear-gradient(135deg, #8b4b6b 0%, #b8677a 100%);
        flex-direction: column;
        padding: 15px;
        box-shadow: 0 5px 15px rgba(139, 75, 107, 0.2);
        z-index: 50;
    }
    
    .nav-menu.active {
        display: flex;
    }
    
    .wrapper {
        overflow-x: auto;
    }
    
    table {
        min-width: 600px;
    }
    
    .head-title h1 {
        font-size: 1.8rem;
    }
    
    .actions {
        flex-direction: column;
        gap: 5px;
    }
    
    .btn {
        width: 100%;
        text-align: center;
    }
}

/* Animations */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.wrapper {
    animation: fadeIn 0.6s ease-out;
}

tbody tr {
    animation: fadeIn 0.8s ease-out;
}

tbody tr:nth-child(1) { animation-delay: 0.1s; }
tbody tr:nth-child(2) { animation-delay: 0.2s; }
tbody tr:nth-child(3) { animation-delay: 0.3s; }
tbody tr:nth-child(4) { animation-delay: 0.4s; }
tbody tr:nth-child(5) { animation-delay: 0.5s; }
    </style>
<body>
    <nav>
        <a href="adminpanel.php" class="brand">Spa Admin</a>
        <button class="menu-toggle" id="menuToggle">☰</button>
        <ul class="nav-menu" id="navMenu">
            <li><a href="adminpanel.php">Dashboard</a></li>
            <li><a href="add.php">Add Service</a></li>
            <li><a href="view.php" class="active">View Appointments</a></li>
            <li><a href="user.php">Customers</a></li>
            <li><a href="../logout.php" class="logout">Logout</a></li>
        </ul>
    </nav>
    
    <section id="content">
        <main>
            <div class="head-title">
                <h1>All Appointments</h1>
            </div>
            
            <div class="wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result->num_rows > 0) {
                            $sn = 1;
                            while ($row = $result->fetch_assoc()) {
                                $statusClass = '';
                                if(strtolower($row['status']) == 'confirmed') {
                                    $statusClass = 'confirmed';
                                } elseif(strtolower($row['status']) == 'pending') {
                                    $statusClass = 'pending';
                                } elseif(strtolower($row['status']) == 'cancelled') {
                                    $statusClass = 'cancelled';
                                }
                                
                                echo "<tr>
                                    <td>{$sn}</td>
                                    <td>" . htmlspecialchars($row['customer_name'] ?? 'Unknown') . "</td>
                                    <td>" . htmlspecialchars($row['service_name'] ?? 'Unknown Service') . "</td>
                                    <td>" . date('M j, Y', strtotime($row['appointment_date'])) . "</td>
                                    <td><span class='time-badge'>" . date('g:i A', strtotime($row['appointment_time'])) . "</span></td>
                                    <td><span class='status {$statusClass}'>" . ucfirst($row['status']) . "</span></td>
                                    <td>
                                        <div class='actions'>
                                            <a href='edit-appointment.php?id={$row['id']}' class='btn btn-edit'>Edit</a>
                                            <a href='delete-appointment.php?id={$row['id']}' class='btn btn-delete' onclick='return confirm(\"Are you sure?\")'>Delete</a>
                                        </div>
                                    </td>
                                </tr>";
                                $sn++;
                            }
                        } else {
                            echo "<tr>
                                <td colspan='7' class='empty-state'>
                                    <p>No appointments found</p>
                                </td>
                            </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </main>
    </section>

    <script>
        // Mobile menu toggle
        document.getElementById('menuToggle').addEventListener('click', function() {
            document.getElementById('navMenu').classList.toggle('active');
        });
    </script>
</body>
</html>