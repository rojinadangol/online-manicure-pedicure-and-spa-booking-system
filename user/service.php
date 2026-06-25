<?php
include("../db.php");
// Fetch all services grouped by category
$sql = "SELECT * FROM services WHERE status='active' ORDER BY category, id DESC";
$result = mysqli_query($conn, $sql);
// Organize services by category
$servicesByCategory = [];
while ($row = mysqli_fetch_assoc($result)) {
    $category = ucfirst($row['category']);
    $servicesByCategory[$category][] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salon Bookappointment.php Dashboard</title>
    <link rel="stylesheet" href="service.css">
 
</head>
<body>
    <div class="container">
        <header>
            <h1>Salon Booking Dashboard</h1>
            <nav>
                <a href="userdashboard.php" style="color:black; margin-right: 20px; font-family: 'Georgia', serif;">← Back</a>
                <ul>
                    <?php foreach ($servicesByCategory as $category => $services): ?>
                        <li><a href="#<?= strtolower($category) ?>"><?= $category ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        </header>
        <main>
            <?php foreach ($servicesByCategory as $category => $services): ?>
                <section id="<?= strtolower($category) ?>">
                    <h2 class="category-title"><?= $category ?> Services</h2>
                    <div class="services-grid">
                        <?php foreach ($services as $service): ?>
                            <div class="service-card">
                                <div class="card-inner">
                                    <div class="card-front">
                                        <img src="../uploads/<?= htmlspecialchars($service['image']) ?>" alt="<?= htmlspecialchars($service['service_name']) ?>">
                                        <div class="service-content">
                                            <h3><?= htmlspecialchars($service['service_name']) ?></h3>
                                            <div class="price">Rs. <?= htmlspecialchars($service['price']) ?></div>
                                        </div>
                                    </div>
                                    <div class="card-back">
                                        <h3><?= htmlspecialchars($service['service_name']) ?></h3>
                                        <p><?= htmlspecialchars($service['description']) ?></p>
                                        <button onclick="bookService(<?= $service['id'] ?>, '<?= htmlspecialchars(addslashes($service['service_name'])) ?>', <?= $service['price'] ?>)">Book Now</button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </main>
        <footer>
            <p>&copy; <?= date("Y") ?> LuxeNail Spa. All rights reserved.</p>
        </footer>
    </div>
    <script>
        function bookService(serviceId, serviceName, servicePrice) {
            // Create a form to submit data to bookappointment.php.php
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'bookappointment.php';
            
            // Add service ID as a hidden field
            const serviceIdField = document.createElement('input');
            serviceIdField.type = 'hidden';
            serviceIdField.name = 'service_id';
            serviceIdField.value = serviceId;
            form.appendChild(serviceIdField);
            
            // Add service name as a hidden field
            const serviceNameField = document.createElement('input');
            serviceNameField.type = 'hidden';
            serviceNameField.name = 'service_name';
            serviceNameField.value = serviceName;
            form.appendChild(serviceNameField);
            
            // Add service price as a hidden field
            const servicePriceField = document.createElement('input');
            servicePriceField.type = 'hidden';
            servicePriceField.name = 'service_price';
            servicePriceField.value = servicePrice;
            form.appendChild(servicePriceField);
            
            // Submit the form
            document.body.appendChild(form);
            form.submit();
        }
    </script>
</body>
</html>