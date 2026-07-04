<?php
require_once '../includes/admin_check.php';
require_once '../includes/config.php';
checkAdmin();

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
$inquiry_id = (int)($_POST['inquiry_id'] ?? 0);

// Debug logging
error_log("Inquiry Action: $action, ID: $inquiry_id");

if (!$inquiry_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid inquiry ID']);
    exit;
}

try {
    switch ($action) {
        case 'mark_read':
            $stmt = $pdo->prepare("UPDATE inquiries SET status = 'read' WHERE inquiry_id = ?");
            $result = $stmt->execute([$inquiry_id]);

            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Marked as read']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update status']);
            }
            break;

        case 'reply':
            $reply = trim($_POST['reply'] ?? '');
            if (empty($reply)) {
                echo json_encode(['success' => false, 'message' => 'Reply cannot be empty']);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE inquiries SET status = 'replied', admin_reply = ?, replied_at = NOW() WHERE inquiry_id = ?");
            $result = $stmt->execute([$reply, $inquiry_id]);

            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Reply sent successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to save reply']);
            }
            break;

        case 'archive':
            $stmt = $pdo->prepare("UPDATE inquiries SET status = 'archived' WHERE inquiry_id = ?");
            $result = $stmt->execute([$inquiry_id]);

            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Inquiry archived']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to archive']);
            }
            break;

        case 'delete':
            $stmt = $pdo->prepare("DELETE FROM inquiries WHERE inquiry_id = ?");
            $result = $stmt->execute([$inquiry_id]);

            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Inquiry deleted']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete']);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action: ' . $action]);
    }
} catch (PDOException $e) {
    error_log("Database error in inquiry_actions.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
