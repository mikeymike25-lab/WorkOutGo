<?php
require_once '../includes/config.php';

// This script should be run daily via cron job or manually
// It checks for expired memberships and creates notifications

try {
    // Find memberships that expired today
    $stmt = $pdo->query("
        SELECT m.id, m.user_id, m.plan_type, m.end_date, u.full_name 
        FROM memberships m 
        JOIN users u ON m.user_id = u.id 
        WHERE m.status = 'active' 
        AND m.end_date <= CURDATE()
        AND m.end_date >= DATE_SUB(CURDATE(), INTERVAL 1 DAY)
    ");

    $expired_memberships = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($expired_memberships as $membership) {
        // Update membership status to expired
        $stmt = $pdo->prepare("UPDATE memberships SET status = 'expired' WHERE id = ?");
        $stmt->execute([$membership['id']]);

        // Create notification
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, message, is_read, created_at) VALUES (?, 'membership_expired', ?, ?, FALSE, NOW())");
        $title = "Membership Expired ⏰";
        $message = "Your {$membership['plan_type']} membership has expired on {$membership['end_date']}. Please renew to continue enjoying our facilities.";
        $stmt->execute([$membership['user_id'], $title, $message]);

        echo "Notified user ID {$membership['user_id']} about expired membership.\n";
    }

    echo "Checked " . count($expired_memberships) . " expired memberships.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
