<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="assets/css/dashboard.css" rel="stylesheet">
    <title></title>
    <style>
        /* أنماط الشريط الجانبي */
        #sidebar {
            min-height: 100vh;
            transition: all 0.3s;
        }
        
        #sidebar.active {
            margin-left: -100%;
        }
        
        /* تحسينات على روابط القائمة */
        .nav-link {
            color: rgba(255, 255, 255, 0.8);
            transition: all 0.2s;
            border-radius: 0.25rem;
            padding: 0.5rem 1rem;
            margin: 0.2rem 0;
        }
        
        .nav-link:hover {
            color: #fff;
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .nav-link.active {
            color: #fff;
            background-color: #0d6efd;
        }
        
    </style>
</head>
<body>
    <!-- الشريط الجانبي -->
    <nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar">
                <div class="position-sticky pt-3 text-white">
                    <h4 class="px-3">Admin Panel</h4>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="#" data-target="cards-section">
                                <i class="bi bi-speedometer2 me-2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" data-target="users-section">
                                <i class="bi bi-people me-2"></i> Manage Users
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" data-target="cars-section">
                                <i class="bi bi-car-front me-2"></i> Manage Cars
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" data-target="bookings-section">
                                <i class="bi bi-calendar-check me-2"></i> Manage Bookings
                            </a>
                        </li>
                        <!-- <li class="nav-item">
                            <a class="nav-link" href="#" data-target="payments-section">
                                <i class="bi bi-credit-card me-2"></i> Payments
                            </a>
                        </li> -->
                        <li class="nav-item">
                            <a class="nav-link" href="admin_profile.php">
                                <i class="bi bi-person-circle me-2"></i> Profile
                            </a>
                        </li>
                        <li>
                            <a class="nav-link" href="index.php">
                                <i class="bi bi-house-door me-2"></i> Back to Home
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>
</body>
</html>