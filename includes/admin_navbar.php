<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<nav class="navbar navbar-expand-lg navbar-dark fixed-top shadow-sm">
    <div class="container py-2">
        <a class="navbar-brand fw-bold" href="admin_dashboard.php">
            <i class="bi bi-car-front me-2" style="color: #f8f9fa; font-size: 30px;"></i>H&M CINA Admin
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item mx-2">
                    <a class="nav-link position-relative px-2 <?= $current_page == 'admin_dashboard.php' ? 'active' : '' ?>" href="admin_dashboard.php">Dashboard</a>
                </li>
                <li class="nav-item mx-2">
                    <a class="nav-link position-relative px-2 <?= $current_page == 'index.php' ? 'active' : '' ?>" href="index.php">Home</a>
                </li>
                <li class="nav-item mx-2">
                    <a class="nav-link position-relative px-2 <?= $current_page == 'about.php' ? 'active' : '' ?>" href="about.php">About</a>
                </li>
                <li class="nav-item mx-2">
                    <a class="nav-link position-relative px-2 <?= $current_page == 'manage_cars.php' ? 'active' : '' ?>" href="manage_cars.php">Cars</a>
                </li>
                <li class="nav-item mx-2">
                    <a class="nav-link position-relative px-2 <?= $current_page == 'all_bookings.php' ? 'active' : '' ?>" href="all_bookings.php">Bookings</a>
                </li>
                <li class="nav-item mx-2">
                    <a class="nav-link position-relative px-2 <?= $current_page == 'all_users.php' ? 'active' : '' ?>" href="all_users.php">Users</a>
                </li>
                <li class="nav-item ms-lg-4 ps-lg-3">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <div class="dropdown">
                            <a class="btn btn-primary rounded-pill px-4 dropdown-toggle" href="#" role="button" id="adminDropdown" data-bs-toggle="dropdown">
                                <i class="bi bi-person-fill"></i> Admin Account
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="admin_profile.php"><i class="bi bi-person-circle me-2"></i> Profile</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a class="btn btn-primary rounded-pill px-4" href="login.php">Login</a>
                    <?php endif; ?>
                </li>
            </ul>
        </div>
    </div>
</nav>

<style>
    :root {
        --primary-color: #2f57d1;
        --secondary-color: #6c757d;
        --light-color: #f8f9fa;
        --dark-color: #212529;
    }
    
    body {
        padding-top: 80px; 
    }
    .navbar {
        transition: all 0.3s ease;
        padding-top: 0.5rem;
        padding-bottom: 0.5rem;
        height: 80px;
        background-color: var(--dark-color) !important;
    }
    .nav-link {
        color: var(--light-color) !important;
        font-weight: 500;
        padding: 8px 0;
        transition: all 0.3s ease;
        font-size: 19px;
    }
    .nav-link::after {
        content: '';
        position: absolute;
        width: 0;
        height: 2px;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        background-color: var(--primary-color);
        transition: all 0.3s ease;
    }
    .nav-link:hover::after,
    .nav-link.active::after {
        width: 100%;
    }
    .nav-link:hover,
    .nav-link.active {
        color: var(--primary-color) !important;
    }
    .btn-primary {
        background-color: var(--primary-color);
        border-color: var(--primary-color);
    }
    .btn-primary:hover {
        background-color: #2445ad;
        border-color: #2445ad;
    }
    @media (max-width: 991px) {
        body {
            padding-top: 70px; 
        }
        .navbar-collapse {
            background-color: var(--dark-color);
            padding: 1rem;
            border-radius: 0 0 10px 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .nav-item {
            margin: 5px 0 !important;
        }
        .nav-link {
            padding: 10px 15px !important;
        }
        .nav-link::after {
            display: none;
        }
    }
</style>