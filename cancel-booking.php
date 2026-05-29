<?php
session_start();
require_once 'includes/db.php';

header('Content-Type: application/json');

try {
    // التحقق من الطريقة والمستخدم
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id'])) {
        throw new Exception('Unauthorized access', 403);
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $booking_id = $input['id'] ?? null;
    $user_id = $_SESSION['user_id'];

    // التحقق من صحة البيانات
    if (!$booking_id || !is_numeric($booking_id)) {
        throw new Exception('Invalid booking ID', 400);
    }

    // بناء استعلام التحديث الديناميكي
    $update_fields = "status = 'cancelled'";
    
    // التحقق من وجود الأعمدة قبل إضافتها للاستعلام
    $columns = $conn->query("SHOW COLUMNS FROM bookings LIKE 'cancelled_at'");
    if ($columns->num_rows > 0) {
        $update_fields .= ", cancelled_at = NOW()";
    }
    
    $columns = $conn->query("SHOW COLUMNS FROM bookings LIKE 'cancelled_by'");
    if ($columns->num_rows > 0) {
        $update_fields .= ", cancelled_by = 'user'";
    }

    $stmt = $conn->prepare("
        UPDATE bookings 
        SET $update_fields
        WHERE id = ? 
        AND user_id = ? 
        AND status = 'pending'
        AND start_date > DATE_ADD(NOW(), INTERVAL 24 HOUR)
    ");

    $stmt->bind_param("ii", $booking_id, $user_id);
    $success = $stmt->execute();
    $affected_rows = $conn->affected_rows;

    if ($success && $affected_rows > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Booking cancelled successfully'
        ]);
    } else {
        throw new Exception('Failed to cancel booking. Either it does not exist, already processed, or too close to start date.', 400);
    }

} catch (Exception $e) {
    http_response_code($e->getCode() ?: 500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error_code' => $e->getCode()
    ]);
}
exit();
?>