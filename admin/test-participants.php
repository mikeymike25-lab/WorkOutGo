<?php
session_start();
require_once '../includes/admin_check.php';
require_once '../includes/config.php';

echo "✅ Admin check passed<br>";
echo "✅ Config loaded<br>";

try {
    $stmt = $pdo->query("SELECT 1");
    echo "✅ Database connected<br>";
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage();
}
