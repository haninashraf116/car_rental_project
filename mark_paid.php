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
    
    $stmt = $conn->prepare("UPDATE bookings SET payment_status = 'paid' WHERE id = ?");
    $stmt->bind_param("i", $booking_id);
    
    if ($stmt->execute()) {
        $_SESSION['swal_success'] = "Payment marked as paid successfully!";
    } else {
        $_SESSION['error'] = "Error updating payment status!";
    }
}

header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'all_bookings.php'));
exit();
?>



<?php


// header('Content-Type: application/json');

// if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
//     $booking_id = (int)$_GET['id'];
    
//     // Verify booking exists and is confirmed
//     $check = $conn->query("SELECT status FROM bookings WHERE id = $booking_id")->fetch_assoc();
    
//     if (!$check) {
//         echo json_encode(['success' => false, 'message' => 'Booking not found']);
//         exit();
//     }
    
//     if ($check['status'] !== 'confirmed') {
//         echo json_encode(['success' => false, 'message' => 'Only confirmed bookings can be marked paid']);
//         exit();
//     }
    
//     // Update payment status
//     $stmt = $conn->prepare("UPDATE bookings SET payment_status = 'paid' WHERE id = ?");
//     $stmt->bind_param("i", $booking_id);
    
//     if ($stmt->execute()) {
//         echo json_encode(['success' => true]);
//     } else {
//         echo json_encode(['success' => false, 'message' => 'Database error']);
//     }
// } else {
//     echo json_encode(['success' => false, 'message' => 'Invalid request']);
// }
?>