<?php
require_once __DIR__ . '/includes/db.php';
session_start();


//-----------------------------------------------------------
// جلب رقم الصفحة من الرابط (إذا لم يوجد نضع 1 كافتراضي)
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10; // عدد المستخدمين في كل صفحة
$offset = ($page - 1) * $limit;

// استعلام لجلب المستخدمين مع التقسيم
$sql = "SELECT * FROM users LIMIT $limit OFFSET $offset";
$users = $conn->query($sql);

// استعلام لحساب العدد الكلي للمستخدمين (لحساب عدد الصفحات)
$totalUsers = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$totalPages = ceil($totalUsers / $limit);
//-----------------------------------------------------------

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION['user_role'] !== 'admin') {
    die("Access Denied!");
}

// استعلامات الإحصائيات مع معالجة الأخطاء
$stats = [
    'total_cars' => getCount($conn, "cars"),
    'available_cars' => getCount($conn, "cars", "status = 'available'"),
    'total_bookings' => getCount($conn, "bookings"),
    'total_customers' => getCount($conn, "users", "role = 'customer'"),
    'total_payments' => getSum($conn, "payments", "amount") ?? 0
];

// دالة مساعدة للحصول على العد
function getCount($conn, $table, $where = "") {
    $query = "SELECT COUNT(*) FROM $table" . ($where ? " WHERE $where" : "");
    $result = $conn->query($query);
    return $result ? $result->fetch_row()[0] : 0;
}

// دالة مساعدة للحصول على المجموع
function getSum($conn, $table, $column, $where = "") {
    $query = "SELECT COALESCE(SUM($column), 0) FROM $table" . ($where ? " WHERE $where" : "");
    $result = $conn->query($query);
    return $result ? $result->fetch_row()[0] : 0;
}

// استعلامات البيانات مع معالجة الأخطاء
$users = safeQuery($conn, "SELECT id, name, email, role FROM users ORDER BY created_at DESC LIMIT 5");
$cars = safeQuery($conn, "SELECT id, name, image, price_per_day, status FROM cars ORDER BY id DESC LIMIT 5");
$bookings = safeQuery($conn, "SELECT b.id, b.start_date, b.end_date, b.status, b.total_price, 
                            u.name as user_name, c.name as car_name 
                            FROM bookings b
                            JOIN users u ON b.user_id = u.id
                            JOIN cars c ON b.car_id = c.id
                            ORDER BY b.start_date DESC LIMIT 5"); //b.booking_date

// دالة مساعدة للاستعلامات الآمنة
function safeQuery($conn, $sql) {
    $result = $conn->query($sql);
    return $result ?: []; // إرجاع مصفوفة فارغة إذا فشل الاستعلام
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="assets/css/dashboard.css" rel="stylesheet">
    <style>
        /* أنماط لوحة التحكم */
        .stat-card {
            transition: transform 0.3s;
            border-left: 5px solid #2f57d1;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card i {
            opacity: 0.8;
        }
        
        .stat-card:hover i {
            opacity: 1;
        }
        
        .action-btn {
            width: 30px;
            height: 30px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 5px;
            border-radius: 50%;
        }
        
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
        
        /* استجابة للشاشات الصغيرة */
        @media (max-width: 767.98px) {
            #sidebar {
                position: fixed;
                z-index: 999;
                width: 80%;
                margin-left: -100%;
                transition: all 0.3s;
            }
            
            #sidebar.active {
                margin-left: 0;
            }
            
            main {
                width: 100%;
            }
        }
        
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- SideBar -->
            <?php include 'includes/sidebar.php'; ?>

            <!-- المحتوى الرئيسي -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <h2 class="mb-4">Admin Dashboard</h2>
                
                <!-- 1. بطاقات الإحصائيات -->
                <div class="section" id="cards-section">
                    <div class="row mb-4">
                        <div class="col-md-4 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title text-muted">Total Cars</h6>
                                            <h2><?= $stats['total_cars'] ?></h2>
                                        </div>
                                        <i class="bi bi-car-front fs-1 text-primary"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title text-muted">Available Cars</h6>
                                            <h2><?= $stats['available_cars'] ?></h2>
                                        </div>
                                        <i class="bi bi-check-circle fs-1 text-success"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title text-muted">Total Bookings</h6>
                                            <h2><?= $stats['total_bookings'] ?></h2>
                                        </div>
                                        <i class="bi bi-calendar fs-1 text-warning"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title text-muted">Total Customers</h6>
                                            <h2><?= $stats['total_customers'] ?></h2>
                                        </div>
                                        <i class="bi bi-people fs-1 text-info"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title text-muted">Total Payments</h6>
                                            <h2>$<?= number_format($stats['total_payments'], 2) ?></h2>
                                        </div>
                                        <i class="bi bi-cash-coin fs-1 text-danger"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            <!-- 2. قسم إدارة المستخدمين -->
