<?php
session_start();
require_once 'includes/db.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// التحقق من وجود معرف الحجز
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: my_bookings.php");
    exit();
}

$booking_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// جلب بيانات الحجز مع التحقق من ملكية المستخدم
$stmt = $conn->prepare("
    SELECT 
        b.*, c.name AS car_name, c.image AS car_image, c.model, c.year,
        c.fuel_type, c.seats, c.price_per_day,
        u.name AS user_name, u.email, u.phone
    FROM bookings b
    JOIN cars c ON b.car_id = c.id
    JOIN users u ON b.user_id = u.id
    WHERE b.id = ? AND b.user_id = ?
");
$stmt->bind_param("ii", $booking_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();


if (!$booking) {
    header("Location: my_bookings.php");
    exit();
}

// حساب المدة والسعر

$start_date = new DateTime($booking['start_date']);
$end_date = new DateTime($booking['end_date']);
$days = max($start_date->diff($end_date)->days, 1);
$total_price = $days * $booking['price_per_day'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking #<?= $booking_id ?> - Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .booking-header {
            background-color: #f8f9fa;
            border-radius: 10px;
        }
        .car-image {
            height: 300px;
            object-fit: cover;
            border-radius: 10px;
        }
        .detail-icon {
            font-size: 1.2rem;
            color: #0d6efd;
            width: 25px;
        }
        .status-badge {
            font-size: 1rem;
            padding: 8px 15px;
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
            <h2>
                <i class="bi bi-file-text me-2"></i>
                Booking Details #<?= $booking_id ?>
            </h2>
            <a href="my-bookings.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Bookings
            </a>
        </div>

        <div class="booking-header p-4 mb-4">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h3><?= htmlspecialchars($booking['car_name']) ?></h3>
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge bg-<?= 
                            $booking['status'] == 'confirmed' ? 'success' : 
                            ($booking['status'] == 'cancelled' ? 'danger' : 'warning')
                        ?> status-badge me-3">
                            <?= ucfirst($booking['status']) ?>
                        </span>
                        <span class="text-muted">
                            <i class="bi bi-calendar me-1"></i>
                            Booked on <?= date('M d, Y', strtotime($booking['created_at'])) ?>
                        </span>
                    </div>
                </div>
                <div class="col-md-6 text-md-end">
                    <h4 class="text-primary">$<?= number_format($total_price, 2) ?></h4>
                    <p class="text-muted mb-0">
                        <?= $days ?> day<?= $days > 1 ? 's' : '' ?> rental
                    </p>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-6">
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-car-front me-2"></i>Car Details</h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <img src="<?= htmlspecialchars($booking['car_image']) ?>" 
                                class="car-image img-fluid" 
                                alt="<?= htmlspecialchars($booking['car_name']) ?>">
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <ul class="list-unstyled">
                                    <li class="mb-3">
                                        <span class="detail-icon"><i class="bi bi-tag"></i></span>
                                        <strong>Model:</strong> <?= htmlspecialchars($booking['model']) ?>
                                    </li>
                                    <li class="mb-3">
                                        <span class="detail-icon"><i class="bi bi-calendar"></i></span>
                                        <strong>Year:</strong> <?= $booking['year'] ?>
                                    </li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <ul class="list-unstyled">
                                    <li class="mb-3">
                                        <span class="detail-icon"><i class="bi bi-fuel-pump"></i></span>
                                        <strong>Fuel Type:</strong> <?= ucfirst($booking['fuel_type']) ?>
                                    </li>
                                    <li class="mb-3">
                                        <span class="detail-icon"><i class="bi bi-people"></i></span>
                                        <strong>Seats:</strong> <?= $booking['seats'] ?>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-calendar-event me-2"></i>Rental Period</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <div class="p-3 bg-light rounded">
                                    <h6 class="text-muted">Pickup Date</h6>
                                    <h4 class="text-primary">
                                        <i class="bi bi-calendar-check"></i>
                                        <?= $start_date->format('M d, Y') ?>
                                    </h4>
                                    <p class="mb-0 text-muted">
                                        <?= $start_date->format('l, h:i A') ?>
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded">
                                    <h6 class="text-muted">Return Date</h6>
                                    <h4 class="text-primary">
                                        <i class="bi bi-calendar-x"></i>
                                        <?= $end_date->format('M d, Y') ?>
                                    </h4>
                                    <p class="mb-0 text-muted">
                                        <?= $end_date->format('l, h:i A') ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-person-circle me-2"></i>Customer Information</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li class="mb-3">
                                <span class="detail-icon"><i class="bi bi-person"></i></span>
                                <strong>Name:</strong> <?= htmlspecialchars($booking['user_name']) ?>
                            </li>
                            <li class="mb-3">
                                <span class="detail-icon"><i class="bi bi-envelope"></i></span>
                                <strong>Email:</strong> <?= htmlspecialchars($booking['email']) ?>
                            </li>
                            <li class="mb-3">
                                <span class="detail-icon"><i class="bi bi-telephone"></i></span>
                                <strong>Phone:</strong> <?= htmlspecialchars($booking['phone']) ?>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-receipt me-2"></i>Payment Summary</h5>
                    </div>
                    <div class="card-body">
                        <table class="table">
                            <tbody>
                                <tr>
                                    <td>Daily Rate</td>
                                    <td class="text-end">$<?= number_format($booking['price_per_day'], 2) ?></td>
                                </tr>
                                <tr>
                                    <td>Rental Days</td>
                                    <td class="text-end"><?= $days ?> day<?= $days > 1 ? 's' : '' ?></td>
                                </tr>
                                <tr>
                                    <td>Subtotal</td>
                                    <td class="text-end">$<?= number_format($total_price, 2) ?></td>
                                </tr>
                                <?php if (!empty($booking['discount_amount'])): ?>
                                <tr>
                                    <td>Discount</td>
                                    <td class="text-end text-danger">-$<?= number_format($booking['discount_amount'], 2) ?></td>
                                </tr>
                                <?php endif; ?>
                                <tr class="fw-bold">
                                    <td>Total Amount</td>
                                    <td class="text-end">$<?= number_format($booking['total_price'], 2) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between mt-4">
            <?php if ($booking['status'] == 'pending'): ?>
                <button class="btn btn-danger cancel-booking" 
                        data-booking-id="<?= $booking_id ?>">
                    <i class="bi bi-x-circle me-1"></i> Cancel Booking
                </button>
            <?php endif; ?>
            
            <div>
                <a href="invoice.php?id=<?= $booking_id ?>" class="btn btn-outline-primary me-2">
                    <i class="bi bi-download me-1"></i> Download Invoice
                </a>
                <a href="contact.php" class="btn btn-primary">
                    <i class="bi bi-headset me-1"></i> Contact Support
                </a>
            </div>
        </div>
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