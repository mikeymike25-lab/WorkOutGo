<?php
session_start();
require_once '../includes/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$email = trim($_POST['email'] ?? '');

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Valid email required']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode([
            'success' => true,
            'message' => 'If that email exists, check for reset link.'
        ]);
        exit;
    }

    // Clear old tokens
    $stmt = $pdo->prepare("UPDATE users SET reset_token = NULL, reset_token_expires = NULL WHERE id = ?");
    $stmt->execute([$user['id']]);

    // Generate new token - 32 bytes = 64 hex characters
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+24 hours')); // Extended to 24 hours

    // Store token
    $stmt = $pdo->prepare("
        UPDATE users 
        SET reset_token = ?, reset_token_expires = ? 
        WHERE id = ?
    ");
    $result = $stmt->execute([$token, $expires, $user['id']]);

    if (!$result) {
        throw new Exception("Failed to store reset token");
    }

    // Verify token was stored
    $stmt = $pdo->prepare("SELECT reset_token, reset_token_expires FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $check = $stmt->fetch();

    if (!$check['reset_token']) {
        throw new Exception("Token was not saved to database");
    }

    // Build reset link
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $resetLink = $protocol . $host . '/WorkOutGo/reset-password.php?token=' . $token;

    echo json_encode([
        'success' => true,
        'message' => 'Password reset link generated!',
        'resetLink' => $resetLink // Remove in production
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
