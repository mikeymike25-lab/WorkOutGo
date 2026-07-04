<?php
session_start();
require_once '../includes/config.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.html');
    exit;
}

// Fetch all classes with enrollment details
try {
    $stmt = $pdo->query("
        SELECT 
            c.*,
            COUNT(uc.user_id) as enrolled_count
        FROM classes c
        LEFT JOIN user_classes uc ON c.class_id = uc.class_id AND uc.status = 'active'
        GROUP BY c.class_id
        ORDER BY c.created_at DESC
    ");
    $classes = $stmt->fetchAll();
} catch (PDOException $e) {
    $classes = [];
}

// Handle remove participant action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'remove_participant') {
    header('Content-Type: application/json');
    
    $enrollment_id = intval($_POST['enrollment_id'] ?? 0);
    
    if (!$enrollment_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid enrollment ID']);
        exit;
    }
    
    try {
        // Update status to 'cancelled' instead of deleting
        $stmt = $pdo->prepare("UPDATE user_classes SET status = 'cancelled' WHERE id = ?");
        $stmt->execute([$enrollment_id]);
        
        echo json_encode(['success' => true, 'message' => 'Participant removed successfully']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Classes - Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.2.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { 
            background: #f5f5f5; 
            padding: 20px; 
        }
        .class-card { 
            background: white; 
            border-radius: 10px; 
            padding: 20px; 
            margin-bottom: 20px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
        }
        .participants-section { 
            margin-top: 15px; 
            border-top: 2px solid #f0f0f0;
            padding-top: 15px;
        }
        .participant-item { 
            background: #f9f9f9; 
            padding: 12px; 
            border-radius: 5px; 
            margin-bottom: 10px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            border-left: 4px solid #32d14f;
        }
        .btn-sm { 
            margin-left: 10px; 
        }
        .slots-badge { 
            background: #32d14f; 
            color: white; 
            padding: 5px 15px; 
            border-radius: 20px; 
            font-weight: bold; 
            display: inline-block;
        }
        .navbar-admin {
            background: linear-gradient(135deg, #32d14f 0%, #28a745 100%);
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: 10px;
            color: white;
        }
        .navbar-admin h1 {
            margin: 0;
            color: white;
        }
        .participant-info small {
            display: block;
            margin-top: 3px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="navbar-admin">
        <h1>📚 Manage Classes</h1>
    </div>

    <div class="container-fluid">
        <?php if (empty($classes)): ?>
            <div class="alert alert-info">No classes found</div>
        <?php else: ?>
            <?php foreach ($classes as $class): ?>
                <div class="class-card">
                    <div class="row">
                        <div class="col-md-8">
                            <h3><?= htmlspecialchars($class['name']) ?></h3>
                            <p><strong>Trainer:</strong> <?= htmlspecialchars($class['trainer'] ?? 'TBA') ?></p>
                            <p><strong>Schedule:</strong> <?= htmlspecialchars($class['schedule_days']) ?> at <?= htmlspecialchars($class['schedule_time']) ?></p>
                            <p><strong>Location:</strong> <?= htmlspecialchars($class['location']) ?></p>
                            <p><strong>Duration:</strong> <?= htmlspecialchars($class['duration']) ?> minutes</p>
                        </div>
                        <div class="col-md-4 text-right">
                            <div class="slots-badge">
                                👥 <?= $class['enrolled_count'] ?>/<?= $class['max_participants'] ?> enrolled
                            </div>
                        </div>
                    </div>
                    
                    <!-- ✅ PARTICIPANTS LIST -->
                    <div class="participants-section">
                        <h5>📋 Enrolled Participants (<?= $class['enrolled_count'] ?>):</h5>
                        <div id="participants-<?= $class['class_id'] ?>" class="participants-list">
                            <small class="text-muted">Loading participants...</small>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Load participants for each class
            <?php foreach ($classes as $class): ?>
                loadParticipants(<?= $class['class_id'] ?>);
            <?php endforeach; ?>
        });

        function loadParticipants(classId) {
            $.ajax({
                url: 'get-class-participants.php',
                method: 'GET',
                data: { class_id: classId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        displayParticipants(classId, response.participants);
                    }
                }
            });
        }

        function displayParticipants(classId, participants) {
            const container = $('#participants-' + classId);
            container.empty();
            
            if (participants.length === 0) {
                container.html('<p class="text-muted">No participants enrolled yet</p>');
                return;
            }
            
            participants.forEach(function(participant) {
                const enrolledDate = new Date(participant.enrolled_at).toLocaleDateString();
                const html = `
                    <div class="participant-item">
                        <div class="participant-info">
                            <strong>${participant.full_name}</strong>
                            <small>${participant.email}</small>
                            <small>Enrolled: ${enrolledDate}</small>
                        </div>
                        <button class="btn btn-danger btn-sm remove-btn" 
                            data-enrollment-id="${participant.id}"
                            data-participant-name="${participant.full_name}"
                            title="Remove participant">
                            ✕ Remove
                        </button>
                    </div>
                `;
                container.append(html);
            });
            
            // Bind remove button handler
            $('.remove-btn').on('click', function() {
                removeParticipant($(this));
            });
        }

        function removeParticipant($button) {
            const enrollmentId = $button.data('enrollment-id');
            const participantName = $button.data('participant-name');
            
            if (!confirm(`Are you sure you want to remove "${participantName}" from this class?`)) {
                return;
            }
            
            $button.prop('disabled', true).html('⏳ Removing...');
            
            $.ajax({
                url: 'classes.php',
                method: 'POST',
                data: {
                    action: 'remove_participant',
                    enrollment_id: enrollmentId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('✓ ' + response.message);
                        location.reload();
                    } else {
                        alert('❌ Error: ' + response.message);
                        $button.prop('disabled', false).html('✕ Remove');
                    }
                },
                error: function() {
                    alert('❌ Error removing participant');
                    $button.prop('disabled', false).html('✕ Remove');
                }
            });
        }
    </script>
</body>
</html>
