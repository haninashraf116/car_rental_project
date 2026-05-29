<?php
include 'includes/db.php';
session_start();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>About Us - Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .hero {
            background: url('assets/images/about4.jpg') center/cover no-repeat;
            color: #fff;
            padding: 100px 0;
            text-align: center;
        }
        .icon-box {
            padding: 20px;
            border-radius: 15px;
            background-color: #f8f9fa;
            transition: all 0.3s ease-in-out;
        }
        .icon-box:hover {
            background-color: #e9ecef;
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php
        if (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin') {
            include 'includes/admin_navbar.php'; 
        } else {
            include 'includes/navbar.php';
        }        
        ?>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1 class="display-6 fw-bold">About H&M CINA</h1>
            <p class="lead">Reliable. Affordable. Comfortable.</p>
        </div>
    </section>

    <!-- About Info -->
    <div class="container my-5">
        <div class="row align-items-center">
            <div class="col-md-6">
                <img src="assets/images/about1.jpg" class="img-fluid rounded shadow" alt="About Image">
            </div>
            <div class="col-lg-6">
                <h2 class="mb-4">Our Story</h2>
                <p>Founded in 2010, H&M CINA has grown from a small local car rental service to one of the most trusted names in the industry. What began as a modest fleet of 5 vehicles has now expanded to over 200 cars serving customers across the country.</p>
                <p>We take pride in our journey and the thousands of satisfied customers who have chosen us for their transportation needs. Our commitment to quality service and customer satisfaction remains unchanged since day one.</p>
            </div>
        </div>
    </div>

    <!-- Why Choose Us -->
    <div class="bg-white py-5">
        <div class="container text-center">
            <h2 class="mb-4">Why Choose Us?</h2>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="icon-box shadow-sm">
                        <i class="bi bi-car-front fs-1 text-primary"></i>
                        <h5 class="mt-3">Wide Range of Cars</h5>
                        <p>From economy to luxury, choose from a large selection of vehicles that suit your style and budget.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="icon-box shadow-sm">
                        <i class="bi bi-wallet2 fs-1 text-success"></i>
                        <h5 class="mt-3">Affordable Prices</h5>
                        <p>Enjoy competitive pricing and transparent billing with no hidden fees or surprises.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="icon-box shadow-sm">
                        <i class="bi bi-people fs-1 text-warning"></i>
                        <h5 class="mt-3">24/7 Support</h5>
                        <p>Our support team is available around the clock to assist you with any questions or concerns.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Vision, Mission, Goals Section -->
    <div class="container my-5">
        <div class="row text-center">
            <div class="col-md-4">
                <div class="icon-box shadow-sm">
                    <i class="bi bi-eye fs-1 text-info"></i>
                    <h5 class="mt-3">Our Vision</h5>
                    <p>To be the most trusted car rental provider delivering exceptional experiences through quality service and innovation.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="icon-box shadow-sm">
                    <i class="bi bi-bullseye fs-1 text-danger"></i>
                    <h5 class="mt-3">Our Mission</h5>
                    <p>We aim to offer reliable, safe, and affordable rental services with a focus on customer satisfaction and convenience.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="icon-box shadow-sm">
                    <i class="bi bi-flag fs-1 text-secondary"></i>
                    <h5 class="mt-3">Our Goals</h5>
                    <p>To expand our fleet, enhance our services, and build long-term relationships with our customers across the region.</p>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
