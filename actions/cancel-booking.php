<?php
session_start();
require_once '../includes/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$user_id = $_SESSION['user_id'];
$id = intval($_POST['id'] ?? 0);

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Missing item ID']);
    exit;
}

try {
    // ✅ CHECK IF IT'S A BOOKING OR CLASS ENROLLMENT

    // First check if it's a booking
    $stmtBooking = $pdo->prepare("SELECT id FROM bookings WHERE id = ? AND user_id = ?");
    $stmtBooking->execute([$id, $user_id]);

    if ($stmtBooking->rowCount() > 0) {
        // ✅ IT'S A BOOKING - Cancel it
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $user_id]);

        echo json_encode([
            'success' => true,
            'message' => '✅ Booking cancelled successfully!'
        ]);
        exit;
    }

    // ✅ CHECK IF IT'S A CLASS ENROLLMENT
    $stmtClass = $pdo->prepare("SELECT enrollment_id FROM user_classes WHERE enrollment_id = ? AND user_id = ?");
    $stmtClass->execute([$id, $user_id]);

    if ($stmtClass->rowCount() > 0) {
        // ✅ IT'S A CLASS - Remove from class
        $stmt = $pdo->prepare("UPDATE user_classes SET status = 'cancelled' WHERE enrollment_id = ? AND user_id = ?");
        $stmt->execute([$id, $user_id]);

        // ✅ Log activity
        $stmt2 = $pdo->prepare("
            SELECT c.name FROM classes c
            JOIN user_classes uc ON c.class_id = uc.class_id
            WHERE uc.enrollment_id = ?
        ");
        $stmt2->execute([$id]);
        $class = $stmt2->fetch();

        if ($class) {
            $activityText = "Left class: " . $class['name'];
            $stmt3 = $pdo->prepare("
                INSERT INTO user_activities (user_id, activity_type, activity_text, icon, created_at)
                VALUES (?, 'class_leave', ?, '📤', NOW())
            ");
            $stmt3->execute([$user_id, $activityText]);
        }

        echo json_encode([
            'success' => true,
            'message' => '✅ Left the class successfully!'
        ]);
        exit;
    }

    // ✅ IF WE GET HERE - Item not found
    echo json_encode([
        'success' => false,
        'message' => 'Item not found'
    ]);
} catch (PDOException $e) {
    error_log("Cancel error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
