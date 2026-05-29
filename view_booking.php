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

$booking_id = $_GET['id'] ?? 0;
$booking = $conn->query("SELECT b.*, u.name as user_name, u.email as user_email, u.phone as user_phone,
                        c.name as car_name, c.brand, c.model, c.year, c.image as car_image
                        FROM bookings b
                        LEFT JOIN users u ON b.user_id = u.id
                        LEFT JOIN cars c ON b.car_id = c.id
                        WHERE b.id = $booking_id")->fetch_assoc();

if (!$booking) {
    $_SESSION['error'] = "Booking not found!";
    header("Location: all_bookings.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>
<?php
        if (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin') {
            include 'includes/admin_navbar.php'; 
        } else {
            include 'includes/navbar.php';
        }        
        ?>
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="bi bi-receipt"></i> Booking Details #<?= $booking['id'] ?></h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h5>Car Information</h5>
                                <div class="d-flex mb-3">
                                    <?php if (!empty($booking['car_image'])): ?>
                                        <img src="<?= $booking['car_image'] ?>" class="img-thumbnail me-3" style="width: 120px; height: 80px; object-fit: cover;">
                                    <?php endif; ?>
                                    <div>
                                        <h6><?= htmlspecialchars($booking['car_name']) ?></h6>
                                        <div class="text-muted">
                                            <?= htmlspecialchars($booking['brand']) ?> <?= htmlspecialchars($booking['model']) ?> (<?= $booking['year'] ?>)
                                        </div>
                                    </div>
                                </div>
                                
                                <h5 class="mt-4">Rental Period</h5>
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <strong>Pickup Date:</strong><br>
                                        <?= date('l, F j, Y', strtotime($booking['start_date'])) ?>
                                    </div>
                                    <div>
                                        <strong>Return Date:</strong><br>
                                        <?= date('l, F j, Y', strtotime($booking['end_date'])) ?>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <strong>Duration:</strong> 
                                    <?= (new DateTime($booking['start_date']))->diff(new DateTime($booking['end_date']))->days ?> days
                                </div>
                                
                                <?php if (!empty($booking['pickup_location'])): ?>
                                    <h5 class="mt-4">Pickup Location</h5>
                                    <p><?= htmlspecialchars($booking['pickup_location']) ?></p>
                                <?php endif; ?>
                                
                                <?php if (!empty($booking['dropoff_location'])): ?>
                                    <h5 class="mt-4">Dropoff Location</h5>
                                    <p><?= htmlspecialchars($booking['dropoff_location']) ?></p>
                                <?php endif; ?>
                            </div>
                            
                            <div class="col-md-6">
                                <h5>Customer Information</h5>
                                <div class="mb-3">
                                    <strong>Name:</strong> <?= htmlspecialchars($booking['user_name']) ?><br>
                                    <strong>Email:</strong> <?= htmlspecialchars($booking['user_email']) ?><br>
                                    <?php if (!empty($booking['user_phone'])): ?>
                                        <strong>Phone:</strong> <?= htmlspecialchars($booking['user_phone']) ?>
                                    <?php endif; ?>
                                </div>
                                
                                <h5 class="mt-4">Payment Information</h5>
                                <div class="mb-3">
                                    <strong>Total Price:</strong> $<?= number_format($booking['total_price'], 2) ?><br>
                                    <strong>Payment Method:</strong> <?= ucfirst(str_replace('_', ' ', $booking['payment_method'])) ?><br>
                                    <strong>Payment Status:</strong> 
                                    <span class="badge bg-<?= $booking['payment_status'] === 'paid' ? 'success' : 'secondary' ?>">
                                        <?= ucfirst($booking['payment_status']) ?>
                                    </span>
                                </div>
                                
                                <h5 class="mt-4">Booking Status</h5>
                                <div class="mb-3">
                                    <span class="badge bg-<?= 
                                        $booking['status'] === 'pending' ? 'warning' : 
                                        ($booking['status'] === 'confirmed' ? 'success' : 
                                        ($booking['status'] === 'cancelled' ? 'danger' : 'info')) ?>">
                                        <?= ucfirst($booking['status']) ?>
                                    </span>
                                </div>
                                
                                <?php if (!empty($booking['notes'])): ?>
                                    <h5 class="mt-4">Additional Notes</h5>
                                    <p><?= htmlspecialchars($booking['notes']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-light">
                        <div class="d-flex justify-content-between">
                            <a href="all_bookings.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Back to Bookings
                            </a>
                            <div>
                                <?php if ($booking['status'] === 'pending'): ?>
                                    <a href="confirm_booking.php?id=<?= $booking['id'] ?>" class="btn btn-success">
                                        <i class="bi bi-check-circle"></i> Confirm Booking
                                    </a>
                                    <a href="cancel_booking.php?id=<?= $booking['id'] ?>" class="btn btn-danger">
                                        <i class="bi bi-x-circle"></i> Cancel Booking
                                    </a>
                                <?php elseif ($booking['status'] === 'confirmed' && $booking['payment_status'] === 'unpaid'): ?>
                                    <a href="mark_paid.php?id=<?= $booking['id'] ?>" class="btn btn-success">
                                        <i class="bi bi-cash"></i> Mark as Paid
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>