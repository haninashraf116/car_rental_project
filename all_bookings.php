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
$per_page = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page > 1) ? ($page * $per_page) - $per_page : 0;

// Filter parameters
$status = $_GET['status'] ?? '';
$payment_status = $_GET['payment_status'] ?? ''; // New payment status filter
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';

// Build WHERE conditions
$conditions = [];
$params = [];
$types = ''; // To store parameter types

if (!empty($status) && in_array($status, ['pending', 'confirmed', 'cancelled'])) {
    $conditions[] = "b.status = ?";
    $params[] = $status;
    $types .= 's';
}

// Add payment status filter
if (!empty($payment_status) && in_array($payment_status, ['paid', 'unpaid'])) {
    $conditions[] = "b.payment_status = ?";
    $params[] = $payment_status;
    $types .= 's';
}

if (!empty($date_from)) {
    $conditions[] = "b.end_date >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if (!empty($date_to)) {
    $conditions[] = "b.start_date <= ?";
    $params[] = $date_to;
    $types .= 's';
}

if (!empty($search)) {
    $conditions[] = "(u.name LIKE ? OR c.name LIKE ? OR b.id = ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'ss'; // Two strings for LIKE conditions
    
    // Add ID search if numeric
    if (is_numeric($search)) {
        $params[] = $search;
        $types .= 'i'; // Integer for ID
    } else {
        $params[] = '0';
        $types .= 'i';
    }
}

$where = $conditions ? "WHERE " . implode(" AND ", $conditions) : '';

// Get total bookings count
$total_query = "SELECT COUNT(*) FROM bookings b
                LEFT JOIN users u ON b.user_id = u.id
                LEFT JOIN cars c ON b.car_id = c.id
                $where";
