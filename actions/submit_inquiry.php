<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../includes/config.php';

header('Content-Type: application/json');

// Log the request
error_log("Inquiry submission received: " . print_r($_POST, true));

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

// Validation
if (empty($name) || empty($email) || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address']);
    exit;
}

if (strlen($message) < 10) {
    echo json_encode(['success' => false, 'message' => 'Message must be at least 10 characters long']);
    exit;
}

try {
    // Check if table exists
    $check = $pdo->query("SHOW TABLES LIKE 'inquiries'");
    if ($check->rowCount() === 0) {
        throw new Exception("Table 'inquiries' does not exist");
    }

    $stmt = $pdo->prepare("INSERT INTO inquiries (name, email, subject, message, status, created_at) VALUES (?, ?, ?, ?, 'new', NOW())");
    $result = $stmt->execute([$name, $email, $subject, $message]);

    if ($result) {
        error_log("Inquiry saved successfully for: $email");
        echo json_encode([
            'success' => true,
            'message' => 'Thank you for your inquiry! We will get back to you soon.'
        ]);
    } else {
        throw new Exception("Failed to insert inquiry");
    }
} catch (Exception $e) {
    error_log("Error in submit_inquiry.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}
