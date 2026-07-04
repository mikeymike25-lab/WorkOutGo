<?php
require_once '../includes/admin_check.php';
require_once '../includes/config.php';
checkAdmin();

header('Content-Type: application/json');

$id = intval($_GET['id'] ?? 0);

if (!$id) {
    echo json_encode(['error' => 'Invalid ID']);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT * FROM trainers WHERE id = ?");
    $stmt->execute([$id]);
    $trainer = $stmt->fetch();

    if ($trainer) {
        echo json_encode($trainer);
    } else {
        echo json_encode(['error' => 'Trainer not found']);
    }
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error']);
}
