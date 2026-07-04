<?php
session_start();
require_once '../includes/config.php';
?>
<!DOCTYPE html>
<html>

<head>
    <title>Database Test</title>
    <style>
        body {
            font-family: Arial;
            padding: 20px;
            background: #f5f5f5;
        }

        .box {
            background: white;
            padding: 20px;
            margin: 10px 0;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
        }

        th,
        td {
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
        }

        th {
            background: #28a745;
            color: white;
        }

        .success {
            color: green;
            font-weight: bold;
        }

        .error {
            color: red;
            font-weight: bold;
        }

        .info {
            color: blue;
        }
    </style>
</head>

<body>

    <h1>🔍 Database Test - WorkOutGo</h1>

    <!-- SESSION INFO -->
    <div class="box">
        <h2>📋 Session Information</h2>
        <?php
        echo "<p><strong>Logged In:</strong> " . (isset($_SESSION['logged_in']) ? '✅ Yes' : '❌ No') . "</p>";
        echo "<p><strong>User ID:</strong> " . ($_SESSION['user_id'] ?? '<span class="error">NOT SET</span>') . "</p>";
        echo "<p><strong>User Name:</strong> " . ($_SESSION['user_name'] ?? 'Not set') . "</p>";
        echo "<p><strong>User Email:</strong> " . ($_SESSION['user_email'] ?? 'Not set') . "</p>";

        echo "<details><summary>Full Session Data</summary><pre>";
        print_r($_SESSION);
        echo "</pre></details>";
        ?>
    </div>

    <!-- USERS TABLE -->
    <div class="box">
        <h2>👥 All Users in Database</h2>
        <?php
        try {
            $stmt = $pdo->query("SELECT id, full_name, email, created_at FROM users ORDER BY id DESC LIMIT 5");
            $users = $stmt->fetchAll();

            if (count($users) > 0) {
                echo "<table>";
                echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Created</th></tr>";
                foreach ($users as $user) {
                    $highlight = (isset($_SESSION['user_id']) && $user['id'] == $_SESSION['user_id']) ? 'style="background: #d4edda;"' : '';
                    echo "<tr $highlight>";
                    echo "<td>{$user['id']}</td>";
                    echo "<td>{$user['full_name']}</td>";
                    echo "<td>{$user['email']}</td>";
                    echo "<td>{$user['created_at']}</td>";
                    echo "</tr>";
                }
                echo "</table>";
                echo "<p class='success'>✅ Found " . count($users) . " users</p>";
            } else {
                echo "<p class='error'>❌ No users found in database</p>";
            }
        } catch (PDOException $e) {
            echo "<p class='error'>❌ Error: " . $e->getMessage() . "</p>";
        }
        ?>
    </div>

    <!-- BOOKINGS TABLE -->
    <div class="box">
        <h2>📅 All Bookings in Database</h2>
        <?php
        try {
            $stmt = $pdo->query("SELECT id, user_id, trainer_name, specialty, booking_date, booking_time, status, created_at FROM bookings ORDER BY id DESC");
            $bookings = $stmt->fetchAll();

            if (count($bookings) > 0) {
                echo "<table>";
                echo "<tr><th>ID</th><th>User ID</th><th>Trainer</th><th>Specialty</th><th>Date</th><th>Time</th><th>Status</th><th>Created</th></tr>";
                foreach ($bookings as $booking) {
                    $highlight = (isset($_SESSION['user_id']) && $booking['user_id'] == $_SESSION['user_id']) ? 'style="background: #d4edda;"' : '';
                    echo "<tr $highlight>";
                    echo "<td>{$booking['id']}</td>";
                    echo "<td><strong>{$booking['user_id']}</strong></td>";
                    echo "<td>{$booking['trainer_name']}</td>";
                    echo "<td>{$booking['specialty']}</td>";
                    echo "<td>{$booking['booking_date']}</td>";
                    echo "<td>{$booking['booking_time']}</td>";
                    echo "<td>{$booking['status']}</td>";
                    echo "<td>{$booking['created_at']}</td>";
                    echo "</tr>";
                }
                echo "</table>";
                echo "<p class='success'>✅ Found " . count($bookings) . " bookings</p>";

                // Check if any bookings match current user
                $userBookings = array_filter($bookings, function ($b) {
                    return isset($_SESSION['user_id']) && $b['user_id'] == $_SESSION['user_id'];
                });

                if (count($userBookings) > 0) {
                    echo "<p class='success'>✅ You have " . count($userBookings) . " booking(s)</p>";
                } else {
                    echo "<p class='info'>ℹ️ No bookings found for your user_id: " . ($_SESSION['user_id'] ?? 'N/A') . "</p>";
                }
            } else {
                echo "<p class='error'>❌ No bookings found in database</p>";
                echo "<p class='info'>ℹ️ Try booking a trainer first!</p>";
            }
        } catch (PDOException $e) {
            echo "<p class='error'>❌ Error: " . $e->getMessage() . "</p>";
        }
        ?>
    </div>

    <!-- USER CLASSES TABLE -->
    <div class="box">
        <h2>🏋️ Joined Classes</h2>
        <?php
        try {
            $stmt = $pdo->query("
            SELECT uc.enrollment_id, uc.user_id, uc.class_id, c.name, c.trainer, uc.enrolled_at 
            FROM user_classes uc 
            LEFT JOIN classes c ON uc.class_id = c.class_id 
            ORDER BY uc.enrollment_id DESC
        ");
            $userClasses = $stmt->fetchAll();

            if (count($userClasses) > 0) {
                echo "<table>";
                echo "<tr><th>Enrollment ID</th><th>User ID</th><th>Class Name</th><th>Trainer</th><th>Enrolled</th></tr>";
                foreach ($userClasses as $uc) {
                    $highlight = (isset($_SESSION['user_id']) && $uc['user_id'] == $_SESSION['user_id']) ? 'style="background: #d4edda;"' : '';
                    echo "<tr $highlight>";
                    echo "<td>{$uc['enrollment_id']}</td>";
                    echo "<td><strong>{$uc['user_id']}</strong></td>";
                    echo "<td>{$uc['name']}</td>";
                    echo "<td>{$uc['trainer']}</td>";
                    echo "<td>{$uc['enrolled_at']}</td>";
                    echo "</tr>";
                }
                echo "</table>";
                echo "<p class='success'>✅ Found " . count($userClasses) . " class enrollments</p>";
            } else {
                echo "<p class='error'>❌ No joined classes found</p>";
                echo "<p class='info'>ℹ️ Try joining a class first!</p>";
            }
        } catch (PDOException $e) {
            echo "<p class='error'>❌ Error: " . $e->getMessage() . "</p>";
        }
        ?>
    </div>

    <!-- TEST SCHEDULE QUERY -->
    <div class="box">
        <h2>🔍 Test Schedule Query (Same as get-schedule.php)</h2>
        <?php
        if (!isset($_SESSION['user_id'])) {
            echo "<p class='error'>❌ Cannot test - user_id not set in session</p>";
        } else {
            $user_id = $_SESSION['user_id'];
            echo "<p class='info'>Testing with user_id: <strong>$user_id</strong></p>";

            try {
                $stmt = $pdo->prepare("
                SELECT 
                    b.id,
                    b.trainer_name as trainer,
                    CONCAT(b.specialty, ' with ', b.trainer_name) as name,
                    b.booking_date as date,
                    b.booking_time as time,
                    b.location,
                    b.status,
                    'booking' as type
                FROM bookings b
                WHERE b.user_id = :user_id1
                
                UNION ALL
                
                SELECT 
                    uc.enrollment_id as id,
                    c.trainer,
                    c.name,
                    c.schedule_date as date,
                    c.schedule_time as time,
                    c.location,
                    uc.status,
                    'class' as type
                FROM user_classes uc
                JOIN classes c ON uc.class_id = c.class_id
                WHERE uc.user_id = :user_id2
                
                ORDER BY date ASC, time ASC
            ");

                $stmt->execute([
                    ':user_id1' => $user_id,
                    ':user_id2' => $user_id
                ]);

                $schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (count($schedule) > 0) {
                    echo "<p class='success'>✅ Query returned " . count($schedule) . " items</p>";
                    echo "<table>";
                    echo "<tr><th>ID</th><th>Name</th><th>Trainer</th><th>Date</th><th>Time</th><th>Type</th></tr>";
                    foreach ($schedule as $item) {
                        echo "<tr>";
                        echo "<td>{$item['id']}</td>";
                        echo "<td>{$item['name']}</td>";
                        echo "<td>{$item['trainer']}</td>";
                        echo "<td>{$item['date']}</td>";
                        echo "<td>{$item['time']}</td>";
                        echo "<td>{$item['type']}</td>";
                        echo "</tr>";
                    }
                    echo "</table>";
                } else {
                    echo "<p class='error'>❌ Query returned 0 results</p>";
                    echo "<p class='info'>This means no bookings or classes found for user_id: $user_id</p>";
                }
            } catch (PDOException $e) {
                echo "<p class='error'>❌ Query Error: " . $e->getMessage() . "</p>";
            }
        }
        ?>
    </div>

</body>

</html>