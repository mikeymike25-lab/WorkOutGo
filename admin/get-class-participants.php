<?php
require_once '../includes/admin_check.php';
require_once '../includes/config.php';
checkAdmin();

header('Content-Type: application/json');

$class_id = intval($_GET['class_id'] ?? 0);

if (!$class_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid class ID']);
    exit;
}

try {
    // ✅ Use enrolled_at (correct column name)
    $stmt = $pdo->prepare("
        SELECT 
            uc.enrollment_id as enrollment_id,
            u.id as user_id,
            u.full_name,
            u.email,
            uc.status,
            uc.enrolled_at as joined_date
        FROM user_classes uc
        JOIN users u ON uc.user_id = u.id
        WHERE uc.class_id = ? AND uc.status = 'active'
        ORDER BY uc.enrolled_at ASC
    ");
    $stmt->execute([$class_id]);
    $participants = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'participants' => $participants,
        'total_participants' => count($participants)
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
