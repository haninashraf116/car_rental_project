<?php
include 'includes/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['available' => false, 'message' => 'Method not allowed']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$car_id = $input['car_id'] ?? null;
$start_date = $input['start_date'] ?? null;
$end_date = $input['end_date'] ?? null;

if (!$car_id || !$start_date || !$end_date) {
    http_response_code(400);
    echo json_encode(['available' => false, 'message' => 'Missing required parameters']);
    exit();
}

try {
    // التحقق من توفر السيارة
    $stmt = $conn->prepare("
        SELECT id FROM bookings 
        WHERE car_id = ? 
        AND status IN ('pending', 'confirmed')
        AND (
            (start_date <= ? AND end_date >= ?) OR
            (start_date >= ? AND start_date <= ?) OR
            (end_date >= ? AND end_date <= ?)
        )
        LIMIT 1
    ");

    $stmt->bind_param("issssss", 
        $car_id,
        $end_date, $start_date,
        $start_date, $end_date,
        $start_date, $end_date
    );
    $stmt->execute();
    $stmt->store_result();

    echo json_encode([
        'available' => $stmt->num_rows === 0,
        'message' => $stmt->num_rows === 0 ? 'Car is available' : 'Car is already booked',
        'booked' => $stmt->num_rows > 0
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'available' => false,
        'message' => 'Error checking availability: ' . $e->getMessage()
    ]);
}