<?php
session_start();
include 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] != 'POST' || !isset($_SESSION['user_id'])) {
    header("Location: cars.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$car_id = $_POST['car_id'];
$start_date = $_POST['start_date'];
$end_date = $_POST['end_date'];

// التحقق من صحة البيانات
if (empty($car_id) || empty($start_date) || empty($end_date) || $start_date >= $end_date) {
    $_SESSION['booking_error'] = "Invalid booking details";
    header("Location: car-details.php?id=$car_id");
    exit();
}

// الحصول على سعر السيارة
$car = $conn->query("SELECT price_per_day FROM cars WHERE id = $car_id")->fetch_assoc();
if (!$car) {
    $_SESSION['booking_error'] = "Car not found";
    header("Location: cars.php");
    exit();
}

// حساب السعر الإجمالي
$days = (strtotime($end_date) - strtotime($start_date)) / (60 * 60 * 24);
$total_price = $days * $car['price_per_day'];

// إدخال الحجز في قاعدة البيانات
$stmt = $conn->prepare("INSERT INTO bookings (user_id, car_id, start_date, end_date, total_price, status) VALUES (?, ?, ?, ?, ?, 'pending')");
$stmt->bind_param("iissd", $user_id, $car_id, $start_date, $end_date, $total_price);

if ($stmt->execute()) {
    $booking_id = $stmt->insert_id;
    header("Location: booking-confirmation.php?id=$booking_id");
    exit();
} else {
    $_SESSION['booking_error'] = "Booking failed. Please try again.";
    header("Location: car-details.php?id=$car_id");
    exit();
}