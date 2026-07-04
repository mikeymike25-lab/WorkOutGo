<?php
require_once '../includes/admin_check.php';
require_once '../includes/config.php';
checkAdmin();
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM inquiries WHERE status = 'new'");
    $new_inquiries = $stmt->fetch()['total'];
} catch (PDOException $e) {
    $new_inquiries = 0;
}
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM inquiries WHERE status = 'new'");
    $new_inquiries = $stmt->fetch()['total'];
} catch (PDOException $e) {
    $new_inquiries = 0;
}


// Fetch all memberships
try {
    $stmt = $pdo->query("
        SELECT m.*, u.full_name, u.email 
        FROM memberships m 
        JOIN users u ON m.user_id = u.id 
        ORDER BY m.created_at DESC
    ");
    $memberships = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Database error";
    $memberships = [];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Memberships - WorkOutGo Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.2.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../Assets/css/Style.css">
    <link rel="stylesheet" href="admin-shared.css">
    <style>
        /* Add missing styles */
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .filter-btn {
            padding: 8px 20px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.05);
            color: #9fb0c9;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
        }

        .filter-btn:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
        }

        .filter-btn.active {
            background: linear-gradient(90deg, #32d14f, #019532);
            color: white;
            border-color: #32d14f;
        }

        .table-responsive {
            overflow-x: auto;
            margin-top: 20px;
        }

        .admin-table {
            width: 100%;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            overflow: hidden;
        }

        .admin-table thead {
            background: rgba(50, 209, 79, 0.1);
        }

        .admin-table th {
            padding: 15px;
            color: #32d14f;
            font-weight: 700;
            border: none;
            text-align: left;
        }

        .admin-table td {
            padding: 15px;
            color: #cbd7e6;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            vertical-align: middle;
        }

        .admin-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.02);
        }

        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-pending {
            background: rgba(251, 146, 60, 0.2);
            color: #fb923c;
            border: 1px solid rgba(251, 146, 60, 0.3);
        }

        .status-active {
            background: rgba(50, 209, 79, 0.2);
            color: #32d14f;
            border: 1px solid rgba(50, 209, 79, 0.3);
        }

        .status-expired {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .payment-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .payment-paid {
            background: rgba(50, 209, 79, 0.2);
            color: #32d14f;
            border: 1px solid rgba(50, 209, 79, 0.3);
        }

        .payment-unpaid {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .btn-action {
            padding: 8px 12px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-approve {
            background: linear-gradient(90deg, #32d14f, #019532);
            color: white;
        }

        .btn-approve:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(50, 209, 79, 0.4);
        }

        .btn-payment {
            background: linear-gradient(90deg, #3b82f6, #1d4ed8);
            color: white;
        }

        .btn-payment:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4);
        }

        .btn-delete {
            background: linear-gradient(90deg, #ef4444, #dc2626);
            color: white;
        }

        .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.4);
        }

        .plan-badge {
            background: linear-gradient(90deg, #32d14f, #019532);
            color: white;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 700;
        }

        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: #9fb0c9;
        }

        .no-data i {
            font-size: 4rem;
            opacity: 0.3;
            margin-bottom: 20px;
            display: block;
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
                <a href="memberships.php" class="admin-nav-link active">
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
                <h1><i class="fas fa-id-card"></i> Manage Memberships</h1>
                <div class="admin-user">
                    <span><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                    <i class="fas fa-user-shield"></i>
                </div>
            </header>

            <!-- Memberships Table -->
            <div class="admin-card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> All Memberships</h3>
                    <div class="filter-tabs">
                        <button class="filter-btn active" data-filter="all">All</button>
                        <button class="filter-btn" data-filter="pending">Pending</button>
                        <button class="filter-btn" data-filter="active">Active</button>
                        <button class="filter-btn" data-filter="expired">Expired</button>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($memberships)): ?>
                        <div class="no-data">
                            <i class="fas fa-id-card"></i>
                            <h3>No memberships yet</h3>
                            <p>Memberships will appear here when users purchase them.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>User</th>
                                        <th>Plan</th>
                                        <th>Price</th>
                                        <th>Period</th>
                                        <th>Status</th>
                                        <th>Payment</th>
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($memberships as $m): ?>
                                        <tr data-status="<?= $m['status'] ?>">
                                            <td>#<?= $m['id'] ?></td>
                                            <td>
                                                <strong><?= htmlspecialchars($m['full_name']) ?></strong><br>
                                                <small style="color: #9fb0c9;"><?= htmlspecialchars($m['email']) ?></small>
                                            </td>
                                            <td><span class="plan-badge"><?= htmlspecialchars($m['plan_type']) ?></span></td>
                                            <td><strong>₱<?= number_format($m['price'], 2) ?></strong></td>
                                            <td><?= htmlspecialchars($m['billing_period']) ?></td>
                                            <td>
                                                <span class="status-badge status-<?= $m['status'] ?>">
                                                    <?= ucfirst($m['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="payment-badge payment-<?= $m['payment_status'] ?>">
                                                    <?= $m['payment_status'] === 'paid' ? 'Paid' : 'Unpaid' ?>
                                                </span>
                                            </td>
                                            <td><?= date('M d, Y', strtotime($m['start_date'])) ?></td>
                                            <td><?= date('M d, Y', strtotime($m['end_date'])) ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <?php if ($m['status'] === 'pending'): ?>
                                                        <button class="btn-action btn-approve" onclick="approveMembership(<?= $m['id'] ?>)">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                    <?php endif; ?>

                                                    <?php if ($m['payment_status'] === 'unpaid'): ?>
                                                        <button class="btn-action btn-payment" onclick="markAsPaid(<?= $m['id'] ?>)">
                                                            <i class="fas fa-dollar-sign"></i>
                                                        </button>
                                                    <?php endif; ?>

                                                    <button class="btn-action btn-delete" onclick="deleteMembership(<?= $m['id'] ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Filter memberships
        $('.filter-btn').click(function() {
            $('.filter-btn').removeClass('active');
            $(this).addClass('active');
            const filter = $(this).data('filter');

            if (filter === 'all') {
                $('tbody tr').show();
            } else {
                $('tbody tr').hide();
                $(`tbody tr[data-status="${filter}"]`).show();
            }
        });

        // Approve membership
        function approveMembership(id) {
            if (!confirm('Approve this membership?\n\nThis will set status to Active. Payment status remains unchanged.')) {
                return;
            }

            console.log('Approving membership ID:', id);

            $.ajax({
                url: 'membership_actions.php',
                type: 'POST',
                data: {
                    action: 'approve',
                    membership_id: id // ✅ Changed from 'id' to 'membership_id'
                },
                dataType: 'json',
                success: function(response) {
                    console.log('Response:', response);
                    alert(response.success ? '✅ ' + response.message : '❌ ' + response.message);
                    if (response.success) {
                        location.reload();
                    }
                },
                error: function(xhr) {
                    console.error('Error:', xhr.responseText);
                    alert('❌ Error occurred. Check console.');
                }
            });
        }

        // Mark as paid
        function markAsPaid(id) {
            if (!confirm('Mark this membership as paid?')) {
                return;
            }

            console.log('Marking as paid ID:', id);

            $.ajax({
                url: 'membership_actions.php',
                type: 'POST',
                data: {
                    action: 'markpaid',
                    membership_id: id // ✅ Changed from 'id' to 'membership_id'
                },
                dataType: 'json',
                success: function(response) {
                    console.log('Response:', response);
                    alert(response.success ? '✅ ' + response.message : '❌ ' + response.message);
                    if (response.success) {
                        location.reload();
                    }
                },
                error: function(xhr) {
                    console.error('Error:', xhr.responseText);
                    alert('❌ Error occurred. Check console.');
                }
            });
        }

        // Delete membership
        function deleteMembership(id) {
            if (!confirm('⚠️ Delete this membership?\n\nThis action cannot be undone!')) {
                return;
            }

            console.log('Deleting membership ID:', id);

            $.ajax({
                url: 'membership_actions.php',
                type: 'POST',
                data: {
                    action: 'delete',
                    membership_id: id // ✅ Changed from 'id' to 'membership_id'
                },
                dataType: 'json',
                success: function(response) {
                    console.log('Response:', response);
                    alert(response.success ? '✅ ' + response.message : '❌ ' + response.message);
                    if (response.success) {
                        location.reload();
                    }
                },
                error: function(xhr) {
                    console.error('Error:', xhr.responseText);
                    alert('❌ Error occurred. Check console.');
                }
            });
        }

        console.log('✅ Membership actions loaded');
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