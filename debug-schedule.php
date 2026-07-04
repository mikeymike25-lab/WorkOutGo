<?php
session_start();
require_once 'includes/config.php';

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    die('❌ Not logged in');
}

echo "<h2>🔍 DEBUG: Classes in Database for User ID: $user_id</h2>";

// Check user_classes table
$stmt = $pdo->prepare("
    SELECT 
        uc.enrollment_id,
        uc.user_id,
        uc.class_id,
        uc.status,
        uc.enrolled_at,
        c.name,
        c.schedule_time
    FROM user_classes uc
    LEFT JOIN classes c ON uc.class_id = c.class_id
    WHERE uc.user_id = ?
");
$stmt->execute([$user_id]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<pre>";
echo "Total records found: " . count($results) . "\n\n";
print_r($results);
echo "</pre>";

echo "<hr>";
echo "<h3>📋 Raw SQL Response from get-schedule.php:</h3>";

// Simulate what get-schedule.php returns
$stmtClasses = $pdo->prepare("
    SELECT
        uc.enrollment_id as id,
        NULL as trainer_name,
        c.name as name,
        c.schedule_days as schedule_days,
        c.schedule_time as time,
        c.location,
        uc.status,
        'class' AS type
    FROM user_classes uc
    JOIN classes c ON uc.class_id = c.class_id
    WHERE uc.user_id = ?
    AND uc.status = 'active'
    ORDER BY c.schedule_days ASC
");
$stmtClasses->execute([$user_id]);
$classes = $stmtClasses->fetchAll(PDO::FETCH_ASSOC);

echo "<pre>";
print_r($classes);
echo "</pre>";
