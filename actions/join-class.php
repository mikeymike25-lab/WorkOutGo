<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/schedule_helper.php';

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
$class_id = intval($_POST['class_id'] ?? 0);

if (!$class_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid class ID']);
    exit;
}

try {
    // ✅ Check membership status and class limits
    $has_active_membership = false;
    $membershipLimit = 4; // Default for unsubscribed
    $membershipPlan = 'None';

    $stmtMem = $pdo->prepare("SELECT plan_type FROM memberships WHERE user_id = ? AND status = 'active' AND end_date >= CURDATE() ORDER BY created_at DESC LIMIT 1");
    $stmtMem->execute([$user_id]);
    $activeMem = $stmtMem->fetch();

    if ($activeMem) {
        $has_active_membership = true;
        $membershipPlan = $activeMem['plan_type'];
        if (strcasecmp($membershipPlan, 'Basic') === 0) {
            $membershipLimit = 10;
        } elseif (strcasecmp($membershipPlan, 'Advance') === 0) {
            $membershipLimit = 20;
        } elseif (strcasecmp($membershipPlan, 'Premium') === 0) {
            $membershipLimit = PHP_INT_MAX; // Unlimited
        }
    }

    // If not unlimited, count active enrollments in the current month
    if ($membershipLimit !== PHP_INT_MAX) {
        $stmtCountClasses = $pdo->prepare("
            SELECT COUNT(*) as monthly_count 
            FROM user_classes 
            WHERE user_id = ? 
              AND status = 'active' 
              AND YEAR(enrolled_at) = YEAR(NOW()) 
              AND MONTH(enrolled_at) = MONTH(NOW())
        ");
        $stmtCountClasses->execute([$user_id]);
        $monthlyCount = intval($stmtCountClasses->fetch()['monthly_count'] ?? 0);

        if ($monthlyCount >= $membershipLimit) {
            if ($has_active_membership) {
                echo json_encode([
                    'success' => false,
                    'message' => "❌ You have reached your monthly limit of {$membershipLimit} classes under your {$membershipPlan} Plan. Please upgrade to join more classes!"
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => "❌ You do not have an active membership and have reached your limit of 4 classes for this month. Please subscribe to join more classes!"
                ]);
            }
            exit;
        }
    }

    // ✅ Check if already joined (ONLY active - allow re-join if cancelled)
    $stmt = $pdo->prepare("SELECT enrollment_id FROM user_classes WHERE user_id = ? AND class_id = ? AND status = 'active'");
    $stmt->execute([$user_id, $class_id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'You have already joined this class']);
        exit;
    }

    // ✅ Check for schedule conflicts (overlapping classes or trainer bookings)
    $conflict = checkClassConflict($pdo, $user_id, $class_id);
    if ($conflict) {
        echo json_encode([
            'success' => false,
            'message' => '❌ Schedule Conflict: ' . $conflict
        ]);
        exit;
    }

    // Get class details and participant limit
    $stmt2 = $pdo->prepare("SELECT name, trainer, max_participants FROM classes WHERE class_id = ?");
    $stmt2->execute([$class_id]);
    $class = $stmt2->fetch();

    if (!$class) {
        echo json_encode(['success' => false, 'message' => 'Class not found']);
        exit;
    }

    // Count current participants (only active)
    $stmtCount = $pdo->prepare("SELECT COUNT(*) as participant_count FROM user_classes WHERE class_id = ? AND status = 'active'");
    $stmtCount->execute([$class_id]);
    $count = $stmtCount->fetch();
    $currentParticipants = $count['participant_count'];

    // Check if class is full
    if ($currentParticipants >= $class['max_participants']) {
        echo json_encode([
            'success' => false,
            'message' => '❌ This class has reached its maximum participant limit (' . $class['max_participants'] . ')',
            'isFull' => true
        ]);
        exit;
    }

    // ✅ Check if they previously enrolled (cancelled/removed)
    $stmtPrev = $pdo->prepare("SELECT enrollment_id FROM user_classes WHERE user_id = ? AND class_id = ? AND (status = 'cancelled' OR status = 'removed')");
    $stmtPrev->execute([$user_id, $class_id]);

    if ($stmtPrev->rowCount() > 0) {
        // ✅ RE-ACTIVATE: Update status back to 'active'
        $prevEnrollment = $stmtPrev->fetch();
        $stmtUpdate = $pdo->prepare("UPDATE user_classes SET status = 'active', enrolled_at = NOW() WHERE enrollment_id = ?");
        $stmtUpdate->execute([$prevEnrollment['enrollment_id']]);
        $enrollment_id = $prevEnrollment['enrollment_id'];
    } else {
        // ✅ NEW ENROLLMENT: Insert new record
        $stmt3 = $pdo->prepare("
            INSERT INTO user_classes (user_id, class_id, status, enrolled_at) 
            VALUES (?, ?, 'active', NOW())
        ");
        $stmt3->execute([$user_id, $class_id]);
        $enrollment_id = $pdo->lastInsertId();
    }

    // Log activity
    $activityText = "Joined {$class['name']} with {$class['trainer']}";
    $stmt4 = $pdo->prepare("
        INSERT INTO user_activities (user_id, activity_type, activity_text, icon, created_at) 
        VALUES (?, 'class_join', ?, '📚', NOW())
    ");
    $stmt4->execute([$user_id, $activityText]);

    echo json_encode([
        'success' => true,
        'enrollment_id' => $enrollment_id,
        'message' => '✅ Successfully joined ' . $class['name'],
        'redirect' => 'dashboard.php'
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
