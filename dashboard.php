<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
  header('Location: LoginPage.php');
  exit;
}

require_once 'includes/config.php';

// Get user information from session
$userName = htmlspecialchars($_SESSION['user_name']);
$userEmail = htmlspecialchars($_SESSION['user_email']);
$userId = $_SESSION['user_id'];

// ✅ Fetch actual stats from database
$totalTrainers = 0;
$totalClasses = 0;
$upcomingBookings = [];
$upcomingClasses = [];

// User Specific Stats variables
$membershipPlan = 'None (Free Guest)';
$membershipLimit = 4;
$has_active_membership = false;
$monthClassesCount = 0;
$classesRemaining = 4;
$totalBookingsCount = 0;

try {
  // Count active trainers
  $stmt = $pdo->query("SELECT COUNT(*) as count FROM trainers WHERE status = 'active'");
  $result = $stmt->fetch();
  $totalTrainers = $result['count'];

  // Count active classes
  $stmt = $pdo->query("SELECT COUNT(*) as count FROM classes WHERE status = 'active'");
  $result = $stmt->fetch();
  $totalClasses = $result['count'];

  // ✅ Fetch upcoming bookings for logged-in user
  $stmt = $pdo->prepare("
    SELECT 
      id,
      trainer_name,
      specialization,
      booking_date,
      booking_time,
      location,
      status,
      'booking' as type
    FROM bookings 
    WHERE user_id = ? 
      AND booking_date >= CURDATE()
      AND status = 'confirmed'
    ORDER BY booking_date ASC, booking_time ASC
  ");
  $stmt->execute([$userId]);
  $upcomingBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

  // ✅ Fetch user's joined classes
  $stmt = $pdo->prepare("
    SELECT 
      uc.enrollment_id as id,
      c.class_id,
      c.name,
      c.trainer as trainer_name,
      c.schedule_days,
      c.schedule_time,
      c.location,
      c.max_participants,
      COUNT(DISTINCT uc2.user_id) as current_participants,
      uc.status,
      'class' as type
    FROM user_classes uc
    JOIN classes c ON uc.class_id = c.class_id
    LEFT JOIN user_classes uc2 ON c.class_id = uc2.class_id AND uc2.status = 'active'
    WHERE uc.user_id = ? AND uc.status = 'active'
    GROUP BY c.class_id, uc.enrollment_id
    ORDER BY c.schedule_days ASC, c.schedule_time ASC
  ");
  $stmt->execute([$userId]);
  $upcomingClasses = $stmt->fetchAll(PDO::FETCH_ASSOC);

  // Combine both arrays
  $allSchedule = array_merge($upcomingBookings, $upcomingClasses);

  // Fetch user's active membership and class limits
  $stmtMem = $pdo->prepare("SELECT plan_type FROM memberships WHERE user_id = ? AND status = 'active' AND end_date >= CURDATE() ORDER BY created_at DESC LIMIT 1");
  $stmtMem->execute([$userId]);
  $activeMem = $stmtMem->fetch();

  if ($activeMem) {
      $has_active_membership = true;
      $plan = $activeMem['plan_type'];
      $membershipPlan = $plan . ' Plan';
      if (strcasecmp($plan, 'Basic') === 0) {
          $membershipLimit = 10;
      } elseif (strcasecmp($plan, 'Advance') === 0) {
          $membershipLimit = 20;
      } elseif (strcasecmp($plan, 'Premium') === 0) {
          $membershipLimit = 'Unlimited';
      }
  }

  // Count active classes joined this calendar month
  $stmtMonthClasses = $pdo->prepare("
      SELECT COUNT(*) as count 
      FROM user_classes 
      WHERE user_id = ? 
        AND status = 'active' 
        AND YEAR(enrolled_at) = YEAR(NOW()) 
        AND MONTH(enrolled_at) = MONTH(NOW())
  ");
  $stmtMonthClasses->execute([$userId]);
  $monthClassesCount = intval($stmtMonthClasses->fetch()['count'] ?? 0);

  // Calculate remaining classes
  if ($membershipLimit === 'Unlimited') {
      $classesRemaining = 'Unlimited';
  } else {
      $classesRemaining = max(0, $membershipLimit - $monthClassesCount);
  }

  // Count total confirmed trainer bookings
  $stmtTotalBookings = $pdo->prepare("SELECT COUNT(*) as count FROM bookings WHERE user_id = ? AND status = 'confirmed'");
  $stmtTotalBookings->execute([$userId]);
  $totalBookingsCount = intval($stmtTotalBookings->fetch()['count'] ?? 0);

} catch (PDOException $e) {
  // Keep defaults if error
  $totalTrainers = 0;
  $totalClasses = 0;
  $upcomingBookings = [];
  $upcomingClasses = [];
  $allSchedule = [];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard - WorkOutGo</title>
  <link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap@4.2.1/dist/css/bootstrap.min.css"
    integrity="sha384-GJzZqFGwb1QTTN6wy59ffF1BuGJpLSa9DkKMp0DgiMDm4iYMj70gZWKYbI706tWS"
    crossorigin="anonymous" />
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link rel="stylesheet" href="Assets/css/Style.css" />
  <link rel="stylesheet" href="Assets/css/dashboard.css" />
</head>

<body>
  <!-- Navigation Bar -->
  <nav class="navbar navbar-expand-md">
    <a class="navbar-brand" href="#">WorkOutGo</a>

    <button
      class="navbar-toggler navbar-dark"
      type="button"
      data-toggle="collapse"
      data-target="#main-navigation">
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
            <a class="nav-link active" href="dashboard.php">Dashboard</a>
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

  <!-- Dashboard Content -->
  <div class="dashboard-container">
    <div class="container">
      <h1 class="dashboard-title">Your Dashboard</h1>
      <p class="dashboard-subtitle">
        Track your fitness journey and manage your activities
      </p>

      <!-- User Welcome Card -->
      <div class="alert alert-success mb-4" role="alert">
        <h4 class="alert-heading">
          <i class="fas fa-user-circle"></i> Welcome, <?php echo $userName; ?>!
        </h4>
        <p class="mb-0">
          <i class="fas fa-envelope"></i> <?php echo $userEmail; ?>
        </p>
        <hr>
        <p class="mb-0 text-muted small">
          Login Date: <?php echo date('F j, Y, g:i a'); ?>
        </p>
      </div>

      <!-- User Membership & Booking Stats -->
      <div class="membership-stats-section mb-5">
        <h3 class="dashboard-section-title mb-4"><i class="fas fa-medal"></i> Membership & Usage Summary</h3>
        <div class="row">
          <div class="col-md-4 mb-3">
            <div class="membership-stat-card">
              <div class="card-icon"><i class="fas fa-id-card"></i></div>
              <div class="card-content">
                <span class="stat-label">Active Plan</span>
                <h4 class="stat-value"><?php echo $membershipPlan; ?></h4>
                <span class="stat-subtext <?php echo $has_active_membership ? 'text-success' : 'text-warning'; ?>">
                  <i class="fas <?php echo $has_active_membership ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                  <?php echo $has_active_membership ? 'Active Subscription' : 'Upgrade to Join More Classes'; ?>
                </span>
              </div>
            </div>
          </div>
          <div class="col-md-4 mb-3">
            <div class="membership-stat-card">
              <div class="card-icon"><i class="fas fa-calendar-check"></i></div>
              <div class="card-content">
                <span class="stat-label">Trainer Bookings</span>
                <h4 class="stat-value"><?php echo $totalBookingsCount; ?></h4>
                <span class="stat-subtext text-muted">Total Confirmed Bookings</span>
              </div>
            </div>
          </div>
          <div class="col-md-4 mb-3">
            <div class="membership-stat-card">
              <div class="card-icon"><i class="fas fa-dumbbell"></i></div>
              <div class="card-content">
                <span class="stat-label">Monthly Classes Joined</span>
                <h4 class="stat-value"><?php echo $monthClassesCount; ?> <span class="stat-limit">/ <?php echo $membershipLimit; ?></span></h4>
                <span class="stat-subtext <?php echo ($classesRemaining !== 'Unlimited' && $classesRemaining <= 1) ? 'text-danger' : 'text-muted'; ?>">
                  <strong><?php echo $classesRemaining; ?></strong> classes left this month
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Stats Cards -->
      <div class="row mb-5">
        <div class="col-md-4">
          <div class="stat-card">
            <div class="stat-icon">👨‍🏫</div>
            <h3 class="stat-number" id="totalTrainers"><?php echo $totalTrainers; ?></h3>
            <p class="stat-label">Available Trainers</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="stat-card">
            <div class="stat-icon">🏋️</div>
            <h3 class="stat-number" id="totalClasses"><?php echo $totalClasses; ?></h3>
            <p class="stat-label">Active Classes</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="stat-card">
            <div class="stat-icon">📅</div>
            <h3 class="stat-number" id="activeBookings"><?php echo count($allSchedule); ?></h3>
            <p class="stat-label">Your Schedule</p>
          </div>
        </div>
      </div>

      <!-- Tab Navigation -->
      <div class="tab-container">
        <button class="tab-btn active" data-tab="schedule">
          My Schedule
        </button>
        <button class="tab-btn" data-tab="activity">Recent Activity</button>
        <button class="tab-btn" data-tab="goals">Goals</button>
      </div>

      <!-- Tab Content -->
      <div class="tab-content-wrapper">
        <!-- Schedule Tab -->
        <div class="tab-content-panel active" id="schedule">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="section-title mb-0">Upcoming Sessions & Classes</h2>
            <div>
              <a href="BookTrainer.php" class="btn btn-success mr-2">
                <i class="fas fa-plus"></i> Book Trainer
              </a>
              <a href="classes.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Join Class
              </a>
            </div>
          </div>
          <div class="schedule-list" id="scheduleList">
            <?php if (count($allSchedule) > 0): ?>
              <?php foreach ($allSchedule as $item): ?>
                <?php if ($item['type'] === 'booking'): ?>
                  <!-- BOOKING CARD -->
                  <div class="session-card" data-booking-id="<?php echo $item['id']; ?>">
                    <div class="session-header">
                      <div class="session-date-badge">
                        <div class="session-day"><?php echo date('d', strtotime($item['booking_date'])); ?></div>
                        <div class="session-month"><?php echo date('M', strtotime($item['booking_date'])); ?></div>
                      </div>
                      <div class="session-details">
                        <h4 class="session-title">
                          <i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($item['specialization']); ?> with Coach <?php echo htmlspecialchars($item['trainer_name']); ?>
                        </h4>
                        <p class="session-info">
                          <i class="fas fa-clock"></i> <?php echo date('g:i A', strtotime($item['booking_time'])); ?>
                        </p>
                        <p class="session-info">
                          <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item['location']); ?>
                        </p>
                      </div>
                    </div>
                    <div class="session-actions">
                      <button class="btn btn-sm btn-outline-danger cancel-booking-btn" data-booking-id="<?php echo $item['id']; ?>">
                        <i class="fas fa-times"></i> Cancel
                      </button>
                    </div>
                  </div>
                <?php else: ?>
                  <!-- CLASS CARD -->
                  <div class="session-card class-session-card" data-class-id="<?php echo $item['class_id']; ?>">
                    <div class="session-header">
                      <div class="session-date-badge class-badge">
                        <div class="session-day"><i class="fas fa-dumbbell"></i></div>
                        <div class="session-month">Class</div>
                      </div>
                      <div class="session-details">
                        <h4 class="session-title">
                          <i class="fas fa-book"></i> <?php echo htmlspecialchars($item['name']); ?>
                        </h4>
                        <p class="session-info">
                          <i class="fas fa-user-tie"></i> Trainer: <?php echo htmlspecialchars($item['trainer_name']); ?>
                        </p>
                        <p class="session-info">
                          <i class="fas fa-calendar-days"></i> <?php echo htmlspecialchars($item['schedule_days']); ?> • <i class="fas fa-clock"></i> <?php echo htmlspecialchars($item['schedule_time']); ?>
                        </p>
                        <p class="session-info">
                          <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item['location']); ?>
                        </p>
                        <p class="session-info">
                          <i class="fas fa-users"></i> <?php echo $item['current_participants']; ?>/<?php echo $item['max_participants']; ?> Participants
                        </p>
                      </div>
                    </div>
                    <div class="session-actions">
                      <button class="btn btn-sm btn-outline-danger remove-class-btn" data-enrollment-id="<?php echo $item['id']; ?>" data-class-id="<?php echo $item['class_id']; ?>">
                        <i class="fas fa-sign-out-alt"></i> Leave
                      </button>
                    </div>
                  </div>
                <?php endif; ?>
              <?php endforeach; ?>
            <?php else: ?>
              <div class="text-center text-muted py-4">
                <i class="fas fa-calendar-alt fa-3x mb-3"></i>
                <p>No upcoming sessions or classes.</p>
                <p>
                  <a href="BookTrainer.php">Book a trainer</a> or <a href="classes.php">join a class</a>
                </p>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Activity Tab -->
        <div class="tab-content-panel" id="activity">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="section-title mb-0">Recent Activity</h2>
          </div>
          <div class="activity-list" id="activityList">
            <div class="text-center text-muted py-4">
              <i class="fas fa-list-ul fa-3x mb-3"></i>
              <p>Loading activities...</p>
            </div>
          </div>
        </div>

        <!-- Goals Tab -->
        <div class="tab-content-panel" id="goals">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="section-title mb-0">Your Fitness Goals</h2>
            <button class="btn btn-success" id="addGoalBtn">
              <i class="fas fa-plus"></i> Add Goal
            </button>
          </div>
          <div class="goals-list" id="goalsList">
            <div class="text-center text-muted py-4">
              <i class="fas fa-bullseye fa-3x mb-3"></i>
              <p>Loading goals...</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Goal Modal -->
  <div class="modal fade" id="goalModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="goalModalTitle">Add New Goal</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form id="goalForm">
          <div class="modal-body">
            <input type="hidden" id="goalId">
            <div class="form-group">
              <label for="goalName">Goal Name</label>
              <input type="text" class="form-control" id="goalName" placeholder="e.g., Weekly Workout Goal" required>
            </div>
            <div class="form-group">
              <label for="goalCurrent">Current Progress</label>
              <input type="number" class="form-control" id="goalCurrent" min="0" value="0" required>
            </div>
            <div class="form-group">
              <label for="goalTarget">Target</label>
              <input type="number" class="form-control" id="goalTarget" min="1" placeholder="e.g., 5" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-success" id="saveGoalBtn">Save Goal</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div class="modal fade" id="deleteModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Confirm Delete</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <p>Are you sure you want to delete this item?</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Delete</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Cancel Booking Modal -->
  <div class="modal fade" id="cancelModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content modal-cancel">
        <div class="modal-header modal-cancel-header">
          <h5 class="modal-title modal-cancel-title">
            ⚠️ Cancel Booking
          </h5>
          <button type="button" class="close modal-close-white" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <p class="modal-cancel-text">Are you sure you want to cancel this booking?</p>
          <div class="cancel-booking-details">
            <h5 id="cancelBookingName"></h5>
            <p><strong>⏰ Time:</strong> <span id="cancelBookingTime"></span></p>
            <p><strong>📍 Location:</strong> <span id="cancelBookingLocation"></span></p>
          </div>
        </div>
        <div class="modal-footer modal-cancel-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Keep Booking</button>
          <button type="button" class="btn btn-danger" id="confirmCancelBtn">
            <i class="fas fa-times"></i> Cancel Booking
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Leave Class Modal -->
  <div class="modal fade" id="leaveClassModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content modal-cancel">
        <div class="modal-header modal-cancel-header">
          <h5 class="modal-title modal-cancel-title">
            ⚠️ Leave Class
          </h5>
          <button type="button" class="close modal-close-white" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <p class="modal-cancel-text">Are you sure you want to leave this class?</p>
          <div class="cancel-booking-details">
            <h5 id="leaveClassName"></h5>
            <p><strong>👨‍🏫 Trainer:</strong> <span id="leaveClassTrainer"></span></p>
            <p><strong>📍 Location:</strong> <span id="leaveClassLocation"></span></p>
          </div>
        </div>
        <div class="modal-footer modal-cancel-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Keep Class</button>
          <button type="button" class="btn btn-danger" id="confirmLeaveClassBtn">
            <i class="fas fa-sign-out-alt"></i> Leave Class
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Footer -->
  <footer class="site-footer" role="contentinfo" aria-label="Site footer">
    <div class="footer-inner">
      <div class="footer-col">
        <div class="Brand">
          <img src="Assets/Images/Compony Logo.png" alt="WorkOutGo Logo" height="80" />
          <p>WorkOutGo</p>
        </div>
      </div>

      <div class="footer-col">
        <h3>Quick Links</h3>
        <ul>
          <li><a href="index.html#carouselExampleIndicators">Home</a></li>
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
          2nd floor, Fitness Zone, Brgy, 008 L. Sumulong Memorial Circle,
          Antipolo City<br />
          <a href="tel:+639457336588">09457336588</a><br />
          <a href="mailto:WorkOutGo@gmail.com">WorkOutGo@gmail.com</a><br />
          <a aria-label="Facebook" href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
          <a aria-label="Twitter/X" href="#" class="social-link"><i class="fab fa-x-twitter"></i></a>
          <a aria-label="Instagram" href="#" class="social-link"><i class="fab fa-instagram"></i></a>
        </address>
      </div>
    </div>

    <div class="footer-bottom">
      <p>&copy; <span id="currentYear"></span> WorkOutGo — All rights reserved.</p>
    </div>
  </footer>

  <script src="https://code.jquery.com/jquery-3.3.1.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.6/umd/popper.min.js"
    crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.2.1/dist/js/bootstrap.min.js"
    crossorigin="anonymous"></script>
  <script src="Assets/js/Scripts.js"></script>
  <script src="Assets/js/dashboard.js"></script>

</body>

</html>
