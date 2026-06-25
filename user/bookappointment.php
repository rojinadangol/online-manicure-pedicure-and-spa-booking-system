<?php
session_start();
include("../db.php");
// Check if service data is submitted from services page
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['service_id']) && !isset($_POST['book_appointment'])) {
    // Store service data in session
    $_SESSION['selected_service'] = [
        'id' => $_POST['service_id'],
        'name' => $_POST['service_name'],
        'price' => $_POST['service_price']
    ];
    
    // Redirect to prevent form resubmission
    header('Location: bookappointment.php');
    exit();
}
// Get selected service from session
$selected_service = isset($_SESSION['selected_service']) ? $_SESSION['selected_service'] : null;
// Handle form submission for booking
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_appointment'])) {
    // Get form data with default values if not set
    $service_id = isset($_POST['service_id']) ? $_POST['service_id'] : '';
    $appointment_date = isset($_POST['appointment_date']) ? $_POST['appointment_date'] : '';
    $appointment_time = isset($_POST['appointment_time']) ? $_POST['appointment_time'] : '';
    $special_requests = isset($_POST['special_requests']) ? $_POST['special_requests'] : '';
    $payment_method = isset($_POST['payment_method']) ? $_POST['payment_method'] : 'cashondelivery'; // Default to cash on delivery
    
    // Fix: Use the correct session key for user ID
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : (isset($_SESSION['users_id']) ? $_SESSION['users_id'] : '');
    
    // Validate required fields
    if (empty($user_id) || empty($service_id) || empty($appointment_date) || empty($appointment_time)) {
        $error = "Please fill in all required fields and make sure you are logged in.";
    } else {
        // Validate time constraints
        $current_date = date('Y-m-d');
        $current_time = date('H:i');
        $min_time = '08:00';
        $max_time = '18:00';
        
        // Check if time is within business hours
        if ($appointment_time < $min_time || $appointment_time > $max_time) {
            $error = "Appointment time must be between 8:00 AM and 6:00 PM.";
        } 
        // Check if date is today and time is in the past
        elseif ($appointment_date == $current_date && $appointment_time < $current_time) {
            $error = "Appointment time cannot be in the past. Please select a future time.";
        } else {
            // Check if special_requests column exists in the table
            $check_column = mysqli_query($conn, "SHOW COLUMNS FROM appointments LIKE 'special_requests'");
            $column_exists = mysqli_num_rows($check_column) > 0;
            
            // Check if payment_method column exists, if not create it
            $check_payment_column = mysqli_query($conn, "SHOW COLUMNS FROM appointments LIKE 'payment_method'");
            $payment_column_exists = mysqli_num_rows($check_payment_column) > 0;
            
            if (!$payment_column_exists) {
                // Add payment_method column to appointment table
                $alter_query = "ALTER TABLE appointments ADD COLUMN payment_method VARCHAR(50) NOT NULL DEFAULT 'cashondelivery'";
                mysqli_query($conn, $alter_query);
            }
            
            if ($column_exists) {
                // Insert booking into database with special_requests and payment_method
                $insert_sql = "INSERT INTO appointments (users_id, service_id, appointment_date, appointment_time, special_requests, payment_method, status) 
                               VALUES ('$user_id', '$service_id', '$appointment_date', '$appointment_time', '$special_requests', '$payment_method', 'confirmed')";
            } else {
                // Insert booking into database without special_requests but with payment_method
                $insert_sql = "INSERT INTO appointments (users_id, service_id, appointment_date, appointment_time, payment_method, status) 
                               VALUES ('$user_id', '$service_id', '$appointment_date', '$appointment_time', '$payment_method', 'confirmed')";
            }
            
            if (mysqli_query($conn, $insert_sql)) {
                $booking_id = mysqli_insert_id($conn);
                
                // Clear selected service from session
                unset($_SESSION['selected_service']);
                
                // Redirect to confirmation page
                header("Location: confirmation.php?booking_id=$booking_id");
                exit();
            } else {
                $error = "Error: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - LuxeNail Spa</title>
    
    <style>
        /* Header Styles */
        header {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        header .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        header h1 {
            font-size: 28px;
            font-weight: 700;
            margin: 0;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        header nav a {
            color: white;
            text-decoration: none;
            font-weight: 600;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 30px;
            transition: all 0.3s;
        }

        header nav a:hover {
            background-color: rgba(255,255,255,0.2);
            transform: translateY(-2px);
        }

        /* Body and Container Styles */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            color: #333;
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Booking Container Styles */
        .booking-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 30px;
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .booking-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .booking-header h1 {
            color: #764ba2;
            margin-bottom: 10px;
        }

        .selected-service {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            border-left: 5px solid #764ba2;
        }

        .selected-service h3 {
            color: #764ba2;
            margin-bottom: 10px;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #444;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #764ba2;
            box-shadow: 0 0 0 3px rgba(118, 75, 162, 0.1);
        }

        /* Payment Options */
        .payment-options {
            display: flex;
            gap: 20px;
            margin-top: 10px;
        }

        .payment-option {
            flex: 1;
            border: 2px solid #ddd;
            border-radius: 10px;
            padding: 15px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }

        .payment-option:hover {
            border-color: #764ba2;
            transform: translateY(-2px);
        }

        .payment-option.selected {
            border-color: #764ba2;
            background-color: #f3f0f7;
        }

        .payment-option input[type="radio"] {
            display: none;
        }

        .payment-option-icon {
            font-size: 30px;
            margin-bottom: 10px;
        }

        .payment-option-title {
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
        }

        .payment-option-desc {
            font-size: 14px;
            color: #666;
        }

        /* Button Styles */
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
            display: block;
            width: 100%;
            margin-top: 20px;
        }

        .btn-primary:hover {
            background-color: #667eea;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        /* Error Message */
        .error-message {
            background-color: #ffebee;
            color: #c62828;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
            border-left: 4px solid #c62828;
        }

        /* Booking Summary */
        .booking-summary {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 30px;
            border: 1px solid #eee;
        }

        .booking-summary h3 {
            color: #444;
            margin-bottom: 15px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .summary-row.total {
            font-weight: bold;
            font-size: 18px;
            color: #764ba2;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
        }

        /* Real-time Clock */
        .real-time-clock {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
            color: white;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 30px;
            font-size: 18px;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(118, 75, 162, 0.2);
        }

        /* Time Hint */
        .time-hint {
            font-size: 14px;
            color: #666;
            margin-top: 5px;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            header h1 {
                font-size: 22px;
            }
            
            header nav a {
                font-size: 14px;
                padding: 6px 12px;
            }
            
            .booking-container {
                margin: 20px;
                padding: 20px;
            }
            
            .payment-options {
                flex-direction: column;
            }
            
            .booking-summary {
                padding: 15px;
            }
            
            .summary-row {
                flex-direction: column;
                gap: 5px;
            }
            
            .summary-row.total {
                flex-direction: row;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <h1>Book Appointment</h1>
            <nav>
                <a href="userdashboard.php">
                    <span>←</span> Back to Dashboard
                </a>
            </nav>
        </div>
    </header>
    
    <div class="container">
        <div class="booking-container">
            <div class="booking-header">
                <h1>Book Your Appointment</h1>
                <p>Fill in the details below to complete your booking</p>
            </div>
            
            <!-- Real-time date and time display -->
            <div class="real-time-clock">
                <div id="current-date"></div>
                <div id="current-time"></div>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($selected_service): ?>
                <div class="selected-service">
                    <h3>Selected Service</h3>
                    <p><strong><?php echo htmlspecialchars($selected_service['name']); ?></strong> - Rs. <?php echo htmlspecialchars($selected_service['price']); ?></p>
                </div>
                
                <form method="post" action="bookappointment.php" id="appointment-form">
                    <input type="hidden" name="service_id" value="<?php echo $selected_service['id']; ?>">
                    <input type="hidden" name="book_appointment" value="1">
                    
                    <div class="form-group">
                        <label for="appointment_date">Preferred Date</label>
                        <input type="date" id="appointment_date" name="appointment_date" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="appointment_time">Preferred Time</label>
                        <input type="time" id="appointment_time" name="appointment_time" class="form-control" min="08:00" max="18:00" required>
                        <div class="time-hint">Business hours: 8:00 AM - 6:00 PM</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="special_requests">Special Requests</label>
                        <textarea id="special_requests" name="special_requests" class="form-control" rows="4" placeholder="Any special requirements or preferences..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Payment Method</label>
                        <div class="payment-options">
                            <div class="payment-option selected" onclick="selectPayment('cashondelivery')">
                                <input type="radio" name="payment_method" value="cashondelivery" checked>
                                <div class="payment-option-icon">💵</div>
                                <div class="payment-option-title">Cash on Delivery</div>
                                <div class="payment-option-desc">Pay when you arrive</div>
                            </div>
                            
                            <div class="payment-option" onclick="selectPayment('phonepay')">
                                <input type="radio" name="payment_method" value="phonepay">
                                <div class="payment-option-icon">📱</div>
                                <div class="payment-option-title">PhonePay</div>
                                <div class="payment-option-desc">Pay using PhonePay</div>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-primary">Book Appointment</button>
                </form>
                
                <div class="booking-summary">
                    <h3>Booking Summary</h3>
                    <div class="summary-row">
                        <span>Service:</span>
                        <span><?php echo htmlspecialchars($selected_service['name']); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Date:</span>
                        <span id="summary_date">Not selected</span>
                    </div>
                    <div class="summary-row">
                        <span>Time:</span>
                        <span id="summary_time">Not selected</span>
                    </div>
                    <div class="summary-row">
                        <span>Payment Method:</span>
                        <span id="summary_payment">Cash on Delivery</span>
                    </div>
                    <div class="summary-row total">
                        <span>Total:</span>
                        <span>Rs. <?php echo htmlspecialchars($selected_service['price']); ?></span>
                    </div>
                </div>
            <?php else: ?>
                <div class="error-message">
                    <p>No service selected. Please select a service from the services page.</p>
                    <a href="service.php" class="btn-primary" style="margin-top: 15px; display: inline-block; width: auto;">Browse Services</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Real-time clock functionality
        function updateDateTime() {
            const now = new Date();
            
            // Format date
            const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            const formattedDate = now.toLocaleDateString(undefined, dateOptions);
            document.getElementById('current-date').textContent = formattedDate;
            
            // Format time
            const timeOptions = { hour: '2-digit', minute: '2-digit', second: '2-digit' };
            const formattedTime = now.toLocaleTimeString(undefined, timeOptions);
            document.getElementById('current-time').textContent = formattedTime;
        }
        
        // Update immediately and then every second
        updateDateTime();
        setInterval(updateDateTime, 1000);
        
        // Set minimum date to today
        document.addEventListener('DOMContentLoaded', function() {
            const dateInput = document.getElementById('appointment_date');
            const timeInput = document.getElementById('appointment_time');
            const form = document.getElementById('appointment-form');
            
            // Set minimum date to today
            const today = new Date().toISOString().split('T')[0];
            dateInput.min = today;
            
            // Set default date to today
            dateInput.value = today;
            
            // Set default time to current time + 1 hour (to allow preparation time)
            const now = new Date();
            now.setHours(now.getHours() + 1);
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const defaultTime = `${hours}:${minutes}`;
            
            // Check if default time is within business hours
            if (defaultTime >= '08:00' && defaultTime <= '18:00') {
                timeInput.value = defaultTime;
            } else {
                // If current time + 1 hour is outside business hours, set to 9 AM
                timeInput.value = '09:00';
            }
            
            // Trigger change events to update the summary
            dateInput.dispatchEvent(new Event('change'));
            timeInput.dispatchEvent(new Event('change'));
            
            // Add form validation
            form.addEventListener('submit', function(event) {
                const selectedDate = dateInput.value;
                const selectedTime = timeInput.value;
                const currentDate = new Date().toISOString().split('T')[0];
                const currentTime = new Date().toTimeString().substring(0, 5);
                
                // Check if time is within business hours
                if (selectedTime < '08:00' || selectedTime > '18:00') {
                    event.preventDefault();
                    alert('Appointment time must be between 8:00 AM and 6:00 PM.');
                    return;
                }
                
                // Check if date is today and time is in the past
                if (selectedDate === currentDate && selectedTime < currentTime) {
                    event.preventDefault();
                    alert('Appointment time cannot be in the past. Please select a future time.');
                    return;
                }
            });
            
            // Update time constraints when date changes
            dateInput.addEventListener('change', function() {
                const selectedDate = this.value;
                const currentDate = new Date().toISOString().split('T')[0];
                const currentTime = new Date().toTimeString().substring(0, 5);
                
                if (selectedDate === currentDate) {
                    // If today, set minimum time to current time + 1 hour
                    const now = new Date();
                    now.setHours(now.getHours() + 1);
                    const minHours = String(now.getHours()).padStart(2, '0');
                    const minMinutes = String(now.getMinutes()).padStart(2, '0');
                    const minTime = `${minHours}:${minMinutes}`;
                    
                    // Ensure min time is not before 8 AM
                    if (minTime < '08:00') {
                        timeInput.min = '08:00';
                    } else {
                        timeInput.min = minTime;
                    }
                    
                    // If current time is after 6 PM, disable time input
                    if (currentTime > '18:00') {
                        timeInput.disabled = true;
                        alert('Our business hours have ended for today. Please select a future date.');
                    } else {
                        timeInput.disabled = false;
                    }
                } else {
                    // For future dates, set min time to 8 AM
                    timeInput.min = '08:00';
                    timeInput.disabled = false;
                }
                
                // Update summary
                const date = new Date(selectedDate);
                const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
                document.getElementById('summary_date').textContent = date.toLocaleDateString(undefined, options);
            });
        });
        
        // Update summary when date is selected
        document.getElementById('appointment_date').addEventListener('change', function() {
            const date = new Date(this.value);
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            document.getElementById('summary_date').textContent = date.toLocaleDateString(undefined, options);
        });
        
        // Update summary when time is selected
        document.getElementById('appointment_time').addEventListener('change', function() {
            const time = this.value;
            const [hours, minutes] = time.split(':');
            const hour = parseInt(hours);
            const ampm = hour >= 12 ? 'PM' : 'AM';
            const formattedHour = hour % 12 || 12;
            document.getElementById('summary_time').textContent = `${formattedHour}:${minutes} ${ampm}`;
        });
        
        // Handle payment method selection
        function selectPayment(method) {
            // Update radio button
            document.querySelector(`input[value="${method}"]`).checked = true;
            
            // Update UI
            document.querySelectorAll('.payment-option').forEach(option => {
                option.classList.remove('selected');
            });
            document.querySelector(`.payment-option:has(input[value="${method}"])`).classList.add('selected');
            
            // Update summary
            const paymentText = method === 'cashondelivery' ? 'Cash on Delivery' : 'PhonePay';
            document.getElementById('summary_payment').textContent = paymentText;
        }
    </script>
</body>
</html>