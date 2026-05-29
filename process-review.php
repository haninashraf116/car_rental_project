<?php
session_start();
include 'includes/db.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to submit a review";
    header("Location: login.php");
    exit();
}

// التحقق من أن الطريقة POST
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: cars.php");
    exit();
}

// تنظيف المدخلات
$car_id = intval($_POST['car_id'] ?? 0);
$rating = intval($_POST['rating'] ?? 0);
$comment = trim($_POST['comment'] ?? '');
$user_id = $_SESSION['user_id'];

// التحقق من صحة البيانات
if ($car_id <= 0 || $rating < 1 || $rating > 5 || empty($comment)) {
    $_SESSION['error'] = "Invalid review data";
    header("Location: car-details.php?id=$car_id");
    exit();
}

// التحقق من أن المستخدم قام بحجز السيارة قبل التقييم
$has_booking = $conn->query("SELECT id FROM bookings WHERE user_id = $user_id AND car_id = $car_id")->num_rows > 0;
if (!$has_booking) {
    $_SESSION['error'] = "You must book this car before reviewing it";
    header("Location: car-details.php?id=$car_id");
    exit();
}

// معالجة التعديل إذا كان هناك review_id
if (isset($_POST['review_id']) && !empty($_POST['review_id'])) {
    $review_id = intval($_POST['review_id']);
    
    // التحقق من أن التقييم يخص المستخدم
    $existing_review = $conn->query("SELECT id FROM reviews WHERE id = $review_id AND user_id = $user_id")->fetch_assoc();
    
    if ($existing_review) {
        $stmt = $conn->prepare("UPDATE reviews SET rating = ?, comment = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("isi", $rating, $comment, $review_id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Review updated successfully";
        } else {
            $_SESSION['error'] = "Failed to update review";
        }
    } else {
        $_SESSION['error'] = "Review not found or not yours to edit";
    }
} 
// إضافة تقييم جديد
else {
    // التحقق من عدم وجود تقييم سابق
    $existing_review = $conn->query("SELECT id FROM reviews WHERE user_id = $user_id AND car_id = $car_id")->num_rows;
    
    if ($existing_review > 0) {
        $_SESSION['error'] = "You have already reviewed this car";
    } else {
        $stmt = $conn->prepare("INSERT INTO reviews (user_id, car_id, rating, comment) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiis", $user_id, $car_id, $rating, $comment);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Thank you for your review!";
        } else {
            $_SESSION['error'] = "Failed to submit review";
        }
    }
}

header("Location: car-details.php?id=$car_id");
exit();
?>