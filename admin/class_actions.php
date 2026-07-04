<?php
require_once '../includes/admin_check.php';
require_once '../includes/config.php';
checkAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$action = $_POST['action'] ?? 'save';

try {
    if ($action === 'delete') {
        $id = intval($_POST['class_id'] ?? 0);

        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Invalid class ID']);
            exit();
        }

        // Get image path before deleting
        $stmt = $pdo->prepare("SELECT image FROM classes WHERE class_id = ?");
        $stmt->execute([$id]);
        $class = $stmt->fetch();

        // Delete from database
        $stmt = $pdo->prepare("DELETE FROM classes WHERE class_id = ?");
        $stmt->execute([$id]);

        // Delete image file
        if ($class && $class['image'] && file_exists('../' . $class['image'])) {
            unlink('../' . $class['image']);
        }

        echo json_encode(['success' => true, 'message' => 'Class deleted successfully!']);
        exit();
    }

    // Add or Edit class
    $id = intval($_POST['class_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $level = trim($_POST['level'] ?? '');
    $trainer = trim($_POST['trainer'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $schedule_days = trim($_POST['schedule_days'] ?? '');
    $schedule_time = trim($_POST['schedule_time'] ?? '');
    $duration = trim($_POST['duration'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $max_participants = intval($_POST['max_participants'] ?? 20);

    if (empty($name) || empty($category)) {
        echo json_encode(['success' => false, 'message' => 'Name and category are required']);
        exit();
    }

    // Handle image upload
    $imagePath = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/classes/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid('class_') . '.' . $extension;
        $imagePath = 'uploads/classes/' . $filename;

        if (!move_uploaded_file($_FILES['image']['tmp_name'], '../' . $imagePath)) {
            echo json_encode(['success' => false, 'message' => 'Failed to upload image']);
            exit();
        }
    }

    if ($id) {
        // Update existing class
        if ($imagePath) {
            // Delete old image
            $stmt = $pdo->prepare("SELECT image FROM classes WHERE class_id = ?");
            $stmt->execute([$id]);
            $oldClass = $stmt->fetch();
            if ($oldClass && $oldClass['image'] && file_exists('../' . $oldClass['image'])) {
                unlink('../' . $oldClass['image']);
            }

            $stmt = $pdo->prepare("UPDATE classes SET name = ?, category = ?, level = ?, trainer = ?, description = ?, schedule_days = ?, schedule_time = ?, duration = ?, location = ?, max_participants = ?, image = ? WHERE class_id = ?");
            $stmt->execute([$name, $category, $level, $trainer, $description, $schedule_days, $schedule_time, $duration, $location, $max_participants, $imagePath, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE classes SET name = ?, category = ?, level = ?, trainer = ?, description = ?, schedule_days = ?, schedule_time = ?, duration = ?, location = ?, max_participants = ? WHERE class_id = ?");
            $stmt->execute([$name, $category, $level, $trainer, $description, $schedule_days, $schedule_time, $duration, $location, $max_participants, $id]);
        }

        echo json_encode(['success' => true, 'message' => 'Class updated successfully!']);
    } else {
        // Add new class
        $stmt = $pdo->prepare("INSERT INTO classes (name, category, level, trainer, description, schedule_days, schedule_time, duration, location, max_participants, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $category, $level, $trainer, $description, $schedule_days, $schedule_time, $duration, $location, $max_participants, $imagePath]);

        echo json_encode(['success' => true, 'message' => 'Class added successfully!']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
