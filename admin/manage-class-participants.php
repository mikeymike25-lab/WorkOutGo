<?php
require_once '../includes/admin_check.php';
require_once '../includes/config.php';
checkAdmin();

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

if ($action === 'remove_participant') {
    // ✅ Use enrollment_id (correct primary key)
    $enrollment_id = intval($_POST['enrollment_id'] ?? 0);
    $class_id = intval($_POST['class_id'] ?? 0);

    if (!$enrollment_id || !$class_id) {
        echo json_encode(['success' => false, 'message' => 'Missing fields']);
        exit;
    }

    try {
        // ✅ Use enrollment_id as primary key
        $stmt = $pdo->prepare("UPDATE user_classes SET status = 'cancelled' WHERE enrollment_id = ? AND class_id = ?");
        $stmt->execute([$enrollment_id, $class_id]);

        echo json_encode(['success' => true, 'message' => 'Participant removed']);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
