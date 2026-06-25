<?php
session_start();

// Require admin login - Fixed to match login.php session variables
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// DB Connection
$conn = new mysqli("localhost", "root", "", "summer");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Count bookings by type
$manicure = $conn->query("SELECT COUNT(*) AS total FROM bookings WHERE service_type='manicure'")->fetch_assoc()['total'];
$pedicure = $conn->query("SELECT COUNT(*) AS total FROM bookings WHERE service_type='pedicure'")->fetch_assoc()['total'];
$spa = $conn->query("SELECT COUNT(*) AS total FROM bookings WHERE service_type='spa'")->fetch_assoc()['total'];
$total = $conn->query("SELECT COUNT(*) AS total FROM bookings")->fetch_assoc()['total'];

// Fetch recent bookings
$recent = $conn->query("SELECT * FROM bookings ORDER BY booking_date DESC LIMIT 5");

// Handle logout
if (isset($_POST['logout'])) {
    session_unset();
    session_destroy();
    header("Location:../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - The Skin Room</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }

        h1 {
            color: #7d2ae8;
        }

        .dashboard {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .card {
            flex: 1;
            min-width: 180px;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px #ccc;
            text-align: center;
        }

        .card h2 {
            margin: 0;
            color: #7d2ae8;
        }

        .card span {
            font-size: 24px;
            font-weight: bold;
        }

        .recent-bookings {
            margin-top: 40px;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px #ccc;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            text-align: center;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #7d2ae8;
            color: white;
        }

        .logout {
            float: right;
            background: crimson;
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
        }

        .logout:hover {
            background: darkred;
        }
    </style>
</head>
<body>

<form method="POST" style="display: inline;">
    <button type="submit" name="logout" class="logout">Logout</button>
</form>
<h1>Welcome, Admin</h1>

<div class="dashboard">
    <div class="card">
        <h2>Total Bookings</h2>
        <span><?= $total ?></span>
    </div>
    <div class="card">
        <h2>Manicure</h2>
        <span><?= $manicure ?></span>
    </div>
    <div class="card">
        <h2>Pedicure</h2>
        <span><?= $pedicure ?></span>
    </div>
    <div class="card">
        <h2>Spa</h2>
        <span><?= $spa ?></span>
    </div>
</div>

<div class="recent-bookings">
    <h2>Recent Bookings</h2>
    <table>
        <tr>
            <th>Customer</th>
            <th>Phone</th>
            <th>Service</th>
            <th>Date</th>
        </tr>
        <?php while ($row = $recent->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($row['customer_name']) ?></td>
            <td><?= htmlspecialchars($row['phone']) ?></td>
            <td><?= $row['service_type'] ?></td>
            <td><?= $row['booking_date'] ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

</body>
</html>