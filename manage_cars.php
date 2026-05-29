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

// Pagination setup
$per_page = 8;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page > 1) ? ($page * $per_page) - $per_page : 0;

// Search and filter
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$transmission = $_GET['transmission'] ?? '';
$fuel_type = $_GET['fuel_type'] ?? '';

// Build WHERE conditions
$conditions = [];
$params = [];

if (!empty($search)) {
    $conditions[] = "(name LIKE ? OR brand LIKE ? OR model LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($status) && in_array($status, ['available', 'unavailable'])) {
    $conditions[] = "status = ?";
    $params[] = $status;
}

if (!empty($transmission) && in_array($transmission, ['manual', 'automatic'])) {
    $conditions[] = "transmission = ?";
    $params[] = $transmission;
}

if (!empty($fuel_type) && in_array($fuel_type, ['gasoline', 'diesel', 'electric', 'hybrid'])) {
    $conditions[] = "fuel_type = ?";
    $params[] = $fuel_type;
}

$where = $conditions ? "WHERE " . implode(" AND ", $conditions) : '';

// Get total cars
$total_query = "SELECT COUNT(*) FROM cars $where";
$stmt = $conn->prepare($total_query);
if ($params) {
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
}
$stmt->execute();
$total = $stmt->get_result()->fetch_row()[0];
$pages = ceil($total / $per_page);

// Get cars with pagination
$cars_query = "SELECT * FROM cars $where ORDER BY status, name LIMIT ?, ?";
$params[] = $start;
$params[] = $per_page;

$stmt = $conn->prepare($cars_query);
$stmt->bind_param(str_repeat('s', count($params)), ...$params);
$stmt->execute();
$cars = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Cars</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .car-img {
            height: 180px;
            object-fit: cover;
            border-radius: 8px 8px 0 0;
        }
        .badge-available {
            background-color: #28a745;
        }
        .badge-unavailable {
            background-color: #dc3545;
        }
        .car-card {
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
        }
        .car-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .filter-row {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        .action-buttons .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        .car-price {
            font-size: 1.2rem;
            font-weight: bold;
            color: #0d6efd;
        }
        .car-specs {
            font-size: 0.9rem;
            color: #6c757d;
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
    ?>
    
    <div class="container-fluid mt-4">
        <!-- Filter Row -->
        <div class="row filter-row mb-4">
            <div class="col-12">
                <form method="GET" action="manage_cars.php" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Search</label>
                        <input type="text" class="form-control" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search by name, brand or model">
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="">All</option>
                            <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Available</option>
                            <option value="unavailable" <?= $status === 'unavailable' ? 'selected' : '' ?>>Unavailable</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Transmission</label>
                        <select class="form-select" name="transmission">
                            <option value="">All</option>
                            <option value="manual" <?= $transmission === 'manual' ? 'selected' : '' ?>>Manual</option>
                            <option value="automatic" <?= $transmission === 'automatic' ? 'selected' : '' ?>>Automatic</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Fuel Type</label>
                        <select class="form-select" name="fuel_type">
                            <option value="">All</option>
                            <option value="gasoline" <?= $fuel_type === 'gasoline' ? 'selected' : '' ?>>Gasoline</option>
                            <option value="diesel" <?= $fuel_type === 'diesel' ? 'selected' : '' ?>>Diesel</option>
                            <option value="electric" <?= $fuel_type === 'electric' ? 'selected' : '' ?>>Electric</option>
                            <option value="hybrid" <?= $fuel_type === 'hybrid' ? 'selected' : '' ?>>Hybrid</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-filter"></i> Apply Filters
                        </button>
                        <a href="manage_cars.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-counterclockwise"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="row mb-3">
            <div class="col-12 d-flex justify-content-between align-items-center">
                <h4><i class="bi bi-car-front"></i> Manage Cars</h4>
                <a href="add_car.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Add New Car
                </a>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <div class="row">
            <?php if ($cars->num_rows > 0): ?>
                <?php while($car = $cars->fetch_assoc()): ?>
                <div class="col-md-3 mb-4">
                    <div class="card car-card shadow-sm">
                        <?php if (!empty($car['image'])): ?>
                            <img src="<?= $car['image'] ?>" class="card-img-top car-img" alt="<?= htmlspecialchars($car['name']) ?>">
                        <?php else: ?>
                            <div class="bg-light d-flex align-items-center justify-content-center" style="height: 180px;">
                                <i class="bi bi-car-front fs-1 text-muted"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title mb-0"><?= htmlspecialchars($car['name']) ?></h5>
                                <span class="badge rounded-pill <?= $car['status'] === 'available' ? 'badge-available' : 'badge-unavailable' ?>">
                                    <?= ucfirst($car['status']) ?>
                                </span>
                            </div>
                            
                            <p class="card-text text-muted mb-1">
                                <small><?= htmlspecialchars($car['brand']) ?> <?= htmlspecialchars($car['model']) ?> (<?= $car['year'] ?>)</small>
                            </p>
                            
                            <div class="car-specs mb-2">
                                <span class="d-block"><i class="bi bi-gear"></i> <?= ucfirst($car['transmission']) ?></span>
                                <span class="d-block"><i class="bi bi-fuel-pump"></i> <?= ucfirst($car['fuel_type']) ?></span>
                                <span class="d-block"><i class="bi bi-people"></i> <?= $car['seats'] ?> seats</span>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div class="car-price">$<?= number_format($car['price_per_day'], 2) ?>/day</div>
                                <div class="action-buttons">
                                    <a href="view_car.php?id=<?= $car['id'] ?>" class="btn btn-sm btn-info" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="edit_car.php?id=<?= $car['id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button class="btn btn-sm btn-danger delete-car" data-id="<?= $car['id'] ?>" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info text-center py-4">
                        <i class="bi bi-info-circle fs-4"></i>
                        <h5 class="mt-2">No cars found</h5>
                        <p class="mb-0">Try adjusting your search or filter criteria</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <nav aria-label="Page navigation">
            <ul class="pagination justify-content-center mt-4">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page-1])) ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php for($i = 1; $i <= $pages; $i++): ?>
                    <li class="page-item <?= $page == $i ? 'active' : '' ?>">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>

                <?php if ($page < $pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page+1])) ?>" aria-label="Next">
                            <span aria-hidden="true">&raquo;</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>

        <div class="text-muted text-center mb-4">
            Showing <?= $start+1 ?> to <?= min($start + $per_page, $total) ?> of <?= $total ?> cars
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Delete confirmation with SweetAlert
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

        // Show success message from session
        <?php if (isset($_SESSION['swal_success'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: '<?= $_SESSION['swal_success'] ?>',
                timer: 3000,
                timerProgressBar: true,
                showConfirmButton: false
            });
            <?php unset($_SESSION['swal_success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>