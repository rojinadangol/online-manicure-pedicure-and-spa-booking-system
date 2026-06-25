<?php
session_start();
include('db.php');
// Check if admin is logged in


// Handle AJAX requests for status toggle
if (isset($_POST['ajax_toggle_id'])) {
    $toggle_id = $_POST['ajax_togglke_id'];
    
    // Don't allow toggling the currently logged in admin
    if ($toggle_id != $_SESSION['user_id']) {
        // Get current status
        $stmt = $conn->prepare("SELECT status FROM users WHERE id = ?");
        $stmt->bind_param("i", $toggle_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $current_status = $row['status'];
        
        // Toggle status
        $new_status = ($current_status === 'active') ? 'inactive' : 'active';
        
        $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $toggle_id);
        $stmt->execute();
        
        echo json_encode([
            'success' => true,
            'message' => "User status updated to $new_status!",
            'new_status' => $new_status
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => "You cannot change your own status!"
        ]);
    }
    exit();
}

// Handle AJAX requests for user deletion
if (isset($_POST['ajax_delete_id'])) {
    $delete_id = $_POST['ajax_delete_id'];
    
    // Don't allow deleting the currently logged in admin
    if ($delete_id != $_SESSION['user_id']) {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        $stmt->execute();
        
        echo json_encode([
            'success' => true,
            'message' => "User deleted successfully!"
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => "You cannot delete your own account!"
        ]);
    }
    exit();
}

// Fetch all users
$sql = "SELECT * FROM users ORDER BY full_name ASC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Panel</title>
    <link rel="stylesheet" href="user.css">
   
