<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
    <div class="container py-2">
        <a class="navbar-brand fw-bold" href="index.php">
            <i class="bi bi-car-front me-2" style="color: #d9232a; font-size: 30px;"></i>H&M CINA
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item mx-2">
                    <a class="nav-link position-relative px-2 <?= $current_page == 'index.php' ? 'active' : '' ?>" href="index.php">Home</a>
                </li>
                <li class="nav-item mx-2">
                    <a class="nav-link position-relative px-2 <?= $current_page == 'cars.php' ? 'active' : '' ?>" href="cars.php">Cars</a>
                </li>
                <li class="nav-item mx-2">
                    <a class="nav-link position-relative px-2 <?= $current_page == 'about.php' ? 'active' : '' ?>" href="about.php">About</a>
                </li>
                <li class="nav-item mx-2">
                    <a class="nav-link position-relative px-2 <?= $current_page == 'contact.php' ? 'active' : '' ?>" href="contact.php">Contact</a>
                </li>
                <li class="nav-item ms-lg-4 ps-lg-3">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <div class="dropdown">
                            <a class="btn btn-danger rounded-pill px-4 dropdown-toggle" href="#" role="button" id="userDropdown" data-bs-toggle="dropdown">
                                <i class="bi bi-person-fill"></i> My Account
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="customer_dashboard.php"><i class="bi bi-speedometer2 me-2"></i> My Profile</a></li>
                                <li><a class="dropdown-item" href="my-bookings.php"><i class="bi bi-calendar-check me-2"></i> My Bookings</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a class="btn btn-danger rounded-pill px-4" href="login.php">Login / Register</a>
                    <?php endif; ?>
                </li>
            </ul>
        </div>
    </div>
</nav>

<style>
    body {
    padding-top: 80px; 
    }
    .navbar {
        transition: all 0.3s ease;
        padding-top: 0.5rem;
        padding-bottom: 0.5rem;
        height: 80px; 
    }
    .nav-link {
        color: #333 !important;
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
        background-color: #d9232a;
        transition: all 0.3s ease;
    }
    .nav-link:hover::after,
    .nav-link.active::after {
        width: 100%;
    }
    .nav-link:hover,
    .nav-link.active {
        color: #d9232a !important;
    }
    @media (max-width: 991px) {
        body {
        padding-top: 70px; 
        }
        .navbar-collapse {
            background-color: white;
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
