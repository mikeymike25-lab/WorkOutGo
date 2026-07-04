<?php
// Test database connection
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "workoutgo_db";
$port = 3307;

try {
    $conn = new PDO("mysql:host=$servername;port=$port;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<h2>✓ Connected to database successfully!</h2><br>";

    // Check if users table exists
    $stmt = $conn->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() > 0) {
        echo "<h3>✓ Users table exists</h3><br>";

        // Show table structure
        $stmt = $conn->query("DESCRIBE users");
        echo "<h3>Users table structure:</h3>";
        echo "<table border='1' style='border-collapse: collapse; padding: 10px;'>";
        echo "<tr style='background: #6bcf7e; color: white;'>";
        echo "<th style='padding: 10px;'>Field</th>";
        echo "<th style='padding: 10px;'>Type</th>";
        echo "<th style='padding: 10px;'>Null</th>";
        echo "<th style='padding: 10px;'>Key</th>";
        echo "<th style='padding: 10px;'>Default</th>";
        echo "</tr>";

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "<tr>";
            echo "<td style='padding: 8px;'>" . $row['Field'] . "</td>";
            echo "<td style='padding: 8px;'>" . $row['Type'] . "</td>";
            echo "<td style='padding: 8px;'>" . $row['Null'] . "</td>";
            echo "<td style='padding: 8px;'>" . $row['Key'] . "</td>";
            echo "<td style='padding: 8px;'>" . ($row['Default'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";

        // Count existing users
        $stmt = $conn->query("SELECT COUNT(*) as count FROM users");
        $count = $stmt->fetch();
        echo "<br><h3>Total users in database: " . $count['count'] . "</h3>";
    } else {
        echo "<h3 style='color: red;'>✗ Users table does not exist!</h3>";
        echo "<p>Please create the users table with this SQL:</p>";
        echo "<pre style='background: #f4f4f4; padding: 15px; border-radius: 5px;'>";
        echo "CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    birth_date DATE NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(50) DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        echo "</pre>";
    }
} catch (PDOException $e) {
    echo "<h2 style='color: red;'>✗ Connection failed: " . $e->getMessage() . "</h2>";
    echo "<br><h3>Troubleshooting:</h3>";
    echo "<ul>";
    echo "<li>Make sure XAMPP Apache and MySQL are running</li>";
    echo "<li>Check if database 'workoutgo_db' exists in phpMyAdmin</li>";
    echo "<li>Verify username is 'root' and password is empty (XAMPP default)</li>";
    echo "</ul>";
}
