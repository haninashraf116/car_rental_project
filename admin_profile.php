<?php
require_once __DIR__ . '/includes/db.php';
session_start();

// Verify admin status
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION['user_role'] !== 'admin') {
    die("Access Denied!");
}

$admin_id = $_SESSION['user_id'];

// Get admin data
$admin = $conn->query("SELECT * FROM users WHERE id = $admin_id")->fetch_assoc();

// Handle profile updates
$update_success = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    
    // Validation
    if (empty($name)) $errors['name'] = "Name is required";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = "Valid email is required";
    
    // Password change
    if (!empty($current_password) || !empty($new_password)) {
        if (!password_verify($current_password, $admin['password'])) {
            $errors['current_password'] = "Current password is incorrect";
        } elseif (strlen($new_password) < 8) {
            $errors['new_password'] = "New password must be at least 8 characters";
        }
    }
    
    // Update if no errors
    if (empty($errors)) {
        $password_sql = !empty($new_password) ? ", password = '" . password_hash($new_password, PASSWORD_DEFAULT) . "'" : "";
        
        $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ? $password_sql WHERE id = ?");
        $params = [$name, $email, $phone, $admin_id];
        
        if ($stmt->execute($params)) {
            $update_success = true;
            $admin = $conn->query("SELECT * FROM users WHERE id = $admin_id")->fetch_assoc();
        } else {
            $errors['database'] = "Error updating profile: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile - <?= htmlspecialchars($admin['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .profile-card {
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .admin-badge {
            background: linear-gradient(45deg, #dc3545, #c82333);
            color: white;
        }
        .nav-pills .nav-link.active {
            background-color: #dc3545;
        }
        .stat-card {
            border-left: 4px solid #dc3545;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <?php
        if (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin') {
            include 'includes/admin_navbar.php'; 
        } else {
            include 'includes/navbar.php';
        }        
        ?>

    <div class="container py-5">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-4 mb-4">
                <div class="profile-card bg-white p-4 text-center mb-4">
                    <div class="position-relative">
                        <span class="admin-badge position-absolute bottom-0 end-0 p-2 rounded-circle">
                            <i class="bi bi-shield-lock"></i>
                        </span>
                    </div>
                    <h4><?= htmlspecialchars($admin['name']) ?></h4>
                    <p class="text-muted mb-2">Administrator</p>
                    <p class="text-muted small">Member since <?= date('M Y', strtotime($admin['created_at'])) ?></p>
                </div>
                
                <div class="profile-card bg-white p-4">
                    <h5 class="mb-3">Admin Quick Links</h5>
                    <ul class="list-group list-group-flush">
                        <a href="admin_dashboard.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-speedometer2 me-2"></i>Dashboard
                        </a>
                        <a href="manage_users.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-people me-2"></i>Manage Users
                        </a>
                        <a href="manage_bookings.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-calendar-check me-2"></i>Manage Bookings
                        </a>
                        <a href="system_settings.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-gear me-2"></i>System Settings
                        </a>
                    </ul>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-lg-8">
                <?php if ($update_success): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        Profile updated successfully!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <div class="profile-card bg-white p-4 mb-4">
                    <ul class="nav nav-pills mb-4">
                        <li class="nav-item">
                            <a class="nav-link active" href="#profile" data-bs-toggle="pill">Profile</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#security" data-bs-toggle="pill">Security</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#admin-tools" data-bs-toggle="pill">Admin Tools</a>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- Profile Tab -->
                        <div class="tab-pane fade show active" id="profile">
                            <form method="POST" enctype="multipart/form-data">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" 
                                            name="name" value="<?= htmlspecialchars($admin['name']) ?>">
                                        <?php if (isset($errors['name'])): ?>
                                            <div class="invalid-feedback"><?= $errors['name'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" 
                                            name="email" value="<?= htmlspecialchars($admin['email']) ?>">
                                        <?php if (isset($errors['email'])): ?>
                                            <div class="invalid-feedback"><?= $errors['email'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control" name="phone" 
                                            value="<?= htmlspecialchars($admin['phone'] ?? '') ?>">
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-danger">Update Profile</button>
                            </form>
                        </div>
                        
                        <!-- Security Tab -->
                        <div class="tab-pane fade" id="security">
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Current Password</label>
                                    <input type="password" class="form-control <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>" 
                                        name="current_password">
                                    <?php if (isset($errors['current_password'])): ?>
                                        <div class="invalid-feedback"><?= $errors['current_password'] ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">New Password</label>
                                    <input type="password" class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>" 
                                        name="new_password">
                                    <?php if (isset($errors['new_password'])): ?>
                                        <div class="invalid-feedback"><?= $errors['new_password'] ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <button type="submit" class="btn btn-danger">Change Password</button>
                            </form>
                        </div>
                        
                        <!-- Admin Tools Tab -->
                        <div class="tab-pane fade" id="admin-tools">
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle"></i> These tools are restricted to administrators only
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h5 class="card-title">Quick User Lookup</h5>
                                            <form method="GET" action="user_details.php">
                                                <div class="input-group mb-3">
                                                    <input type="text" class="form-control" placeholder="User ID or Email" name="search">
                                                    <button class="btn btn-outline-danger" type="submit">Search</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h5 class="card-title">System Actions</h5>
                                            <div class="d-grid gap-2">
                                                <a href="backup_db.php" class="btn btn-outline-danger">
                                                    <i class="bi bi-database"></i> Backup Database
                                                </a>
                                                <a href="clear_cache.php" class="btn btn-outline-secondary">
                                                    <i class="bi bi-trash"></i> Clear System Cache
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Admin Activity Log -->
                <div class="profile-card bg-white p-4">
                    <h5 class="mb-3">Recent Admin Actions</h5>
                    <ul class="list-group">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>
                                <i class="bi bi-check-circle text-success"></i> Approved booking #1254
                            </span>
                            <small class="text-muted">2 hours ago</small>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>
                                <i class="bi bi-person-x text-danger"></i> Banned user johndoe@example.com
                            </span>
                            <small class="text-muted">1 day ago</small>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>
                                <i class="bi bi-gear text-primary"></i> Updated system settings
                            </span>
                            <small class="text-muted">3 days ago</small>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>