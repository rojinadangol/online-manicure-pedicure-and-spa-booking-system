<?php
// appointments.php
session_start();
// Database connection
include("../db.php");

// Check if user is logged in
$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : (isset($_SESSION['users_id']) ? intval($_SESSION['users_id']) : 0);
if (empty($user_id)) {
    header("Location: login.php");
    exit();
}

// Handle appointment actions
$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $appointment_id = $_POST['appointment_id'] ?? 0;
    
    switch ($action) {
        case 'cancel':
            $update_query = "UPDATE appointments SET status = 'cancelled' WHERE id = $appointment_id AND users_id = $user_id";
            if (mysqli_query($conn, $update_query)) {
                $message = "Appointment cancelled successfully.";
            } else {
                $message = "Error cancelling appointment: " . mysqli_error($conn);
            }
            break;
            
        case 'reschedule':
            $message = "Please contact us to reschedule your appointment.";
            break;
    }
}

// Get user's appointments
// Check table structure to get correct column names
$services_columns = [];
$services_result = mysqli_query($conn, "DESCRIBE services");
if ($services_result) {
    while ($row = mysqli_fetch_assoc($services_result)) {
        $services_columns[] = $row['Field'];
    }
}

// Determine the correct column names for services
$service_name_col = in_array('service_name', $services_columns) ? 'service_name' : 
                   (in_array('name', $services_columns) ? 'name' : 
                   (in_array('title', $services_columns) ? 'title' : 'service_name'));

$service_price_col = in_array('price', $services_columns) ? 'price' : 'service_price';

// Check if special_requests column exists in appointments
$check_column = mysqli_query($conn, "SHOW COLUMNS FROM appointments LIKE 'special_requests'");
$has_special_requests = $check_column && mysqli_num_rows($check_column) > 0;

// Check if payment_method column exists in appointments
$check_payment_column = mysqli_query($conn, "SHOW COLUMNS FROM appointments LIKE 'payment_method'");
$has_payment_method = $check_payment_column && mysqli_num_rows($check_payment_column) > 0;

// Build the base query
$appointments_query = "SELECT a.id, a.appointment_date, a.appointment_time, a.status, ";

// Add service name column
$appointments_query .= "s.$service_name_col as service_name, ";

// Add service price column
$appointments_query .= "s.$service_price_col as price, ";

// Add duration column if it exists
if (in_array('duration', $services_columns)) {
    $appointments_query .= "s.duration as duration, ";
} elseif (in_array('service_duration', $services_columns)) {
    $appointments_query .= "s.service_duration as duration, ";
} else {
    $appointments_query .= "'N/A' as duration, ";
}

// Add service ID
$appointments_query .= "s.id as service_id, ";

// Add special requests if column exists
if ($has_special_requests) {
    $appointments_query .= "a.special_requests as notes, ";
} else {
    $appointments_query .= "'' as notes, ";
}

// Add payment method if column exists
if ($has_payment_method) {
    $appointments_query .= "a.payment_method ";
} else {
    $appointments_query .= "'cashondelivery' as payment_method ";
}

// Add FROM and JOIN clauses
$appointments_query .= "FROM appointments a 
                        JOIN services s ON a.service_id = s.id 
                        WHERE a.users_id = $user_id 
                        ORDER BY a.appointment_date DESC, a.appointment_time DESC";

$appointments_result = mysqli_query($conn, $appointments_query);
$appointments = [];

if ($appointments_result) {
    while ($row = mysqli_fetch_assoc($appointments_result)) {
        $appointments[] = $row;
    }
}

