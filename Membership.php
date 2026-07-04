<?php
session_start();
require_once 'includes/config.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['logged_in']) && $_SESSION['logged_in'];
$user_name = '';
$user_email = '';
$user_phone = '';
$has_active_membership = false;
$current_membership = null;

if ($is_logged_in) {
    $user_id = $_SESSION['user_id'];

    // Fetch user data
    try {
        $stmt = $pdo->prepare("SELECT full_name, email, phone FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        if ($user) {
            $user_name = $user['full_name'];
            $user_email = $user['email'];
            $user_phone = $user['phone'] ?? '';
        }

        // Check for active or pending membership
        $stmt = $pdo->prepare("SELECT * FROM memberships WHERE user_id = ? AND (status = 'active' OR status = 'pending') ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$user_id]);
        $current_membership = $stmt->fetch();

        if ($current_membership) {
            $has_active_membership = true;
        }
    } catch (PDOException $e) {
        // Handle error silently
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership - WorkOutGo</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.2.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="Assets/css/Style.css">
    <link rel="stylesheet" href="Assets/css/Membership.css">
    <style>
        /* Notification Banner Styles */
        .membership-notification {
            position: fixed;
            top: 80px;
            left: 50%;
            transform: translateX(-50%);
            width: 90%;
            max-width: 900px;
            background: linear-gradient(135deg, rgba(251, 146, 60, 0.95), rgba(239, 68, 68, 0.95));
            color: white;
            padding: 20px 30px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            z-index: 9999;
            display: flex;
            align-items: center;
            gap: 20px;
            animation: slideDown 0.5s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateX(-50%) translateY(-30px);
            }

            to {
                opacity: 1;
                transform: translateX(-50%) translateY(0);
            }
        }

        .membership-notification-icon {
            font-size: 2.5rem;
            flex-shrink: 0;
        }

        .membership-notification-content h3 {
            margin: 0 0 8px 0;
            font-size: 1.3rem;
            font-weight: 700;
        }

        .membership-notification-content p {
            margin: 0;
            font-size: 0.95rem;
            line-height: 1.5;
        }

        .membership-notification-close {
            position: absolute;
            top: 15px;
            right: 20px;
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }

        .membership-notification-close:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: rotate(90deg);
        }

        /* Disable cards when user has membership */
        .membership-card.disabled {
            opacity: 0.5;
            pointer-events: none;
            position: relative;
        }
    </style>
</head>

<body>
    <!-- Hidden data for JavaScript -->
    <script>
        const isUserLoggedIn = <?= $is_logged_in ? 'true' : 'false' ?>;
        const hasActiveMembership = <?= $has_active_membership ? 'true' : 'false' ?>;
        const userData = {
            name: '<?= htmlspecialchars($user_name) ?>',
            email: '<?= htmlspecialchars($user_email) ?>',
            phone: '<?= htmlspecialchars($user_phone) ?>'
        };
    </script>

    <!-- Notification Banner (only show if user has active membership) -->
    <?php if ($has_active_membership): ?>
        <div class="membership-notification" id="membershipNotification">
            <div class="membership-notification-icon">
                <i class="fas fa-info-circle"></i>
            </div>
            <div class="membership-notification-content">
                <h3>You Already Have an Active Membership</h3>
                <p>
                    Your <strong><?= htmlspecialchars($current_membership['plan_type']) ?></strong> membership is
                    <strong><?= ucfirst($current_membership['status']) ?></strong>.
                    You can purchase a new membership after your current one expires on
                    <strong><?= date('F d, Y', strtotime($current_membership['end_date'])) ?></strong>.
                </p>
            </div>
            <button class="membership-notification-close" onclick="closeNotification()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    <?php endif; ?>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-md">
        <a class="navbar-brand" href="index.html">WorkOutGo</a>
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
                    <li class="nav-item"><a class="nav-link" href="Account.php">Account</a></li>
                <?php endif; ?>
            </ul>
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="logout.php" class="Membership">Logout</a>
            <?php else: ?>
                <a href="Membership.php" class="Membership">Membership</a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Membership Plans Section -->
    <section class="membership-section">
        <div class="container">
            <h1 class="section-title">MEMBERSHIP</h1>
            <p class="section-subtitle">CHOOSE YOUR PATH TO FITNESS</p>

            <div class="row">
                <!-- Premium Plan -->
                <div class="col-md-4">
                    <div class="membership-card premium <?= $has_active_membership ? 'disabled' : '' ?>">
                        <h3>Premium Plan</h3>
                        <div class="price">₱13,999</div>
                        <p class="billing">Annually</p>
                        <ul class="features">
                            <li><i class="fas fa-check"></i> All Advanced Features</li>
                            <li><i class="fas fa-check"></i> Unlimited Classes</li>
                            <li><i class="fas fa-check"></i> Personal Training Sessions</li>
                            <li><i class="fas fa-check"></i> Nutrition Plan</li>
                            <li><i class="fas fa-check"></i> VIP Amenities</li>
                        </ul>
                        <button class="join-btn"
                            data-plan="Premium"
                            data-amount="13999"
                            data-period="Annually"
                            data-features="All Advanced Features|Unlimited Classes|Personal Training Sessions|Nutrition Plan|VIP Amenities"
                            <?= $has_active_membership ? 'disabled' : '' ?>>
                            Join Now
                        </button>
                    </div>
                </div>

                <!-- Advance Plan -->
                <div class="col-md-4">
                    <div class="membership-card advance <?= $has_active_membership ? 'disabled' : '' ?>">
                        <h3>Advance Plan</h3>
                        <div class="price">₱6,999</div>
                        <p class="billing">Monthly</p>
                        <ul class="features">
                            <li><i class="fas fa-check"></i> All Basic Features</li>
                            <li><i class="fas fa-check"></i> 20 Classes Per Month</li>
                            <li><i class="fas fa-check"></i> Progress Tracking</li>
                        </ul>
                        <button class="join-btn"
                            data-plan="Advance"
                            data-amount="6999"
                            data-period="Monthly"
                            data-features="All Basic Features|20 Classes Per Month|Progress Tracking"
                            <?= $has_active_membership ? 'disabled' : '' ?>>
                            Join Now
                        </button>
                    </div>
                </div>

                <!-- Basic Plan -->
                <div class="col-md-4">
                    <div class="membership-card basic <?= $has_active_membership ? 'disabled' : '' ?>">
                        <h3>Basic Plan</h3>
                        <div class="price">₱3,999</div>
                        <p class="billing">Monthly</p>
                        <ul class="features">
                            <li><i class="fas fa-check"></i> Gym Access</li>
                            <li><i class="fas fa-check"></i> Standard Classes (10/month)</li>
                        </ul>
                        <button class="join-btn"
                            data-plan="Basic"
                            data-amount="3999"
                            data-period="Monthly"
                            data-features="Gym Access|Standard Classes (10/month)"
                            <?= $has_active_membership ? 'disabled' : '' ?>>
                            Join Now
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Membership Modal -->
    <div class="modal-overlay" id="membershipModal">
        <div class="modal-content">
            <button class="modal-close" id="closeModal">&times;</button>
            <h2>Complete your Membership</h2>

            <div class="selected-plan-summary">
                <h3 id="selectedPlanName">Premium Plan</h3>
                <div class="plan-details">
                    <p><strong>Plan Type:</strong> <span id="selectedPlanType">Premium</span></p>
                    <p><strong>Price:</strong> <span id="selectedPlanPrice">₱13,999</span></p>
                    <p><strong>Billing Period:</strong> <span id="selectedPlanPeriod">Annually</span></p>
                    <p><strong>Features:</strong></p>
                    <ul id="selectedPlanFeatures"></ul>
                </div>
            </div>

            <form id="membershipForm">
                <!-- Step 1: Personal Details -->
                <div class="form-step active" data-step="1">
                    <h3><span class="step-number">1</span> Personal Details</h3>
                    <?php if (!$is_logged_in): ?>
                        <p class="text-muted small mb-3">
                            Already have an account? <a href="LoginPage.php" class="text-primary font-weight-bold">Login here</a> to pre-fill your details.
                        </p>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="fullName">Full Name</label>
                        <input type="text" id="fullName" class="form-control"
                            value="<?= htmlspecialchars($user_name) ?>"
                            <?= $is_logged_in ? 'readonly' : 'required' ?>>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" class="form-control"
                            value="<?= htmlspecialchars($user_email) ?>"
                            <?= $is_logged_in ? 'readonly' : 'required' ?>>
                    </div>

                    <div class="form-group">
                        <label for="phoneNumber">Phone Number</label>
                        <input type="tel" id="phoneNumber" class="form-control"
                            value="<?= htmlspecialchars($user_phone) ?>"
                            <?= $is_logged_in ? 'readonly' : 'required' ?>>
                    </div>

                    <?php if (!$is_logged_in): ?>
                        <div class="form-group">
                            <label for="password">Password</label>
                            <input type="password" id="password" class="form-control" required>
                            <small>Must contain: uppercase, lowercase, and number</small>
                        </div>
                    <?php endif; ?>

                    <button type="button" class="btn btn-primary next-step">Next Step</button>
                </div>

                <!-- Step 2: Payment Details -->
                <div class="form-step" data-step="2">
                    <h3><span class="step-number">2</span> Payment Details</h3>

                    <div class="form-group">
                        <label for="paymentAmount">Payment Amount</label>
                        <input type="text" id="paymentAmount" class="form-control" readonly>
                    </div>

                    <div class="form-group">
                        <label for="paymentDate">Preferred Payment Date</label>
                        <input type="date" id="paymentDate" class="form-control" required>
                        <small>Click to select a date (up to 2 months in advance)</small>
                    </div>

                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary prev-step">Previous</button>
                        <button type="button" class="btn btn-secondary" id="cancelBtn">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="submitBtn">Submit</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer class="site-footer" role="contentinfo" aria-label="Site footer">
        <div class="footer-inner">
            <div class="footer-col">
                <div class="Brand">
                    <img src="Assets/Images/Compony Logo.png" alt="" height="80" />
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
                    2nd floor, Fitness Zone, Brgy 008, L. Sumulong Memorial Circle,
                    Antipolo City<br />
                    <a href="tel:+639457336588">09457336588</a><br />
                    <a href="mailto:WorkOutGo@gmail.com">WorkOutGo@gmail.com</a><br />
                    <a aria-label="Facebook" href="#" class="social-link">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a aria-label="Twitter/X" href="#" class="social-link">
                        <i class="fab fa-x-twitter"></i>
                    </a>
                    <a aria-label="Instagram" href="#" class="social-link">
                        <i class="fab fa-instagram"></i>
                    </a>
                </address>
            </div>
        </div>

        <div class="footer-bottom">
            <p>
                &copy; <span id="currentYear"></span> WorkOutGo — All rights
                reserved.
            </p>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.2.1/dist/js/bootstrap.min.js"></script>
    <script src="Assets/js/Scripts.js"></script>
    <script>
        document.getElementById('currentYear').textContent = new Date().getFullYear();

        function closeNotification() {
            document.getElementById('membershipNotification').style.display = 'none';
        }
    </script>
</body>

</html>