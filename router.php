<?php
// router.php for PHP Built-in Web Server
$path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);

if ($path === '/admin' || $path === '/admin/') {
    header('Location: /admin/index.php');
    exit;
}

$file = $_SERVER["DOCUMENT_ROOT"] . $path;

// Map logical URLs to physical files in the workspace
$mappings = [
    '/' => 'index.html',
    '/index.php' => 'index.html',
    '/index.html' => 'index.html',
    '/login.php' => 'actions/login.php',
    '/LoginPage.php' => 'LoginPage.php',
    '/LoginPage.html' => 'LoginPage.php',
    '/LoginPage.Html' => 'LoginPage.php',
    '/signup.php' => 'actions/signup.php',
    '/SignUpPage.php' => 'SignUpPage.php',
    '/SignUpPage.html' => 'SignUpPage.php',
    '/SignUpPage.Html' => 'SignUpPage.php',
    '/dashboard.php' => 'dashboard.php',
    '/dashboard.html' => 'dashboard.php',
    '/BookTrainer.php' => 'BookTrainer.php',
    '/BookTrainer.html' => 'BookTrainer.php',
    '/classes.php' => 'classes.php',
    '/classes.html' => 'classes.php',
    '/membership.php' => 'Membership.php',
    '/Membership.php' => 'Membership.php',
    '/Account.php' => 'Account.php',
    '/account.php' => 'Account.php',
    '/logout.php' => 'actions/logout.php',
    '/process_membership.php' => 'actions/process_membership.php'
];

if (isset($mappings[$path])) {
    $targetFile = $_SERVER["DOCUMENT_ROOT"] . '/' . $mappings[$path];
    if (file_exists($targetFile)) {
        if (preg_match('/\.html$/', $targetFile)) {
            // Treat HTML files containing PHP blocks as PHP
            header("Content-Type: text/html; charset=UTF-8");
            include $targetFile;
            exit;
        } else {
            // Include PHP files directly
            include $targetFile;
            exit;
        }
    }
}

// Check if requesting an existing file
if (file_exists($file) && !is_dir($file)) {
    // If it's a static HTML file that wasn't mapped, but it's requested directly
    if (preg_match('/\.html$/', $file)) {
        header("Content-Type: text/html; charset=UTF-8");
        include $file;
        exit;
    }
    // Return false to let the built-in server serve the static file directly
    return false;
}

// Fallback: If not found, return false (built-in server will return 404)
return false;
?>
