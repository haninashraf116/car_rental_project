<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header("Location: cars.php");
    exit();
}

$booking_id = intval($_GET['id']); 

$stmt = $conn->prepare("SELECT b.*, c.name as car_name, c.image as car_image 
                        FROM bookings b 
                        JOIN cars c ON b.car_id = c.id 
                        WHERE b.id = ? AND b.user_id = ?");
$stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();

if (!$booking) {
    header("Location: cars.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmation - H&M CINA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
    
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card shadow">
                        <div class="card-body text-center p-5">
                            <div class="mb-4">
                                <i class="bi bi-check-circle-fill text-success" style="font-size: 5rem;"></i>
                            </div>
                            <h1 class="mb-4">Booking Confirmed!</h1>
                            <p class="lead mb-4">Thank you for your booking. Here are your reservation details:</p>
                            
                            <div class="card mb-4">
                                <div class="card-body text-start">
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <img src="<?= $booking['car_image'] ?>" class="img-fluid rounded" alt="<?= $booking['car_name'] ?>">
                                        </div>
                                        <div class="col-md-8">
                                            <h4><?= $booking['car_name'] ?></h4>
                                            <p><strong>Booking ID:</strong> #<?= str_pad($booking['id'], 6, '0', STR_PAD_LEFT) ?></p>
                                            <p><strong>Pickup Date:</strong> <?= date('F j, Y', strtotime($booking['start_date'])) ?></p>
                                            <p><strong>Return Date:</strong> <?= date('F j, Y', strtotime($booking['end_date'])) ?></p>
                                            <p><strong>Total Price:</strong> $<?= number_format($booking['total_price'], 2) ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-center gap-3">
                                <a href="cars.php" class="btn btn-outline-secondary">Browse More Cars</a>
                                <a href="my-bookings.php" class="btn btn-danger">View My Bookings</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php include 'includes/footer.php'; ?>
</body>
</html>