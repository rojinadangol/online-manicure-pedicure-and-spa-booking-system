<?php
session_start();
include("../db.php");

// Check if user is logged in
$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : (isset($_SESSION['users_id']) ? intval($_SESSION['users_id']) : 0);
if (empty($user_id)) {
    header("Location: login.php");
    exit();
}

// Get booking ID from URL parameter
$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;

// Initialize booking details
$booking_details = null;
$error = null;

// Try to get booking details from session first (for immediate redirects)
if (isset($_SESSION['booking_confirmed']) && isset($_SESSION['booking_details'])) {
    $booking_details = $_SESSION['booking_details'];
    // Clear the session data after use
    unset($_SESSION['booking_confirmed']);
    unset($_SESSION['booking_details']);
}

// If no session data, fetch from database using booking_id
if (!$booking_details && $booking_id > 0) {
    // First check if special_requests column exists
    $check_column = mysqli_query($conn, "SHOW COLUMNS FROM appointments LIKE 'special_requests'");
    $has_special_requests = mysqli_num_rows($check_column) > 0;
    
    // Check services table structure to get correct column names
    $services_columns = [];
    $services_result = mysqli_query($conn, "DESCRIBE services");
    while ($row = mysqli_fetch_assoc($services_result)) {
        $services_columns[] = $row['Field'];
    }
    
    // Determine the correct column names for services
    $service_name_col = in_array('service_name', $services_columns) ? 'service_name' : 
                       (in_array('name', $services_columns) ? 'name' : 
                       (in_array('title', $services_columns) ? 'title' : 'service_name'));
    
    $service_price_col = in_array('price', $services_columns) ? 'price' : 'service_price';
    $service_duration_col = in_array('duration', $services_columns) ? 'duration' : 'service_duration';
    
    // Check users table structure to get correct column names
    $users_columns = [];
    $users_result = mysqli_query($conn, "DESCRIBE users");
    while ($row = mysqli_fetch_assoc($users_result)) {
        $users_columns[] = $row['Field'];
    }
    
    // Determine the correct column names for users
    $user_name_col = in_array('name', $users_columns) ? 'name' : 
                    (in_array('username', $users_columns) ? 'username' : 
                    (in_array('full_name', $users_columns) ? 'full_name' : 'name'));
    
    $user_email_col = in_array('email', $users_columns) ? 'email' : 'user_email';
    
    if ($has_special_requests) {
        $booking_query = "SELECT 
            a.id as booking_id,
            a.appointment_date,
            a.appointment_time,
            a.special_requests,
            a.status,
            a.created_at,
            s.$service_name_col as service_name,
            s.$service_price_col as service_price,
         
            u.$user_name_col as customer_name,
            u.$user_email_col as customer_email
        FROM appointments a
        JOIN services s ON a.service_id = s.id
        JOIN users u ON a.users_id = u.id
        WHERE a.id = $booking_id AND a.users_id = $user_id";
    } else {
        $booking_query = "SELECT 
            a.id as booking_id,
            a.appointment_date,
            a.appointment_time,
            a.status,
            a.created_at,
            s.$service_name_col as service_name,
            s.$service_price_col as service_price,
           
            u.$user_name_col as customer_name,
            u.$user_email_col as customer_email
        FROM appointments a
        JOIN services s ON a.service_id = s.id
        JOIN users u ON a.users_id = u.id
        WHERE a.id = $booking_id AND a.users_id = $user_id";
    }
    
    $booking_result = mysqli_query($conn, $booking_query);
    
    if ($booking_result && mysqli_num_rows($booking_result) > 0) {
        $row = mysqli_fetch_assoc($booking_result);
        $booking_details = [
            'booking_id' => $row['booking_id'],
            'service_name' => $row['service_name'],
            'service_price' => $row['service_price'],
            
            'appointment_date' => $row['appointment_date'],
            'appointment_time' => $row['appointment_time'],
            'special_requests' => $has_special_requests && isset($row['special_requests']) ? $row['special_requests'] : '',
            'status' => $row['status'],
            'customer_name' => $row['customer_name'],
            'customer_email' => $row['customer_email'],
            'booking_time' => $row['created_at']
        ];
    } else {
        $error = "Booking not found or you don't have permission to view this booking.";
    }
}

// If still no booking details, show error
if (!$booking_details && !$error) {
    $error = "No booking information available.";
}

