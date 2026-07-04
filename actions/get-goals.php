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
        SELECT goal_id, goal_name, current_progress, target, created_at, updated_at
        FROM user_goals
        WHERE user_id = :user_id
        ORDER BY created_at DESC
    ");

    $stmt->execute([':user_id' => $user_id]);
    $goals = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'goals' => $goals,
        'count' => count($goals)
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
