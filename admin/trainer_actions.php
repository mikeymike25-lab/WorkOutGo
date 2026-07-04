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
        $id = intval($_POST['id'] ?? 0);

        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Invalid trainer ID']);
            exit();
        }

        // Get image path before deleting
        $stmt = $pdo->prepare("SELECT image FROM trainers WHERE id = ?");
        $stmt->execute([$id]);
        $trainer = $stmt->fetch();

        // Delete from database
        $stmt = $pdo->prepare("DELETE FROM trainers WHERE id = ?");
        $stmt->execute([$id]);

        // Delete image file
        if ($trainer && $trainer['image'] && file_exists('../' . $trainer['image'])) {
            unlink('../' . $trainer['image']);
        }

        echo json_encode(['success' => true, 'message' => 'Trainer deleted successfully!']);
        exit();
    }

    // Add or Edit trainer
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $experience = trim($_POST['experience'] ?? '');
    $bio = trim($_POST['bio'] ?? '');

    if (empty($name) || empty($specialization)) {
        echo json_encode(['success' => false, 'message' => 'Name and specialization are required']);
        exit();
    }

    // Handle image upload
    $imagePath = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/trainers/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid('trainer_') . '.' . $extension;
        $imagePath = 'uploads/trainers/' . $filename;

        if (!move_uploaded_file($_FILES['image']['tmp_name'], '../' . $imagePath)) {
            echo json_encode(['success' => false, 'message' => 'Failed to upload image']);
            exit();
        }
    }

    if ($id) {
        // Update existing trainer
        if ($imagePath) {
            // Delete old image
            $stmt = $pdo->prepare("SELECT image FROM trainers WHERE id = ?");
            $stmt->execute([$id]);
            $oldTrainer = $stmt->fetch();
            if ($oldTrainer && $oldTrainer['image'] && file_exists('../' . $oldTrainer['image'])) {
                unlink('../' . $oldTrainer['image']);
            }

            $stmt = $pdo->prepare("UPDATE trainers SET name = ?, specialization = ?, experience = ?, bio = ?, image = ? WHERE id = ?");
            $stmt->execute([$name, $specialization, $experience, $bio, $imagePath, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE trainers SET name = ?, specialization = ?, experience = ?, bio = ? WHERE id = ?");
            $stmt->execute([$name, $specialization, $experience, $bio, $id]);
        }

        echo json_encode(['success' => true, 'message' => 'Trainer updated successfully!']);
    } else {
        // Add new trainer
        $stmt = $pdo->prepare("INSERT INTO trainers (name, specialization, experience, bio, image) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $specialization, $experience, $bio, $imagePath]);

        echo json_encode(['success' => true, 'message' => 'Trainer added successfully!']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
