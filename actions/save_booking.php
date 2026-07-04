<?php
session_start();
require_once '../includes/config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please log in first']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get POST data
$trainer_id = intval($_POST['trainer_id'] ?? 0);
$trainer_name = trim($_POST['trainer_name'] ?? '');
$specialization = trim($_POST['specialization'] ?? '');
$user_name = trim($_POST['user_name'] ?? '');
$user_email = trim($_POST['user_email'] ?? '');
$booking_date = trim($_POST['booking_date'] ?? '');
$booking_time = trim($_POST['booking_time'] ?? '');
$message = trim($_POST['message'] ?? '');

// Get user_id from session
$user_id = $_SESSION['user_id'];

// Validate required fields
if (!$trainer_id || empty($trainer_name) || empty($user_name) || empty($user_email) || empty($booking_date) || empty($booking_time)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Validate email
$email_pattern = '/^[^\s@]+@[^\s@]+\.[^\s@]+$/';
if (!preg_match($email_pattern, $user_email)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

try {
    // Double-check availability before saving (prevent race conditions)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as conflict_count
        FROM bookings
        WHERE trainer_id = ?
        AND booking_date = ?
        AND booking_time = ?
        AND status IN ('pending', 'confirmed')
    ");
    $stmt->execute([$trainer_id, $booking_date, $booking_time]);
    $result = $stmt->fetch();

    if ($result['conflict_count'] > 0) {
        echo json_encode(['success' => false, 'message' => 'This time slot is no longer available. Please choose another time.']);
        exit;
    }

    // ✅ FIXED: Added specialization column to INSERT
    $stmt = $pdo->prepare("
        INSERT INTO bookings (user_id, trainer_id, trainer_name, specialization, user_name, user_email, booking_date, booking_time, message, status, location, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed', 'WorkOutGo Gym', NOW())
    ");

    $stmt->execute([
        $user_id,
        $trainer_id,
        $trainer_name,
        $specialization,  // ✅ Added
        $user_name,
        $user_email,
        $booking_date,
        $booking_time,
        $message
    ]);

    echo json_encode(['success' => true, 'message' => 'Booking created successfully!']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