// Handle confirmation action - redirect to appoint.php
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_booking']) && $booking_details) {
    // Update booking status to confirmed (if it wasn't already)
    $update_query = "UPDATE appointments SET status = 'confirmed' WHERE id = " . $booking_details['booking_id'] . " AND users_id = $user_id";
    
    if (mysqli_query($conn, $update_query)) {
        // Redirect to appoint.php instead of myappointment.php
        header("Location: appointment.php?confirmed=1");
        exit();
    } else {
        $error = "Error confirming booking: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Confirmation - LuxeNail Spa</title>
    <link rel="stylesheet" href="userstyle.css">
    <style>
        .confirmation-container {
            max-width: 700px;
            margin: 40px auto;
            padding: 30px;
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .confirmation-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .confirmation-header .success-icon {
            font-size: 4rem;
            color: #28a745;
            margin-bottom: 15px;
        }
        
        .confirmation-header h1 {
            color: #28a745;
            margin-bottom: 10px;
        }
        
        .confirmation-header p {
            color: #666;
            font-size: 16px;
        }
        
        .booking-details {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            border-left: 5px solid #28a745;
        }
        
        .booking-details h3 {
            color: #444;
            margin-bottom: 20px;
            font-size: 18px;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            font-weight: 600;
            color: #495057;
            flex: 1;
        }
        
        .detail-value {
            color: #212529;
            flex: 2;
            text-align: right;
        }
        
        .detail-value.price {
            font-size: 18px;
            font-weight: bold;
            color: #764ba2;
        }
        
        .detail-value.status {
            background-color: #28a745;
            color: white;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 12px;
            text-transform: uppercase;
        }
        
        .booking-id {
            text-align: center;
            background-color: #e9ecef;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .booking-id strong {
            color: #764ba2;
            font-size: 18px;
        }
        
        .special-requests {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
        }
        
        .special-requests h4 {
            color: #856404;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .special-requests p {
            color: #856404;
            margin: 0;
            font-style: italic;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn-primary {
            background-color: #764ba2;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 30px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            flex: 1;
            text-decoration: none;
            text-align: center;
            display: inline-block;
        }
        
        .btn-primary:hover {
            background-color: #667eea;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .btn-secondary {
            background-color: #6c757d;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 30px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            flex: 1;
            text-decoration: none;
            text-align: center;
            display: inline-block;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .error-message {
            background-color: #ffebee;
            color: #c62828;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .next-steps {
            background-color: #e3f2fd;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }
        
        .next-steps h4 {
            color: #1976d2;
            margin-bottom: 15px;
        }
        
        .next-steps ul {
            color: #1976d2;
            margin: 0;
            padding-left: 20px;
        }
        
        .next-steps li {
            margin-bottom: 8px;
        }
        
        @media (max-width: 768px) {
            .confirmation-container {
                margin: 20px;
                padding: 20px;
            }
            
            .detail-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }
            
            .detail-value {
                text-align: left;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Appointment Confirmation</h1>
            <nav>
                <a href="userdashboard.php" style="color: white; margin-right: 20px;">← Dashboard</a>
                <a href="appointment.php" style="color: white; margin-right: 20px;">My Appointments</a>
            </nav>
        </header>
        
        <div class="confirmation-container">
            <?php if ($error): ?>
                <div class="error-message">
                    <h3>Error</h3>
                    <p><?php echo htmlspecialchars($error); ?></p>
                    <div style="margin-top: 20px;">
                        <a href="userdashboard.php" class="btn-primary">Back to Dashboard</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="confirmation-header">
                    <div class="success-icon">✓</div>
                    <h1>Booking Confirmed!</h1>
                    <p>Your appointment has been successfully booked</p>
                </div>
                
                <div class="booking-id">
                    <strong>Booking ID: #<?php echo $booking_details['booking_id']; ?></strong>
                </div>
                
                <div class="booking-details">
                    <h3>Appointment Details</h3>
                    
                    <div class="detail-row">
                        <span class="detail-label">Service:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($booking_details['service_name']); ?></span>
                    </div>
                    
                    <div class="detail-row">
                        <span class="detail-label">Date:</span>
                        <span class="detail-value">
                            <?php 
                            $date = new DateTime($booking_details['appointment_date']);
                            echo $date->format('l, F j, Y'); 
                            ?>
                        </span>
                    </div>
                    
                    <div class="detail-row">
                        <span class="detail-label">Time:</span>
                        <span class="detail-value">
                            <?php 
                            $time = new DateTime($booking_details['appointment_time']);
                            echo $time->format('g:i A'); 
                            ?>
                        </span>
                    </div>
                    
                    <?php if (isset($booking_details['service_duration']) && $booking_details['service_duration']): ?>
                    <div class="detail-row">
                        <span class="detail-label">Duration:</span>
                        <span class="detail-value"><?php echo $booking_details['service_duration']; ?> minutes</span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="detail-row">
                        <span class="detail-label">Status:</span>
                        <span class="detail-value status"><?php echo strtoupper($booking_details['status']); ?></span>
                    </div>
                    
                    <div class="detail-row">
                        <span class="detail-label">Total Price:</span>
                        <span class="detail-value price">Rs. <?php echo number_format($booking_details['service_price'], 2); ?></span>
                    </div>
                    
                    <?php if (!empty($booking_details['special_requests'])): ?>
                    <div class="special-requests">
                        <h4>Special Requests:</h4>
                        <p><?php echo htmlspecialchars($booking_details['special_requests']); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="next-steps">
                    <h4>What's Next?</h4>
                    <ul>
                        <li>You will receive a confirmation email shortly</li>
                        <li>Please arrive 10 minutes before your appointment time</li>
                        <li>You can reschedule or cancel your appointment from "My Appointments"</li>
                        <li>Contact us if you have any questions</li>
                    </ul>
                </div>
                
                <form method="post" class="action-buttons">
                    <input type="hidden" name="confirm_booking" value="1">
                    <button type="submit" class="btn-primary">View My Appointments</button>
                    <a href="userdashboard.php" class="btn-secondary">Back to Dashboard</a>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>