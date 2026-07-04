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
$trainer = trim($_POST['trainer'] ?? '');
$specialty = trim($_POST['specialty'] ?? '');
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$date = trim($_POST['date'] ?? '');
$time = trim($_POST['time'] ?? '');
$message = trim($_POST['message'] ?? '');

// Validate required fields
if (empty($trainer) || empty($specialty) || empty($name) || empty($email) || empty($date) || empty($time)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

// Validate date (must be today or future)
$bookingDate = new DateTime($date);
$today = new DateTime();
$today->setTime(0, 0, 0);

if ($bookingDate < $today) {
    echo json_encode(['success' => false, 'message' => 'Cannot book sessions in the past']);
    exit;
}

// Get user_id from session
$user_id = $_SESSION['user_id'];

try {
    // ✅ FIXED: Changed 'specialty' to 'specialization' to match your table
    $stmt = $pdo->prepare("
        INSERT INTO bookings
        (user_id, trainer_name, specialization, user_name, user_email, booking_date, booking_time, message, location, status, created_at)
        VALUES
        (:user_id, :trainer, :specialization, :name, :email, :date, :time, :message, 'WorkOutGo Gym', 'confirmed', NOW())
    ");

    $stmt->execute([
        ':user_id' => $user_id,
        ':trainer' => $trainer,
        ':specialization' => $specialty,  // ✅ Changed parameter name to match column
        ':name' => $name,
        ':email' => $email,
        ':date' => $date,
        ':time' => $time,
        ':message' => $message
    ]);

    $booking_id = $pdo->lastInsertId();

    // Log activity in user_activities table
    $activityText = "Booked $specialty session with $trainer";
    $stmt2 = $pdo->prepare("
        INSERT INTO user_activities
        (user_id, activity_type, activity_text, icon, created_at)
        VALUES
        (:user_id, 'booking', :text, '👨‍🏫', NOW())
    ");
    $stmt2->execute([
        ':user_id' => $user_id,
        ':text' => $activityText
    ]);

    echo json_encode([
        'success' => true,
        'bookingId' => $booking_id,
        'message' => 'Booking confirmed successfully!'
    ]);
} catch (PDOException $e) {
    error_log("Booking error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