<div class="card mb-4 section" id="users-section">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Manage Users</h5>
        <div>
            <input type="text" id="user-search" class="form-control form-control-sm d-inline-block w-auto me-2" placeholder="Search users...">
            <a href="add_user.php" class="btn btn-light btn-sm">
                <i class="bi bi-plus"></i> Add User
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="users-table">
                <thead>
                    <tr>
                        <th>ID <i class="bi bi-arrow-down-up sort-icon" data-column="0"></i></th>
                        <th>Name <i class="bi bi-arrow-down-up sort-icon" data-column="1"></i></th>
                        <th>Email <i class="bi bi-arrow-down-up sort-icon" data-column="2"></i></th>
                        <th>Role <i class="bi bi-arrow-down-up sort-icon" data-column="3"></i></th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users && $users->num_rows > 0): ?>
                        <?php while($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?= $user['id'] ?></td>
                            <td><?= htmlspecialchars($user['name']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td>
                                <?php 
                                    $role_badge = [
                                        'admin' => ['bg-danger', 'Admin'],
                                        'employee' => ['bg-warning', 'Employee'],
                                        'customer' => ['bg-success', 'Customer']
                                    ];
                                    $role = $user['role'] ?? 'customer';
                                ?>
                                <span class="badge <?= $role_badge[$role][0] ?>">
                                    <?= $role_badge[$role][1] ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="edit_user.php?id=<?= $user['id'] ?>" class="btn btn-sm btn-primary action-btn" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button class="btn btn-sm btn-danger action-btn delete-user" 
                                            data-id="<?= $user['id'] ?>" 
                                            title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-4">No users found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <!-- <nav aria-label="Page navigation">
            <ul class="pagination justify-content-center mt-3">
                <li class="page-item disabled">
                    <a class="page-link" href="#" tabindex="-1">Previous</a>
                </li>
                <li class="page-item active"><a class="page-link" href="#">1</a></li>
                <li class="page-item"><a class="page-link" href="#">2</a></li>
                <li class="page-item"><a class="page-link" href="#">3</a></li>
                <li class="page-item">
                    <a class="page-link" href="#">Next</a>
                </li>
            </ul>
        </nav> -->
        
        <div class="text-end mt-2">
            <a href="all_users.php" class="btn btn-outline-primary">View All Users</a>
        </div>
    </div>
</div>

                <!-- 3. قسم إدارة السيارات -->
                <div class="card mb-4 section" id="cars-section">
                    <div class="card-header bg-success text-white d-flex justify-content-between">
                        <h5 class="mb-0">Cars Management</h5>
                        <a href="add_car.php" class="btn btn-light btn-sm">
                            <i class="bi bi-plus"></i> Add Car
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if ($cars && $cars->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Image</th>
                                        <th>Model</th>
                                        <th>Price/Day</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($car = $cars->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $car['id'] ?></td>
                                        <td>
                                            <?php if (!empty($car['image'])): ?>
                                            <img src="<?= $car['image'] ?>" width="50" class="rounded">
                                            <?php else: ?>
                                            <span class="text-muted">No image</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($car['name']) ?></td>
                                        <td>$<?= number_format($car['price_per_day'], 2) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $car['status'] === 'available' ? 'success' : 'secondary' ?>">
                                                <?= ucfirst($car['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="edit_car.php?id=<?= $car['id'] ?>" class="btn btn-sm btn-primary action-btn">
                                                <i class="bi bi-pencil"></i>
                                            </a>

                                            <a class="btn btn-sm btn-danger delete-car" data-id="<?= $car['id'] ?>" title="Delete">
                                                        <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info">No cars found</div>
                        <?php endif; ?>
                        <div class="text-end mt-2">
                            <a href="manage_cars.php" class="btn btn-outline-success">View All Cars</a>
                        </div>
                    </div>
                </div>

<!-- 4. قسم إدارة الحجوزات -->
<div class="card mb-4 section" id="bookings-section">
    <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Manage Bookings</h5>
        <!-- <div class="d-flex">
            <select class="form-select form-select-sm me-2" id="status-filter" style="width: 120px;">
                <option value="all">All Status</option>
                <option value="pending">Pending</option>
                <option value="confirmed">Confirmed</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <input type="date" class="form-control form-control-sm me-2" id="date-filter" style="width: 130px;">
            <button class="btn btn-light btn-sm" id="apply-filter">
                <i class="bi bi-funnel"></i> Filter
            </button>
            <button class="btn btn-outline-dark btn-sm ms-2" id="reset-filter">
                <i class="bi bi-arrow-counterclockwise"></i> Reset
            </button>
        </div> -->
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="bookings-table">
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>User</th>
                        <th>Car</th>
                        <th>Dates</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($bookings && $bookings->num_rows > 0): ?>
                        <?php while($booking = $bookings->fetch_assoc()): ?>
                        <tr data-status="<?= $booking['status'] ?>" 
                            data-date="<?= date('Y-m-d', strtotime($booking['start_date'])) ?>">
                            <td>#<?= $booking['id'] ?></td>
                            <td><?= htmlspecialchars($booking['user_name']) ?></td>
                            <td><?= htmlspecialchars($booking['car_name']) ?></td>
                            <td>
                                <?= date('M d', strtotime($booking['start_date'])) ?> - 
                                <?= date('M d, Y', strtotime($booking['end_date'])) ?>
                            </td>
                            <td>$<?= number_format($booking['total_price'], 2) ?></td>
                            <td>
                                <?php 
                                    $status_color = [
                                        'pending' => 'warning',
                                        'confirmed' => 'success',
                                        'cancelled' => 'danger'
                                    ][$booking['status'] ?? 'secondary'];
                                ?>
                                <span class="badge bg-<?= $status_color ?>">
                                    <?= ucfirst($booking['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <?php if($booking['status'] === 'pending'): ?>
                                    <a href="confirm_booking.php?id=<?= $booking['id'] ?>" class="btn btn-sm btn-success action-btn" title="Confirm">
                                        <i class="bi bi-check"></i>
                                    </a>
                                    <a href="cancel_booking.php?id=<?= $booking['id'] ?>" class="btn btn-sm btn-danger action-btn" title="Cancel">
                                        <i class="bi bi-x"></i>
                                    </a>
                                    <?php endif; ?>
                                    <a href="view_booking.php?id=<?= $booking['id'] ?>" class="btn btn-sm btn-primary action-btn" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center">No bookings found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="text-end mt-2">
            <a href="all_bookings.php" class="btn btn-outline-warning">View All Bookings</a>
        </div>
    </div>
</div>

                            <!-- Payments Section -->
                <!-- <div class="card mb-4 section" id="payments-section">
                    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-cash-stack"></i> Payments Management</h5>
                        <div class="d-flex">
                            <select class="form-select form-select-sm me-2" id="paymentStatusFilter">
                                <option value="">All Statuses</option>
                                <option value="paid">Paid</option>
                                <option value="unpaid">Unpaid</option>
                            </select>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="paymentsTable">
                                <thead>
                                    <tr>
                                        <th>Booking ID</th>
                                        <th>Customer</th>
                                        <th>Car</th>
                                        <th>Amount</th>
                                        <th>Payment Method</th>
                                        <th>Status</th>
                                        <th>Due Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $payments_query = "SELECT b.id as booking_id, b.total_price, b.payment_status, b.payment_method, 
                                                    b.start_date, u.name as customer_name, c.name as car_name
                                                    FROM bookings b
                                                    JOIN users u ON b.user_id = u.id
                                                    JOIN cars c ON b.car_id = c.id
                                                    WHERE b.status = 'confirmed'
                                                    ORDER BY b.start_date ASC";
                                    $payments = $conn->query($payments_query);
                                    
                                    if ($payments && $payments->num_rows > 0): ?>
                                        <?php while($payment = $payments->fetch_assoc()): ?>
                                        <tr data-status="<?= $payment['payment_status'] ?>">
                                            <td>#<?= $payment['booking_id'] ?></td>
                                            <td><?= htmlspecialchars($payment['customer_name']) ?></td>
                                            <td><?= htmlspecialchars($payment['car_name']) ?></td>
                                            <td>$<?= number_format($payment['total_price'], 2) ?></td>
                                            <td><?= ucwords(str_replace('_', ' ', $payment['payment_method'])) ?></td>
                                            <td>
                                                <span class="badge bg-<?= $payment['payment_status'] === 'paid' ? 'success' : 'warning' ?>">
                                                    <?= ucfirst($payment['payment_status']) ?>
                                                </span>
                                            </td>
                                            <td><?= date('M j, Y', strtotime($payment['start_date'])) ?></td>
                                            <td>
                                                <?php if ($payment['payment_status'] === 'unpaid'): ?>
                                                    <button class="btn btn-sm btn-success mark-paid" 
                                                            data-booking="<?= $payment['booking_id'] ?>"
                                                            title="Mark as Paid">
                                                        <i class="bi bi-check-circle"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-muted">No actions</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center py-4">No pending payments found</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-end mt-3">
                            <small class="text-muted">
                                <i class="bi bi-info-circle"></i> System only supports Cash on Delivery payments
                            </small>
                        </div>
                    </div>
                </div> -->

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/dashboard.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // إخفاء جميع الأقسام ما عدا قسم الإحصائيات (cards-section) عند تحميل الصفحة
            const sections = document.querySelectorAll('.section');
            sections.forEach(section => {
                if (section.id !== 'cards-section') {
                    section.style.display = 'none';
                }
            });

            // إضافة مستمعات الأحداث لروابط الشريط الجانبي
            const navLinks = document.querySelectorAll('.nav-link');
            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    // إذا كان الرابط يؤدي إلى صفحة أخرى (مثل index.php) فلا تمنع السلوك الافتراضي
                    if (!this.getAttribute('data-target')) {
                        return; // السماح بالانتقال إلى الصفحة
                    }
                    
                    e.preventDefault();
                    
                    // إزالة الفئة active من جميع الروابط
                    navLinks.forEach(navLink => {
                        navLink.classList.remove('active');
                    });
                    
                    // إضافة الفئة active للرابط المنقور
                    this.classList.add('active');
                    
                    // إخفاء جميع الأقسام
                    sections.forEach(section => {
                        section.style.display = 'none';
                    });
                    
                    // الحصول على معرف القسم المستهدف
                    const targetId = this.getAttribute('data-target');
                    
                    // عرض القسم المستهدف
                    if (targetId && document.getElementById(targetId)) {
                        document.getElementById(targetId).style.display = 'block';
                    }
                });
            });

            // تبديل حالة الشريط الجانبي في الشاشات الصغيرة
            document.getElementById('sidebarCollapse').addEventListener('click', function() {
                document.getElementById('sidebar').classList.toggle('active');
            });
        });
        
        // تأكيد الحذف مع Sweetalert
        document.querySelectorAll('.delete-user').forEach(btn => {
            btn.addEventListener('click', function() {
                const userId = this.getAttribute('data-id');
                Swal.fire({
                    title: 'Are you sure?',
                    text: "You won't be able to revert this!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = `delete_user.php?id=${userId}`;
                    }
                });
            });
        });

        // Delete confirmation with SweetAlert
        document.querySelectorAll('.delete-car').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const carId = this.getAttribute('data-id');
                        
                        Swal.fire({
                            title: 'Are you sure?',
                            text: "You won't be able to revert this!",
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#d33',
                            cancelButtonColor: '#3085d6',
                            confirmButtonText: 'Yes, delete it!'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = `delete_car.php?id=${carId}`;
                            }
                        });
                    });
                });


