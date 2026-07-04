<?php
session_start();
require_once 'includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: LoginPage.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch current user data
try {
    $stmt = $pdo->prepare("SELECT id, full_name, email, birth_date, phone, address, profile_picture FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        session_destroy();
        header('Location: LoginPage.php');
        exit();
    }

    // Split full_name into first and last name
    $name_parts = explode(' ', $user['full_name'], 2);
    $user['first_name'] = $name_parts[0] ?? '';
    $user['last_name'] = $name_parts[1] ?? '';
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Fetch user's membership data
$membership = null;
$has_membership = false;

try {
    $stmt = $pdo->prepare("
        SELECT * FROM memberships 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $membership = $stmt->fetch();
    $has_membership = ($membership !== false);
} catch (PDOException $e) {
    // Membership table might not exist yet, continue without error
    $has_membership = false;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WorkOutGo - Account</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.2.1/dist/css/bootstrap.min.css" integrity="sha384-GJzZqFGwb1QTTN6wy59ffF1BuGJpLSa9DkKMp0DgiMDm4iYMj70gZWKYbI706tWS" crossorigin="anonymous">
    <link rel="stylesheet" href="Assets/css/Style.css">
    <link rel="stylesheet" href="Assets/css/account.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

</head>

<body>
    <nav class="navbar navbar-expand-md">
        <a class="navbar-brand" href="#">WorkOutGo</a>
        <button class="navbar-toggler navbar-dark" type="button" data-toggle="collapse" data-target="#main-navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="main-navigation">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item">
                    <a class="nav-link" href="index.html">Home</a>
                </li>
                <li class="nav-item"><a class="nav-link" href="index.html#About">About</a></li>
                <li class="nav-item">
                    <a class="nav-link" href="index.html#Contact">Contact</a>
                </li>
                <li class="nav-item">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    <?php else: ?>
                        <a class="nav-link" href="LoginPage.php">Dashboard</a>
                    <?php endif; ?>
                </li>
                <li class="nav-item">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a class="nav-link" href="BookTrainer.php">Book Trainer</a>
                    <?php else: ?>
                        <a class="nav-link" href="LoginPage.php">Book Trainer</a>
                    <?php endif; ?>
                </li>
                <li class="nav-item">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a class="nav-link" href="classes.php">Classes</a>
                    <?php else: ?>
                        <a class="nav-link" href="LoginPage.php">Classes</a>
                    <?php endif; ?>
                </li>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li class="nav-item"><a class="nav-link active" href="Account.php">Account</a></li>
                <?php endif; ?>
            </ul>
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="logout.php" class="Membership">Logout</a>
            <?php else: ?>
                <a href="Membership.php" class="Membership">Membership</a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Account Page -->
    <section class="account-page">
        <div class="account-container">
            <!-- Header -->
            <div class="account-header">
                <h1>My Account</h1>
                <div class="header-underline"></div>
                <p>Manage your profile and membership information</p>
            </div>

            <!-- Account Content -->
            <div class="account-content">
                <!-- Profile Sidebar -->
                <aside class="profile-sidebar">
                    <div class="profile-picture-wrapper">
                        <?php if (!empty($user['profile_picture']) && file_exists($user['profile_picture'])): ?>
                            <img id="profileImage" src="<?= htmlspecialchars($user['profile_picture']) ?>?v=<?= time() ?>" alt="Profile Picture" class="profile-picture">
                        <?php else: ?>
                            <img id="profileImage" src="Assets/Images/default-profile.png" alt="Profile Picture" class="profile-picture">
                        <?php endif; ?>
                        <label for="profilePictureInput" class="upload-overlay">
                            <i class="fas fa-camera"></i>
                        </label>
                        <input type="file" id="profilePictureInput" accept="image/*">
                    </div>

                    <h2 class="profile-name" id="displayName"><?= htmlspecialchars($user['full_name']) ?></h2>
                    <p class="profile-email" id="displayEmail"><?= htmlspecialchars($user['email']) ?></p>

                    <?php if ($has_membership && $membership['status'] === 'active'): ?>
                        <span class="membership-badge badge-active" id="membershipBadge">
                            <i class="fas fa-check-circle"></i> Active Member
                        </span>
                    <?php elseif ($has_membership && $membership['status'] === 'pending'): ?>
                        <span class="membership-badge badge-pending" id="membershipBadge">
                            <i class="fas fa-clock"></i> Pending
                        </span>
                    <?php else: ?>
                        <span class="membership-badge badge-inactive" id="membershipBadge">
                            <i class="fas fa-times-circle"></i> No Active Membership
                        </span>
                    <?php endif; ?>

                    <!-- Logout Button -->
                    <button id="logoutBtn" class="btn btn-danger logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </button>
                </aside>

                <!-- Account Details -->
                <main class="account-details">
                    <h2 class="section-title">
                        <i class="fas fa-user-circle"></i>
                        Account Information
                    </h2>

                    <form id="accountForm">
                        <input type="hidden" id="userId" value="<?= $user_id ?>">

                        <!-- Personal Information -->
                        <div class="form-section">
                            <h3 class="form-section-title">Personal Information</h3>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="firstName">First Name</label>
                                        <input type="text" class="form-control" id="firstName" value="<?= htmlspecialchars($user['first_name']) ?>" disabled>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="lastName">Last Name</label>
                                        <input type="text" class="form-control" id="lastName" value="<?= htmlspecialchars($user['last_name']) ?>" disabled>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="birthDate">Birth Date</label>
                                        <input type="date" class="form-control" id="birthDate" value="<?= htmlspecialchars($user['birth_date'] ?? '') ?>" disabled>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="phone">Phone Number</label>
                                        <input type="tel" class="form-control" id="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" disabled>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Account Details -->
                        <div class="form-section">
                            <h3 class="form-section-title">Account Details</h3>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="email">Email Address</label>
                                        <input type="email" class="form-control" id="email" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="address">Address</label>
                                        <textarea class="form-control" id="address" rows="2" disabled><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Membership Information -->
                        <div class="form-section">
                            <h3 class="form-section-title">Membership Information</h3>

                            <?php if ($has_membership): ?>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="membershipType">Membership Type</label>
                                            <input type="text" class="form-control" id="membershipType"
                                                value="<?= htmlspecialchars($membership['plan_type']) ?> - <?= htmlspecialchars($membership['billing_period']) ?>" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="membershipStatus">Status</label>
                                            <input type="text" class="form-control status-<?= $membership['status'] ?>" id="membershipStatus"
                                                value="<?= ucfirst($membership['status']) ?>" readonly>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="paymentStatus">Payment Status</label>
                                            <input type="text" class="form-control payment-<?= $membership['payment_status'] ?>" id="paymentStatus"
                                                value="<?= $membership['payment_status'] === 'paid' ? 'Paid' : 'Pending Payment' ?>" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="membershipPrice">Price</label>
                                            <input type="text" class="form-control" id="membershipPrice"
                                                value="₱<?= number_format($membership['price'], 2) ?>" readonly>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="startDate">Start Date</label>
                                            <input type="text" class="form-control" id="startDate"
                                                value="<?= date('F d, Y', strtotime($membership['start_date'])) ?>" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="expiryDate">Expiry Date</label>
                                            <input type="text" class="form-control" id="expiryDate"
                                                value="<?= date('F d, Y', strtotime($membership['end_date'])) ?>" readonly>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="paymentDate">Scheduled Payment Date</label>
                                            <input type="text" class="form-control" id="paymentDate"
                                                value="<?= date('F d, Y', strtotime($membership['payment_date'])) ?>" readonly>
                                        </div>
                                    </div>
                                </div>

                                <?php if ($membership['status'] === 'active' && $membership['payment_status'] === 'unpaid'): ?>
                                    <!-- Active but NOT PAID - Warning -->
                                    <div class="alert alert-danger alert-membership" style="background: rgba(239, 68, 68, 0.15); border-left: 4px solid #ef4444;">
                                        <i class="fas fa-exclamation-circle" style="color: #ef4444;"></i>
                                        <div>
                                            <strong style="color: #ef4444;">⚠️ Payment Required!</strong>
                                            <p style="margin: 5px 0 0 0; color: #cbd7e6;">
                                                Your membership is activated but payment is still pending.
                                                <strong style="color: #fbbf24;">Please pay before <?= date('F d, Y', strtotime($membership['payment_date'])) ?></strong>
                                                to avoid membership cancellation.
                                            </p>
                                        </div>
                                    </div>
                                <?php elseif ($membership['payment_status'] === 'unpaid'): ?>
                                    <!-- Pending status - Payment not done -->
                                    <div class="alert alert-warning alert-membership">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        <div>
                                            <strong>Payment Pending!</strong>
                                            Please complete your payment by <strong><?= date('F d, Y', strtotime($membership['payment_date'])) ?></strong> to activate your membership.
                                        </div>
                                    </div>
                                <?php elseif ($membership['status'] === 'active' && $membership['payment_status'] === 'paid'): ?>
                                    <!-- Active and PAID - All good! -->
                                    <div class="alert alert-success alert-membership">
                                        <i class="fas fa-check-circle"></i>
                                        <div>
                                            <strong>Active Membership!</strong>
                                            Your <?= htmlspecialchars($membership['plan_type']) ?> membership is active until <strong><?= date('F d, Y', strtotime($membership['end_date'])) ?></strong>
                                        </div>
                                    </div>
                                <?php endif; ?>



                            <?php else: ?>
                                <div class="no-membership-box">
                                    <i class="fas fa-user-times"></i>
                                    <h4>No Active Membership</h4>
                                    <p>You don't have an active membership yet. Join now to unlock all features and start your fitness journey!</p>
                                    <a href="Membership.php" class="btn-join-now">
                                        Join Now
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Action Buttons -->
                        <div class="action-buttons">
                            <button type="button" class="btn-edit" id="editBtn">
                                <i class="fas fa-edit"></i> Edit Information
                            </button>
                            <button type="button" class="btn-save" id="saveBtn" style="display: none;">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                            <button type="button" class="btn-cancel" id="cancelBtn" style="display: none;">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                            <button type="button" class="btn-password" id="forgotPasswordBtn">
                                <i class="fas fa-key"></i> Change Password
                            </button>
                        </div>

                        <!-- Info Box -->
                        <div class="info-box">
                            <i class="fas fa-info-circle"></i>
                            <p>For membership changes or cancellations, please contact our support team or visit the front desk.</p>
                        </div>
                    </form>
                </main>
            </div>
        </div>
    </section>
    <!-- Notification Bell -->
    <div class="notification-bell" id="notificationBell">
        <i class="fas fa-bell"></i>
        <span class="notification-badge" id="notificationBadge" style="display: none;">0</span>

        <!-- Notification Dropdown -->
        <div class="notification-dropdown" id="notificationDropdown">
            <div class="notification-header">
                <h4>Notifications</h4>
                <button class="mark-all-read" id="markAllRead">Mark all as read</button>
            </div>
            <div class="notification-list" id="notificationList">
                <p style="text-align: center; color: #9fb0c9; padding: 20px;">No notifications</p>
            </div>
        </div>
    </div>

    <!-- Image Preview Modal -->
    <div class="preview-modal" id="previewModal">
        <div class="preview-content">
            <h3 style="color: #fff; margin-bottom: 10px;">Preview Profile Picture</h3>
            <img id="previewImage" src="" alt="Preview" class="preview-image">
            <div class="preview-buttons">
                <button class="btn-save" id="confirmImageBtn">
                    <i class="fas fa-check"></i> Use This Photo
                </button>
                <button class="btn-cancel" id="cancelImageBtn">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </div>
    </div>

    <!-- Change Password Modal -->
    <div class="modal fade" id="passwordModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content theme-modal">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-key"></i> Change Password</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="passwordAlert" style="display: none; margin-bottom: 15px;" class="alert"></div>
                    <form id="passwordForm">
                        <div class="form-group">
                            <label for="currentPassword">Current Password</label>
                            <input type="password" class="form-control" id="currentPassword" placeholder="Enter current password" required>
                        </div>
                        <div class="form-group">
                            <label for="newPassword">New Password</label>
                            <input type="password" class="form-control" id="newPassword" placeholder="Enter new password (min 8 characters)" required minlength="8">
                        </div>
                        <div class="form-group">
                            <label for="confirmPassword">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirmPassword" placeholder="Confirm new password" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success" id="savePasswordBtn">Save</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Logout Confirmation Modal -->
    <div class="modal fade" id="logoutModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content theme-modal">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-sign-out-alt"></i> Confirm Logout</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to log out of your account?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmLogout">Logout</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="site-footer" aria-label="Site footer">
        <div class="footer-inner">
            <div class="footer-col">
                <div class="Brand">
                    <img src="Assets/Images/Compony Logo.png" alt="Company Logo" height="80">
                    <p>WorkOutGo</p>
                </div>
            </div>
            <div class="footer-col">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="index.html">Home</a></li>
                    <li><a href="index.html#About">About</a></li>
                    <li><a href="index.html#Contact">Contact</a></li>
                    <li><a href="Membership.php">Membership</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h3>Services</h3>
                <ul>
                    <li><a href="BookTrainer.php">Personal Training</a></li>
                    <li><a href="classes.php">Group Classes</a></li>
                    <li><a href="classes.php">Nutrition Plans</a></li>
                    <li><a href="BookTrainer.php">Fitness Assessment</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h3>Contact</h3>
                <address>
                    2nd floor, Fitness Zone, Brgy 008, L. Sumulong Memorial Circle, Antipolo City<br>
                    <a href="tel:+639457336588">0945 733 6588</a><br>
                    <a href="mailto:WorkOutGo@gmail.com">WorkOutGo@gmail.com</a><br>
                    <div class="social">
                        <a aria-label="Facebook" href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                        <a aria-label="Twitter/X" href="#" class="social-link"><i class="fab fa-x-twitter"></i></a>
                        <a aria-label="Instagram" href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                    </div>
                </address>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <span id="currentYear"></span> WorkOutGo — All rights reserved.</p>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.6/umd/popper.min.js" integrity="sha384-wHAiFfRlMFy6i5SRaxvfOCifBUQy1xHdJ/yoi7FRNXMRBu5WHdZYu1hA6ZOblgut" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.2.1/dist/js/bootstrap.min.js" integrity="sha384-B0UglyR+jN6CkvvICOB2joaf5I4l3gm9GU6Hc1og6Ls7i6U/mkkaduKaBhlAXv9k" crossorigin="anonymous"></script>
    <script src="Assets/js/Scripts.js"></script>
  <script src="Assets/js/account.js"></script>
</body>

</html>
