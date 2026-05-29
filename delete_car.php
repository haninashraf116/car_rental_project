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
    $car_id = (int)$_GET['id'];
    
    // Get car info for image deletion
    $car = $conn->query("SELECT image FROM cars WHERE id = $car_id")->fetch_assoc();
    
    $stmt = $conn->prepare("DELETE FROM cars WHERE id = ?");
    $stmt->bind_param("i", $car_id);
    
    if ($stmt->execute()) {
        // Delete associated image if exists
        if (!empty($car['image']) && file_exists($car['image'])) {
            unlink($car['image']);
        }
        $_SESSION['swal_success'] = "Car deleted successfully!";
    } else {
        $_SESSION['error'] = "Error deleting car: " . $conn->error;
    }
}

header("Location: manage_cars.php");
exit();
?>