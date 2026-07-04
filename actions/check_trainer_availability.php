<?php
session_start();
require_once '../includes/config.php';

header('Content-Type: application/json');

$trainer_id = $_POST['trainer_id'] ?? 0;
$booking_date = $_POST['booking_date'] ?? '';
$booking_time = $_POST['booking_time'] ?? '';

// Debug logging
error_log('Availability Check - Trainer ID: ' . $trainer_id . ', Date: ' . $booking_date . ', Time: ' . $booking_time);

try {
    // Validate input
    if (!$trainer_id || !$booking_date || !$booking_time) {
        echo json_encode([
            'available' => true,
            'message' => 'Loading availability...'
        ]);
        exit;
    }

    // Check if trainer already has a booking at this date/time
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as conflict_count 
        FROM bookings 
        WHERE trainer_id = ? 
        AND booking_date = ? 
        AND booking_time = ? 
        AND status IN ('pending', 'confirmed')
    ");

    if (!$stmt) {
        throw new Exception('Prepare failed: ' . implode(' ', $pdo->errorInfo()));
    }

    $stmt->execute([$trainer_id, $booking_date, $booking_time]);
    $result = $stmt->fetch();

    error_log('Conflict count: ' . $result['conflict_count']);

    if ($result['conflict_count'] > 0) {
        echo json_encode([
            'available' => false,
            'message' => 'This trainer is already booked at this time. Please choose another time.'
        ]);
    } else {
        echo json_encode([
            'available' => true,
            'message' => 'Time slot is available'
        ]);
    }
} catch (PDOException $e) {
    error_log('Database error in check_trainer_availability: ' . $e->getMessage());
    echo json_encode([
        'available' => true,
        'message' => 'Unable to verify availability, but you may proceed'
    ]);
} catch (Exception $e) {
    error_log('Error in check_trainer_availability: ' . $e->getMessage());
    echo json_encode([
        'available' => true,
        'message' => 'Unable to verify availability, but you may proceed'
    ]);
}