// Check if we have a confirmation message from booking
if (isset($_GET['confirmed']) && $_GET['confirmed'] == 1) {
    $message = "Your appointment has been confirmed!";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>the booking room - My Appointments</title>
    <link rel="stylesheet" href="appointment.css">
    <style>
        .appointments-container {
            margin: 20px 0;
        }
        
        .appointment-item {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 20px;
            transition: transform 0.3s;
        }
        
        .appointment-item:hover {
            transform: translateY(-5px);
        }
        
        .appointment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .appointment-date {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }
        
        .appointment-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-confirmed {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .status-completed {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        
        .appointment-service {
            font-size: 20px;
            margin-bottom: 10px;
            color: #764ba2;
        }
        
        .appointment-details {
            color: #666;
            margin-bottom: 15px;
        }
        
        .payment-method {
            display: inline-block;
            margin-left: 10px;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
            background-color: #e9ecef;
            color: #495057;
        }
        
        .appointment-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-reschedule {
            background-color: #17a2b8;
            color: white;
        }
        
        .btn-reschedule:hover {
            background-color: #138496;
        }
        
        .btn-cancel {
            background-color: #dc3545;
            color: white;
        }
        
        .btn-cancel:hover {
            background-color: #c82333;
        }
        
        .btn-large {
            background-color: #764ba2;
            color: white;
            padding: 15px 30px;
            font-size: 16px;
            border-radius: 30px;
            display: inline-block;
            margin-top: 20px;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .btn-large:hover {
            background-color: #667eea;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .no-appointments {
            text-align: center;
            padding: 40px;
            background: #f8f9fa;
            border-radius: 10px;
            color: #666;
            font-size: 18px;
        }
        
        .message {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .book-new {
            text-align: center;
            margin-top: 30px;
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <h1>🌸Serenity Spa </h1>
            <p>Your gateway to relaxation and beauty</p>
            <nav>
                <ul>
                    <li><a href="userdashboard.php">Home</a></li>
                    <li><a href="service.php">Services</a></li>
                    <li><a href="bookappointment.php">Book Now</a></li>
                    <li><a href="appointment.php" class="active">My Appointments</a></li>
                    <li><a href="profile.php">Profile</a></li>
                </ul>
            </nav>
        </div>
    </header>
    <main>
        <div class="container">
            <h2 class="category-title">📋 My Appointments</h2>
            
            <?php if (!empty($message)): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <div class="appointments-container">
                <div id="appointmentsList">
                    <?php if (empty($appointments)): ?>
                        <div class="no-appointments">
                            You have no appointments scheduled.
                        </div>
                    <?php else: ?>
                        <?php foreach ($appointments as $appointment): ?>
                        <div class="appointment-item">
                            <div class="appointment-header">
                                <div class="appointment-date">
                                    <?php 
                                    $date = new DateTime($appointment['appointment_date']);
                                    $time = new DateTime($appointment['appointment_time']);
                                    echo $date->format('F j, Y') . ' at ' . $time->format('g:i A');
                                    ?>
                                </div>
                                <span class="appointment-status status-<?php echo $appointment['status']; ?>">
                                    <?php echo ucfirst($appointment['status']); ?>
                                </span>
                            </div>
                            <div class="appointment-service">
                                <?php 
                                // Add service icons
                                $icon = '💅';
                                if (strpos(strtolower($appointment['service_name']), 'pedicure') !== false) $icon = '🦶';
                                elseif (strpos(strtolower($appointment['service_name']), 'spa') !== false) $icon = '🧘‍♀️';
                                elseif (strpos(strtolower($appointment['service_name']), 'premium') !== false) $icon = '💎';
                                
                                echo $icon . ' ' . htmlspecialchars($appointment['service_name']);
                                ?>
                                
                                <?php if (isset($appointment['payment_method'])): ?>
                                <span class="payment-method">
                                    <?php 
                                    if ($appointment['payment_method'] === 'phonepay') {
                                        echo '📱 PhonePay';
                                    } else {
                                        echo '💵 Cash on Delivery';
                                    }
                                    ?>
                                </span>
                                <?php endif; ?>
                            </div>
                            <div class="appointment-details">
                                Duration: <?php echo htmlspecialchars($appointment['duration'] ?? 'N/A'); ?> minutes | 
                                Price: Rs. <?php echo number_format($appointment['price'] ?? 0, 2); ?>
                                <?php if (!empty($appointment['notes'])): ?>
                                <br>Notes: <?php echo htmlspecialchars($appointment['notes']); ?>
                                <?php endif; ?>
                            </div>
                            <div class="appointment-actions">
                                <?php if ($appointment['status'] !== 'cancelled' && $appointment['status'] !== 'completed'): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="reschedule">
                                        <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                        <button type="submit" class="btn btn-reschedule">Reschedule</button>
                                    </form>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to cancel this appointment?')">
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                        <button type="submit" class="btn btn-cancel">Cancel</button>
                                    </form>
                                <?php else: ?>
                                    <a href="bookappointment.php?service_id=<?php echo $appointment['service_id']; ?>" class="btn btn-reschedule">Book Again</a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="book-new">
                <a href="bookappointment.php" class="btn-large">Book New Appointment</a>
            </div>
        </div>
    </main>
    <footer>
        <div class="container">
            <p>&copy; 2024 Serenity Spa. All rights reserved.</p>
        </div>
    </footer>
    <script>
        // Auto-hide message after 5 seconds
        <?php if (!empty($message)): ?>
        setTimeout(function() {
            const messageDiv = document.querySelector('.message');
            if (messageDiv) {
                messageDiv.style.display = 'none';
            }
        }, 5000);
        <?php endif; ?>
    </script>
</body>
</html>