<?php
session_start();
require_once 'includes/db.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// جلب بيانات الحجوزات
$bookings = $conn->query("
    SELECT 
        b.*,
        c.name AS car_name,
        c.image AS car_image,
        c.price_per_day
    FROM bookings b
    JOIN cars c ON b.car_id = c.id
    WHERE b.user_id = $user_id
    ORDER BY b.start_date DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .booking-card {
            transition: transform 0.3s;
            border-radius: 10px;
            overflow: hidden;
        }
        .booking-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .car-img {
            height: 180px;
            object-fit: cover;
        }
        .status-badge {
            font-size: 0.85rem;
            padding: 5px 10px;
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-calendar-check me-2"></i> My Bookings</h2>
            <a href="cars.php" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i> New Booking
            </a>
        </div>

        <?php if ($bookings->num_rows > 0): ?>
            <div class="row">
                <?php while ($booking = $bookings->fetch_assoc()): 
                    $start_date = new DateTime($booking['start_date']);
                    $end_date = new DateTime($booking['end_date']);
                    $days = $start_date->diff($end_date)->days;
                    $total_price = $days * $booking['price_per_day'];
                ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card booking-card h-100">
                        <img src="<?= htmlspecialchars($booking['car_image']) ?>" 
                            class="card-img-top car-img" 
                            alt="<?= htmlspecialchars($booking['car_name']) ?>">
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($booking['car_name']) ?></h5>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">
                                    <i class="bi bi-calendar me-1"></i>
                                    <?= $start_date->format('M d, Y') ?>
                                </span>
                                <span class="text-muted">
                                    <i class="bi bi-calendar-check me-1"></i>
                                    <?= $end_date->format('M d, Y') ?>
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="badge bg-<?= 
                                    $booking['status'] == 'confirmed' ? 'success' : 
                                    ($booking['status'] == 'cancelled' ? 'danger' : 'warning')
                                ?> status-badge">
                                    <?= ucfirst($booking['status']) ?>
                                </span>
                                <span class="fw-bold">$<?= number_format($total_price, 2) ?></span>
                            </div>
                            <div class="d-grid gap-2">
                                <a href="booking-details.php?id=<?= $booking['id'] ?>" 
                                class="btn btn-outline-primary">
                                <i class="bi bi-eye me-1"></i> View Details
                                </a>
                                <?php if ($booking['status'] == 'pending'): ?>
                                    <button class="btn btn-outline-danger cancel-booking" 
                                            data-booking-id="<?= $booking['id'] ?>">
                                        <i class="bi bi-x-circle me-1"></i> Cancel
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <div class="alert alert-info w-75 mx-auto">
                    <i class="bi bi-info-circle-fill me-2"></i>
                    You don't have any bookings yet. 
                    <a href="cars.php" class="alert-link">Browse available cars</a> to make your first booking.
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.querySelectorAll('.cancel-booking').forEach(button => {
    button.addEventListener('click', async function() {
        const bookingId = this.getAttribute('data-booking-id');
        
        try {
            const result = await Swal.fire({
                title: 'Confirm Cancellation',
                text: "Are you sure you want to cancel this booking?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, cancel it!'
            });

            if (result.isConfirmed) {
                const response = await fetch('cancel-booking.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({id: bookingId})
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.message || 'Server error');
                }

                if (data.success) {
                    await Swal.fire(
                        'Cancelled!',
                        data.message,
                        'success'
                    );
                    location.reload();
                } else {
                    throw new Error(data.message);
                }
            }
        } catch (error) {
            console.error('Error:', error);
            Swal.fire(
                'Error!',
                error.message || 'Failed to cancel booking',
                'error'
            );
        }
    });
});
</script>
</body>
</html>