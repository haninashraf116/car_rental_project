<?php
session_start();
require_once 'includes/db.php';

$required_role = 'customer';
require_once __DIR__ . '/includes/auth.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// جلب بيانات المستخدم بشكل آمن
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// التأكد من وجود بيانات المستخدم
if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}
// جلب البيانات من قاعدة البيانات
$total_bookings_query = $conn->query("SELECT COUNT(*) AS total_bookings FROM bookings WHERE user_id = $user_id");
$total_bookings = $total_bookings_query->fetch_assoc()['total_bookings'];

$active_bookings_query = $conn->query("SELECT COUNT(*) AS active_bookings FROM bookings WHERE user_id = $user_id AND status = 'confirmed'");
$active_bookings = $active_bookings_query->fetch_assoc()['active_bookings'];

$pending_bookings_query = $conn->query("SELECT COUNT(*) AS pending_bookings FROM bookings WHERE user_id = $user_id AND status = 'pending'");
$pending_bookings = $pending_bookings_query->fetch_assoc()['pending_bookings'];

$cancelled_bookings_query = $conn->query("SELECT COUNT(*) AS cancelled_bookings FROM bookings WHERE user_id = $user_id AND status = 'cancelled'");
$cancelled_bookings = $cancelled_bookings_query->fetch_assoc()['cancelled_bookings'];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="assets/css/dashboard.css" rel="stylesheet">
</head>
<body class="light-mode">
    <div class="wrapper">
        <!-- Sidebar -->
        <nav id="sidebar" class="bg-dark">
            <div class="sidebar-header text-center py-4">
                <h4 class="text-white">M&H CINA</h4>
            </div>
            <ul class="list-unstyled components">
                <li class="active">
                    <a href="#"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
                </li>
                <li>
                    <a href="cars.php"><i class="bi bi-car-front me-2"></i> Available Cars</a>
                </li>
                <li>
                    <a href="my-bookings.php"><i class="bi bi-calendar-check me-2"></i> My Bookings</a>
                </li>
                <li>
                    <a href="profile.php"><i class="bi bi-person me-2"></i> Profile</a>
                </li>
                <li>
                    <a href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
                </li>
                <li>
                    <a href="index.php"><i class="bi bi-house-door me-2"></i> Back to Home</a>
                </li>
            </ul>
        </nav>

        <!-- Page Content -->
        <div id="content" class="bg-light">
            <!-- Top Navbar -->
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button type="button" id="sidebarCollapse" class="btn btn-outline-secondary">
                        <i class="bi bi-list"></i>
                    </button>
                    
                    <div class="d-flex align-items-center">
                        
                        <div class="dropdown">
                            <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" id="userDropdown" data-bs-toggle="dropdown">
                                <!-- <img src="" alt="User" class="rounded-circle me-2"> -->
                                <span><?php echo htmlspecialchars($user['name']); ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person me-2"></i> Profile</a></li>
                                <!-- <li><a class="dropdown-item" href="settings.php"><i class="bi bi-gear me-2"></i> Settings</a></li> -->
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <div class="container-fluid py-4">
                <div class="row mb-4">
                    <div class="col-12">
                        <h2 class="mb-0">Welcome back, <?php echo htmlspecialchars($user['name']); ?>!</h2>
                        <p class="text-muted">Here's what's happening with your bookings</p>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="row">
                    <div class="col-md-3 mb-4">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Total Bookings</h6>
                                        <h2 class="mb-0"><?= $total_bookings ?></h2>
                                    </div>
                                    <i class="bi bi-calendar-check fs-1"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Active Bookings</h6>
                                        <h2 class="mb-0"><?= $active_bookings ?></h2>
                                    </div>
                                    <i class="bi bi-car-front fs-1"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card stat-card bg-warning text-dark">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Pending Bookings</h6>
                                        <h2 class="mb-0"><?= $pending_bookings ?></h2>
                                    </div>
                                    <i class="bi bi-clock fs-1"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card stat-card bg-danger text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Cancelled Bookings</h6>
                                        <h2 class="mb-0"><?= $cancelled_bookings ?></h2>
                                    </div>
                                    <i class="bi bi-x-circle fs-1"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Bookings & Available Cars -->
                <div class="row">
                    <div class="col-lg-8 mb-4">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Recent Bookings</h5>
                            </div>
                            <div class="card-body">
                                <!-- بدلاً من الجدول النصي -->