$stmt = $conn->prepare($total_query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$total = $stmt->get_result()->fetch_row()[0];
$pages = ceil($total / $per_page);

// Get bookings data
$bookings_query = "SELECT b.*, u.name as user_name, c.name as car_name, c.image as car_image 
                FROM bookings b
                LEFT JOIN users u ON b.user_id = u.id
                LEFT JOIN cars c ON b.car_id = c.id
                $where
                ORDER BY b.created_at DESC
                LIMIT ?, ?";

// Add pagination parameters
$params[] = $start;
$params[] = $per_page;
$types .= 'ii'; // Two integers for LIMIT

$stmt = $conn->prepare($bookings_query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$bookings = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .badge-pending { background-color: #ffc107; color: #000; }
        .badge-confirmed { background-color: #28a745; }
        .badge-cancelled { background-color: #dc3545; }
        .badge-completed { background-color: #17a2b8; }
        .badge-paid { background-color: #28a745; }
        .badge-unpaid { background-color: #6c757d; }
        .booking-img {
            width: 80px;
            height: 50px;
            object-fit: cover;
            border-radius: 4px;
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
        <div class="card shadow">
            <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
                <h4 class="mb-0"><i class="bi bi-calendar-check"></i> Manage Bookings</h4>
                <a href="#" class="btn btn-dark btn-sm" data-bs-toggle="modal" data-bs-target="#filtersModal">
                    <i class="bi bi-funnel"></i> Filters
                </a>
            </div>
            <div class="card-body">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?= $_SESSION['success'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Booking ID</th>
                                <th>Car</th>
                                <th>Customer</th>
                                <th>Dates</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($bookings->num_rows > 0): ?>
                                <?php while($booking = $bookings->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?= $booking['id'] ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <?php if (!empty($booking['car_image'])): ?>
                                                <img src="<?= $booking['car_image'] ?>" class="booking-img me-2" alt="<?= htmlspecialchars($booking['car_name']) ?>">
                                            <?php endif; ?>
                                            <div>
                                                <div class="fw-bold"><?= htmlspecialchars($booking['car_name']) ?></div>
                                                <small class="text-muted"><?= date('M d, Y', strtotime($booking['start_date'])) ?> to <?= date('M d, Y', strtotime($booking['end_date'])) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($booking['user_name']) ?></td>
                                    <td>
                                        <?= date('M d', strtotime($booking['start_date'])) ?> - 
                                        <?= date('M d, Y', strtotime($booking['end_date'])) ?>
                                        <div class="text-muted small"><?= (new DateTime($booking['start_date']))->diff(new DateTime($booking['end_date']))->days ?> days</div>
                                    </td>
                                    <td class="fw-bold">$<?= number_format($booking['total_price'], 2) ?></td>
                                    <td>
                                        <span class="badge rounded-pill badge-<?= $booking['status'] ?>">
                                            <?= ucfirst($booking['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill badge-<?= $booking['payment_status'] ?>">
                                            <?= ucfirst($booking['payment_status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <!-- أيقونة العرض -->
                                            <a href="view_booking.php?id=<?= $booking['id'] ?>" 
                                            class="btn btn-sm btn-outline-primary action-btn" 
                                            title="View Details"
                                            data-bs-toggle="tooltip">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            
                                            <?php if ($booking['status'] === 'pending'): ?>
                                                <!-- أيقونة التأكيد -->
                                                <a href="confirm_booking.php?id=<?= $booking['id'] ?>" 
                                                class="btn btn-sm btn-outline-success action-btn confirm-btn" 
                                                title="Confirm Booking"
                                                data-bs-toggle="tooltip">
                                                    <i class="bi bi-check-lg"></i>
                                                </a>
                                                
                                                <!-- أيقونة الإلغاء -->
                                                <a href="cancel_booking.php?id=<?= $booking['id'] ?>" 
                                                class="btn btn-sm btn-outline-danger action-btn cancel-btn" 
                                                title="Cancel Booking"
                                                data-bs-toggle="tooltip">
                                                    <i class="bi bi-x-lg"></i>
                                                </a>
                                                
                                            <?php elseif ($booking['status'] === 'confirmed' && $booking['payment_status'] === 'unpaid'): ?>
                                                <!-- أيقونة الدفع -->
                                                <a href="mark_paid.php?id=<?= $booking['id'] ?>" 
                                                class="btn btn-sm btn-outline-success action-btn" 
                                                title="Mark as Paid"
                                                data-bs-toggle="tooltip">
                                                    <i class="bi bi-cash"></i>
                                                </a>
                                                
                                            <?php elseif ($booking['status'] === 'confirmed' && strtotime($booking['end_date']) < time()): ?>
                                                <!-- أيقونة الإكمال -->
                                                <a href="complete_booking.php?id=<?= $booking['id'] ?>" 
                                                class="btn btn-sm btn-outline-info action-btn" 
                                                title="Mark Completed"
                                                data-bs-toggle="tooltip">
                                                    <i class="bi bi-check-all"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4">No bookings found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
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

                <div class="text-muted text-center">
                    Showing <?= $start+1 ?> to <?= min($start + $per_page, $total) ?> of <?= $total ?> bookings
                </div>
            </div>
        </div>
    </div>

<!-- Filters Modal -->
<div class="modal fade" id="filtersModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Filter Bookings</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="GET">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Booking Status</label>
                            <select class="form-select" name="status">
                                <option value="">All Statuses</option>
                                <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="confirmed" <?= $status === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Payment Status</label>
                            <select class="form-select" name="payment_status">
                                <option value="">All Payments</option>
                                <option value="paid" <?= $payment_status === 'paid' ? 'selected' : '' ?>>Paid</option>
                                <option value="unpaid" <?= $payment_status === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">From Date</label>
                            <input type="date" class="form-control" name="date_from" value="<?= $date_from ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">To Date</label>
                            <input type="date" class="form-control" name="date_to" value="<?= $date_to ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Search (Customer, Car or ID)</label>
                        <input type="text" class="form-control" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search...">
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="all_bookings.php" class="btn btn-outline-secondary">Reset All</a>
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                </div>
            </form>
        </div>
    </div>
</div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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

        // Confirm before cancelling booking
        document.querySelectorAll('[href*="cancel_booking.php"]').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                Swal.fire({
                    title: 'Confirm Cancellation',
                    text: "Are you sure you want to cancel this booking?",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, cancel it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = this.href;
                    }
                });
            });
        });
    </script>
</body>
</html>