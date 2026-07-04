<?php
session_start();

// Set user_id for testing
$_SESSION['user_id'] = 7; // Your actual user_id
$_SESSION['user_name'] = 'Yosh KuK';
$_SESSION['user_email'] = 'yoshikun@gmail.com';

require_once '../includes/config.php';

// Simulate a booking
$testData = [
    'trainer' => 'Coach Mike',
    'specialty' => 'Strength Training',
    'name' => 'Yosh KuK',
    'email' => 'yoshikun@gmail.com',
    'date' => '2025-11-10',
    'time' => '09:00 AM - 10:00 AM',
    'message' => 'Test booking'
];

echo "<h2>Testing Booking Process</h2>";
echo "<p>User ID from session: " . $_SESSION['user_id'] . "</p>";

try {
    $stmt = $pdo->prepare("
        INSERT INTO bookings 
        (user_id, trainer_name, specialty, user_name, user_email, booking_date, booking_time, message, location, status, created_at) 
        VALUES 
        (:user_id, :trainer, :specialty, :name, :email, :date, :time, :message, 'WorkOutGo Gym', 'confirmed', NOW())
    ");

    $result = $stmt->execute([
        ':user_id' => $_SESSION['user_id'],
        ':trainer' => $testData['trainer'],
        ':specialty' => $testData['specialty'],
        ':name' => $testData['name'],
        ':email' => $testData['email'],
        ':date' => $testData['date'],
        ':time' => $testData['time'],
        ':message' => $testData['message']
    ]);

    if ($result) {
        $booking_id = $pdo->lastInsertId();
        echo "<p style='color:green;font-weight:bold;'>✅ SUCCESS! Booking saved with ID: $booking_id</p>";
        echo "<p>Now check your database or refresh test-data.php</p>";
    } else {
        echo "<p style='color:red;'>❌ Failed to save booking</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color:red;'>❌ Database Error: " . $e->getMessage() . "</p>";
}
