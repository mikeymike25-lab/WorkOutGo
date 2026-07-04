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
    $stmt = $pdo->prepare("
        SELECT 
            id,
            icon,
            activity_text as text,
            CASE 
                WHEN TIMESTAMPDIFF(MINUTE, created_at, NOW()) < 60 
                    THEN CONCAT(TIMESTAMPDIFF(MINUTE, created_at, NOW()), ' minutes ago')
                WHEN TIMESTAMPDIFF(HOUR, created_at, NOW()) < 24 
                    THEN CONCAT(TIMESTAMPDIFF(HOUR, created_at, NOW()), ' hours ago')
                ELSE CONCAT(TIMESTAMPDIFF(DAY, created_at, NOW()), ' days ago')
            END as time,
            created_at
        FROM user_activities
        WHERE user_id = :user_id 
        AND activity_type = 'completed'
        ORDER BY created_at DESC
        LIMIT 10
    ");

    $stmt->execute([':user_id' => $user_id]);
    $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'activities' => $activities,
        'count' => count($activities)
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
