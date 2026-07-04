<?php
session_start();
require_once '../includes/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$is_logged_in = isset($_SESSION['logged_in']) && $_SESSION['logged_in'];
$user_id = $is_logged_in ? $_SESSION['user_id'] : null;

// Get form data
$plan_type = trim($_POST['planType'] ?? '');
$price = floatval($_POST['price'] ?? 0);
$billing_period = trim($_POST['billingPeriod'] ?? '');
$payment_date = trim($_POST['paymentDate'] ?? '');

// For non-logged-in users (creating account)
$full_name = trim($_POST['fullName'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$password = trim($_POST['password'] ?? '');

// Validation
if (empty($plan_type) || empty($price) || empty($billing_period) || empty($payment_date)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

// If not logged in, create account first
if (!$is_logged_in) {
    if (empty($full_name) || empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Please complete all personal details']);
        exit();
    }

    // Check if email exists
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Email already registered. Please login.']);
            exit();
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
        exit();
    }

    // Create user account
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password, role) VALUES (?, ?, ?, ?, 'user')");
        $stmt->execute([$full_name, $email, $phone, $hashed_password]);
        $user_id = $pdo->lastInsertId();

        // Auto-login the new user
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_name'] = $full_name;
        $_SESSION['user_email'] = $email;
        $_SESSION['logged_in'] = true;
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Account creation failed']);
        exit();
    }
}

// Calculate start and end dates
$start_date = date('Y-m-d');
if ($billing_period === 'Annually') {
    $end_date = date('Y-m-d', strtotime('+1 year'));
} else {
    $end_date = date('Y-m-d', strtotime('+1 month'));
}

// Insert membership
try {
    $stmt = $pdo->prepare("
        INSERT INTO memberships (user_id, plan_type, price, billing_period, payment_date, start_date, end_date, status, payment_status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', 'unpaid')
    ");

    $stmt->execute([
        $user_id,
        $plan_type,
        $price,
        $billing_period,
        $payment_date,
        $start_date,
        $end_date
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Membership application submitted successfully! Please complete payment on your selected date.',
        'redirect' => 'account.php'
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Membership registration failed']);
}
