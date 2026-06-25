<?php
session_start();
include('../db.php');

// Handle toggle status (AJAX/GET)
if ($id = $_POST['ajax_toggle_id'] ?? $_GET['toggle_id'] ?? null) {
    $stmt = $conn->prepare("UPDATE staff SET status = IF(status='active','inactive','active') WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    if ($_POST['ajax_toggle_id'] ?? null) {
        echo json_encode(['success' => true, 'message' => 'Status updated!']);
        exit;
    }
    $_SESSION['success'] = 'Status updated!';
    header("Location: manage_staff.php");
    exit;
}

// Handle delete (AJAX/GET)
if ($id = $_POST['ajax_delete_id'] ?? $_GET['delete_id'] ?? null) {
    $stmt = $conn->prepare("SELECT image FROM staff WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $image = '../uploads/' . $stmt->get_result()->fetch_assoc()['image'];
    
    $stmt = $conn->prepare("DELETE FROM staff WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    if (file_exists($image)) unlink($image);
    
    if ($_POST['ajax_delete_id'] ?? null) {
        echo json_encode(['success' => true, 'message' => 'Staff deleted!']);
        exit;
    }
    $_SESSION['success'] = 'Staff deleted!';
    header("Location: manage_staff.php");
    exit;
}

// Handle staff addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['st_name'])) {
    $name = $_POST['st_name'];
    $category = $_POST['category'];
    $bio = $_POST['bio'];
    $status = $_POST['status'];
    $image = basename($_FILES['image']['name']);
    
    if (move_uploaded_file($_FILES['image']['tmp_name'], "../uploads/$image")) {
        $stmt = $conn->prepare("INSERT INTO staff (st_name, image, category, bio, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("sssss", $name, $image, $category, $bio, $status);
        $stmt->execute();
        $_SESSION['success'] = 'Staff added!';
    } else {
        $_SESSION['error'] = 'Image upload failed!';
    }
    header("Location: manage_staff.php");
    exit;
}

$staffs = $conn->query("SELECT * FROM staff ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff - Admin Panel</title>
    <link rel="stylesheet" href="staff.css">
   
</head>

<body>
    <nav>
        <a href="adminpanel.php" class="brand"><p><i class="bi bi-spa"></i> The Skin Room Admin</p></a>
        <ul class="nav-menu">
            <li><a href="adminpanel.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="add.php"><i class="bi bi-plus-circle"></i> Add Services</a></li>
            <li><a href="view.php"><i class="bi bi-calendar-check"></i> View Appointments</a></li>
            <li><a href="accounts.php"><i class="bi bi-people"></i> Accounts</a></li>
            <li><a href="../logout.php" class="logout"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <h1 class="page-title"><i class="bi bi-people-fill me-3"></i>Staff Management</h1>
        
        <!-- Alerts -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show"><?= $_SESSION['success'] ?></div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show"><?= $_SESSION['error'] ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <!-- Add Staff Form -->
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-person-plus-fill me-2"></i>Add New Staff</div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" name="st_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="category" required>
                                <option value="">Select Category</option>
                                <option value="Spa">Spa</option>
                                <option value="Manicure">Manicure</option>
                                <option value="Pedicure">Pedicure</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Bio</label>
                        <textarea class="form-control" name="bio" rows="3" required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Profile Image</label>
                            <input type="file" class="form-control" name="image" accept="image/*" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-plus-circle me-2"></i>Add Staff Member
                    </button>
                </form>
            </div>
        </div>

        <!-- Staff List -->
        <div class="card">
            <div class="card-header"><i class="bi bi-people me-2"></i>Staff Members</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Bio</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="staffTableBody">
                            <?php if ($staffs->num_rows > 0): ?>
                                <?php while ($row = $staffs->fetch_assoc()): ?>
                                    <tr id="staff-<?= $row['id'] ?>">
                                        <td><img src="../uploads/<?= htmlspecialchars($row['image']) ?>" class="staff-img"></td>
                                        <td><?= htmlspecialchars($row['st_name']) ?></td>
                                        <td><span class="badge bg-primary"><?= htmlspecialchars($row['category']) ?></span></td>
                                        <td><?= htmlspecialchars(substr($row['bio'], 0, 50)) ?>...</td>
                                        <td class="status-<?= $row['status'] ?>"><?= ucfirst($row['status']) ?></td>
                                        <td><?= date('M j, Y', strtotime($row['created_at'])) ?></td>
                                        <td>
                                            <button class="btn-action btn-toggle" data-id="<?= $row['id'] ?>" data-status="<?= $row['status'] ?>">
                                                <i class="bi bi-<?= $row['status'] === 'active' ? 'pause' : 'play' ?>-circle"></i>
                                            </button>
                                            <button class="btn-action btn-delete" data-id="<?= $row['id'] ?>">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="7" class="text-center py-4">No staff members found</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modals -->
    <div class="modal fade" id="confirmModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Confirm Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalMessage"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmAction">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading Spinner -->
    <div class="loading-spinner d-none">
        <div class="spinner-border text-primary" role="status"></div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const confirmModal = new bootstrap.Modal(document.getElementById('confirmModal'));
            const modalTitle = document.getElementById('modalTitle');
            const modalMessage = document.getElementById('modalMessage');
            const confirmBtn = document.getElementById('confirmAction');
            let currentAction = null;
            let currentId = null;

            // Event delegation for action buttons
            document.getElementById('staffTableBody').addEventListener('click', (e) => {
                const btn = e.target.closest('.btn-action');
                if (!btn) return;

                currentId = btn.dataset.id;
                
                if (btn.classList.contains('btn-toggle')) {
                    const newStatus = btn.dataset.status === 'active' ? 'inactive' : 'active';
                    modalTitle.textContent = 'Confirm Status Change';
                    modalMessage.textContent = `Change status to ${newStatus}?`;
                    currentAction = 'toggle';
                    confirmModal.show();
                } else if (btn.classList.contains('btn-delete')) {
                    modalTitle.textContent = 'Confirm Deletion';
                    modalMessage.textContent = 'Delete this staff member?';
                    currentAction = 'delete';
                    confirmModal.show();
                }
            });

            // Handle confirmation
            confirmBtn.addEventListener('click', () => {
                document.querySelector('.loading-spinner').classList.remove('d-none');
                const formData = new FormData();
                formData.append(`ajax_${currentAction}_id`, currentId);

                fetch('manage_staff.php', {method: 'POST', body: formData})
                    .then(response => response.json())
                    .then(data => {
                        showToast(data.message, data.success ? 'success' : 'danger');
                        if (data.success) {
                            if (currentAction === 'delete') {
                                document.getElementById(`staff-${currentId}`).remove();
                                checkEmptyTable();
                            } else {
                                updateStatus(currentId);
                            }
                        }
                    })
                    .catch(() => showToast('Error occurred', 'danger'))
                    .finally(() => {
                        document.querySelector('.loading-spinner').classList.add('d-none');
                        confirmModal.hide();
                    });
            });

            // Update status in UI
            function updateStatus(id) {
                const row = document.getElementById(`staff-${id}`);
                const statusCell = row.querySelector('td[class^="status-"]');
                const btn = row.querySelector('.btn-toggle');
                const icon = btn.querySelector('i');
                const newStatus = statusCell.textContent === 'Active' ? 'inactive' : 'active';
                
                statusCell.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
                statusCell.className = `status-${newStatus}`;
                icon.className = `bi bi-${newStatus === 'active' ? 'pause' : 'play'}-circle`;
                btn.dataset.status = newStatus;
            }

            // Check if table is empty
            function checkEmptyTable() {
                const tbody = document.getElementById('staffTableBody');
                if (tbody.children.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4">No staff members found</td></tr>';
                }
            }

            // Show toast notification
            function showToast(message, type) {
                const toast = document.createElement('div');
                toast.className = `toast align-items-center text-white bg-${type} border-0`;
                toast.innerHTML = `
                    <div class="d-flex">
                        <div class="toast-body">${message}</div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                    </div>
                `;
                document.querySelector('.toast-container').appendChild(toast);
                const bsToast = new bootstrap.Toast(toast);
                bsToast.show();
                toast.addEventListener('hidden.bs.toast', () => toast.remove());
            }

            // Form validation
            document.querySelector('form').addEventListener('submit', (e) => {
                const image = document.querySelector('input[name="image"]').files[0];
                if (image && image.size > 5 * 1024 * 1024) {
                    e.preventDefault();
                    showToast('Image must be less than 5MB', 'danger');
                }
            });
        });
    </script>
</body>
</html>