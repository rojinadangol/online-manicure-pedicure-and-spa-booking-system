<?php
session_start();
include('db.php');

// Check if user is logged in


// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service_name = mysqli_real_escape_string($conn, $_POST['service_name']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $price = mysqli_real_escape_string($conn, $_POST['price']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    
    // Handle file upload
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = mime_content_type($_FILES['image']['tmp_name']);
        
        if (in_array($file_type, $allowed_types)) {
            $file_name = time() . '_' . basename($_FILES['image']['name']);
            $target = "uploads/" . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                $image = $file_name;
            }
        }
    }
    
    // Insert into database
    $sql = "INSERT INTO services (service_name, description, price, image, status, category, created_at)
            VALUES ('$service_name', '$description', '$price', '$image', '$status', '$category', NOW())";
    
    if ($conn->query($sql) === TRUE) {
        $_SESSION['success'] = "Service added successfully!";
        header("Location: add.php");
        exit();
    } else {
        $_SESSION['error'] = "Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Wellness Services - Admin</title>
    <!-- <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"> -->
    <link rel="stylesheet" href="add.css">
</head>
<body>
    <!-- NAVBAR -->
    <nav>
        <a href="adminpanel.php" class="brand">
            <p><i class="bi bi-spa"></i> The Skin Room Admin</p>
        </a>
        <ul class="nav-menu">
            <li><a href="adminpanel.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="add.php" class="active"><i class="bi bi-plus-circle"></i> Add Services</a></li>
            <li><a href="appointments.php"><i class="bi bi-calendar-check"></i> View Appointments</a></li>
            <li><a href="accounts.php"><i class="bi bi-people"></i> Accounts</a></li>
            <li><a href="../logout.php" class="logout"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
    </nav>

    <!-- CONTENT -->
    <section id="content">
        <main>
            <div class="head-title">
                <div class="left">
                    <h1><i class="bi bi-plus-circle"></i> Add Service</h1>
                    <p>Create a new wellness service for your customers</p>
                </div>
            </div>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="success-message">
                    <i class="bi bi-check-circle-fill"></i>
                    <?php echo $_SESSION['success']; ?>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="error-message">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <?php echo $_SESSION['error']; ?>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
            
            <div class="wrapper">
                <form method="post" action="" enctype="multipart/form-data" id="serviceForm">
                    <div class="input-box">
                        <p><i class="bi bi-tag"></i> Service Name</p>
                        <input type="text" name="service_name" required placeholder="Enter service name">
                    </div>
                    
                    <div class="input-box">
                        <p><i class="bi bi-card-text"></i> Description</p>
                        <textarea name="description" rows="5" required placeholder="Enter service description"></textarea>
                    </div>
                    
                    <div class="input-box">
                        <p><i class="bi bi-currency-rupee"></i> Price (NPR)</p>
                        <input type="number" name="price" min="1" required placeholder="Enter service price">
                    </div>
                    
                    <div class="input-box">
                        <p><i class="bi bi-toggle-on"></i> Status</p>
                        <select name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    
                    <div class="input-box">
                        <p><i class="bi bi-folder"></i> Service Category</p>
                        <select name="category" required>
                            <option value="" disabled selected>Select Category</option>
                            <option value="Manicure">Manicure</option>
                            <option value="Pedicure">Pedicure</option>
                            <option value="Spa">Spa</option>
                            <option value="Combo">Combo Package</option>
                        </select>
                    </div>
                    
                    <div class="input-box">
                        <p><i class="bi bi-image"></i> Service Image</p>
                        <div class="file-upload-wrapper">
                            <input type="file" name="image" id="imageInput" accept="image/*" required>
                            <label for="imageInput" class="file-upload-label">
                                <i class="bi bi-cloud-upload"></i>
                                <span id="file-name">Choose a file...</span>
                            </label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn">
                        <i class="bi bi-plus-circle"></i> Add Service
                    </button>
                </form>
            </div>
        </main>
    </section>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // File upload preview
        document.getElementById('imageInput').addEventListener('change', function(e) {
            const fileName = e.target.files[0]?.name || 'Choose a file...';
            document.getElementById('file-name').textContent = fileName;
        });
        
        // Form validation
        document.getElementById('serviceForm').addEventListener('submit', function(e) {
            const serviceName = document.querySelector('input[name="service_name"]').value.trim();
            const description = document.querySelector('textarea[name="description"]').value.trim();
            const price = document.querySelector('input[name="price"]').value;
            const category = document.querySelector('select[name="category"]').value;
            const image = document.getElementById('imageInput').files[0];
            
            if (!serviceName || !description || !price || !category || !image) {
                e.preventDefault();
                
                // Show error message
                const errorDiv = document.createElement('div');
                errorDiv.className = 'error-message';
                errorDiv.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i> Please fill in all required fields';
                
                const wrapper = document.querySelector('.wrapper');
                wrapper.insertBefore(errorDiv, wrapper.firstChild);
                
                // Remove error message after 5 seconds
                setTimeout(() => {
                    errorDiv.remove();
                }, 5000);
            }
        });
    </script>
</body>
</html>