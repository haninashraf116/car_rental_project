<?php
require_once __DIR__ . '/includes/db.php';

session_start();
if (session_status() !== PHP_SESSION_ACTIVE) {
    die("Session is not active!");
}

if ($_SESSION['user_role'] !== 'admin') {
    header("Location: access-denied.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $booking_id = (int)$_GET['id'];
    
    $stmt = $conn->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ?");
    $stmt->bind_param("i", $booking_id);
    
    if ($stmt->execute()) {
        $_SESSION['swal_success'] = "Booking confirmed successfully!";
    } else {
        $_SESSION['error'] = "Error confirming booking!";
    }
}

header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'all_bookings.php'));
exit();
?>