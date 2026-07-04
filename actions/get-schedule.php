<?php
session_start();
require_once '../includes/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // ✅ FETCH TRAINER BOOKINGS
    $stmtBookings = $pdo->prepare("
        SELECT
            id,
            trainer_name,
            specialization,
            booking_date AS date,
            booking_time AS time,
            location,
            status,
            'booking' AS type
        FROM bookings
        WHERE user_id = ?
        AND booking_date >= CURDATE()
        AND status IN ('confirmed', 'pending', 'active')
        ORDER BY booking_date ASC, booking_time ASC
    ");
    $stmtBookings->execute([$user_id]);
    $bookings = $stmtBookings->fetchAll(PDO::FETCH_ASSOC);

    // Format trainer booking times to 12-hour AM/PM format
    foreach ($bookings as &$b) {
        $time_val = $b['time'];
        $time_parsed = strtotime($time_val);
        if ($time_parsed) {
            $b['time'] = date('g:i A', $time_parsed);
        }
    }
    unset($b);

    // ✅ FETCH CLASS ENROLLMENTS
    $stmtClasses = $pdo->prepare("
        SELECT
            uc.enrollment_id as id,
            NULL as trainer_name,
            c.name as name,
            c.schedule_days as schedule_days,
            c.schedule_time as time,
            c.location,
            uc.status,
            'class' AS type,
            c.trainer as trainer_name
        FROM user_classes uc
        JOIN classes c ON uc.class_id = c.class_id
        WHERE uc.user_id = ?
        AND uc.status = 'active'
        ORDER BY c.schedule_days ASC, c.schedule_time ASC
    ");
    $stmtClasses->execute([$user_id]);
    $classes = $stmtClasses->fetchAll(PDO::FETCH_ASSOC);

    // ✅ COMBINE BOTH - bookings first, then classes
    $schedule = array_merge($bookings, $classes);

    echo json_encode([
        'success' => true,
        'schedule' => $schedule
    ]);
} catch (PDOException $e) {
    error_log("Schedule fetch error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching schedule: ' . $e->getMessage()
    ]);
}
