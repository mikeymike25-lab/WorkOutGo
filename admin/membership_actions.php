<?php
require_once '../includes/admin_check.php';
require_once '../includes/config.php';
checkAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$action = $_POST['action'] ?? '';
$membership_id = (int)($_POST['membership_id'] ?? $_POST['id'] ?? 0);

error_log("Membership Action: $action, ID: $membership_id");

if (!$membership_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid membership ID']);
    exit;
}

try {
    // Get membership and user details
    $stmt = $pdo->prepare("SELECT m.*, u.full_name, u.email FROM memberships m JOIN users u ON m.user_id = u.id WHERE m.id = ?");
    $stmt->execute([$membership_id]);
    $membership = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$membership) {
        echo json_encode(['success' => false, 'message' => 'Membership not found']);
        exit;
    }

    $user_id = $membership['user_id'];
    $user_name = $membership['full_name'];
    $plan_type = $membership['plan_type'];

    switch ($action) {
        case 'approve':
            // Approve membership
            $stmt = $pdo->prepare("UPDATE memberships SET status = 'active' WHERE id = ?");
            $result = $stmt->execute([$membership_id]);

            if ($result) {
                // Create notification
                $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, message, is_read, created_at) VALUES (?, 'membership_approved', ?, ?, FALSE, NOW())");
                $title = "Membership Approved! 🎉";
                $message = "Your $plan_type membership has been approved and is now active. Welcome to WorkOutGo!";
                $stmt->execute([$user_id, $title, $message]);

                echo json_encode(['success' => true, 'message' => 'Membership approved and user notified!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to approve membership']);
            }
            break;

        case 'markpaid':
            // Mark payment as paid
            $stmt = $pdo->prepare("UPDATE memberships SET payment_status = 'paid' WHERE id = ?");
            $result = $stmt->execute([$membership_id]);

            if ($result) {
                // Create notification
                $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, message, is_read, created_at) VALUES (?, 'payment_confirmed', ?, ?, FALSE, NOW())");
                $title = "Payment Confirmed ✅";
                $message = "Your payment for $plan_type membership has been confirmed. Thank you!";
                $stmt->execute([$user_id, $title, $message]);

                echo json_encode(['success' => true, 'message' => 'Payment marked as paid and user notified!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update payment status']);
            }
            break;

        case 'cancel':
            // Cancel membership (status remains, just marked as cancelled)
            $stmt = $pdo->prepare("UPDATE memberships SET status = 'cancelled' WHERE id = ?");
            $result = $stmt->execute([$membership_id]);

            if ($result) {
                // Create notification
                $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, message, is_read, created_at) VALUES (?, 'membership_cancelled', ?, ?, FALSE, NOW())");
                $title = "Membership Cancelled ⚠️";
                $message = "Your $plan_type membership has been cancelled by admin. Please contact us at WorkOutGo@gmail.com or call 09457336588 if you have any questions.";
                $stmt->execute([$user_id, $title, $message]);

                echo json_encode(['success' => true, 'message' => 'Membership cancelled and user notified!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to cancel membership']);
            }
            break;

        case 'delete':
            // Delete membership - notify BEFORE deleting
            // Create notification first
            $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, message, is_read, created_at) VALUES (?, 'membership_cancelled', ?, ?, FALSE, NOW())");
            $title = "Membership Removed 🚫";
            $message = "Your $plan_type membership has been removed from our system. If you believe this was done in error, please contact us at WorkOutGo@gmail.com or call 09457336588.";
            $stmt->execute([$user_id, $title, $message]);

            // Now delete the membership
            $stmt = $pdo->prepare("DELETE FROM memberships WHERE id = ?");
            $result = $stmt->execute([$membership_id]);

            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Membership deleted and user notified!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete membership']);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action: ' . $action]);
    }
} catch (PDOException $e) {
    error_log("Database error in membership_actions.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
