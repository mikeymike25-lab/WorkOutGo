<?php
session_start();
require_once '../includes/config.php'; // ✅ Changed from db-config.php

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$activity_id = $_POST['id'] ?? null;
$user_id = $_SESSION['user_id'];

if (!$activity_id) {
    echo json_encode(['success' => false, 'message' => 'Missing activity ID']);
    exit;
}

try {
    // Get booking details before marking complete
    $stmt = $pdo->prepare("
        SELECT trainer_name, specialty 
        FROM bookings 
        WHERE id = :id AND user_id = :user_id
    ");
    $stmt->execute([':id' => $activity_id, ':user_id' => $user_id]);
    $booking = $stmt->fetch();

    if (!$booking) {
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
        exit;
    }

    // Update booking status to 'completed'
    $stmt2 = $pdo->prepare("
        UPDATE bookings 
        SET status = 'completed' 
        WHERE id = :id AND user_id = :user_id
    ");
    $stmt2->execute([':id' => $activity_id, ':user_id' => $user_id]);

    // Log completion in user_activities table
    $activityText = "Completed {$booking['specialty']} with {$booking['trainer_name']}";
    $stmt3 = $pdo->prepare("
        INSERT INTO user_activities 
        (user_id, activity_type, activity_text, icon, created_at) 
        VALUES 
        (:user_id, 'completed', :text, '✅', NOW())
    ");
    $stmt3->execute([
        ':user_id' => $user_id,
        ':text' => $activityText
    ]);

    echo json_encode(['success' => true, 'message' => 'Activity marked as complete']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