</head>
<body>
    <nav>
        <a href="adminpanel.php" class="brand">
            <i class="fas fa-spa"></i> Spa Admin
        </a>
        <ul class="nav-menu">
            <li><a href="adminpanel.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="add.php"><i class="fas fa-plus-circle"></i> Add Service</a></li>
            <li><a href="view.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
            <li><a href="users.php" class="active"><i class="fas fa-users"></i> Users</a></li>
            <li><a href="../logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </nav>
    
    <section id="content">
        <main>
            <div class="head-title">
                <h1><i class="fas fa-users"></i> Manage Users</h1>
                
            </div>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            
            <div class="wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Join Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                // Handle missing created_at field
                                $created_at = isset($row['created_at']) && !empty($row['created_at']) 
                                    ? date('M j, Y', strtotime($row['created_at'])) 
                                    : 'Unknown';
                                
                                // Handle missing status field
                                $status = isset($row['status']) ? $row['status'] : 'inactive';
                                
                                // Check if this is the currently logged in admin
                                $is_current_admin = ($row['id'] == $_SESSION['user_id']);
                                
                                echo "<tr data-id='{$row['id']}'>
                                    <td>
                                        <div class='user-info'>
                                            <div class='user-avatar'>" . strtoupper(substr($row['full_name'], 0, 1)) . "</div>
                                            <div class='user-details'>
                                                <h4>" . htmlspecialchars($row['full_name']) . "</h4>
                                                <p>ID: #" . $row['id'] . ($is_current_admin ? " (You)" : "") . "</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td>" . htmlspecialchars($row['email']) . "</td>
                                    <td>" . htmlspecialchars($row['phone'] ?? 'Not provided') . "</td>
                                    <td>" . $created_at . "</td>
                                    <td><span class='status " . htmlspecialchars($status) . "'>" . ucfirst($status) . "</span></td>
                                    <td>
                                        <div class='actions'>
                                            <a href='edit-user.php?id={$row['id']}' class='btn btn-edit'>
                                                <i class='fas fa-edit'></i> Edit
                                            </a>";
                                            
                                            // Don't allow toggling or deleting the currently logged in admin
                                            if (!$is_current_admin) {
                                                echo "<button class='btn btn-toggle btn-status' data-id='{$row['id']}' data-status='{$status}'>
                                                    <i class='fas fa-" . ($status == 'active' ? 'ban' : 'check') . "'></i> " . ($status == 'active' ? 'Deactivate' : 'Activate') . "
                                                </button>
                                                <button class='btn btn-delete btn-delete-user' data-id='{$row['id']}' data-name='" . htmlspecialchars($row['full_name']) . "'>
                                                    <i class='fas fa-trash-alt'></i> Delete
                                                </button>";
                                            }
                                            
                                        echo "</div>
                                    </td>
                                </tr>";
                            }
                        } else {
                            echo "<tr>
                                <td colspan='6' class='empty-state'>
                                    <i class='fas fa-users-slash'></i>
                                    <p>No users found</p>
                                </td>
                            </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </main>
    </section>
    
    <!-- Confirmation Modal -->
    <div id="confirmModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Confirm Action</h3>
                <button class="close-btn">&times;</button>
            </div>
            <div class="modal-body" id="modalMessage">
                Are you sure you want to perform this action?
            </div>
            <div class="modal-footer">
                <button class="btn btn-cancel" id="cancelBtn">Cancel</button>
                <button class="btn btn-confirm" id="confirmBtn">Confirm</button>
            </div>
        </div>
    </div>
    
    <!-- Loading Spinner -->
    <div id="loading" class="loading">
        <div class="spinner"></div>
    </div>
    
    <!-- Toast Notification -->
    <div id="toast" class="toast">
        <i class="fas fa-check-circle"></i>
        <span id="toastMessage">Action completed successfully!</span>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Get DOM elements
            const modal = document.getElementById('confirmModal');
            const modalTitle = document.getElementById('modalTitle');
            const modalMessage = document.getElementById('modalMessage');
            const cancelBtn = document.getElementById('cancelBtn');
            const confirmBtn = document.getElementById('confirmBtn');
            const closeBtn = document.querySelector('.close-btn');
            const loading = document.getElementById('loading');
            const toast = document.getElementById('toast');
            const toastMessage = document.getElementById('toastMessage');
            
            let currentAction = null;
            let currentId = null;
            let currentName = null;
            
            // Show modal
            function showModal(title, message, action, id, name = null) {
                modalTitle.textContent = title;
                modalMessage.textContent = message;
                currentAction = action;
                currentId = id;
                currentName = name;
                modal.style.display = 'flex';
            }
            
            // Hide modal
            function hideModal() {
                modal.style.display = 'none';
                currentAction = null;
                currentId = null;
                currentName = null;
            }
            
            // Show loading
            function showLoading() {
                loading.style.display = 'flex';
            }
            
            // Hide loading
            function hideLoading() {
                loading.style.display = 'none';
            }
            
            // Show toast notification
            function showToast(message, isSuccess = true) {
                toastMessage.textContent = message;
                toast.className = 'toast toast-' + (isSuccess ? 'success' : 'error');
                toast.querySelector('i').className = isSuccess ? 'fas fa-check-circle' : 'fas fa-exclamation-circle';
                toast.classList.add('show');
                
                setTimeout(() => {
                    toast.classList.remove('show');
                }, 3000);
            }
            
            // Event listeners for modal
            cancelBtn.addEventListener('click', hideModal);
            closeBtn.addEventListener('click', hideModal);
            
            // Close modal when clicking outside
            window.addEventListener('click', function(event) {
                if (event.target === modal) {
                    hideModal();
                }
            });
            
            // Handle status toggle buttons
            document.querySelectorAll('.btn-status').forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    const status = this.getAttribute('data-status');
                    const newStatus = status === 'active' ? 'inactive' : 'active';
                    const actionText = status === 'active' ? 'deactivate' : 'activate';
                    
                    showModal(
                        'Confirm Status Change',
                        `Are you sure you want to ${actionText} this user?`,
                        'toggle',
                        id
                    );
                });
            });
            
            // Handle delete buttons
            document.querySelectorAll('.btn-delete-user').forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    const name = this.getAttribute('data-name');
                    
                    showModal(
                        'Confirm Deletion',
                        `Are you sure you want to delete the user "${name}"? This action cannot be undone.`,
                        'delete',
                        id,
                        name
                    );
                });
            });
            
            // Handle confirm button
            confirmBtn.addEventListener('click', function() {
                hideModal();
                showLoading();
                
                const formData = new FormData();
                formData.append('ajax_' + currentAction + '_id', currentId);
                
                fetch('users.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    
                    if (data.success) {
                        showToast(data.message, true);
                        
                        if (currentAction === 'delete') {
                            // Remove the row with animation
                            const row = document.querySelector(`tr[data-id="${currentId}"]`);
                            row.style.transition = 'opacity 0.3s';
                            row.style.opacity = '0';
                            
                            setTimeout(() => {
                                row.remove();
                                
                                // Check if table is empty
                                const tbody = document.querySelector('tbody');
                                if (tbody.children.length === 0) {
                                    tbody.innerHTML = `
                                        <tr>
                                            <td colspan='6' class='empty-state'>
                                                <i class='fas fa-users-slash'></i>
                                                <p>No users found</p>
                                            </td>
                                        </tr>
                                    `;
                                }
                            }, 300);
                        } else if (currentAction === 'toggle') {
                            // Update status in the UI
                            const row = document.querySelector(`tr[data-id="${currentId}"]`);
                            const statusElement = row.querySelector('.status');
                            const button = row.querySelector('.btn-status');
                            const icon = button.querySelector('i');
                            
                            // Update status badge
                            statusElement.className = 'status ' + data.new_status;
                            statusElement.textContent = data.new_status.charAt(0).toUpperCase() + data.new_status.slice(1);
                            
                            // Update button
                            button.setAttribute('data-status', data.new_status);
                            
                            if (data.new_status === 'active') {
                                icon.className = 'fas fa-ban';
                                button.innerHTML = '<i class="fas fa-ban"></i> Deactivate';
                            } else {
                                icon.className = 'fas fa-check';
                                button.innerHTML = '<i class="fas fa-check"></i> Activate';
                            }
                        }
                    } else {
                        showToast(data.message, false);
                    }
                })
                .catch(error => {
                    hideLoading();
                    showToast('An error occurred. Please try again.', false);
                    console.error('Error:', error);
                });
            });
            
            // Auto-hide alerts after 5 seconds
            document.querySelectorAll('.alert').forEach(alert => {
                setTimeout(() => {
                    alert.style.transition = 'opacity 0.5s';
                    alert.style.opacity = '0';
                    
                    setTimeout(() => {
                        alert.remove();
                    }, 500);
                }, 5000);
            });
        });
    </script>
</body>
</html>