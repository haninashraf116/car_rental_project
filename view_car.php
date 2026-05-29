<?php
require_once __DIR__ . '/includes/db.php';

session_start();
if (session_status() !== PHP_SESSION_ACTIVE) {
    die("Session is not active!");
}
if ($_SESSION['user_role'] !== 'admin') {
    header("Location: access-denied.php");
    exit();
}
// التحقق من وجود معرف السيارة في الرابط
if (!isset($_GET['id'])) {
    header("Location: manage_cars.php");
    exit();
}

$car_id = (int)$_GET['id'];

// جلب بيانات السيارة من قاعدة البيانات
$car = [];
try {
    $stmt = $conn->prepare("SELECT * FROM cars WHERE id = ?");
    $stmt->bind_param("i", $car_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $car = $result->fetch_assoc();
    
    if (!$car) {
        $_SESSION['error'] = "Car not found";
        header("Location: manage_cars.php");
        exit();
    }
} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    $_SESSION['error'] = "An error occurred while fetching car details";
    header("Location: manage_cars.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($car['name']) ?> - Car Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .car-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 10px;
        }
        .spec-icon {
            font-size: 1.2rem;
            margin-right: 8px;
            color: #0d6efd;
        }
        .detail-card {
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .detail-header {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 10px 10px 0 0;
            font-weight: 600;
        }
        .status-badge {
            font-size: 0.9rem;
            padding: 8px 12px;
        }
        .price-tag {
            font-size: 1.8rem;
            font-weight: bold;
            color: #0d6efd;
        }
        .feature-icon {
            font-size: 1.2rem;
            color: #0d6efd;
        }
    </style>
</head>
<body>
    <?php
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin') {
        include 'includes/admin_navbar.php'; 
    } else {
        include 'includes/navbar.php';
    }
    
    if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show m-3">
            <?= $_SESSION['error'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    
    <div class="container py-5">
        <div class="row mb-4">
            <div class="col-12">
                <h2 class="d-flex justify-content-between align-items-center">
                    <?= htmlspecialchars($car['name']) ?>
                    <span class="badge status-badge <?= $car['status'] === 'available' ? 'bg-success' : 'bg-danger' ?>">
                        <?= ucfirst($car['status']) ?>
                    </span>
                </h2>
            </div>
        </div>
        
        <div class="row">
            <div class="col-lg-6">
                <div class="detail-card">
                    <?php if (!empty($car['image'])): ?>
                        <img src="<?= $car['image'] ?>" class="car-image" alt="<?= htmlspecialchars($car['name']) ?>">
                    <?php else: ?>
                        <div class="car-image bg-light d-flex align-items-center justify-content-center">
                            <i class="bi bi-car-front fs-1 text-muted"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h4><?= htmlspecialchars($car['brand']) ?> <?= htmlspecialchars($car['model']) ?></h4>
                                <p class="text-muted mb-0">Year: <?= $car['year'] ?></p>
                            </div>
                            <div class="price-tag">$<?= number_format($car['price_per_day'], 2) ?>/day</div>
                        </div>
                        
                        <div class="d-flex flex-wrap gap-3 mb-4">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-gear-fill spec-icon"></i>
                                <span><?= ucfirst($car['transmission']) ?> Transmission</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <i class="bi bi-fuel-pump spec-icon"></i>
                                <span><?= ucfirst($car['fuel_type']) ?></span>
                            </div>
                            <div class="d-flex align-items-center">
                                <i class="bi bi-people-fill spec-icon"></i>
                                <span><?= $car['seats'] ?> Seats</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <i class="bi bi-palette-fill spec-icon"></i>
                                <span><?= ucfirst($car['color'] ?? 'N/A') ?></span>
                            </div>
                        </div>
                        
                        <?php if (!empty($car['description'])): ?>
                            <div class="mb-4">
                                <h5>Description</h5>
                                <p><?= nl2br(htmlspecialchars($car['description'])) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="detail-card">
                    <div class="detail-header">
                        <i class="bi bi-info-circle"></i> Car Specifications
                    </div>
                    <div class="p-4">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <h6><i class="bi bi-car-front feature-icon"></i> Brand</h6>
                                <p class="ms-3"><?= htmlspecialchars($car['brand']) ?></p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h6><i class="bi bi-tag feature-icon"></i> Model</h6>
                                <p class="ms-3"><?= htmlspecialchars($car['model']) ?></p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h6><i class="bi bi-calendar feature-icon"></i> Year</h6>
                                <p class="ms-3"><?= $car['year'] ?></p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h6><i class="bi bi-palette feature-icon"></i> Color</h6>
                                <p class="ms-3"><?= ucfirst($car['color'] ?? 'N/A') ?></p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h6><i class="bi bi-gear feature-icon"></i> Transmission</h6>
                                <p class="ms-3"><?= ucfirst($car['transmission']) ?></p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h6><i class="bi bi-fuel-pump feature-icon"></i> Fuel Type</h6>
                                <p class="ms-3"><?= ucfirst($car['fuel_type']) ?></p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h6><i class="bi bi-people feature-icon"></i> Seats</h6>
                                <p class="ms-3"><?= $car['seats'] ?></p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h6>Daily Price</h6>
                                <p>$<?= number_format($car['price_per_day'], 2) ?></p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h6>Status</h6>
                                <p>
                                    <span class="badge <?= $car['status'] === 'available' ? 'bg-success' : 'bg-danger' ?>">
                                        <?= ucfirst($car['status']) ?>
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                
                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                <div class="detail-card mt-4">
                    <div class="detail-header">
                        <i class="bi bi-gear"></i> Admin Actions
                    </div>
                    <div class="p-4">
                        <div class="d-flex gap-3">
                            <a href="edit_car.php?id=<?= $car['id'] ?>" class="btn btn-warning flex-grow-1">
                                <i class="bi bi-pencil"></i> Edit Car
                            </a>
                            <button class="btn btn-danger flex-grow-1 delete-car" data-id="<?= $car['id'] ?>">
                                <i class="bi bi-trash"></i> Delete Car
                            </button>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                
                <?php if ($_SESSION['user_role'] === 'customer' && $car['status'] === 'available'): ?>
                <div class="detail-card mt-4">
                    <div class="detail-header">
                        <i class="bi bi-calendar-check"></i> Rent This Car
                    </div>
                    <div class="p-4">
                        <a href="rent_car.php?id=<?= $car['id'] ?>" class="btn btn-primary w-100">
                            <i class="bi bi-calendar-plus"></i> Book Now
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Delete confirmation
        document.querySelectorAll('.delete-car').forEach(btn => {
            btn.addEventListener('click', function() {
                const carId = this.getAttribute('data-id');
                
                Swal.fire({
                    title: 'Are you sure?',
                    text: "You won't be able to revert this!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = `delete_car.php?id=${carId}`;
                    }
                });
            });
        });
    </script>
</body>
</html>