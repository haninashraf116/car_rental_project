<?php
session_start();
require_once 'includes/db.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>M&H CINA</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/home.css">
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
    <!-- <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
    <div class="container py-2">
        <a class="navbar-brand fw-bold" href="index.php">
            <i class="bi bi-car-front me-2" style="color: #d9232a;font-size:30px;"></i>H&M CINA
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item mx-2">
                    <a class="nav-link position-relative px-2" href="index.php">Home</a>
                </li>
                <li class="nav-item mx-2">
                    <a class="nav-link position-relative px-2" href="cars.php">Cars</a>
                </li>
                <li class="nav-item mx-2">
                    <a class="nav-link position-relative px-2" href="about.php">About</a>
                </li>
                <li class="nav-item mx-2">
                    <a class="nav-link position-relative px-2" href="contact.php">Contact</a>
                </li>
                <li class="nav-item ms-lg-4 ps-lg-3">
                    <a class="btn btn-danger rounded-pill px-4" href="login.php">Login / Register</a>
                </li>
            </ul>
        </div>
    </div>
</nav> -->

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-5 fw-bold mb-4 hero-title">Rent Your Dream Car Today</h1>
                    <p class="lead mb-4 display-6 hero-subtitle ">Choose from our wide selection of cars at competitive prices</p>
                    <div class="d-flex gap-3">
                        <a href="cars.php" class="btn btn-danger btn-lg">Browse Cars</a>
                        <a href="register.php" class="btn btn-outline-light btn-lg">Sign Up</a>
                    </div>
                </div>
                <div class="col-lg-6 d-none d-lg-block">
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Cars Dynamic -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="section-header mb-5">
            <h2 class="text-center">Featured Cars</h2>
            <p class="text-center text-muted">Our most popular rental choices</p>
        </div>
        <div class="row">
            <?php
            include 'includes/db.php'; 
            $cars = $conn->query("SELECT * FROM cars WHERE status='available' ORDER BY RAND() LIMIT 3");
            while ($car = $cars->fetch_assoc()):
            ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100 car-card shadow-sm rounded-4 overflow-hidden">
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
        </div>

        <div class="text-center mt-4">
            <a href="cars.php" class="btn btn-danger px-4 py-2">View All Cars</a>
        </div>
    </div>
</section>


    <!-- How It Works -->
    <section class="py-5">
        <div class="container">
            <div class="section-header mb-5">
                <h2 class="text-center">How It Works</h2>
                <p class="text-center text-muted">Rent a car in just 3 easy steps</p>
            </div>
            <div class="row text-center">
                <div class="col-md-4 mb-4">
                    <div class="step-card p-4">
                        <div class="step-number bg-danger text-white rounded-circle mx-auto mb-3">1</div>
                        <h4>Choose Your Car</h4>
                        <p>Browse our collection and select your preferred vehicle</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="step-card p-4">
                        <div class="step-number bg-danger text-white rounded-circle mx-auto mb-3">2</div>
                        <h4>Make Reservation</h4>
                        <p>Pick your dates and complete the booking process</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="step-card p-4">
                        <div class="step-number bg-danger text-white rounded-circle mx-auto mb-3">3</div>
                        <h4>Pick Up & Enjoy</h4>
                        <p>Collect your car at the designated location</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Call to Action -->
    <section class="cta-section">
        <div class="container text-center">
            <div class="cta-content">
                <h2 class="mb-4">Ready to Hit the Road?</h2>
                <p class="lead mb-4">Join thousands of satisfied customers</p>
                <a href="register.php" class="btn btn-light btn-lg">Get Started Now</a>
            </div>
        </div>
    </section>

        <!-- Footer -->
        <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/home.js"></script>
</body>
</html>