// البحث الفوري
document.getElementById('user-search').addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('#users-table tbody tr');
    
    rows.forEach(row => {
        const name = row.cells[1].textContent.toLowerCase();
        const email = row.cells[2].textContent.toLowerCase();
        if (name.includes(searchTerm) || email.includes(searchTerm)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

// Sorting للجدول
document.querySelectorAll('.sort-icon').forEach(icon => {
    icon.addEventListener('click', function() {
        const column = parseInt(this.getAttribute('data-column'));
        sortTable(column);
    });
});

function sortTable(column) {
    // يمكنك إضافة منطق الترتيب هنا
    console.log(`Sorting by column ${column}`);
}
// Payment Status Filter
document.getElementById('paymentStatusFilter').addEventListener('change', function() {
    const status = this.value;
    const rows = document.querySelectorAll('#paymentsTable tbody tr');
    
    rows.forEach(row => {
        if (status === '' || row.getAttribute('data-status') === status) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

// document.addEventListener('DOMContentLoaded', function() {
//     const statusFilter = document.getElementById('status-filter');
//     const dateFilter = document.getElementById('date-filter');
//     const applyFilter = document.getElementById('apply-filter');
//     const resetFilter = document.getElementById('reset-filter');
//     const bookingRows = document.querySelectorAll('#bookings-table tbody tr');
    
//     // تطبيق الفلتر
//     function applyFilters() {
//         const selectedStatus = statusFilter.value;
//         const selectedDate = dateFilter.value;
        
//         bookingRows.forEach(row => {
//             const rowStatus = row.getAttribute('data-status');
//             const rowDate = row.getAttribute('data-date');
            
//             let statusMatch = selectedStatus === 'all' || rowStatus === selectedStatus;
//             let dateMatch = !selectedDate || rowDate === selectedDate;
            
//             if (statusMatch && dateMatch) {
//                 row.style.display = '';
//             } else {
//                 row.style.display = 'none';
//             }
//         });
//     }
    
//     // إعادة تعيين الفلتر
//     function resetFilters() {
//         statusFilter.value = 'all';
//         dateFilter.value = '';
//         bookingRows.forEach(row => {
//             row.style.display = '';
//         });
//     }
    
//     // إضافة Event Listeners
//     applyFilter.addEventListener('click', applyFilters);
//     resetFilter.addEventListener('click', resetFilters);
    
//     // يمكنك أيضًا جعل الفلتر يعمل تلقائيًا عند تغيير القيم
//     statusFilter.addEventListener('change', applyFilters);
//     dateFilter.addEventListener('change', applyFilters);
// });

// Mark as Paid Action
document.querySelectorAll('.mark-paid').forEach(btn => {
    btn.addEventListener('click', function() {
        const bookingId = this.getAttribute('data-booking');
        
        Swal.fire({
            title: 'Confirm Payment',
            text: `Mark booking #${bookingId} as paid?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, mark as paid',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`mark_paid.php?id=${bookingId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Payment Recorded!',
                                text: 'The payment status has been updated',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error', data.message || 'Update failed', 'error');
                        }
                    });
            }
        });
    });
});

// Refresh Button
// document.getElementById('refreshPayments').addEventListener('click', function() {
//     location.reload();
// });
    </script>
</body>
</html>