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
    // Use class_id instead of id
    $stmt = $pdo->prepare("SELECT * FROM classes WHERE class_id = ?");
    $stmt->execute([$id]);
    $class = $stmt->fetch();

    if ($class) {
        echo json_encode($class);
    } else {
        echo json_encode(['error' => 'Class not found']);
    }
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
