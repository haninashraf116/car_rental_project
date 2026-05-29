<?php
include 'includes/db.php';
session_start();

// التحقق من وجود معرف السيارة
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: cars.php");
    exit();
}

$car_id = $_GET['id'];

// استعلام لجلب بيانات السيارة
$car = $conn->query("SELECT * FROM cars WHERE id = $car_id")->fetch_assoc();

// إذا لم يتم العثور على السيارة
if (!$car) {
    header("Location: cars.php");
    exit();
}

// استعلام لجلب التقييمات
$reviews = $conn->query("SELECT r.*, u.name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.car_id = $car_id ORDER BY r.created_at DESC");

// معالجة الحجز إذا تم إرسال النموذج
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_now'])) {
    // التحقق من تسجيل الدخول
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['login_redirect'] = "car-details.php?id=$car_id";
        header("Location: login.php");
        exit();
    }

    $user_id = $_SESSION['user_id'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    
    // التحقق من التواريخ
    if ($start_date >= $end_date) {
        $booking_error = "Return date must be after pickup date";
    } else {
        // التحقق من توفر السيارة في هذه الفترة
        $check_availability = $conn->prepare("
            SELECT id FROM bookings 
            WHERE car_id = ? 
            AND status IN ('pending', 'confirmed')
            AND (
                (start_date <= ? AND end_date >= ?) OR  -- الحجز الجديد يقع داخل حجز موجود
                (start_date >= ? AND start_date <= ?) OR  -- بداية الحجز الجديد تقع داخل حجز موجود
                (end_date >= ? AND end_date <= ?)  -- نهاية الحجز الجديد تقع داخل حجز موجود
            )
            LIMIT 1
        ");
        
        $check_availability->bind_param("issssss", 
            $car_id,
            $end_date, $start_date,
            $start_date, $end_date,
            $start_date, $end_date
        );
        $check_availability->execute();
        $check_availability->store_result();
        
        if ($check_availability->num_rows > 0) {
            $booking_error = "Sorry, this car is already booked for your selected dates. Please choose different dates.";
        } else {
            // حساب السعر الإجمالي
            $days = (strtotime($end_date) - strtotime($start_date)) / (60 * 60 * 24);
            $total_price = $days * $car['price_per_day'];
            
            // إدخال الحجز في قاعدة البيانات
            $stmt = $conn->prepare("INSERT INTO bookings (user_id, car_id, start_date, end_date, total_price, status) VALUES (?, ?, ?, ?, ?, 'pending')");
            $stmt->bind_param("iissd", $user_id, $car_id, $start_date, $end_date, $total_price);
            
            if ($stmt->execute()) {
                $_SESSION['booking_success'] = true;
                header("Location: booking-confirmation.php?id=" . $stmt->insert_id);
                exit();
            } else {
                $booking_error = "Booking failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($car['name']) ?> - H&M CINA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .car-gallery {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-top: 20px;
        }
        .car-gallery img {
            width: 100%;
            height: 120px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.3s;
        }
        .car-gallery img:hover {
            transform: scale(1.05);
        }
        .main-image {
            height: 400px;
            object-fit: cover;
            border-radius: 10px;
        }
        .feature-icon {
            font-size: 1.2rem;
            margin-right: 8px;
            color: #d9232a;
        }
        .rating-star {
            color: #ffc107;
        }
        .booking-card {
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .price-breakdown {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
        }
        .booking-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .step {
            text-align: center;
            flex: 1;
            position: relative;
        }
        .step-number {
            width: 30px;
            height: 30px;
            background-color: #d9232a;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
        }
        .step::after {
            content: '';
            position: absolute;
            top: 15px;
            left: 60%;
            width: 80%;
            height: 2px;
            background-color: #d9232a;
            z-index: -1;
        }
        .step:last-child::after {
            display: none;
        }
        .star-rating {
            direction: rtl;
            display: inline-block;
            unicode-bidi: bidi-override;
        }
        .star-rating input {
            display: none;
        }
        .star-rating label {
            font-size: 1.5rem;
            color: #ddd;
            cursor: pointer;
            margin-right: 5px;
        }
        .star-rating input:checked ~ label,
        .star-rating label:hover,
        .star-rating label:hover ~ label {
            color: #ffc107;
        }
        .star-rating input:checked + label {
            color: #ffc107;
        }
        .review-text {
            white-space: pre-line;
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
        }
        .review-actions {
            opacity: 0;
            transition: opacity 0.3s;
        }
        .review-item {
            display:block;
        }
        .review-item:hover .review-actions {
            opacity: 1;
        }
        @media (max-width: 768px) {
            .main-image {
                height: 300px;
            }
            .car-gallery {
                grid-template-columns: repeat(2, 1fr);
            }
            .booking-steps {
                flex-direction: column;
            }
            .step::after {
                display: none;
            }
        }
        #availability-message i {
            margin-right: 5px;
        }
        .not-available {
            color: #dc3545;
        }
        .available {
            color: #28a745;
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

    <!-- Main Content -->
    <section class="py-5 mt-3">
        <div class="container">
            <div class="row">
                <!-- Car Image -->
                <div class="col-lg-7 mb-4">
                    <img src="<?= $car['image'] ?>" class="main-image w-100 mb-3" id="mainImage" alt="<?= htmlspecialchars($car['name']) ?>">
                </div>
                
                <!-- Car Details -->
                <div class="col-lg-5">
                    <h1 class="fw-bold mb-3"><?= htmlspecialchars($car['name']) ?></h1>
                    
                    <!-- Rating -->
                    <div class="d-flex align-items-center mb-3">
                        <div class="me-3">
                            <?php
                            $avg_rating = $conn->query("SELECT AVG(rating) as avg FROM reviews WHERE car_id = $car_id")->fetch_assoc()['avg'];
                            $avg_rating = round($avg_rating, 1);
                            ?>
                            <span class="fs-4 fw-bold"><?= $avg_rating ?: 'No ratings' ?></span>
                            <span class="text-muted">/5</span>
                        </div>
                        <div>
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="bi bi-star-fill rating-star <?= $i <= $avg_rating ? '' : 'text-secondary' ?>"></i>
                            <?php endfor; ?>
                            <span class="text-muted ms-2">(<?= $reviews->num_rows ?> reviews)</span>
                        </div>
                    </div>
                    
                    <!-- Price -->
                    <div class="bg-light p-3 rounded mb-4">
                        <h3 class="text-danger fw-bold">$<?= number_format($car['price_per_day'], 2) ?> <span class="fs-6 text-muted">/ day</span></h3>
                        <p class="mb-0" id="availability-message">
                            <i class="bi bi-check-circle-fill available"></i> Available for booking
                        </p>
                    </div>
                    
                    <!-- Key Features -->
                    <div class="mb-4">
                        <h4 class="mb-3">Key Features</h4>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <p><i class="bi bi-car-front feature-icon"></i> Brand: <?= htmlspecialchars($car['brand']) ?></p>
                            </div>
                            <div class="col-md-6 mb-2">
                                <p><i class="bi bi-tag feature-icon"></i> Model: <?= htmlspecialchars($car['model']) ?></p>
                            </div>
                            <div class="col-md-6 mb-2">
                                <p><i class="bi bi-calendar feature-icon"></i> Year: <?= $car['year'] ?></p>
                            </div>
                            <div class="col-md-6 mb-2">
                                <p><i class="bi bi-palette feature-icon"></i> Color: <?= ucfirst($car['color']) ?></p>
                            </div>
                            <div class="col-md-6 mb-2">
                                <p><i class="bi bi-people feature-icon"></i> Seats: <?= $car['seats'] ?></p>
                            </div>
                            <div class="col-md-6 mb-2">
                                <p><i class="bi bi-gear feature-icon"></i> <?= ucfirst($car['transmission']) ?> Transmission</p>
                            </div>
                            <div class="col-md-6 mb-2">
                                <p><i class="bi bi-fuel-pump feature-icon"></i> <?= ucfirst($car['fuel_type']) ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Booking Form -->
                    <div class="card booking-card mb-4">
                        <div class="card-body">
                            <h5 class="card-title mb-4">Book This Car</h5>
                            
                            <!-- Booking Steps -->
                            <div class="booking-steps">
                                <div class="step">
                                    <div class="step-number">1</div>
                                    <div class="step-title">Select Dates</div>
                                </div>
                                <div class="step">
                                    <div class="step-number">2</div>
                                    <div class="step-title">Confirm</div>
                                </div>
                                <div class="step">
                                    <div class="step-number">3</div>
                                    <div class="step-title">Drive Away</div>
                                </div>
                            </div>
                            
                            <?php if (isset($booking_error)): ?>
                                <div class="alert alert-danger"><?= $booking_error ?></div>
                            <?php endif; ?>
                            
                            <form method="POST" action="" id="bookingForm">
                                <input type="hidden" name="car_id" value="<?= $car['id'] ?>">
                                
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="start_date" class="form-label">Pickup Date</label>
                                        <input type="date" class="form-control" id="start_date" name="start_date" required min="<?= date('Y-m-d') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="end_date" class="form-label">Return Date</label>
                                        <input type="date" class="form-control" id="end_date" name="end_date" required>
                                    </div>
                                    
                                    <!-- Price Breakdown -->
                                    <div class="col-12 price-breakdown" id="priceBreakdown" style="display: none;">
                                        <h6>Price Breakdown</h6>
                                        <div class="d-flex justify-content-between">
                                            <span>Daily Rate:</span>
                                            <span>$<span id="dailyRate"><?= number_format($car['price_per_day'], 2) ?></span></span>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span>Rental Days:</span>
                                            <span id="rentalDays">0</span>
                                        </div>
                                        <hr>
                                        <div class="d-flex justify-content-between fw-bold">
                                            <span>Total Price:</span>
                                            <span>$<span id="totalPrice">0.00</span></span>
                                        </div>
                                    </div>
                                    
                                    <div class="col-12 mt-3">
                                        <?php if (isset($_SESSION['user_id'])): ?>
                                            <button type="submit" name="book_now" class="btn btn-danger w-100 py-2" id="bookButton">
                                                <i class="bi bi-calendar-check"></i> Book Now
                                            </button>
                                        <?php else: ?>
                                            <a href="login.php" class="btn btn-danger w-100 py-2">
                                                <i class="bi bi-person"></i> Login to Book
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Description -->
            <div class="row mt-4">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="card-title mb-3">Description</h4>
                            <p><?= nl2br(htmlspecialchars($car['description'])) ?: 'No description available.' ?></p>
                        </div>
                    </div>
                    
                    <!-- Reviews Section -->
                    <div class="card mt-4">
                        <div class="card-body">
                            <h4 class="card-title mb-3">
                                <i class="bi bi-chat-square-text"></i> Customer Reviews
                                <span class="badge bg-primary ms-2"><?= $reviews->num_rows ?></span>
                            </h4>
                            
                            <?php if ($reviews->num_rows > 0): ?>
                                <div class="reviews-container">
                                    <?php while ($review = $reviews->fetch_assoc()): ?>
                                        <div class="review-item mb-4 pb-3 border-bottom">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <div>
                                                    <h5 class="mb-0">
                                                        <?= htmlspecialchars($review['name']) ?>
                                                        <?php if ($review['user_id'] == ($_SESSION['user_id'] ?? null)): ?>
                                                            <span class="badge bg-info ms-2">You</span>
                                                        <?php endif; ?>
                                                    </h5>
                                                    <p class="text-muted small mb-0">
                                                        <?= date('M d, Y', strtotime($review['created_at'])) ?>
                                                    </p>
                                                </div>
                                                <div class="rating-badge">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="bi bi-star-fill <?= $i <= $review['rating'] ? 'text-warning' : 'text-secondary' ?>"></i>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                            <p class="review-text mt-2"><?= nl2br(htmlspecialchars($review['comment'])) ?></p>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-light">
                                    <i class="bi bi-info-circle"></i> No reviews yet. Be the first to review!
                                </div>
                            <?php endif; ?>
                            
                            <!-- Add Review Form -->
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <div class="mt-4">
                                    <h5><i class="bi bi-pencil-square"></i> Write a Review</h5>
                                    <form action="process-review.php" method="POST">
                                        <input type="hidden" name="car_id" value="<?= $car['id'] ?>">
                                        <div class="mb-3">
                                            <label class="form-label">Your Rating</label>
                                            <div class="star-rating">
                                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                                    <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" <?= $i == 5 ? 'checked' : '' ?>>
                                                    <label for="star<?= $i ?>"><i class="bi bi-star-fill"></i></label>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <textarea class="form-control" name="comment" rows="3" placeholder="Share your experience..." required></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-danger">Submit Review</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-warning mt-3">
                                    <i class="bi bi-exclamation-triangle"></i> 
                                    Please <a href="login.php" class="alert-link">login</a> to write a review.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Similar Cars -->
                <div class="col-lg-4 m-4">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="card-title mb-3">Similar Cars</h4>
                            <?php
                            $similar_cars = $conn->query("SELECT * FROM cars WHERE brand = '{$car['brand']}' AND id != {$car['id']} AND status='available' LIMIT 3");
                            if ($similar_cars->num_rows > 0):
                                while ($similar = $similar_cars->fetch_assoc()):
                            ?>
                                <div class="d-flex mb-3">
                                    <img src="<?= $similar['image'] ?>" class="rounded me-3" width="80" height="60" style="object-fit: cover;" alt="<?= htmlspecialchars($similar['name']) ?>">
                                    <div>
                                        <h6 class="mb-0"><?= htmlspecialchars($similar['name']) ?></h6>
                                        <p class="text-muted small mb-1">$<?= number_format($similar['price_per_day'], 2) ?>/day</p>
                                        <a href="car-details.php?id=<?= $similar['id'] ?>" class="btn btn-sm btn-outline-danger">View</a>
                                    </div>
                                </div>
                            <?php
                                endwhile;
                            else:
                            ?>
                                <p class="text-muted">No similar cars found.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // التحقق من أن تاريخ الانتهاء بعد تاريخ البدء وحساب السعر
        document.addEventListener('DOMContentLoaded', function() {
            const startDate = document.getElementById('start_date');
            const endDate = document.getElementById('end_date');
            const priceBreakdown = document.getElementById('priceBreakdown');
            const availabilityMessage = document.getElementById('availability-message');
            const bookButton = document.getElementById('bookButton');
            const dailyRate = <?= $car['price_per_day'] ?>;
            const carId = <?= $car['id'] ?>;
            
            async function checkAvailability(startDate, endDate) {
                if (!startDate || !endDate || startDate >= endDate) return false;
                
                try {
                    const response = await fetch('check-availability.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            car_id: carId,
                            start_date: startDate,
                            end_date: endDate
                        })
                    });
                    
                    if (!response.ok) throw new Error('Network response was not ok');
                    
                    const data = await response.json();
                    return data.available;
                } catch (error) {
                    console.error('Error checking availability:', error);
                    return false;
                }
            }
            
            async function calculatePrice() {
                if (startDate.value && endDate.value && startDate.value < endDate.value) {
                    const days = Math.ceil((new Date(endDate.value) - new Date(startDate.value)) / (1000 * 60 * 60 * 24));
                    document.getElementById('rentalDays').textContent = days;
                    document.getElementById('totalPrice').textContent = (days * dailyRate).toFixed(2);
                    priceBreakdown.style.display = 'block';
                    
                    // التحقق من التوفر
                    const isAvailable = await checkAvailability(startDate.value, endDate.value);
                    
                    if (isAvailable) {
                        availabilityMessage.innerHTML = '<i class="bi bi-check-circle-fill available"></i> Available for selected dates';
                        availabilityMessage.classList.remove('not-available');
                        availabilityMessage.classList.add('available');
                        if (bookButton) {
                            bookButton.disabled = false;
                            bookButton.innerHTML = '<i class="bi bi-calendar-check"></i> Book Now';
                        }
                    } else {
                        availabilityMessage.innerHTML = '<i class="bi bi-x-circle-fill not-available"></i> Not available for selected dates';
                        availabilityMessage.classList.remove('available');
                        availabilityMessage.classList.add('not-available');
                        if (bookButton) {
                            bookButton.disabled = true;
                            bookButton.innerHTML = '<i class="bi bi-calendar-x"></i> Not Available';
                        }
                    }
                } else {
                    priceBreakdown.style.display = 'none';
                    availabilityMessage.innerHTML = '<i class="bi bi-check-circle-fill available"></i> Available for booking';
                    availabilityMessage.classList.remove('not-available');
                    availabilityMessage.classList.add('available');
                    if (bookButton) {
                        bookButton.disabled = false;
                        bookButton.innerHTML = '<i class="bi bi-calendar-check"></i> Book Now';
                    }
                }
            }
            
            startDate.addEventListener('change', function() {
                endDate.min = this.value;
                if (endDate.value && endDate.value < this.value) {
                    endDate.value = this.value;
                }
                calculatePrice();
            });
            
            endDate.addEventListener('change', calculatePrice);
            
            // منع إرسال النموذج إذا كانت السيارة غير متاحة
            document.getElementById('bookingForm')?.addEventListener('submit', function(e) {
                if (bookButton && bookButton.disabled) {
                    e.preventDefault();
                    alert('This car is not available for the selected dates. Please choose different dates.');
                }
            });
        });

        // عرض معاينة التقييم قبل الإرسال
        document.getElementById('reviewForm')?.addEventListener('submit', function(e) {
            const comment = this.querySelector('textarea').value.trim();
            if (comment.length < 10) {
                e.preventDefault();
                alert('Please write a more detailed review (at least 10 characters)');
            }
        });

        // تحسين عرض النجوم
        document.querySelectorAll('.star-rating input').forEach(star => {
            star.addEventListener('change', function() {
                const rating = this.value;
                const starsContainer = this.closest('.star-rating');
                starsContainer.querySelectorAll('label').forEach((label, index) => {
                    label.querySelector('i').className = `bi bi-star-fill ${index < rating ? 'text-warning' : 'text-secondary'}`;
                });
            });
        });
    </script>
</body>
</html>