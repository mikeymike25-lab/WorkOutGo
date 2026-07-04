<?php
require_once '../includes/admin_check.php';
require_once '../includes/config.php';
checkAdmin();

// Fetch all inquiries
try {
    $stmt = $pdo->query("SELECT * FROM inquiries ORDER BY 
        CASE status 
            WHEN 'new' THEN 1 
            WHEN 'read' THEN 2 
            WHEN 'replied' THEN 3 
            WHEN 'archived' THEN 4 
        END, 
        created_at DESC");
    $inquiries = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Database error";
    $inquiries = [];
}

// Get counts
$new_count = 0;
$total_count = count($inquiries);
foreach ($inquiries as $inq) {
    if ($inq['status'] === 'new') $new_count++;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Inquiries - WorkOutGo Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.2.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../Assets/css/Style.css">
    <link rel="stylesheet" href="admin-shared.css">

    <style>
        .inquiry-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
            position: relative;
        }

        .inquiry-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(50, 209, 79, 0.2);
            border-color: rgba(50, 209, 79, 0.3);
        }

        .inquiry-card.new {
            border-left: 4px solid #32d14f;
            background: rgba(50, 209, 79, 0.05);
        }

        .inquiry-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .inquiry-info h4 {
            color: #fff;
            margin: 0 0 5px 0;
            font-size: 1.2rem;
        }

        .inquiry-meta {
            color: #9fb0c9;
            font-size: 0.9rem;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .inquiry-meta span {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .status-badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .status-badge.new {
            background: linear-gradient(90deg, #32d14f, #019532);
            color: white;
        }

        .status-badge.read {
            background: rgba(59, 130, 246, 0.2);
            color: #3b82f6;
        }

        .status-badge.replied {
            background: rgba(168, 85, 247, 0.2);
            color: #a855f7;
        }

        .status-badge.archived {
            background: rgba(156, 163, 175, 0.2);
            color: #9ca3af;
        }

        .inquiry-subject {
            color: #cbd7e6;
            font-size: 1rem;
            font-weight: 600;
            margin: 10px 0;
        }

        .inquiry-message {
            color: #9fb0c9;
            line-height: 1.6;
            margin: 15px 0;
            padding: 15px;
            background: rgba(0, 0, 0, 0.2);
            border-radius: 10px;
            border-left: 3px solid rgba(50, 209, 79, 0.3);
        }

        /* ✅ UPDATED INQUIRY ACTIONS */
        .inquiry-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            align-items: center;
        }

        .inquiry-actions .btn-action {
            padding: 8px 16px;
            font-size: 0.85rem;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border-radius: 8px;
            border: 1px solid;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            margin: 0;
        }

        .inquiry-actions .btn-approve {
            background: rgba(50, 209, 79, 0.2);
            color: #32d14f;
            border-color: rgba(50, 209, 79, 0.3);
        }

        .inquiry-actions .btn-approve:hover {
            background: rgba(50, 209, 79, 0.3);
            border-color: #32d14f;
            transform: translateY(-2px);
        }

        .inquiry-actions .btn-delete {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
            border-color: rgba(239, 68, 68, 0.3);
        }

        .inquiry-actions .btn-delete:hover {
            background: rgba(239, 68, 68, 0.3);
            border-color: #ef4444;
            transform: translateY(-2px);
        }

        /* Filter tabs */
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 10px;
            color: #fff;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
        }

        .filter-tab:hover {
            background: rgba(50, 209, 79, 0.1);
            border-color: rgba(50, 209, 79, 0.3);
        }

        .filter-tab.active {
            background: linear-gradient(90deg, #32d14f, #019532);
            border-color: #32d14f;
        }

        /* ✅ UPDATED REPLY BOX STYLING */
        .reply-box {
            display: none;
            margin-top: 20px;
            padding: 20px;
            background: rgba(0, 0, 0, 0.4);
            border-radius: 12px;
            border: 1px solid rgba(50, 209, 79, 0.3);
        }

        .reply-box.active {
            display: block;
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .reply-box textarea {
            width: 100%;
            min-height: 120px;
            padding: 15px;
            background: #1a1c1c;
            border: 2px solid rgba(50, 209, 79, 0.3);
            border-radius: 10px;
            color: #fff;
            font-family: inherit;
            font-size: 0.95rem;
            line-height: 1.6;
            resize: vertical;
            transition: all 0.3s ease;
        }

        .reply-box textarea:focus {
            outline: none;
            border-color: #32d14f;
            background: #141616;
            box-shadow: 0 0 0 3px rgba(50, 209, 79, 0.15);
        }

        .reply-box textarea::placeholder {
            color: rgba(255, 255, 255, 0.4);
            font-style: italic;
        }

        /* ✅ REPLY BOX BUTTONS */
        .reply-box .btn-submit {
            padding: 12px 30px;
            background: linear-gradient(90deg, #32d14f, #019532);
            border: none;
            color: white;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-right: 10px;
        }

        .reply-box .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(50, 209, 79, 0.4);
        }

        .reply-box .btn-cancel {
            padding: 12px 30px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #ffffff;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .reply-box .btn-cancel:hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.3);
        }

        /* Badge count */
        .badge-count {
            background: #ef4444;
            color: white;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 0.75rem;
            margin-left: 5px;
        }

        /* ✅ MOBILE RESPONSIVE */
        @media (max-width: 768px) {
            .inquiry-actions {
                flex-direction: column;
                gap: 8px;
            }

            .inquiry-actions .btn-action {
                width: 100%;
                justify-content: center;
            }

            .reply-box {
                padding: 15px;
            }

            .reply-box textarea {
                min-height: 100px;
                font-size: 0.9rem;
            }

            .reply-box .btn-submit,
            .reply-box .btn-cancel {
                width: 100%;
                margin: 5px 0;
                justify-content: center;
            }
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
                <a href="trainers.php" class="admin-nav-link">
                    <i class="fas fa-user-tie"></i>
                    <span>Trainers</span>
                </a>
                <a href="classes.php" class="admin-nav-link">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <span>Classes</span>
                </a>
                <a href="inquiries.php" class="admin-nav-link active">
                    <i class="fas fa-envelope"></i>
                    <span>Inquiries</span>
                    <?php if ($new_count > 0): ?>
                        <span class="badge-count"><?= $new_count ?></span>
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
                <h1><i class="fas fa-envelope"></i> Manage Inquiries
                    <?php if ($new_count > 0): ?>
                        <span class="badge-count"><?= $new_count ?> New</span>
                    <?php endif; ?>
                </h1>
                <div class="admin-user">
                    <span><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                    <i class="fas fa-user-shield"></i>
                </div>
            </header>

            <!-- Filter Tabs -->
            <div class="filter-tabs">
                <button class="filter-tab active" data-filter="all">
                    All (<?= $total_count ?>)
                </button>
                <button class="filter-tab" data-filter="new">
                    New (<?= $new_count ?>)
                </button>
                <button class="filter-tab" data-filter="read">
                    Read
                </button>
                <button class="filter-tab" data-filter="replied">
                    Replied
                </button>
                <button class="filter-tab" data-filter="archived">
                    Archived
                </button>
            </div>

            <!-- Inquiries List -->
            <div id="inquiriesList">
                <?php if (empty($inquiries)): ?>
                    <div style="text-align: center; padding: 80px 20px; background: rgba(255,255,255,0.05); border-radius: 15px;">
                        <i class="fas fa-inbox" style="font-size: 5rem; color: rgba(50, 209, 79, 0.3); margin-bottom: 20px;"></i>
                        <h3 style="color: #9fb0c9;">No inquiries yet</h3>
                        <p style="color: #9fb0c9;">Customer inquiries will appear here</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($inquiries as $inquiry): ?>
                        <div class="inquiry-card <?= $inquiry['status'] ?>" data-status="<?= $inquiry['status'] ?>" data-id="<?= $inquiry['inquiry_id'] ?>">
                            <div class="inquiry-header">
                                <div class="inquiry-info">
                                    <h4><?= htmlspecialchars($inquiry['name']) ?></h4>
                                    <div class="inquiry-meta">
                                        <span><i class="fas fa-envelope"></i> <?= htmlspecialchars($inquiry['email']) ?></span>
                                        <span><i class="fas fa-calendar"></i> <?= date('M d, Y g:i A', strtotime($inquiry['created_at'])) ?></span>
                                    </div>
                                </div>
                                <span class="status-badge <?= $inquiry['status'] ?>"><?= ucfirst($inquiry['status']) ?></span>
                            </div>

                            <?php if (!empty($inquiry['subject'])): ?>
                                <div class="inquiry-subject">
                                    <i class="fas fa-tag"></i> <?= htmlspecialchars($inquiry['subject']) ?>
                                </div>
                            <?php endif; ?>

                            <div class="inquiry-message">
                                <?= nl2br(htmlspecialchars($inquiry['message'])) ?>
                            </div>

                            <?php if (!empty($inquiry['admin_reply'])): ?>
                                <div style="background: rgba(50, 209, 79, 0.1); padding: 15px; border-radius: 10px; margin-top: 15px; border-left: 3px solid #32d14f;">
                                    <strong style="color: #32d14f;"><i class="fas fa-reply"></i> Your Reply:</strong>
                                    <p style="color: #cbd7e6; margin: 10px 0 0 0;"><?= nl2br(htmlspecialchars($inquiry['admin_reply'])) ?></p>
                                    <small style="color: #9fb0c9;">Replied on: <?= date('M d, Y g:i A', strtotime($inquiry['replied_at'])) ?></small>
                                </div>
                            <?php endif; ?>

                            <div class="inquiry-actions">
                                <?php if ($inquiry['status'] === 'new'): ?>
                                    <button class="btn-action btn-approve" onclick="markAsRead(<?= $inquiry['inquiry_id'] ?>)">
                                        <i class="fas fa-check"></i>
                                    </button>
                                <?php endif; ?>

                                <button class="btn-action btn-approve" onclick="toggleReply(<?= $inquiry['inquiry_id'] ?>)">
                                    <i class="fas fa-reply"></i>
                                </button>

                                <button class="btn-action" style="background: rgba(168, 85, 247, 0.2); color: #a855f7;" onclick="archiveInquiry(<?= $inquiry['inquiry_id'] ?>)">
                                    <i class="fas fa-archive"></i>
                                </button>

                                <button class="btn-action btn-delete" onclick="deleteInquiry(<?= $inquiry['inquiry_id'] ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>

                            <!-- Reply Box -->
                            <div class="reply-box" id="reply-<?= $inquiry['inquiry_id'] ?>">
                                <textarea id="reply-text-<?= $inquiry['inquiry_id'] ?>" placeholder="Type your reply here..."><?= htmlspecialchars($inquiry['admin_reply'] ?? '') ?></textarea>
                                <div style="margin-top: 10px; display: flex; gap: 10px;">
                                    <button class="btn-submit" onclick="sendReply(<?= $inquiry['inquiry_id'] ?>)">
                                        <i class="fas fa-paper-plane"></i> Send Reply
                                    </button>
                                    <button class="btn-cancel" onclick="toggleReply(<?= $inquiry['inquiry_id'] ?>)">
                                        Cancel
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Filter tabs functionality
            $('.filter-tab').on('click', function() {
                const filter = $(this).data('filter');
                $('.filter-tab').removeClass('active');
                $(this).addClass('active');

                if (filter === 'all') {
                    $('.inquiry-card').show();
                } else {
                    $('.inquiry-card').hide();
                    $(`.inquiry-card[data-status="${filter}"]`).show();
                }
            });

            // Toggle reply box
            window.toggleReply = function(id) {
                $(`#reply-${id}`).toggleClass('active');
            };

            // Mark inquiry as read
            window.markAsRead = function(id) {
                console.log('Marking as read:', id);

                $.ajax({
                    url: 'inquiry_actions.php',
                    method: 'POST',
                    data: {
                        action: 'mark_read',
                        inquiry_id: id
                    },
                    dataType: 'json',
                    beforeSend: function() {
                        // Disable button
                        $(`.inquiry-card[data-id="${id}"] .btn-approve`).first().prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processing...');
                    },
                    success: function(response) {
                        console.log('Response:', response);
                        if (response.success) {
                            // Show success message
                            alert('✅ Marked as read successfully!');
                            // Reload page to update status
                            location.reload();
                        } else {
                            alert('❌ Error: ' + (response.message || 'Unknown error'));
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', error);
                        console.error('Response text:', xhr.responseText);
                        alert('❌ Request failed. Please check console for details.');
                    },
                    complete: function() {
                        // Re-enable button
                        $(`.inquiry-card[data-id="${id}"] .btn-approve`).first().prop('disabled', false).html('<i class="fas fa-check"></i> Mark as Read');
                    }
                });
            };

            // Send reply
            window.sendReply = function(id) {
                const reply = $(`#reply-text-${id}`).val().trim();

                if (!reply) {
                    alert('❌ Please enter a reply message');
                    return;
                }

                console.log('Sending reply for ID:', id, 'Reply:', reply);

                $.ajax({
                    url: 'inquiry_actions.php',
                    method: 'POST',
                    data: {
                        action: 'reply',
                        inquiry_id: id,
                        reply: reply
                    },
                    dataType: 'json',
                    beforeSend: function() {
                        // Disable button and show loading
                        $(`#reply-${id} .btn-submit`).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Sending...');
                    },
                    success: function(response) {
                        console.log('Reply response:', response);
                        if (response.success) {
                            alert('✅ Reply sent successfully!');
                            // Close reply box and reload page
                            $(`#reply-${id}`).removeClass('active');
                            setTimeout(() => location.reload(), 1000);
                        } else {
                            alert('❌ Error: ' + (response.message || 'Unknown error'));
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', error);
                        console.error('Response text:', xhr.responseText);
                        alert('❌ Failed to send reply. Please check console for details.');
                    },
                    complete: function() {
                        // Re-enable button
                        $(`#reply-${id} .btn-submit`).prop('disabled', false).html('<i class="fas fa-paper-plane"></i> Send Reply');
                    }
                });
            };

            // Archive inquiry
            window.archiveInquiry = function(id) {
                if (!confirm('🗃️ Archive this inquiry?\n\nIt will be moved to archived status.')) return;

                console.log('Archiving inquiry:', id);

                $.ajax({
                    url: 'inquiry_actions.php',
                    method: 'POST',
                    data: {
                        action: 'archive',
                        inquiry_id: id
                    },
                    dataType: 'json',
                    beforeSend: function() {
                        // Disable buttons
                        $(`.inquiry-card[data-id="${id}"] .btn-action`).prop('disabled', true);
                    },
                    success: function(response) {
                        console.log('Archive response:', response);
                        if (response.success) {
                            alert('✅ Inquiry archived successfully!');
                            location.reload();
                        } else {
                            alert('❌ Error: ' + (response.message || 'Unknown error'));
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', error);
                        console.error('Response text:', xhr.responseText);
                        alert('❌ Archive failed. Please check console for details.');
                    },
                    complete: function() {
                        // Re-enable buttons
                        $(`.inquiry-card[data-id="${id}"] .btn-action`).prop('disabled', false);
                    }
                });
            };

            // Delete inquiry
            window.deleteInquiry = function(id) {
                if (!confirm('⚠️ Delete this inquiry permanently?\n\n⚡ This action cannot be undone!')) return;

                console.log('Deleting inquiry:', id);

                $.ajax({
                    url: 'inquiry_actions.php',
                    method: 'POST',
                    data: {
                        action: 'delete',
                        inquiry_id: id
                    },
                    dataType: 'json',
                    beforeSend: function() {
                        // Disable buttons and show loading
                        $(`.inquiry-card[data-id="${id}"] .btn-action`).prop('disabled', true);
                        $(`.inquiry-card[data-id="${id}"] .btn-delete`).html('<i class="fas fa-spinner fa-spin"></i> Deleting...');
                    },
                    success: function(response) {
                        console.log('Delete response:', response);
                        if (response.success) {
                            alert('✅ Inquiry deleted successfully!');
                            // Fade out and reload
                            $(`.inquiry-card[data-id="${id}"]`).fadeOut(500, function() {
                                location.reload();
                            });
                        } else {
                            alert('❌ Error: ' + (response.message || 'Unknown error'));
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', error);
                        console.error('Response text:', xhr.responseText);
                        alert('❌ Delete failed. Please check console for details.');
                    },
                    complete: function() {
                        // Re-enable buttons
                        $(`.inquiry-card[data-id="${id}"] .btn-action`).prop('disabled', false);
                        $(`.inquiry-card[data-id="${id}"] .btn-delete`).html('<i class="fas fa-trash"></i>');
                    }
                });
            };

            // Debug logging
            console.log('✅ Inquiry management JavaScript loaded');
            console.log('Found inquiry cards:', $('.inquiry-card').length);
        });
    </script>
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

    <script>
        // Prevent default logout link behavior
        document.addEventListener('DOMContentLoaded', function() {
            const logoutLink = document.querySelector('.logout-link');
            if (logoutLink) {
                logoutLink.addEventListener('click', function(e) {
                    e.preventDefault();
                    openLogoutModal();
                });
            }

            // Close modal when clicking outside
            const logoutModal = document.getElementById('logoutModal');
            if (logoutModal) {
                logoutModal.addEventListener('click', function(e) {
                    if (e.target === logoutModal) {
                        closeLogoutModal();
                    }
                });
            }

            // Close modal with ESC key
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
    </script>

</body>

</html>