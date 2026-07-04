<?php
require_once '../includes/admin_check.php';
require_once '../includes/config.php';
checkAdmin();

// Get new inquiries count for badge
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM inquiries WHERE status = 'new'");
    $new_inquiries = $stmt->fetch()['total'];
} catch (PDOException $e) {
    $new_inquiries = 0;
}

// Fetch all bookings
try {
    $stmt = $pdo->query("
        SELECT * FROM bookings
        ORDER BY booking_date DESC
    ");
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    $bookings = [];
}

// Get booking statistics
$total_bookings = count($bookings);
$confirmed_bookings = count(array_filter($bookings, fn($b) => $b['status'] === 'confirmed'));
$pending_bookings = count(array_filter($bookings, fn($b) => $b['status'] === 'pending'));
$cancelled_bookings = count(array_filter($bookings, fn($b) => $b['status'] === 'cancelled'));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - WorkOutGo Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.2.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../Assets/css/Style.css">
    <link rel="stylesheet" href="admin-shared.css">
    <style>
        /* Statistics Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(50, 209, 79, 0.2);
            border-color: rgba(50, 209, 79, 0.3);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #32d14f;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #9fb0c9;
            font-size: 0.9rem;
            font-weight: 600;
        }

        /* Search and Filter */
        .admin-search-filter {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
        }

        .admin-search-box {
            position: relative;
            margin-bottom: 20px;
        }

        .admin-search-box input {
            width: 100%;
            padding: 15px 20px 15px 50px;
            background: #1a1c1c;
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 12px;
            color: #fff;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .admin-search-box input:focus {
            outline: none;
            border-color: #32d14f;
            box-shadow: 0 0 0 3px rgba(50, 209, 79, 0.15);
        }

        .admin-search-box i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.4);
            font-size: 1.1rem;
        }

        .filter-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .filter-tab {
            padding: 12px 28px;
            background: #1a1c1c;
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .filter-tab:hover {
            background: linear-gradient(90deg, #32d14f, #019532);
            color: #fff;
            border-color: #32d14f;
            transform: translateY(-2px);
        }

        .filter-tab.active {
            background: linear-gradient(90deg, #32d14f, #019532);
            color: #fff;
            border-color: #32d14f;
        }

        /* Bookings Table */
        .table-responsive {
            overflow-x: auto;
            margin-top: 20px;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 20px;
        }

        .bookings-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 10px;
        }

        .bookings-table thead th {
            padding: 15px;
            color: #32d14f;
            font-weight: 700;
            border: none;
            text-align: left;
            background: rgba(50, 209, 79, 0.1);
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .bookings-table thead th:first-child {
            border-radius: 10px 0 0 10px;
        }

        .bookings-table thead th:last-child {
            border-radius: 0 10px 10px 0;
        }

        .bookings-table tbody tr {
            background: rgba(255, 255, 255, 0.03);
            transition: all 0.3s;
        }

        .bookings-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.08);
            transform: scale(1.01);
        }

        .bookings-table td {
            padding: 15px;
            color: #cbd7e6;
            border: none;
            vertical-align: middle;
        }

        .bookings-table tbody tr td:first-child {
            border-radius: 10px 0 0 10px;
        }

        .bookings-table tbody tr td:last-child {
            border-radius: 0 10px 10px 0;
        }

        /* Status Badges */
        .status-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .status-pending {
            background: rgba(251, 146, 60, 0.2);
            color: #fb923c;
            border: 1px solid rgba(251, 146, 60, 0.3);
        }

        .status-confirmed {
            background: rgba(50, 209, 79, 0.2);
            color: #32d14f;
            border: 1px solid rgba(50, 209, 79, 0.3);
        }

        .status-cancelled {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 8px 12px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
        }

        .btn-approve {
            background: rgba(50, 209, 79, 0.2);
            color: #32d14f;
            border: 1px solid rgba(50, 209, 79, 0.3);
        }

        .btn-approve:hover {
            background: rgba(50, 209, 79, 0.3);
            border-color: #32d14f;
            transform: translateY(-2px);
        }

        .btn-cancel-booking {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .btn-cancel-booking:hover {
            background: rgba(239, 68, 68, 0.3);
            border-color: #ef4444;
            transform: translateY(-2px);
        }

        .btn-delete {
            background: rgba(156, 163, 175, 0.2);
            color: #9ca3af;
            border: 1px solid rgba(156, 163, 175, 0.3);
        }

        .btn-delete:hover {
            background: rgba(156, 163, 175, 0.3);
            border-color: #9ca3af;
            transform: translateY(-2px);
        }

        /* No Results */
        #noResults {
            display: none;
            text-align: center;
            padding: 4rem 2rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            border: 2px dashed rgba(50, 209, 79, 0.3);
            margin: 2rem 0;
        }

        #noResults i {
            font-size: 4rem;
            color: rgba(50, 209, 79, 0.3);
            margin-bottom: 1.5rem;
            display: block;
        }

        #noResults p {
            color: rgba(255, 255, 255, 0.6);
            font-size: 1.3rem;
            margin: 0;
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }

            .table-responsive {
                overflow-x: scroll;
            }

            .bookings-table {
                min-width: 1000px;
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
                <a href="bookings.php" class="admin-nav-link active">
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
                <h1><i class="fas fa-calendar-check"></i> Manage Bookings</h1>
                <div class="admin-user">
                    <span><?= htmlspecialchars($_SESSION['user_name'] ?? $_SESSION['username'] ?? 'Admin') ?></span>
                    <i class="fas fa-user-shield"></i>
                </div>
            </header>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?= $total_bookings ?></div>
                    <div class="stat-label">Total Bookings</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= $confirmed_bookings ?></div>
                    <div class="stat-label">Confirmed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= $pending_bookings ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= $cancelled_bookings ?></div>
                    <div class="stat-label">Cancelled</div>
                </div>
            </div>

            <!-- Search and Filter Section -->
            <div class="admin-search-filter">
                <div class="admin-search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search by user name, email, trainer, or location...">
                </div>

                <div class="filter-tabs">
                    <button class="filter-tab active" data-status="all">All Bookings</button>
                    <button class="filter-tab" data-status="pending">Pending</button>
                    <button class="filter-tab" data-status="confirmed">Confirmed</button>
                    <button class="filter-tab" data-status="cancelled">Cancelled</button>
                </div>
            </div>

            <!-- No Results Message -->
            <div id="noResults">
                <i class="fas fa-search"></i>
                <p>No bookings found matching your criteria</p>
            </div>

            <!-- Bookings Table -->
            <div class="table-responsive">
                <?php if (empty($bookings)): ?>
                    <div style="text-align: center; padding: 80px 20px; background: rgba(255,255,255,0.05); border-radius: 15px;">
                        <i class="fas fa-calendar-times" style="font-size: 5rem; color: rgba(50, 209, 79, 0.3); margin-bottom: 20px;"></i>
                        <h3 style="color: #9fb0c9;">No bookings yet</h3>
                        <p style="color: #9fb0c9;">User bookings will appear here</p>
                    </div>
                <?php else: ?>
                    <table class="bookings-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User Name</th>
                                <th>Email</th>
                                <th>Trainer</th>
                                <th>Booking Date</th>
                                <th>Booking Time</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="bookingsTableBody">
                            <?php foreach ($bookings as $booking): ?>
                                <tr class="booking-row"
                                    data-status="<?= $booking['status'] ?>"
                                    data-search="<?= strtolower($booking['user_name'] . ' ' . $booking['user_email'] . ' ' . $booking['trainer_name'] . ' ' . $booking['location']) ?>">
                                    <td><strong>#<?= $booking['id'] ?></strong></td>
                                    <td><?= htmlspecialchars($booking['user_name']) ?></td>
                                    <td><?= htmlspecialchars($booking['user_email']) ?></td>
                                    <td><?= htmlspecialchars($booking['trainer_name']) ?></td>
                                    <td><?= $booking['booking_date'] ?></td>
                                    <td><?= htmlspecialchars($booking['booking_time']) ?></td>
                                    <td><?= htmlspecialchars($booking['location']) ?></td>
                                    <td>
                                        <span class="status-badge status-<?= $booking['status'] ?>">
                                            <?= ucfirst($booking['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($booking['status'] === 'pending'): ?>
                                                <button class="btn-action btn-approve" onclick="confirmBooking(<?= $booking['id'] ?>)">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($booking['status'] !== 'cancelled'): ?>
                                                <button class="btn-action btn-cancel-booking" onclick="cancelBooking(<?= $booking['id'] ?>)">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            <?php endif; ?>

                                            <button class="btn-action btn-delete" onclick="deleteBooking(<?= $booking['id'] ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            $('.filter-tab').click(function() {
                const status = $(this).data('status');

                $('.filter-tab').removeClass('active');
                $(this).addClass('active');

                filterBookings();
            });

            $('#searchInput').on('keyup', function() {
                filterBookings();
            });

            function filterBookings() {
                const searchTerm = $('#searchInput').val().toLowerCase();
                const activeStatus = $('.filter-tab.active').data('status');
                let visibleCount = 0;

                $('.booking-row').each(function() {
                    const $row = $(this);
                    const rowStatus = $row.data('status');
                    const searchText = $row.data('search');

                    const statusMatch = (activeStatus === 'all') || (rowStatus === activeStatus);
                    const searchMatch = !searchTerm || searchText.includes(searchTerm);

                    if (statusMatch && searchMatch) {
                        $row.show();
                        visibleCount++;
                    } else {
                        $row.hide();
                    }
                });

                if (visibleCount === 0) {
                    $('#noResults').show();
                } else {
                    $('#noResults').hide();
                }
            }
        });

        function confirmBooking(id) {
            if (!confirm('Confirm this booking?')) return;

            $.ajax({
                url: 'booking_actions.php',
                method: 'POST',
                data: {
                    action: 'confirm',
                    booking_id: id
                },
                dataType: 'json',
                success: function(response) {
                    console.log('Success response:', response);
                    if (response.success) {
                        alert('Booking confirmed successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    console.error('AJAX Error Status:', jqXHR.status);
                    console.error('Error Type:', textStatus);
                    console.error('Error Message:', errorThrown);
                    console.error('Response Text:', jqXHR.responseText);
                    alert('Error: ' + jqXHR.responseText || 'An error occurred. Please try again.');
                }
            });
        }

        function cancelBooking(id) {
            if (!confirm('Cancel this booking?')) return;

            $.ajax({
                url: 'booking_actions.php',
                method: 'POST',
                data: {
                    action: 'cancel',
                    booking_id: id
                },
                dataType: 'json',
                success: function(response) {
                    console.log('Success response:', response);
                    if (response.success) {
                        alert('Booking cancelled successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    console.error('AJAX Error Status:', jqXHR.status);
                    console.error('Error Type:', textStatus);
                    console.error('Error Message:', errorThrown);
                    console.error('Response Text:', jqXHR.responseText);
                    alert('Error: ' + jqXHR.responseText || 'An error occurred. Please try again.');
                }
            });
        }

        function deleteBooking(id) {
            if (!confirm('Delete this booking permanently?')) return;

            $.ajax({
                url: 'booking_actions.php',
                method: 'POST',
                data: {
                    action: 'delete',
                    booking_id: id
                },
                dataType: 'json',
                success: function(response) {
                    console.log('Success response:', response);
                    if (response.success) {
                        alert('Booking deleted successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    console.error('AJAX Error Status:', jqXHR.status);
                    console.error('Error Type:', textStatus);
                    console.error('Error Message:', errorThrown);
                    console.error('Response Text:', jqXHR.responseText);
                    alert('Error: ' + jqXHR.responseText || 'An error occurred. Please try again.');
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            const logoutLink = document.querySelector('.logout-link');
            if (logoutLink) {
                logoutLink.addEventListener('click', function(e) {
                    e.preventDefault();
                    openLogoutModal();
                });
            }
        });

        function openLogoutModal() {
            if (confirm('Are you sure you want to log out?')) {
                window.location.href = '../logout.php';
            }
        }
    </script>

</body>

</html>