<?php
session_start();
require_once 'includes/db.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user data
$user = $conn->query("
    SELECT * FROM users 
    WHERE id = $user_id
")->fetch_assoc();

// Fetch user's bookings count
$bookings_count = $conn->query("
    SELECT COUNT(*) as count FROM bookings 
    WHERE user_id = $user_id
")->fetch_assoc()['count'];

// Handle profile updates
$update_success = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    
    // Validate inputs
    if (empty($name)) {
        $errors['name'] = "Name is required";
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Valid email is required";
    }
    
    // Check if password is being changed
    if (!empty($current_password) || !empty($new_password)) {
        if (!password_verify($current_password, $user['password'])) {
            $errors['current_password'] = "Current password is incorrect";
        } elseif (strlen($new_password) < 8) {
            $errors['new_password'] = "New password must be at least 8 characters";
        }
    }
    
    // Update if no errors
    if (empty($errors)) {
        $password_sql = !empty($new_password) ? ", password = '" . password_hash($new_password, PASSWORD_DEFAULT) . "'" : "";
        
        $stmt = $conn->prepare("
            UPDATE users 
            SET name = ?, email = ?, phone = ?, address = ? $password_sql
            WHERE id = ?
        ");
        
        $params = [$name, $email, $phone, $address, $user_id];
        $types = "ssssi";
        
        if ($stmt->execute($params)) {
            $update_success = true;
            // Refresh user data
            $user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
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
    <title>My Profile - H&M CINA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
    body {
        overflow-x: hidden;
    }
    .container, .profile-card, .tab-content, .tab-pane {
        margin-bottom: 0;
        padding-bottom: 0;
        border: none;
    }
    .profile-card {
        border-radius: 15px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    .stat-card {
        transition: transform 0.3s;
        border-left: 4px solid #0d6efd;
    }
    .stat-card:hover {
        transform: translateY(-5px);
    }
    .nav-pills .nav-link {
        background-color: #f8f9fa;
        color: #333;
        transition: all 0.3s ease;
    }
    .nav-pills .nav-link.active {
        background-color: #e2e6ea;
        font-weight: bold;
    }
    .nav-pills .nav-link:hover {
        background-color: #e2e6ea;
    }
    footer {
        margin-top: auto;
    }
    /* الحل الجديد: إصلاح الحدود الحمراء */
    .alert-warning {
        border-color: #ffc107 !important;
    }
    .card {
        border: 1px solid #dee2e6 !important;
    }

</style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container py-5">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-4 mb-4">
                <div class="profile-card bg-white p-4 text-center mb-4">
                    <h4><?= htmlspecialchars($user['name']) ?></h4>
                    <p class="text-muted mb-3">Member since <?= date('M Y', strtotime($user['created_at'])) ?></p>
                </div>
                
                <div class="profile-card bg-white p-4">
                    <h5 class="mb-3">Account Stats</h5>
                    <div class="stat-card bg-light p-3 mb-3 rounded">
                        <div class="d-flex justify-content-between">
                            <span>Bookings</span>
                            <span class="fw-bold"><?= $bookings_count ?></span>
                        </div>
                        <div class="progress mt-2" style="height: 5px;">
                            <div class="progress-bar" style="width: <?= min($bookings_count * 10, 100) ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-light p-3 mb-3 rounded">
                        <div class="d-flex justify-content-between">
                            <span>Member Level</span>
                            <span class="fw-bold">
                                <?= $bookings_count > 10 ? 'Gold' : ($bookings_count > 5 ? 'Silver' : 'Standard') ?>
                            </span>
                        </div>
                        <div class="progress mt-2" style="height: 5px;">
                            <div class="progress-bar" style="width: <?= min($bookings_count * 10, 100) ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-light p-3 rounded">
                        <div class="d-flex justify-content-between">
                            <span>Verified</span>
                            <span class="fw-bold">
                                <?= $user['is_verified'] ? 'Verified' : 'Not Verified' ?>
                                <i class="bi <?= $user['is_verified'] ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' ?>"></i>
                            </span>
                        </div>
                    </div>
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
                
                <?php if (!empty($errors['database'])): ?>
                    <div class="alert alert-danger">
                        <?= $errors['database'] ?>
                    </div>
                <?php endif; ?>
                
                <div class="profile-card bg-white p-4 mb-4">
                    <ul class="nav nav-pills mb-4 justify-content-center gap-3">
                        <li class="nav-item">
                            <a class="nav-link active px-4 py-2 rounded-pill" href="#profile" data-bs-toggle="pill">Profile</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link px-4 py-2 rounded-pill" href="#bookings" data-bs-toggle="pill">My Bookings</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link px-4 py-2 rounded-pill" href="#security" data-bs-toggle="pill">Security</a>
                        </li>
                    </ul>

                    
                    <div class="tab-content">
                        <!-- Profile Tab -->
                        <div class="tab-pane fade show active" id="profile">
                            <form method="POST">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" 
                                            name="name" value="<?= htmlspecialchars($user['name']) ?>">
                                        <?php if (isset($errors['name'])): ?>
                                            <div class="invalid-feedback"><?= $errors['name'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" 
                                            name="email" value="<?= htmlspecialchars($user['email']) ?>">
                                        <?php if (isset($errors['email'])): ?>
                                            <div class="invalid-feedback"><?= $errors['email'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control" name="phone" 
                                            value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Address</label>
                                        <input type="text" class="form-control" name="address" 
                                            value="<?= htmlspecialchars($user['address'] ?? '') ?>">
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Update Profile</button>
                            </form>
                        </div>
                        
                        <!-- Bookings Tab -->
                        <div class="tab-pane fade" id="bookings">
                            <h5 class="mb-3">Recent Bookings</h5>
                            <?php
                            $bookings = $conn->query("
                                SELECT b.*, c.name as car_name, c.image as car_image 
                                FROM bookings b
                                JOIN cars c ON b.car_id = c.id
                                WHERE b.user_id = $user_id
                                ORDER BY b.start_date DESC
                                LIMIT 5
                            ");
                            
                            if ($bookings->num_rows > 0): ?>
                                <div class="list-group">
                                    <?php while ($booking = $bookings->fetch_assoc()): ?>
                                        <a href="booking-details.php?id=<?= $booking['id'] ?>" 
                                        class="list-group-item list-group-item-action">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1"><?= htmlspecialchars($booking['car_name']) ?></h6>
                                                <small class="text-<?= 
                                                    $booking['status'] == 'confirmed' ? 'success' : 
                                                    ($booking['status'] == 'cancelled' ? 'danger' : 'warning')
                                                ?>">
                                                    <?= ucfirst($booking['status']) ?>
                                                </small>
                                            </div>
                                            <p class="mb-1">
                                                <?= date('M d, Y', strtotime($booking['start_date'])) ?> - 
                                                <?= date('M d, Y', strtotime($booking['end_date'])) ?>
                                            </p>
                                            <small>Total: $<?= number_format($booking['total_price'], 2) ?></small>
                                        </a>
                                    <?php endwhile; ?>
                                </div>
                                <div class="mt-3">
                                    <a href="my-bookings.php" class="btn btn-outline-primary">View All Bookings</a>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    You don't have any bookings yet. 
                                    <a href="cars.php" class="alert-link">Browse our cars</a> to make your first booking.
                                </div>
                            <?php endif; ?>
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
                                    <div class="form-text">Password must be at least 8 characters</div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Change Password</button>
                            </form>
                            
                            <hr class="my-4">
                            
                            <h5 class="mb-3">Two-Factor Authentication</h5>
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">Status: 
                                        <span class="badge bg-<?= $user['2fa_enabled'] ? 'success' : 'secondary' ?>">
                                            <?= $user['2fa_enabled'] ? 'Enabled' : 'Disabled' ?>
                                        </span>
                                    </h6>
                                    <p class="text-muted small mb-0">
                                        Add an extra layer of security to your account
                                    </p>
                                </div>
                                <button class="btn btn-<?= $user['2fa_enabled'] ? 'outline-danger' : 'outline-success' ?>">
                                    <?= $user['2fa_enabled'] ? 'Disable' : 'Enable' ?> 2FA
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Documents Section -->
                <div class="profile-card bg-white p-4">
                    <h5 class="mb-3">My Documents</h5>
                    <div class="alert alert-warning" style="cursor: default; pointer-events: none;">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        Please upload your driver's license for faster bookings
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="mb-0">Driver's License</h6>
                                            <small class="text-muted">
                                                <?= $user['license_uploaded'] ? 'Verified' : 'Not Uploaded' ?>
                                            </small>
                                        </div>
                                        <button class="btn btn-sm btn-<?= $user['license_uploaded'] ? 'outline-secondary' : 'primary' ?>">
                                            <?= $user['license_uploaded'] ? 'Update' : 'Upload' ?>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="mb-0">Payment Methods</h6>
                                            <small class="text-muted">2 cards saved</small>
                                        </div>
                                        <button class="btn btn-sm btn-outline-primary">Manage</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>      