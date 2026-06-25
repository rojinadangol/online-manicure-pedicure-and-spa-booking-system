            <?php
// Start session to access selected service
session_start();

// Database connection (replace with your actual credentials)
include("../db.php");
// Get selected service from session
$selected_service_id = isset($_SESSION['selected_service']) ? $_SESSION['selected_service'] : null;
$selected_service = null;

if ($selected_service_id) {
    // Fetch selected service details
    $sql = "SELECT * FROM services WHERE id = $selected_service_id";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $selected_service = $result->fetch_assoc();
    }
}

// Fetch all staff members
$staff_sql = "SELECT * FROM staff";
$staff_result = $conn->query($staff_sql);

$staff_members = [];
if ($staff_result->num_rows > 0) {
    while($row = $staff_result->fetch_assoc()) {
        $staff_members[] = $row;
    }
}

$conn->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Process booking data and save to database
    // This is a simplified example - in a real application, you would validate and sanitize all inputs
    
    $service_id = $_POST['service_id'];
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $staff_id = isset($_POST['staff_id']) ? $_POST['staff_id'] : null;
    $special_requests = $_POST['special_requests'];
    $user_id = 1; // This would come from the logged-in user session
    
    // Create connection again for insertion
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    // Insert booking into database
    $sql = "INSERT INTO bookings (user_id, service_id, staff_id, appointment_date, appointment_time, special_requests, status) 
            VALUES ($user_id, $service_id, " . ($staff_id ? $staff_id : "NULL") . ", '$appointment_date', '$appointment_time', '$special_requests', 'confirmed')";
    
    if ($conn->query($sql) === TRUE) {
        $booking_id = $conn->insert_id;
        $conn->close();
        
        // Clear selected service from session
        unset($_SESSION['selected_service']);
        
        // Redirect to confirmation page
        header("Location: confirmation.php?booking_id=$booking_id");
        exit();
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
        $conn->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - Serenity Spa & Beauty</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #9c6b9c;
            --secondary-color: #d4a5d4;
            --accent-color: #f0d6f0;
            --light-color: #fdf4ff;
            --dark-color: #4a235a;
            --text-color: #333;
            --border-color: #e1bee7;
            --success-color: #4caf50;
            --warning-color: #ff9800;
            --danger-color: #f44336;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--light-color);
            color: var(--text-color);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 20px 0;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 24px;
            font-weight: 700;
        }

        .logo i {
            font-size: 28px;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-menu a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: opacity 0.3s;
        }

        .user-menu a:hover {
            opacity: 0.8;
        }

        .booking-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-top: 30px;
        }

        .booking-form {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            padding: 30px;
        }

        .form-title {
            font-size: 28px;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--dark-color);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--border-color);
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(156, 107, 156, 0.2);
        }

        .selected-service {
            background-color: var(--accent-color);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .service-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }

        .spa-icon {
            background-color: #5c6bc0;
        }

        .manicure-icon {
            background-color: #ec407a;
        }

        .pedicure-icon {
            background-color: #26a69a;
        }

        .service-details h3 {
            font-size: 18px;
            margin-bottom: 5px;
            color: var(--dark-color);
        }

        .service-meta {
            display: flex;
            gap: 15px;
            color: #666;
            font-size: 14px;
        }

        .change-service {
            margin-left: auto;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .change-service:hover {
            text-decoration: underline;
        }

        .datetime-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .staff-options {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 15px;
        }

        .staff-card {
            border: 2px solid var(--border-color);
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .staff-card:hover {
            border-color: var(--primary-color);
            transform: translateY(-5px);
        }

        .staff-card.selected {
            border-color: var(--primary-color);
            background-color: var(--accent-color);
        }

        .staff-image {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 10px;
        }

        .staff-name {
            font-weight: 600;
            margin-bottom: 5px;
        }

        .staff-title {
            font-size: 12px;
            color: #666;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: #8a5a8a;
            transform: translateY(-2px);
        }

        .btn-block {
            display: block;
            width: 100%;
        }

        .booking-summary {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            padding: 30px;
            height: fit-content;
        }

        .summary-title {
            font-size: 22px;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid var(--border-color);
        }

        .summary-item:last-child {
            border-bottom: none;
            font-weight: 700;
            font-size: 18px;
            margin-top: 10px;
        }

        .summary-label {
            color: #666;
        }

        .summary-value {
            font-weight: 600;
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 5px;
            color: white;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 1000;
            transform: translateX(150%);
            transition: transform 0.3s ease-in-out;
        }

        .notification.show {
            transform: translateX(0);
        }

        .notification.success {
            background-color: var(--success-color);
        }

        .notification.error {
            background-color: var(--danger-color);
        }

        .no-service-selected {
            text-align: center;
            padding: 30px;
            background-color: #fff8e1;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .no-service-selected i {
            font-size: 48px;
            color: var(--warning-color);
            margin-bottom: 15px;
        }

        .no-service-selected h3 {
            margin-bottom: 10px;
            color: var(--dark-color);
        }

        footer {
            background-color: var(--dark-color);
            color: white;
            padding: 30px 0;
            margin-top: 50px;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0
            padding: 0 20px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }

        .footer-column h3 {
            margin-bottom: 15px;
            font-size: 18px;
        }

        .footer-column ul {
            list-style: none;
        }

        .footer-column ul li {
            margin-bottom: 10px;
        }

        .footer-column a {
            color: #ddd;
            text-decoration: none;
            transition: color 0.3s;
        }

        .footer-column a:hover {
            color: var(--secondary-color);
        }

        .copyright {
            text-align: center;
            padding-top: 20px;
            margin-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 14px;
            color: #aaa;
        }

        @media (max-width: 992px) {
            .booking-container {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }

            .datetime-container {
                grid-template-columns: 1fr;
            }

            .staff-options {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">
                <i class="fas fa-spa"></i>
                <span>Serenity Spa & Beauty</span>
            </div>
            <div class="user-menu">
                <a href="index.html">Home</a>
                <a href="services.php">Services</a>
                <a href="booking.php">Book Now</a>
                <a href="profile.html">My Profile</a>
                <a href="#"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </header>

    <div class="container">
        <h1 class="form-title">
            <i class="fas fa-calendar-plus"></i>
            Book Your Appointment
        </h1>

        <div class="booking-container">
            <div class="booking-form">
                <?php if ($selected_service): ?>
                    <div class="selected-service">
                        <div class="service-icon <?php echo $selected_service['category']; ?>-icon">
                            <?php if ($selected_service['category'] == 'spa'): ?>
                                <i class="fas fa-spa"></i>
                            <?php elseif ($selected_service['category'] == 'manicure'): ?>
                                <i class="fas fa-hand-sparkles"></i>
                            <?php else: ?>
                                <i class="fas fa-shoe-prints"></i>
                            <?php endif; ?>
                        </div>
                        <div class="service-details">
                            <h3><?php echo $selected_service['name']; ?></h3>
                            <div class="service-meta">
                                <span><i class="far fa-clock"></i> <?php echo $selected_service['duration']; ?> min</span>
                                <span><i class="fas fa-tag"></i> $<?php echo $selected_service['price']; ?></span>
                            </div>
                        </div>
                        <a href="services.php" class="change-service">
                            <i class="fas fa-exchange-alt"></i> Change
                        </a>
                    </div>
                <?php else: ?>
                    <div class="no-service-selected">
                        <i class="fas fa-exclamation-triangle"></i>
                        <h3>No Service Selected</h3>
                        <p>Please select a service from our services page first.</p>
                        <a href="service.php" class="btn btn-primary" style="margin-top: 15px;">Browse Services</a>
                    </div>
                <?php endif; ?>

                <?php if ($selected_service): ?>
                    <form id="bookingForm" method="post">
                        <input type="hidden" name="service_id" value="<?php echo $selected_service['id']; ?>">
                        
                        <div class="form-group">
                            <label class="form-label" for="appointmentDate">Date & Time</label>
                            <div class="datetime-container">
                                <input type="date" class="form-control" id="appointmentDate" name="appointment_date" required>
                                <input type="time" class="form-control" id="appointmentTime" name="appointment_time" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Select Staff (Optional)</label>
                            <div class="staff-options">
                                <?php foreach ($staff_members as $staff): ?>
                                    <div class="staff-card" data-staff="<?php echo $staff['id']; ?>">
                                        <img src="images/<?php echo $staff['image']; ?>" alt="<?php echo $staff['name']; ?>" class="staff-image">
                                        <div class="staff-name"><?php echo $staff['name']; ?></div>
                                        <div class="staff-title"><?php echo $staff['title']; ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <input type="hidden" name="staff_id" id="selectedStaffId" value="">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="specialRequests">Special Requests</label>
                            <textarea class="form-control" id="specialRequests" name="special_requests" rows="3" placeholder="Any special requirements or preferences..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">Book Appointment</button>
                    </form>
                <?php endif; ?>
            </div>

            <?php if ($selected_service): ?>
                <div class="booking-summary">
                    <h2 class="summary-title">
                        <i class="fas fa-receipt"></i>
                        Booking Summary
                    </h2>
                    <div class="summary-item">
                        <span class="summary-label">Service:</span>
                        <span class="summary-value"><?php echo $selected_service['name']; ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Date:</span>
                        <span class="summary-value" id="summaryDate">Not selected</span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Time:</span>
                        <span class="summary-value" id="summaryTime">Not selected</span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Staff:</span>
                        <span class="summary-value" id="summaryStaff">Any available</span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Special Requests:</span>
                        <span class="summary-value" id="summaryRequests">None</span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Total:</span>
                        <span class="summary-value" id="summaryTotal">$<?php echo $selected_service['price']; ?></span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="notification" id="notification"></div>

    <footer>
        <div class="footer-content">
            <div class="footer-column">
                <h3>About Us</h3>
                <ul>
                    <li><a href="#">Our Story</a></li>
                    <li><a href="#">Our Team</a></li>
                    <li><a href="#">Testimonials</a></li>
                    <li><a href="#">Awards</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Services</h3>
                <ul>
                    <li><a href="#">Spa Treatments</a></li>
                    <li><a href="#">Manicure</a></li>
                    <li><a href="#">Pedicure</a></li>
                    <li><a href="#">Special Packages</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Customer Care</h3>
                <ul>
                    <li><a href="#">Contact Us</a></li>
                    <li><a href="#">FAQs</a></li>
                    <li><a href="#">Cancellation Policy</a></li>
                    <li><a href="#">Gift Cards</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Contact Info</h3>
                <ul>
                    <li><i class="fas fa-map-marker-alt"></i> 123 Beauty Street, Spa City</li>
                    <li><i class="fas fa-phone"></i> (123) 456-7890</li>
                    <li><i class="fas fa-envelope"></i> info@serenityspa.com</li>
                    <li><i class="fas fa-clock"></i> Mon-Fri: 9am-8pm, Sat-Sun: 10am-6pm</li>
                </ul>
            </div>
        </div>
        <div class="copyright">
            &copy; 2023 Serenity Spa & Beauty. All rights reserved.
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Date and time selection
            const appointmentDate = document.getElementById('appointmentDate');
            const appointmentTime = document.getElementById('appointmentTime');
            const summaryDate = document.getElementById('summaryDate');
            const summaryTime = document.getElementById('summaryTime');

            // Set minimum date to today
            const today = new Date().toISOString().split('T')[0];
            appointmentDate.min = today;

            appointmentDate.addEventListener('change', function() {
                const date = new Date(this.value);
                const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
                summaryDate.textContent = date.toLocaleDateString(undefined, options);
            });

            appointmentTime.addEventListener('change', function() {
                const time = this.value;
                const [hours, minutes] = time.split(':');
                const hour = parseInt(hours);
                const ampm = hour >= 12 ? 'PM' : 'AM';
                const formattedHour = hour % 12 || 12;
                summaryTime.textContent = `${formattedHour}:${minutes} ${ampm}`;
            });

            // Staff selection
            const staffCards = document.querySelectorAll('.staff-card');
            const summaryStaff = document.getElementById('summaryStaff');
            const selectedStaffId = document.getElementById('selectedStaffId');
            let selectedStaff = null;

            staffCards.forEach(card => {
                card.addEventListener('click', function() {
                    staffCards.forEach(c => c.classList.remove('selected'));
                    this.classList.add('selected');
                    selectedStaff = this.dataset.staff;
                    selectedStaffId.value = selectedStaff;
                    
                    const staffName = this.querySelector('.staff-name').textContent;
                    summaryStaff.textContent = staffName;
                });
            });

            // Special requests
            const specialRequests = document.getElementById('specialRequests');
            const summaryRequests = document.getElementById('summaryRequests');

            specialRequests.addEventListener('input', function() {
                summaryRequests.textContent = this.value || 'None';
            });

            // Form submission
            const bookingForm = document.getElementById('bookingForm');
            const notification = document.getElementById('notification');

            if (bookingForm) {
                bookingForm.addEventListener('submit', function(e) {
                    if (!appointmentDate.value || !appointmentTime.value) {
                        e.preventDefault();
                        showNotification('Please select date and time', 'error');
                    }
                });
            }

            function showNotification(message, type) {
                notification.textContent = message;
                notification.className = `notification ${type}`;
                notification.classList.add('show');
                
                setTimeout(() => {
                    notification.classList.remove('show');
                }, 5000);
            }
        });
    </script>
</body>
</html>