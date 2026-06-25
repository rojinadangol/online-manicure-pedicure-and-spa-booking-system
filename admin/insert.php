<?php
$conn = new mysqli("localhost", "root", "", "summerp");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['customer_name'];
    $phone = $_POST['phone'];
    $service = $_POST['service_type'];
    $date = $_POST['booking_date'];
    $message = $_POST['message'];

    $sql = "INSERT INTO bookings (customer_name, phone, service_type, booking_date, message) 
            VALUES (?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssss", $name, $phone, $service, $date, $message);
    
    if ($stmt->execute()) {
        echo "Booking Successful!";
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>
