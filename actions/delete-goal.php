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

$user_id = $_SESSION['user_id'];
$goal_id = intval($_POST['goal_id'] ?? 0);

if (!$goal_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid goal ID']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT goal_name FROM user_goals WHERE goal_id = :goal_id AND user_id = :user_id");
    $stmt->execute([':goal_id' => $goal_id, ':user_id' => $user_id]);
    $goal = $stmt->fetch();

    if (!$goal) {
        echo json_encode(['success' => false, 'message' => 'Goal not found']);
        exit;
    }

    $stmt2 = $pdo->prepare("DELETE FROM user_goals WHERE goal_id = :goal_id AND user_id = :user_id");
    $stmt2->execute([':goal_id' => $goal_id, ':user_id' => $user_id]);

    $activityText = "Deleted goal: {$goal['goal_name']}";
    $stmt3 = $pdo->prepare("
        INSERT INTO user_activities (user_id, activity_type, activity_text, icon, created_at) 
        VALUES (:user_id, 'goal', :text, '🗑️', NOW())
    ");
    $stmt3->execute([
        ':user_id' => $user_id,
        ':text' => $activityText
    ]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
