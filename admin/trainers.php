<?php
require_once '../includes/admin_check.php';
require_once '../includes/config.php';
checkAdmin();

$search = isset($_GET['search']) ? $_GET['search'] : '';
$specialization = isset($_GET['specialization']) ? $_GET['specialization'] : 'all';

try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM inquiries WHERE status = 'new'");
    $new_inquiries = $stmt->fetch()['total'];
} catch (PDOException $e) {
    $new_inquiries = 0;
}

// Build query with filters - FIXED
if (!empty($search)) {
    $search_term = '%' . $search . '%';
    $stmt = $pdo->prepare("SELECT * FROM trainers WHERE (name LIKE ? OR specialization LIKE ? OR bio LIKE ?) ORDER BY created_at DESC");
    $stmt->execute([$search_term, $search_term, $search_term]);
    $trainers = $stmt->fetchAll();
} elseif ($specialization !== 'all' && !empty($specialization)) {
    $stmt = $pdo->prepare("SELECT * FROM trainers WHERE specialization = ? ORDER BY created_at DESC");
    $stmt->execute([$specialization]);
    $trainers = $stmt->fetchAll();
} else {
    $stmt = $pdo->query("SELECT * FROM trainers ORDER BY created_at DESC");
    $trainers = $stmt->fetchAll();
}

// Get all specializations for filter buttons
try {
    $spec_stmt = $pdo->query("SELECT DISTINCT specialization FROM trainers WHERE specialization IS NOT NULL ORDER BY specialization");
    $specializations = $spec_stmt->fetchAll();
} catch (PDOException $e) {
    $specializations = [];
}

