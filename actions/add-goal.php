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
$goal_name = trim($_POST['goal_name'] ?? '');
$current_progress = intval($_POST['current_progress'] ?? 0);
$target = intval($_POST['target'] ?? 0);

if (empty($goal_name) || $target <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid goal data']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO user_goals (user_id, goal_name, current_progress, target, created_at) 
        VALUES (:user_id, :goal_name, :current_progress, :target, NOW())
    ");

    $stmt->execute([
        ':user_id' => $user_id,
        ':goal_name' => $goal_name,
        ':current_progress' => $current_progress,
        ':target' => $target
    ]);

    $goal_id = $pdo->lastInsertId();

    // Log activity
    $activityText = "Set new goal: $goal_name";
    $stmt2 = $pdo->prepare("
        INSERT INTO user_activities (user_id, activity_type, activity_text, icon, created_at) 
        VALUES (:user_id, 'goal', :text, '🎯', NOW())
    ");
    $stmt2->execute([
        ':user_id' => $user_id,
        ':text' => $activityText
    ]);

    echo json_encode(['success' => true, 'goal_id' => $goal_id]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
