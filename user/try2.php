<?php
session_start();
include('../db.php');

// Make sure the user is logged in and session has 'id'
// if (!isset($_SESSION['id'])) {
//     die("User ID not found in session. Please login first.");
// }

$id = intval($_SESSION['id']);  // Ensure it's an integer

// Run a safe query
$sql = "SELECT * FROM users WHERE id = $id";
$result = $conn->query($sql);

if (!$result) {
    die("Query Failed: " . $conn->error);
}

$user = $result->fetch_assoc();

echo "Welcome, " . htmlspecialchars($user['name']);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Profile - Spa Booking</title>
    <link rel="stylesheet" href="css/user-profile.css">
</head>
<body>
    <div class="profile-container">
        <h1>User Profile</h1>
        <div class="user-info">
            <p><strong>Name:</strong> <?php echo htmlspecialchars($user['name']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
            <p><strong>Phone:</strong> <?php echo htmlspecialchars($user['phone']); ?></p>
        </div>

        <h2>Your Appointments</h2>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Service</th>
                    <th>Booking Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($bookings->num_rows > 0) {
                    $sn = 1;
                    while ($row = $bookings->fetch_assoc()) {
                        echo "<tr>
                                <td>{$sn}</td>
                                <td>{$row['service_name']}</td>
                                <td>{$row['booking_date']}</td>
                                <td>{$row['status']}</td>
                              </tr>";
                        $sn++;
                    }
                } else {
                    echo "<tr><td colspan='4'>No bookings found.</td></tr>";
                }
                ?>
            </tbody>
        </table>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</body>
</html>
