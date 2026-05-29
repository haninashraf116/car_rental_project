<?php
include 'includes/db.php';
session_start();

$brand = $_GET['brand'] ?? '';
$fuel = $_GET['fuel'] ?? '';
$transmission = $_GET['transmission'] ?? '';
$sort = $_GET['sort'] ?? '';
$page = isset($_GET['page']) ? max((int)$_GET['page'], 1) : 1;

$limit = 6;
$offset = ($page - 1) * $limit;

// بناء الاستعلام مع الشروط
$where = "WHERE status = 'available'";
$params = [];
$types = "";

if (!empty($brand)) {
    $where .= " AND brand = ?";
    $params[] = $brand;
    $types .= "s";
}
if (!empty($fuel)) {
    $where .= " AND fuel_type = ?";
    $params[] = $fuel;
    $types .= "s";
}
if (!empty($transmission)) {
    $where .= " AND transmission = ?";
    $params[] = $transmission;
    $types .= "s";
}

// ترتيب
$orderBy = "ORDER BY id DESC";
if ($sort == "price_asc") $orderBy = "ORDER BY price_per_day ASC";
elseif ($sort == "price_desc") $orderBy = "ORDER BY price_per_day DESC";
elseif ($sort == "model_asc") $orderBy = "ORDER BY model ASC";
elseif ($sort == "model_desc") $orderBy = "ORDER BY model DESC";

// العد الكلي للنتائج
$count_sql = "SELECT COUNT(*) FROM cars $where";
$count_stmt = $conn->prepare($count_sql);
if ($types) $count_stmt->bind_param($types, ...$params);
$count_stmt->execute();
$count_stmt->bind_result($total_cars);
$count_stmt->fetch();
$count_stmt->close();

$total_pages = ceil($total_cars / $limit);

// استعلام البيانات مع الترتيب والتقسيم
$sql = "SELECT * FROM cars $where $orderBy LIMIT $limit OFFSET $offset";
$stmt = $conn->prepare($sql);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$cars = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Available Cars</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>

<!-- Navbar -->
<?php
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin') {
    include 'includes/admin_navbar.php'; 
} else {
    include 'includes/navbar.php';
}
?>

<!-- Hero Section -->
<section class="text-white text-center d-flex align-items-center justify-content-center" style="background: url('assets/images/pexels-lynxexotics-3802510.jpg') center/cover no-repeat; height: 57vh;">
    <div class="bg-dark bg-opacity-50 w-100 h-100 d-flex flex-column justify-content-center align-items-center">
        <h1 class="display-5 fw-bold">Discover Your Perfect Car</h1>
        <p class="lead mb-4">Browse and book the best cars for your journey</p>
        <a href="#filters" class="btn btn-danger px-4 py-2">Browse Cars</a>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-4">Browse Available Cars</h2>

        <!-- Filter Form -->
        <form method="GET" class="row g-3 mb-4" id="filters">
            <div class="col-md-3">
                <select name="brand" class="form-select">
                    <option value="">All Brands</option>
                    <option value="Toyota" <?= $brand == 'Toyota' ? 'selected' : '' ?>>Toyota</option>
                    <option value="BMW" <?= $brand == 'BMW' ? 'selected' : '' ?>>BMW</option>
                    <option value="Hyundai" <?= $brand == 'Hyundai' ? 'selected' : '' ?>>Hyundai</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="fuel" class="form-select">
                    <option value="">All Fuel Types</option>
                    <option value="petrol" <?= $fuel == 'petrol' ? 'selected' : '' ?>>Petrol</option>
                    <option value="diesel" <?= $fuel == 'diesel' ? 'selected' : '' ?>>Diesel</option>
                    <option value="electric" <?= $fuel == 'electric' ? 'selected' : '' ?>>Electric</option>
                    <option value="gasoline" <?= $fuel == 'gasoline' ? 'selected' : '' ?>>Gasoline</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="transmission" class="form-select">
                    <option value="">All Transmissions</option>
                    <option value="manual" <?= $transmission == 'manual' ? 'selected' : '' ?>>Manual</option>
                    <option value="automatic" <?= $transmission == 'automatic' ? 'selected' : '' ?>>Automatic</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="sort" class="form-select">
                    <option value="">Sort By</option>
                    <option value="price_asc" <?= $sort == 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                    <option value="price_desc" <?= $sort == 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                    <option value="model_asc" <?= $sort == 'model_asc' ? 'selected' : '' ?>>Model: Old to New</option>
                    <option value="model_desc" <?= $sort == 'model_desc' ? 'selected' : '' ?>>Model: New to Old</option>
                </select>
            </div>
            <div class="col-md-12 d-flex gap-2">
                <button type="submit" class="btn btn-danger">
                    <i class="bi bi-funnel"></i> Apply Filters
                </button>
                <a href="cars.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                </a>
            </div>
        </form>

        <!-- Cars List -->
        <div class="row">
            <?php if ($cars->num_rows > 0): ?>
                <?php while ($car = $cars->fetch_assoc()): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 shadow-sm rounded-4 overflow-hidden">
                            <img src="<?= $car['image'] ?>" class="card-img-top object-fit-cover" style="height: 200px;" alt="<?= htmlspecialchars($car['name']) ?>">
                            <div class="card-body">
                                <h5 class="card-title fw-bold"><?= htmlspecialchars($car['name']) ?></h5>
                                <p class="text-muted mb-2"><?= htmlspecialchars($car['brand']) ?> • <?= htmlspecialchars($car['model']) ?></p>
                                <ul class="list-unstyled small mb-3">
                                    <li><i class="bi bi-people-fill me-1"></i> <?= $car['seats'] ?> Seats</li>
                                    <li><i class="bi bi-gear-fill me-1"></i> <?= ucfirst($car['transmission']) ?></li>
                                    <li><i class="bi bi-fuel-pump-fill me-1"></i> <?= ucfirst($car['fuel_type']) ?></li>
                                </ul>
                            </div>
                            <div class="card-footer bg-white border-top-0">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="h5 mb-0 text-black fw-semibold">$<?= $car['price_per_day'] ?>/day</span>
                                    <a href="car-details.php?id=<?= $car['id'] ?>" class="btn btn-sm btn-outline-danger">View Details</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12 text-center">
                    <p class="text-muted">No vehicles found with the selected filters.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
                                <?= $i ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
