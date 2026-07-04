<?php
session_start();
require_once '../includes/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get form data (accepting both camelCase and snake_case to support different forms)
$full_name = trim($_POST['fullName'] ?? $_POST['full_name'] ?? '');
$birth_date = trim($_POST['birthDate'] ?? $_POST['birth_date'] ?? '');
$phone = trim($_POST['phoneNumber'] ?? $_POST['phone'] ?? $_POST['phone_number'] ?? '');
$address = trim($_POST['address'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');
$confirm_password = trim($_POST['confirmPassword'] ?? $_POST['confirm_password'] ?? '');

// Validation array
$errors = [];

// Validate full name
if (empty($full_name)) {
    $errors[] = 'Full name is required';
} elseif (strlen($full_name) < 2) {
    $errors[] = 'Full name must be at least 2 characters';
}

// Validate birth date
if (empty($birth_date)) {
    $errors[] = 'Birth date is required';
} else {
    $today = new DateTime();
    $birthDateObj = new DateTime($birth_date);
    $age = $today->diff($birthDateObj)->y;

    if ($age < 14) {
        $errors[] = 'You must be at least 14 years old to register';
    }
}

// Validate phone number (Philippine format, only if provided)
if (!empty($phone) && !preg_match('/^09[0-9]{9}$/', $phone)) {
    $errors[] = 'Invalid phone number. Use format: 09xxxxxxxxx';
}

// Validate address (only if provided)
if (!empty($address) && strlen($address) < 10) {
    $errors[] = 'Please enter a complete address (minimum 10 characters)';
}

// Validate email
if (empty($email)) {
    $errors[] = 'Email is required';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Invalid email format';
} else {
    // Check if email already exists
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Email is already registered';
        }
    } catch (PDOException $e) {
        $errors[] = 'Database error checking email';
    }
}

// Validate password
if (empty($password)) {
    $errors[] = 'Password is required';
} elseif (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters';
} elseif (!preg_match('/[A-Z]/', $password)) {
    $errors[] = 'Password must contain at least one uppercase letter';
} elseif (!preg_match('/[a-z]/', $password)) {
    $errors[] = 'Password must contain at least one lowercase letter';
} elseif (!preg_match('/[0-9]/', $password)) {
    $errors[] = 'Password must contain at least one number';
}

// Validate confirm password
if ($password !== $confirm_password) {
    $errors[] = 'Passwords do not match';
}

// Return errors if any
if (!empty($errors)) {
    echo json_encode([
        'success' => false,
        'message' => implode(', ', $errors)
    ]);
    exit();
}

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Insert into database
try {
    $stmt = $pdo->prepare("
        INSERT INTO users (full_name, birth_date, phone, address, email, password, role, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, 'user', NOW())
    ");

    $stmt->execute([
        $full_name,
        $birth_date,
        $phone,
        $address,
        $email,
        $hashed_password
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Registration successful! Redirecting to login...'
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Registration failed: ' . $e->getMessage()
    ]);
}