// Count stats
try {
    $total_trainers = $pdo->query("SELECT COUNT(*) as count FROM trainers")->fetch()['count'];
} catch (PDOException $e) {
    $total_trainers = 0;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Trainers - WorkOutGo Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.2.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../Assets/css/Style.css">
    <link rel="stylesheet" href="admin-shared.css">
    <style>
        /* Modern Filter Container */
        .filter-container {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 30px;
        }

        .filter-container form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Search Box */
        .search-box {
            display: flex;
            align-items: center;
            background: rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 0 18px;
            transition: all 0.3s ease;
        }

        .search-box:focus-within {
            border-color: #32d14f;
            background: rgba(50, 209, 79, 0.08);
        }

        .search-box i {
            color: #9fb0c9;
            margin-right: 12px;
            font-size: 1rem;
        }

        .search-input {
            width: 100%;
            background: transparent;
            border: none;
            color: #fff;
            padding: 14px 0;
            font-size: 1rem;
            outline: none;
        }

        .search-input::placeholder {
            color: #6b7280;
        }

        /* Filter Buttons */
        .filter-buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 10px 22px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 25px;
            color: #9fb0c9;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            white-space: nowrap;
            font-size: 0.95rem;
        }

        .filter-btn:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.2);
            color: #fff;
            text-decoration: none;
        }

        .filter-btn.active {
            background: linear-gradient(90deg, #32d14f, #019532);
            border-color: #32d14f;
            color: #fff;
        }

        /* Trainer Grid */
        .trainer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .trainer-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            overflow: hidden;
            transition: all 0.3s;
        }

        .trainer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(50, 209, 79, 0.2);
            border-color: rgba(50, 209, 79, 0.3);
        }

        .trainer-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
            background: rgba(0, 0, 0, 0.3);
        }

        .trainer-info {
            padding: 20px;
        }

        .trainer-name {
            color: #fff;
            font-size: 1.3rem;
            font-weight: 700;
            margin: 0 0 10px 0;
        }

        .trainer-specialty {
            color: #32d14f;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .trainer-exp {
            color: #9fb0c9;
            font-size: 0.85rem;
            margin-bottom: 15px;
        }

        .trainer-bio {
            color: #cbd7e6;
            font-size: 0.9rem;
            line-height: 1.6;
            margin-bottom: 15px;
            max-height: 80px;
            overflow: hidden;
        }

        .trainer-actions {
            display: flex;
            gap: 10px;
            padding-top: 15px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .btn-add-trainer {
            background: linear-gradient(90deg, #32d14f, #019532);
            color: white;
            padding: 12px 30px;
            border-radius: 12px;
            border: none;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-add-trainer:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(50, 209, 79, 0.4);
        }

        /* Modal Styles */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            z-index: 99999;
            overflow-y: auto;
        }

        .modal-overlay.active {
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 40px 20px;
        }

        .modal-content {
            background: #1a1a1a;
            border-radius: 15px;
            max-width: 600px;
            width: 100%;
            border: 1px solid rgba(50, 209, 79, 0.3);
            position: relative;
            margin: auto;
            box-shadow: 0 10px 50px rgba(0, 0, 0, 0.8);
            animation: modalSlideIn 0.3s ease-out;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            padding: 25px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            position: relative;
        }

        .modal-header h2 {
            color: #32d14f;
            margin: 0;
            font-size: 1.5rem;
            padding-right: 40px;
        }

        .modal-close {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.05);
            border: none;
            color: #9fb0c9;
            font-size: 1.5rem;
            cursor: pointer;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.3s;
        }

        .modal-close:hover {
            background: rgba(255, 107, 107, 0.3);
            color: #ff6b6b;
        }

        .modal-body {
            padding: 25px;
            max-height: 60vh;
            overflow-y: auto;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            color: #9fb0c9;
            font-weight: 600;
            margin-bottom: 8px;
            display: block;
        }

        .form-control,
        textarea {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #fff;
            padding: 12px;
            border-radius: 8px;
            width: 100%;
            transition: all 0.3s;
        }

        .form-control:focus,
        textarea:focus {
            outline: none;
            border-color: #32d14f;
            background: rgba(255, 255, 255, 0.08);
        }

        textarea {
            resize: vertical;
            min-height: 100px;
            font-family: inherit;
        }

        input[type="file"]::file-selector-button,
        input[type="file"]::-webkit-file-upload-button {
            background: linear-gradient(90deg, #32d14f, #019532);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-right: 15px;
        }

        input[type="file"]::file-selector-button:hover,
        input[type="file"]::-webkit-file-upload-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(50, 209, 79, 0.4);
        }

        input[type="file"] {
            color: #9fb0c9;
            padding: 8px;
        }

        .image-preview {
            width: 100%;
            max-width: 100%;
            height: auto;
            max-height: 300px;
            border-radius: 10px;
            object-fit: cover;
            margin-top: 15px;
            display: none;
            border: 2px solid rgba(50, 209, 79, 0.3);
        }

        .modal-footer {
            padding: 20px 25px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        .btn-submit {
            background: linear-gradient(90deg, #32d14f, #019532);
            color: white;
            padding: 12px 30px;
            border-radius: 10px;
            border: none;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(50, 209, 79, 0.4);
        }

        .btn-cancel {
            background: rgba(255, 255, 255, 0.05);
            color: #9fb0c9;
            padding: 12px 30px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-cancel:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #9fb0c9;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .empty-state p {
            font-size: 1.1rem;
            margin-bottom: 20px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .filter-container {
                padding: 15px;
            }

            .filter-buttons {
                gap: 8px;
            }

            .filter-btn {
                padding: 8px 16px;
                font-size: 0.85rem;
            }

            .trainer-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 15px;
            }
        }

        @media (max-width: 576px) {
            .filter-buttons {
                gap: 6px;
            }

            .filter-btn {
                padding: 8px 14px;
                font-size: 0.8rem;
                flex: 1;
                text-align: center;
            }

            .trainer-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Logout Modal */
        .logout-modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            z-index: 99998;
            align-items: center;
            justify-content: center;
        }

        .logout-modal-overlay.active {
            display: flex;
        }

        .logout-modal-content {
            background: #1a1a1a;
            border-radius: 15px;
            padding: 40px;
            max-width: 400px;
            border: 1px solid rgba(50, 209, 79, 0.3);
            text-align: center;
        }

        .logout-modal-icon {
            font-size: 3rem;
            color: #32d14f;
            margin-bottom: 20px;
        }

        .logout-modal-title {
            color: #fff;
            margin-bottom: 15px;
        }

        .logout-modal-message {
            color: #9fb0c9;
            margin-bottom: 30px;
        }

        .logout-modal-buttons {
            display: flex;
            gap: 10px;
        }

        .logout-confirm-btn,
        .logout-cancel-btn {
            flex: 1;
            padding: 12px 20px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .logout-confirm-btn {
            background: linear-gradient(90deg, #32d14f, #019532);
            color: white;
        }

        .logout-confirm-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(50, 209, 79, 0.4);
        }

        .logout-cancel-btn {
            background: rgba(255, 255, 255, 0.05);
            color: #9fb0c9;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .logout-cancel-btn:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
        }
    </style>
</head>

<body>
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="admin-brand">
                <i class="fas fa-dumbbell" style="font-size: 2.5rem; color: #32d14f;"></i>
                <h2>WorkOutGo</h2>
                <span class="admin-badge">ADMIN PANEL</span>
            </div>

            <nav class="admin-nav">
                <a href="index.php" class="admin-nav-link">
                    <i class="fas fa-chart-line"></i>
                    <span>Dashboard</span>
                </a>
                <a href="memberships.php" class="admin-nav-link">
                    <i class="fas fa-id-card"></i>
                    <span>Memberships</span>
                </a>
                <a href="bookings.php" class="admin-nav-link">
                    <i class="fas fa-calendar-check"></i>
                    <span>Bookings</span>
                </a>
                <a href="trainers.php" class="admin-nav-link active">
                    <i class="fas fa-user-tie"></i>
                    <span>Trainers</span>
                </a>
                <a href="classes.php" class="admin-nav-link">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <span>Classes</span>
                </a>
                <a href="inquiries.php" class="admin-nav-link">
                    <i class="fas fa-envelope"></i>
                    <span>Inquiries</span>
                    <?php if ($new_inquiries > 0): ?>
                        <span class="badge-count"><?= $new_inquiries ?></span>
                    <?php endif; ?>
                </a>
                <a href="../logout.php" class="admin-nav-link logout-link">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="admin-content">
            <header class="admin-header">
                <h1><i class="fas fa-user-tie"></i> Manage Trainers</h1>
                <div class="admin-user">
                    <span><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                    <i class="fas fa-user-shield"></i>
                </div>
            </header>

            <!-- Add Trainer Button -->
            <div style="margin-bottom: 30px;">
                <button class="btn-add-trainer" onclick="openAddModal()">
                    <i class="fas fa-plus"></i>
                    Add New Trainer
                </button>
            </div>

            <!-- Modern Filter Bar -->
            <div class="filter-container">
                <form method="GET" id="filterForm">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input
                            type="text"
                            name="search"
                            placeholder="Search by trainer name, specialization, or bio..."
                            value="<?= htmlspecialchars($search) ?>"
                            class="search-input">
                    </div>

                    <div class="filter-buttons">
                        <a href="trainers.php" class="filter-btn <?= $specialization == 'all' ? 'active' : '' ?>">
                            All Trainers
                        </a>
                        <?php foreach ($specializations as $spec): ?>
                            <a href="trainers.php?specialization=<?= urlencode($spec['specialization']) ?>"
                                class="filter-btn <?= $specialization == $spec['specialization'] ? 'active' : '' ?>">
                                <?= htmlspecialchars($spec['specialization']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </form>
            </div>

            <!-- Trainers Grid -->
            <div class="trainer-grid">
                <?php if (count($trainers) > 0): ?>
                    <?php foreach ($trainers as $trainer): ?>
                        <div class="trainer-card">
                            <?php if ($trainer['image']): ?>
                                <img src="../<?= htmlspecialchars($trainer['image']) ?>" alt="<?= htmlspecialchars($trainer['name']) ?>" class="trainer-image">
                            <?php else: ?>
                                <div class="trainer-image" style="display: flex; align-items: center; justify-content: center; background: rgba(50, 209, 79, 0.1);">
                                    <i class="fas fa-user" style="font-size: 4rem; color: #32d14f;"></i>
                                </div>
                            <?php endif; ?>

                            <div class="trainer-info">
                                <h3 class="trainer-name"><?= htmlspecialchars($trainer['name']) ?></h3>
                                <p class="trainer-specialty">
                                    <i class="fas fa-star"></i> <?= htmlspecialchars($trainer['specialization'] ?? 'N/A') ?>
                                </p>
                                <p class="trainer-exp">
                                    <i class="fas fa-clock"></i> <?= htmlspecialchars($trainer['experience'] ?? 'N/A') ?>
                                </p>
                                <p class="trainer-bio"><?= htmlspecialchars($trainer['bio'] ?? 'No bio available') ?></p>

                                <div class="trainer-actions">
                                    <button class="btn-action btn-approve" onclick="editTrainer(<?= $trainer['id'] ?>)" style="flex: 1;">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button class="btn-action btn-delete" onclick="deleteTrainer(<?= $trainer['id'] ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state" style="grid-column: 1 / -1;">
                        <i class="fas fa-user-slash"></i>
                        <p>No trainers found matching your criteria</p>
                        <a href="trainers.php" class="btn btn-primary">Clear Filters</a>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Add/Edit Trainer Modal -->
    <div class="modal-overlay" id="trainerModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add New Trainer</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form id="trainerForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" id="trainerId" name="id">

                    <div class="form-group">
                        <label>Trainer Name *</label>
                        <input type="text" class="form-control" id="trainerName" name="name" required>
                    </div>

                    <div class="form-group">
                        <label>Specialization *</label>
                        <input type="text" class="form-control" id="specialization" name="specialization" placeholder="e.g., Strength Training, Yoga" required>
                    </div>

                    <div class="form-group">
                        <label>Experience</label>
                        <input type="text" class="form-control" id="experience" name="experience" placeholder="e.g., 5 Years">
                    </div>

                    <div class="form-group">
                        <label>Bio</label>
                        <textarea class="form-control" id="bio" name="bio" placeholder="Brief description about the trainer"></textarea>
                    </div>

                    <div class="form-group">
                        <label>Trainer Image</label>
                        <input type="file" class="form-control" id="trainerImage" name="image" accept="image/*" onchange="previewImage(this)">
                        <img id="imagePreview" class="image-preview">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn-submit">Save Trainer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Logout Confirmation Modal -->
    <div class="logout-modal-overlay" id="logoutModal">
        <div class="logout-modal-content">
            <div class="logout-modal-icon">
                <i class="fas fa-sign-out-alt"></i>
            </div>
            <h2 class="logout-modal-title">Confirm Logout</h2>
            <p class="logout-modal-message">Are you sure you want to log out of your admin session?</p>
            <div class="logout-modal-buttons">
                <button class="logout-confirm-btn" onclick="confirmLogout()">
                    <i class="fas fa-check"></i> Yes, Logout
                </button>
                <button class="logout-cancel-btn" onclick="closeLogoutModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Logout Modal Functions
        document.addEventListener('DOMContentLoaded', function() {
            const logoutLink = document.querySelector('.logout-link');
            if (logoutLink) {
                logoutLink.addEventListener('click', function(e) {
                    e.preventDefault();
                    openLogoutModal();
                });
            }

            const logoutModal = document.getElementById('logoutModal');
            if (logoutModal) {
                logoutModal.addEventListener('click', function(e) {
                    if (e.target === logoutModal) {
                        closeLogoutModal();
                    }
                });
            }

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeLogoutModal();
                }
            });
        });

        function openLogoutModal() {
            document.getElementById('logoutModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeLogoutModal() {
            document.getElementById('logoutModal').classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        function confirmLogout() {
            window.location.href = '../logout.php';
        }

        // Trainer Modal Functions
        function openAddModal() {
            $('#modalTitle').text('Add New Trainer');
            $('#trainerForm')[0].reset();
            $('#trainerId').val('');
            $('#imagePreview').hide();
            $('#trainerModal').addClass('active');
            $('body').css('overflow', 'hidden');
        }

        function closeModal() {
            $('#trainerModal').removeClass('active');
            $('body').css('overflow', 'auto');
        }

        $('#trainerModal').click(function(e) {
            if ($(e.target).hasClass('modal-overlay')) {
                closeModal();
            }
        });

        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#imagePreview').attr('src', e.target.result).show();
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        $('#trainerForm').submit(function(e) {
            e.preventDefault();

            const formData = new FormData(this);

            $.ajax({
                url: 'trainer_actions.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        location.reload();
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                }
            });
        });

        function editTrainer(id) {
            $.get('get_trainer.php', {
                id: id
            }, function(trainer) {
                $('#modalTitle').text('Edit Trainer');
                $('#trainerId').val(trainer.id);
                $('#trainerName').val(trainer.name);
                $('#specialization').val(trainer.specialization);
                $('#experience').val(trainer.experience);
                $('#bio').val(trainer.bio);

                if (trainer.image) {
                    $('#imagePreview').attr('src', '../' + trainer.image).show();
                }

                $('#trainerModal').addClass('active');
                $('body').css('overflow', 'hidden');
            }, 'json');
        }

        function deleteTrainer(id) {
            if (confirm('Are you sure you want to delete this trainer?')) {
                $.post('trainer_actions.php', {
                    action: 'delete',
                    id: id
                }, function(response) {
                    if (response.success) {
                        alert('Trainer deleted successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + response.message);
                    }
                }, 'json');
            }
        }

        $(document).keydown(function(e) {
            if (e.key === "Escape") {
                closeModal();
            }
        });

        // Search functionality - FIXED
        $('#filterForm').on('submit', function(e) {
            e.preventDefault();
            const searchQuery = $('.search-input').val();
            const specialization = '<?= $specialization ?>';

            if (searchQuery.trim() !== '') {
                window.location.href = 'trainers.php?search=' + encodeURIComponent(searchQuery);
            }
        });

        // Allow Enter key in search to work
        $('.search-input').on('keypress', function(e) {
            if (e.which == 13) {
                e.preventDefault();
                $('#filterForm').submit();
            }
        });
    </script>
</body>

</html>