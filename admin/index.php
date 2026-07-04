<?php
require_once '../includes/admin_check.php';
require_once '../includes/config.php';
checkAdmin();

// Fetch statistics
try {
    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
    $total_users = $stmt->fetch()['total'];

    // Active memberships
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM memberships WHERE status = 'active'");
    $active_memberships = $stmt->fetch()['total'];
    // Total bookings
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM bookings");
    $total_bookings = $stmt->fetch()['total'];

    // Pending payments
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM memberships WHERE payment_status = 'unpaid'");
    $pending_payments = $stmt->fetch()['total'];

    // Active trainers
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM trainers WHERE status = 'active'");
    $total_trainers = $stmt->fetch()['total'];

    // Active classes
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM classes WHERE status = 'active'");
    $total_classes = $stmt->fetch()['total'];

    // New inquiries
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM inquiries WHERE status = 'new'");
    $new_inquiries = $stmt->fetch()['total'];

    // Total inquiries
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM inquiries");
    $total_inquiries = $stmt->fetch()['total'];
} catch (PDOException $e) {
    $error = "Database error";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - WorkOutGo</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.2.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../Assets/css/Style.css">
    <link rel="stylesheet" href="admin-shared.css">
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
                <a href="index.php" class="admin-nav-link active">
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
                <h1><i class="fas fa-chart-line"></i> Dashboard Overview</h1>
                <div class="admin-user">
                    <span><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                    <i class="fas fa-user-shield"></i>
                </div>
            </header>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_users ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_bookings ?></h3>
                        <p>Total Bookings</p>
                    </div>
                </div>


                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $active_memberships ?></h3>
                        <p>Active Memberships</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon orange">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $pending_payments ?></h3>
                        <p>Pending Payments</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon purple">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_trainers ?></h3>
                        <p>Active Trainers</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon pink">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_classes ?></h3>
                        <p>Active Classes</p>
                    </div>
                </div>

                <!-- NEW: Inquiries Stat Card -->
                <div class="stat-card">
                    <div class="stat-icon yellow">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_inquiries ?></h3>
                        <p>Total Inquiries</p>
                        <?php if ($new_inquiries > 0): ?>
                            <span style="color: #32d14f; font-size: 0.85rem; font-weight: 600;">
                                <i class="fas fa-circle" style="font-size: 0.5rem;"></i> <?= $new_inquiries ?> New
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="admin-card">
                <div class="card-header">
                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                </div>
                <div class="card-body" style="padding: 30px;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                        <a href="memberships.php" class="quick-action-btn">
                            <i class="fas fa-id-card"></i>
                            <span>Manage Memberships</span>
                        </a>
                        <a href="trainers.php" class="quick-action-btn">
                            <i class="fas fa-user-plus"></i>
                            <span>Add Trainer</span>
                        </a>
                        <a href="classes.php" class="quick-action-btn">
                            <i class="fas fa-plus-circle"></i>
                            <span>Add Class</span>
                        </a>
                        <!-- NEW: Inquiries Quick Action -->
                        <a href="inquiries.php" class="quick-action-btn">
                            <i class="fas fa-envelope"></i>
                            <span>View Inquiries</span>
                            <?php if ($new_inquiries > 0): ?>
                                <span class="badge-count"><?= $new_inquiries ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <style>
        .quick-action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 15px;
            padding: 30px 20px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            text-decoration: none;
            transition: all 0.3s;
            position: relative;
        }

        .quick-action-btn:hover {
            background: rgba(50, 209, 79, 0.1);
            border-color: rgba(50, 209, 79, 0.3);
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(50, 209, 79, 0.2);
            text-decoration: none;
        }

        .quick-action-btn i {
            font-size: 2.5rem;
            color: #32d14f;
        }

        .quick-action-btn span {
            color: #fff;
            font-weight: 600;
            text-align: center;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 25px;
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(50, 209, 79, 0.2);
            border-color: rgba(50, 209, 79, 0.3);
        }

        .stat-icon {
            width: 65px;
            height: 65px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }

        .stat-icon.green {
            background: rgba(50, 209, 79, 0.15);
            color: #32d14f;
        }

        .stat-icon.blue {
            background: rgba(59, 130, 246, 0.15);
            color: #3b82f6;
        }

        .stat-icon.orange {
            background: rgba(251, 146, 60, 0.15);
            color: #fb923c;
        }

        .stat-icon.purple {
            background: rgba(168, 85, 247, 0.15);
            color: #a855f7;
        }

        .stat-icon.pink {
            background: rgba(236, 72, 153, 0.15);
            color: #ec4899;
        }

        /* NEW: Yellow icon for inquiries */
        .stat-icon.yellow {
            background: rgba(234, 179, 8, 0.15);
            color: #eab308;
        }

        .stat-info h3 {
            font-size: 2.2rem;
            color: #fff;
            margin: 0;
            font-weight: 800;
        }

        .stat-info p {
            color: #9fb0c9;
            margin: 5px 0 0 0;
            font-size: 0.95rem;
        }

        .badge-count {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #ef4444;
            color: white;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .stat-card:nth-child(2) .stat-icon {
            background: rgba(34, 197, 94, 0.15);
            color: #22c55e;
        }
    </style>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.2.1/dist/js/bootstrap.min.js"></script>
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