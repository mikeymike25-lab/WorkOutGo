<?php
// config.php
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "workoutgo_db";
$port = 3307;

// MySQLi Connection
$conn = new mysqli($servername, $username, $password, $dbname, $port);
if ($conn->connect_error) {
    die("Connection failed (mysqli): " . $conn->connect_error);
}

// PDO Connection
try {
    $pdo = new PDO("mysql:host=$servername;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    die("Connection failed (PDO): " . $e->getMessage());
}
?>