<div class="table-responsive">
    <table class="table table-hover">
        <thead>
            <tr>
                <th>Car</th>
                <th>Dates</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php
            // 1. دالة تحديد لون حالة الحجز (يُفضل وضعها في ملف functions.php أو أعلى الصفحة)
            function getStatusColor($status) {
                $status = strtolower($status);
                return match($status) {
                    'confirmed' => 'success',
                    'pending'   => 'warning',
                    'cancelled' => 'danger',
                    default     => 'secondary'
                };
            }

            // 2. استعلام أكثر أمانًا باستخدام Prepared Statements
            $stmt = $conn->prepare("
                SELECT b.*, c.name AS car_name 
                FROM bookings b
                JOIN cars c ON b.car_id = c.id
                WHERE b.user_id = ? 
                ORDER BY b.start_date DESC 
                LIMIT 3
            ");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $bookings = $stmt->get_result();

            // 3. عرض البيانات مع معالجة الأخطاء
            if ($bookings->num_rows > 0) {
                while ($booking = $bookings->fetch_assoc()) {
                    echo '
                    <tr>
                        <td>' . htmlspecialchars($booking['car_name'] ?? 'N/A') . '</td>
                        <td>' . date('M d', strtotime($booking['start_date'])) . ' - ' . 
                                date('M d, Y', strtotime($booking['end_date'])) . '</td>
                        <td>
                            <span class="badge bg-' . getStatusColor($booking['status']) . '">
                                ' . htmlspecialchars($booking['status']) . '
                            </span>
                        </td>
                        <td>
                            <a href="booking-details.php?id=' . $booking['id'] . '" 
                                class="btn btn-sm btn-primary">
                                <i class="bi bi-eye"></i> View
                            </a>
                        </td>
                    </tr>';
                }
            } else {
                echo '
                <tr>
                    <td colspan="4" class="text-center py-4">
                        <div class="alert alert-info">
                            <i class="bi bi-calendar-x"></i> No bookings found
                        </div>
                    </td>
                </tr>';
            }

            $stmt->close();
        ?>
        </tbody>
    </table>
    </div>
    </div>
    </div>
    </div>
        <!-- Recommended Cars -->
        <div class="col-lg-4 mb-4">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Recommended Cars</h5>
                </div>
                <div class="card-body">
                <?php
            // استعلام متقدم بحساب متوسط التقييمات
            $recommended_query = "
                SELECT 
                    c.*,
                    COALESCE(AVG(r.rating), 0) as avg_rating,
                    COUNT(r.id) as reviews_count
                FROM cars c
                LEFT JOIN reviews r ON c.id = r.car_id
                WHERE c.status = 'available'
                GROUP BY c.id
                ORDER BY avg_rating DESC, reviews_count DESC
                LIMIT 3
            ";
            
            $recommended_cars = $conn->query($recommended_query);
            
            if ($recommended_cars && $recommended_cars->num_rows > 0) {
                while ($car = $recommended_cars->fetch_assoc()) {
                    $rating_stars = str_repeat('★', round($car['avg_rating'])) . 
                                str_repeat('☆', 5 - round($car['avg_rating']));
                    
                        echo '
                        <div class="car-card mb-3">
                            <img src="' . htmlspecialchars($car['image']) . '" 
                                class="img-fluid rounded"
                                style="height:120px;width:100%;object-fit:cover;">
                            <div class="mt-2">
                                <h6 class="mb-1">' . htmlspecialchars($car['name']) . '</h6>
                                <div class="mb-2 small text-warning">' . $rating_stars . '
                                    <span class="text-muted ms-1">(' . round($car['avg_rating'], 1) . ')</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-muted small">$' . number_format($car['price_per_day'], 2) . '/day</span>
                                    <a href="car-details.php?id=' . $car['id'] . '" 
                                    class="btn btn-sm btn-primary">
                                    Book Now
                                    </a>
                                </div>
                            </div>
                        </div>';
                        
                }
            } else {
                echo '<div class="alert alert-warning">No recommended cars available</div>';
            }
            ?>
        </div>
    </div>
</div>

                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/dashboard.js"></script>
</body>
</html>